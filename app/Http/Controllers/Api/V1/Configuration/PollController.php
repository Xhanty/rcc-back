<?php

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Configuration\PollResource;
use App\Models\Assistant;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PollController extends Controller
{
    use ApiResponse;

    /**
     * Lista las encuestas activas y abiertas con sus categorías/preguntas, opciones y conteo.
     */
    public function index(Request $request): JsonResponse
    {
        $polls = Poll::query()
            ->visibleOnWeb()
            ->withCount('votes')
            ->with([
                'questions' => fn ($q) => $q->with(['options' => fn ($oq) => $oq->withCount('votes')->orderBy('sort_order')])->orderBy('sort_order'),
            ])
            ->orderBy('sort_order', 'ASC')
            ->orderBy('created_at', 'DESC')
            ->get();

        $voterToken = $this->extractVoterToken($request);
        $ipHash = $this->hashValue($request->ip());
        $fingerprintHash = $this->hashValue($request->header('X-VOTER-FINGERPRINT') ?? $request->query('fingerprint'));
        $hardwareFingerprintHash = $this->hashValue($request->header('X-DEVICE-FINGERPRINT') ?? $request->query('hardware_fingerprint'));

        $hasVoterCriteria = $voterToken !== null
            || ($ipHash !== null && ($hardwareFingerprintHash !== null || $fingerprintHash !== null));

        if ($polls->isNotEmpty() && $hasVoterCriteria) {
            $pollIds = $polls->pluck('id')->all();

            $existingVotes = PollVote::query()
                ->whereIn('poll_id', $pollIds)
                ->where(function ($query) use ($voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash): void {
                    $this->applyVoterIdentityScope($query, $voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash);
                })
                ->get()
                ->groupBy('poll_id');

            foreach ($polls as $poll) {
                $pollVotes = $existingVotes->get($poll->id, collect());
                $byQuestion = [];
                foreach ($pollVotes as $v) {
                    if ($v->poll_question_id && $v->poll_option_id) {
                        $byQuestion[$v->poll_question_id] = (int) $v->poll_option_id;
                    }
                }
                $firstVote = $pollVotes->first();
                $poll->setAttribute('user_voted_options_by_question', $byQuestion);
                $poll->setAttribute('user_voted_option_id', $firstVote?->poll_option_id);
                $poll->setAttribute('user_has_participated', $pollVotes->isNotEmpty());
            }
        }

        return $this->successResponse(
            PollResource::collection($polls)
        );
    }

    /**
     * Busca un asistente por número de documento para prellenar sus datos en encuestas de inscripción (retiros/actividades).
     */
    public function lookupAssistant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'document' => ['required', 'string', 'max:50'],
            'poll_id' => ['nullable', 'integer', 'exists:polls,id'],
        ], [
            'document.required' => 'El número de documento es obligatorio.',
        ]);

        $document = trim($validated['document']);

        $assistant = Assistant::query()
            ->where('document', $document)
            ->first();

        $alreadyRegisteredVote = null;
        if (! empty($validated['poll_id'])) {
            $alreadyRegisteredVote = PollVote::query()
                ->where('poll_id', (int) $validated['poll_id'])
                ->where(function ($q) use ($document, $assistant): void {
                    $q->where('document', $document);
                    if ($assistant) {
                        $q->orWhere('assistant_id', $assistant->id);
                    }
                })
                ->first();
        }

        return $this->successResponse([
            'exists' => $assistant !== null,
            'already_registered' => $alreadyRegisteredVote !== null,
            'voted_option_id' => $alreadyRegisteredVote?->poll_option_id,
            'assistant' => $assistant ? [
                'document' => $assistant->document,
                'name' => $assistant->name,
                'email' => $assistant->email,
                'phone' => $assistant->phone,
                'birth_date' => $assistant->birth_date?->format('Y-m-d'),
                'missing_fields' => array_values(array_filter([
                    blank($assistant->name) ? 'name' : null,
                    blank($assistant->email) ? 'email' : null,
                    blank($assistant->phone) ? 'phone' : null,
                    blank($assistant->birth_date) ? 'birth_date' : null,
                ])),
            ] : [
                'document' => $document,
                'name' => null,
                'email' => null,
                'phone' => null,
                'birth_date' => null,
                'missing_fields' => ['name', 'email', 'phone', 'birth_date'],
            ],
        ]);
    }

    /**
     * Registra uno o varios votos (por pregunta/categoría individual con `option_id` o en lote con `option_ids: [...]`).
     */
    public function vote(Request $request, Poll $poll): JsonResponse
    {
        if ($poll->requires_registration || $request->filled('document')) {
            return $this->register($request, $poll);
        }

        if (! $poll->isOpen()) {
            return $this->errorResponse('Esta encuesta ya se encuentra cerrada o inactiva.', 422);
        }

        $isBatch = is_array($request->input('option_ids')) && count($request->input('option_ids')) > 0;

        $validated = $request->validate([
            'option_id' => $isBatch ? ['nullable', 'integer'] : [
                'required',
                'integer',
                Rule::exists('poll_options', 'id')->where('poll_id', $poll->id),
            ],
            'option_ids' => $isBatch ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'option_ids.*' => [
                'integer',
                Rule::exists('poll_options', 'id')->where('poll_id', $poll->id),
            ],
            'voter_token' => ['required', 'string', 'min:16', 'max:100'],
            'fingerprint' => ['nullable', 'string', 'max:255'],
            'hardware_fingerprint' => ['nullable', 'string', 'max:255'],
        ], [
            'option_id.required' => 'Debes seleccionar una opción para votar.',
            'option_id.exists' => 'La opción seleccionada no pertenece a esta encuesta.',
            'option_ids.*.exists' => 'Una de las opciones seleccionadas no pertenece a esta encuesta.',
            'voter_token.required' => 'No se pudo identificar el dispositivo para registrar tu voto.',
        ]);

        $optionIds = $isBatch
            ? array_values(array_unique(array_map('intval', $validated['option_ids'])))
            : [(int) $validated['option_id']];

        $options = PollOption::query()
            ->where('poll_id', $poll->id)
            ->whereIn('id', $optionIds)
            ->get();

        $voterToken = trim($validated['voter_token']);
        $fingerprintHash = $this->hashValue($validated['fingerprint'] ?? $request->header('X-VOTER-FINGERPRINT'));
        $hardwareFingerprintHash = $this->hashValue($validated['hardware_fingerprint'] ?? $request->header('X-DEVICE-FINGERPRINT'));
        $ipHash = $this->hashValue($request->ip());

        $createdCount = 0;

        foreach ($options as $option) {
            $questionId = $option->poll_question_id;

            $alreadyVotedQuestion = PollVote::query()
                ->where('poll_id', $poll->id)
                ->when($questionId, fn ($q) => $q->where('poll_question_id', $questionId))
                ->where(function ($query) use ($voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash): void {
                    $this->applyVoterIdentityScope($query, $voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash);
                })
                ->exists();

            if ($alreadyVotedQuestion) {
                if (! $isBatch) {
                    return $this->errorResponse('Ya registraste tu voto en esta categoría.', 409);
                }
                continue;
            }

            try {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_question_id' => $questionId,
                    'poll_option_id' => $option->id,
                    'voter_token' => $voterToken,
                    'fingerprint_hash' => $fingerprintHash,
                    'hardware_fingerprint' => $hardwareFingerprintHash,
                    'ip_hash' => $ipHash,
                ]);
                $createdCount++;
            } catch (QueryException) {
                if (! $isBatch) {
                    return $this->errorResponse('Ya registraste tu voto en esta categoría.', 409);
                }
            }
        }

        if ($createdCount === 0) {
            return $this->errorResponse('Ya habías registrado tu voto en estas categorías.', 409);
        }

        $poll->loadCount('votes');
        $poll->load([
            'questions' => fn ($q) => $q->with(['options' => fn ($oq) => $oq->withCount('votes')->orderBy('sort_order')])->orderBy('sort_order'),
        ]);

        $userVotes = PollVote::query()
            ->where('poll_id', $poll->id)
            ->where(function ($query) use ($voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash): void {
                $this->applyVoterIdentityScope($query, $voterToken, $ipHash, $hardwareFingerprintHash, $fingerprintHash);
            })
            ->get();

        $byQuestion = [];
        foreach ($userVotes as $v) {
            if ($v->poll_question_id && $v->poll_option_id) {
                $byQuestion[$v->poll_question_id] = (int) $v->poll_option_id;
            }
        }

        $poll->setAttribute('user_voted_options_by_question', $byQuestion);
        $poll->setAttribute('user_voted_option_id', $options->first()?->id);
        $poll->setAttribute('user_has_participated', true);

        return $this->successResponse(
            PollResource::make($poll),
            $createdCount > 1 ? 'Tus votos han sido registrados exitosamente.' : 'Tu voto ha sido registrado exitosamente.',
            201
        );
    }

    /**
     * Inscripción / registro con Documento de Identidad + actualización de datos de Asistente + Habeas Data (Ley 1581).
     */
    public function register(Request $request, Poll $poll): JsonResponse
    {
        if (! $poll->isOpen()) {
            return $this->errorResponse('Esta encuesta o inscripción ya se encuentra cerrada o inactiva.', 422);
        }

        $hasOptions = $poll->options()->exists();

        $validated = $request->validate([
            'option_id' => [
                (! $poll->requires_registration && $hasOptions) ? 'required' : 'nullable',
                'integer',
                Rule::exists('poll_options', 'id')->where('poll_id', $poll->id),
            ],
            'document' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'birth_date' => ['nullable', 'date'],
            'accepted_terms' => ['required', 'accepted'],
            'terms_version' => ['nullable', 'string', 'max:20'],
            'voter_token' => ['nullable', 'string', 'max:100'],
            'fingerprint' => ['nullable', 'string', 'max:255'],
            'hardware_fingerprint' => ['nullable', 'string', 'max:255'],
        ], [
            'option_id.required' => 'Debes seleccionar una opción.',
            'option_id.exists' => 'La opción seleccionada no pertenece a esta encuesta.',
            'document.required' => 'El número de documento es obligatorio.',
            'name.required' => 'El nombre completo es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio para completar tu información.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'phone.required' => 'El número de teléfono / celular es obligatorio.',
            'birth_date.date' => 'La fecha de nacimiento no tiene un formato válido.',
            'accepted_terms.required' => 'Debes aceptar los términos y autorizar el tratamiento de datos personales (Ley 1581 de 2012).',
            'accepted_terms.accepted' => 'Debes aceptar los términos y autorizar el tratamiento de datos personales (Ley 1581 de 2012).',
        ]);

        $document = trim($validated['document']);
        $email = strtolower(trim($validated['email']));
        $name = trim($validated['name']);
        $phone = trim($validated['phone']);
        $birthDate = $validated['birth_date'] ?? null;

        $assistant = Assistant::withTrashed()
            ->where('document', $document)
            ->first();

        $alreadyRegistered = PollVote::query()
            ->where('poll_id', $poll->id)
            ->where(function ($query) use ($document, $assistant): void {
                $query->where('document', $document);
                if ($assistant) {
                    $query->orWhere('assistant_id', $assistant->id);
                }
            })
            ->exists();

        if ($alreadyRegistered) {
            return $this->errorResponse('Ya existe un registro con este número de documento en esta encuesta/actividad.', 409);
        }

        $emailTakenByOther = Assistant::withTrashed()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->when($assistant, fn ($q) => $q->where('id', '!=', $assistant->id))
            ->exists();

        if ($emailTakenByOther) {
            return $this->errorResponse('El correo electrónico ingresado ya está registrado con otro número de documento.', 422);
        }

        $now = now();
        $termsVersion = $validated['terms_version'] ?? '2026-v1';
        $consentIp = $request->ip();
        $consentUserAgent = substr((string) $request->userAgent(), 0, 512);
        $voterToken = filled($validated['voter_token'] ?? null)
            ? trim($validated['voter_token'])
            : 'doc:' . $document;
        $fingerprintHash = $this->hashValue($validated['fingerprint'] ?? $request->header('X-VOTER-FINGERPRINT'));
        $hardwareFingerprintHash = $this->hashValue($validated['hardware_fingerprint'] ?? $request->header('X-DEVICE-FINGERPRINT'));
        $ipHash = $this->hashValue($consentIp);

        try {
            $vote = DB::transaction(function () use (
                $assistant,
                $document,
                $name,
                $email,
                $phone,
                $birthDate,
                $now,
                $termsVersion,
                $consentIp,
                $consentUserAgent,
                $poll,
                $validated,
                $voterToken,
                $fingerprintHash,
                $hardwareFingerprintHash,
                $ipHash
            ): PollVote {
                if ($assistant) {
                    if ($assistant->trashed()) {
                        $assistant->restore();
                    }
                    $assistant->update([
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'birth_date' => $birthDate ?: $assistant->birth_date,
                        'accepted_terms' => true,
                        'terms_accepted_at' => $now,
                        'terms_version' => $termsVersion,
                        'consent_ip' => $consentIp,
                        'consent_user_agent' => $consentUserAgent,
                    ]);
                } else {
                    $assistant = Assistant::create([
                        'document' => $document,
                        'name' => $name,
                        'email' => $email,
                        'phone' => $phone,
                        'birth_date' => $birthDate,
                        'accepted_terms' => true,
                        'terms_accepted_at' => $now,
                        'terms_version' => $termsVersion,
                        'consent_ip' => $consentIp,
                        'consent_user_agent' => $consentUserAgent,
                    ]);
                }

                return PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_question_id' => null,
                    'poll_option_id' => $validated['option_id'] ?? null,
                    'assistant_id' => $assistant->id,
                    'document' => $document,
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'birth_date' => $assistant->birth_date?->format('Y-m-d'),
                    'voter_token' => $voterToken,
                    'fingerprint_hash' => $fingerprintHash,
                    'hardware_fingerprint' => $hardwareFingerprintHash,
                    'ip_hash' => $ipHash,
                    'accepted_terms' => true,
                    'terms_accepted_at' => $now,
                    'terms_version' => $termsVersion,
                    'consent_ip' => $consentIp,
                    'consent_user_agent' => $consentUserAgent,
                ]);
            });
        } catch (QueryException) {
            return $this->errorResponse('Ya registraste tu participación en esta encuesta/actividad.', 409);
        }

        $poll->loadCount('votes');
        $poll->load([
            'questions' => fn ($q) => $q->with(['options' => fn ($oq) => $oq->withCount('votes')->orderBy('sort_order')])->orderBy('sort_order'),
        ]);
        $poll->setAttribute('user_voted_option_id', $vote->poll_option_id);
        $poll->setAttribute('user_has_participated', true);

        return $this->successResponse(
            PollResource::make($poll),
            'Tu registro y datos de asistente han sido guardados exitosamente.',
            201
        );
    }

    /**
     * Aplica la regla combinada anti-doble voto:
     * 1) voter_token coincide, O
     * 2) ip_hash + hardware_fingerprint coinciden (bloquea incógnito y cambio de navegador en el mismo dispositivo), O
     * 3) Retrocompatibilidad para votos previos (hardware_fingerprint IS NULL): ip_hash + fingerprint_hash coinciden.
     */
    protected function applyVoterIdentityScope(
        $query,
        ?string $voterToken,
        ?string $ipHash,
        ?string $hardwareFingerprintHash,
        ?string $fingerprintHash
    ): void {
        if ($voterToken !== null) {
            $query->orWhere('voter_token', $voterToken);
        }

        if ($ipHash !== null && $hardwareFingerprintHash !== null) {
            $query->orWhere(function ($q) use ($ipHash, $hardwareFingerprintHash): void {
                $q->where('ip_hash', $ipHash)
                    ->where('hardware_fingerprint', $hardwareFingerprintHash);
            });
        }

        if ($ipHash !== null && $fingerprintHash !== null) {
            $query->orWhere(function ($q) use ($ipHash, $fingerprintHash): void {
                $q->whereNull('hardware_fingerprint')
                    ->where('ip_hash', $ipHash)
                    ->where('fingerprint_hash', $fingerprintHash);
            });
        }
    }

    protected function extractVoterToken(Request $request): ?string
    {
        $token = $request->header('X-VOTER-TOKEN') ?? $request->query('voter_token');

        if (! is_string($token) || blank(trim($token))) {
            return null;
        }

        return trim($token);
    }

    protected function hashValue(?string $value): ?string
    {
        if (! is_string($value) || blank(trim($value))) {
            return null;
        }

        return hash_hmac('sha256', trim($value), (string) config('app.key'));
    }
}
