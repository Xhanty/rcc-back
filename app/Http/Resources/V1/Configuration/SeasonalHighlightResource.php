<?php

namespace App\Http\Resources\V1\Configuration;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeasonalHighlightResource extends JsonResource
{
    protected ?Carbon $referenceDate = null;

    public function forDate(Carbon $date): static
    {
        $this->referenceDate = $date;

        return $this;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $refDate = $this->referenceDate ?? Carbon::now('America/Bogota');
        $window = $this->resolveEffectiveWindow($refDate);
        $effectiveStart = $window ? $window[0]->format('Y-m-d') : $this->start_date?->format('Y-m-d');
        $effectiveEnd = $window ? $window[1]->format('Y-m-d') : $this->end_date?->format('Y-m-d');

        $dailySteps = collect(is_array($this->daily_steps) ? $this->daily_steps : [])
            ->filter(fn ($step) => is_array($step) && filled($step['title'] ?? null))
            ->map(fn (array $step, int $idx) => [
                'day_number' => (int) ($step['day_number'] ?? ($idx + 1)),
                'title' => (string) $step['title'],
                'reflection' => $step['reflection'] ?? null,
                'prayer' => $step['prayer'] ?? null,
            ])
            ->sortBy('day_number')
            ->values()
            ->all();

        $trivia = collect(is_array($this->trivia_questions) ? $this->trivia_questions : [])
            ->filter(fn ($item) => is_array($item) && filled($item['question'] ?? null))
            ->map(function (array $item) {
                $rawOptions = is_array($item['options'] ?? null) ? $item['options'] : [];
                $options = array_values(array_filter(array_map(function ($opt) {
                    if (is_array($opt)) {
                        return trim((string) ($opt['option'] ?? reset($opt) ?: ''));
                    }

                    return trim((string) $opt);
                }, $rawOptions), fn (string $v) => $v !== ''));

                return [
                    'question' => (string) $item['question'],
                    'options' => $options,
                    'correct_index' => (int) ($item['correct_index'] ?? 0),
                    'explanation' => $item['explanation'] ?? null,
                ];
            })
            ->values()
            ->all();

        $currentDay = $this->currentDayNumberFor($refDate);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'ribbon_text' => $this->ribbon_text,
            'badge_label' => $this->badge_label,
            'subtitle' => $this->subtitle,
            'reflection' => $this->reflection,
            'bible_verse' => $this->bible_verse,
            'theme_color' => $this->theme_color,
            'start_date' => $effectiveStart,
            'end_date' => $effectiveEnd,
            'repeat_annually' => (bool) $this->repeat_annually,
            'current_day_number' => $currentDay,
            'current_step_day' => ! empty($dailySteps) ? $currentDay : null,
            'days_remaining' => $this->daysRemainingFor($refDate),
            'scene' => [
                'enabled' => (bool) $this->has_interactive_scene,
                'before_image_url' => $this->scene_before_image_url,
                'after_image_url' => $this->scene_after_image_url,
                'action_label' => $this->scene_action_label,
                'revealed_message' => $this->scene_revealed_message,
                'effect' => $this->scene_effect ?: 'golden_dawn',
            ],
            'daily_steps' => $dailySteps,
            'trivia' => $trivia,
            'challenge' => [
                'text' => $this->challenge_text,
                'button_label' => $this->challenge_button_label ?: 'Acepto este reto hoy',
                'participants_count' => (int) $this->challenge_participants_count,
            ],
            'cta' => [
                'label' => $this->cta_label,
                'url' => $this->cta_url,
            ],
        ];
    }
}
