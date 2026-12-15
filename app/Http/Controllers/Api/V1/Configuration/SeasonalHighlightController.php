<?php

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Configuration\SeasonalHighlightResource;
use App\Models\SeasonalHighlight;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SeasonalHighlightController extends Controller
{
    use ApiResponse;

    /**
     * Devuelve la novedad de temporada activa de mayor prioridad para hoy (America/Bogota)
     * o para una fecha de prueba ?date=YYYY-MM-DD. Si no hay ninguna, devuelve data: null (200 OK).
     */
    public function today(Request $request): JsonResponse
    {
        $referenceDate = Carbon::now('America/Bogota')->startOfDay();

        if ($request->filled('date')) {
            try {
                $referenceDate = Carbon::createFromFormat('Y-m-d', (string) $request->query('date'), 'America/Bogota')->startOfDay();
            } catch (Throwable) {
                return $this->errorResponse('El parámetro date debe tener formato YYYY-MM-DD.', 422);
            }
        }

        $activeHighlight = SeasonalHighlight::query()
            ->active()
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get()
            ->first(fn (SeasonalHighlight $item): bool => $item->isActiveOnDate($referenceDate));

        if (! $activeHighlight) {
            return $this->successResponse(null);
        }

        return $this->successResponse(
            SeasonalHighlightResource::make($activeHighlight)->forDate($referenceDate)->resolve()
        );
    }

    /**
     * Registra la participación de un hermano en el reto comunitario (+1 con protección suave por IP/día).
     */
    public function joinChallenge(Request $request, SeasonalHighlight $seasonalHighlight): JsonResponse
    {
        if (! $seasonalHighlight->is_active) {
            return $this->errorResponse('Esta novedad de temporada no está activa.', 404);
        }

        $todayKey = Carbon::now('America/Bogota')->format('Y-m-d');
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        $cacheKey = "seasonal_challenge:{$seasonalHighlight->id}:{$ipHash}:{$todayKey}";

        $alreadyJoined = ! Cache::add($cacheKey, true, Carbon::now('America/Bogota')->endOfDay());

        if (! $alreadyJoined) {
            $seasonalHighlight->increment('challenge_participants_count');
            $seasonalHighlight->refresh();
        }

        return $this->successResponse([
            'participants_count' => (int) $seasonalHighlight->challenge_participants_count,
            'already_joined_today' => $alreadyJoined,
        ], $alreadyJoined
            ? 'Ya te habías unido a este reto hoy.'
            : '¡Gracias por aceptar este reto comunitario!');
    }
}
