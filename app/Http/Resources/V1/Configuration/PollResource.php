<?php

namespace App\Http\Resources\V1\Configuration;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PollResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $votedByQuestion = $this->resource->getAttribute('user_voted_options_by_question');
        if (! is_array($votedByQuestion)) {
            $votedByQuestion = [];
        }

        $isResultsMode = ! $this->is_active && (bool) $this->show_results && ! $this->requires_registration;

        $questionsPayload = [];
        $anyQuestionHasImages = false;

        if (! $this->requires_registration && $this->relationLoaded('questions')) {
            $questionsPayload = $this->questions->map(function ($q) use ($votedByQuestion, &$anyQuestionHasImages, $isResultsMode) {
                $qTotal = (int) $q->options->sum('votes_count');
                $qHasImages = false;

                $opts = $q->options->map(function ($option) use ($qTotal, &$qHasImages) {
                    $count = (int) ($option->votes_count ?? 0);
                    $imageUrl = $option->image_url;

                    if (filled($imageUrl)) {
                        $qHasImages = true;
                    }

                    return [
                        'id' => $option->id,
                        'label' => $option->label,
                        'description' => $option->description,
                        'image_url' => $imageUrl,
                        'votes_count' => $count,
                        'percentage' => $qTotal > 0 ? round(($count / $qTotal) * 100, 1) : 0,
                    ];
                })->values()->all();

                if ($qHasImages) {
                    $anyQuestionHasImages = true;
                }

                $votedOptId = $votedByQuestion[$q->id] ?? null;

                $winners = [];
                if ($isResultsMode && $qTotal > 0) {
                    $maxVotes = max(array_column($opts, 'votes_count'));
                    if ($maxVotes > 0) {
                        $winners = array_values(array_filter($opts, fn (array $o): bool => $o['votes_count'] === $maxVotes));
                    }
                }

                return [
                    'id' => $q->id,
                    'question' => $q->question,
                    'description' => $q->description,
                    'has_option_images' => $qHasImages,
                    'total_votes' => $qTotal,
                    'has_voted' => $votedOptId !== null,
                    'voted_option_id' => $votedOptId !== null ? (int) $votedOptId : null,
                    'winners' => $winners,
                    'options' => $opts,
                ];
            })->values()->all();
        }

        $questionsCount = count($questionsPayload);
        $firstQuestion = $questionsPayload[0] ?? null;

        // Compatibilidad raíz con encuestas de 1 sola pregunta
        $rootOptions = $firstQuestion ? $firstQuestion['options'] : [];
        $totalVotes = $this->requires_registration
            ? (int) ($this->votes_count ?? 0)
            : (int) collect($questionsPayload)->sum('total_votes');

        $isMultiQuestion = ! $this->requires_registration && $questionsCount > 1;

        $votedOptionId = $isMultiQuestion
            ? null
            : ($this->resource->getAttribute('user_voted_option_id')
                ?? ($firstQuestion['voted_option_id'] ?? null));

        $hasParticipated = $this->requires_registration
            ? ((bool) $this->resource->getAttribute('user_has_participated') || $votedOptionId !== null)
            : ($questionsCount > 0 && collect($questionsPayload)->every(fn (array $q): bool => $q['has_voted']));

        return [
            'id' => $this->id,
            'tag' => $this->tag,
            'question' => $this->question,
            'description' => $this->description,
            'banner_image_url' => $this->banner_image_url,
            'closing_label' => $this->closing_label,
            'closes_at' => $this->closes_at?->toIso8601String(),
            'is_open' => $this->isOpen(),
            'show_results' => $isResultsMode,
            'mode' => $this->requires_registration ? 'registration' : ($isResultsMode ? 'results' : 'voting'),
            'requires_registration' => (bool) $this->requires_registration,
            'is_multi_question' => $isMultiQuestion,
            'questions_count' => $this->requires_registration ? 0 : $questionsCount,
            'has_option_images' => ! $this->requires_registration && $anyQuestionHasImages,
            'total_votes' => $totalVotes,
            'has_voted' => $hasParticipated,
            'voted_option_id' => $votedOptionId !== null ? (int) $votedOptionId : null,
            'questions' => $this->requires_registration ? [] : $questionsPayload,
            'options' => $this->requires_registration ? [] : $rootOptions,
        ];
    }
}
