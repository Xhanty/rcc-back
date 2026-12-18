<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeasonalHighlight extends Model
{
    use HasFactory, SoftDeletes;

    public const THEME_GOLD = 'gold';
    public const THEME_PURPLE = 'purple';
    public const THEME_RED = 'red';
    public const THEME_TEAL = 'teal';
    public const THEME_BLUE = 'blue';
    public const THEME_EMERALD = 'emerald';
    public const THEME_ROSE = 'rose';
    public const THEME_INDIGO = 'indigo';
    public const THEME_ORANGE = 'orange';

    public const THEME_COLOR_HEX = [
        self::THEME_GOLD => '#D97706',
        self::THEME_PURPLE => '#9333EA',
        self::THEME_RED => '#DC2626',
        self::THEME_TEAL => '#1B4D4F',
        self::THEME_BLUE => '#2563EB',
        self::THEME_EMERALD => '#10B981',
        self::THEME_ROSE => '#EC4899',
        self::THEME_INDIGO => '#6366F1',
        self::THEME_ORANGE => '#EA580C',
    ];

    public const EFFECT_GOLDEN_DAWN = 'golden_dawn';
    public const EFFECT_DARK_SKY = 'dark_sky';
    public const EFFECT_LIGHT_RAYS = 'light_rays';
    public const EFFECT_FIRE_PENTECOST = 'fire_pentecost';
    public const EFFECT_STARLIGHT = 'starlight';

    protected $fillable = [
        'title',
        'slug',
        'ribbon_text',
        'badge_label',
        'subtitle',
        'reflection',
        'bible_verse',
        'theme_color',
        'start_date',
        'end_date',
        'repeat_annually',
        'priority',
        'is_active',
        'has_interactive_scene',
        'scene_before_image',
        'scene_after_image',
        'scene_action_label',
        'scene_revealed_message',
        'scene_effect',
        'daily_steps',
        'trivia_questions',
        'challenge_text',
        'challenge_button_label',
        'challenge_participants_count',
        'cta_label',
        'cta_url',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'repeat_annually' => 'boolean',
            'priority' => 'integer',
            'is_active' => 'boolean',
            'has_interactive_scene' => 'boolean',
            'daily_steps' => 'array',
            'trivia_questions' => 'array',
            'challenge_participants_count' => 'integer',
        ];
    }

    /**
     * Colores litúrgicos disponibles.
     *
     * @return array<string, string>
     */
    public static function themeColorOptions(): array
    {
        return [
            self::THEME_GOLD => 'Dorado (Navidad / Pascua)',
            self::THEME_PURPLE => 'Morado / Nequi (Adviento / Cuaresma / Comunidad)',
            self::THEME_RED => 'Rojo (Pentecostés / Viernes Santo)',
            self::THEME_TEAL => 'Verde Petróleo (Tiempo Ordinario)',
            self::THEME_BLUE => 'Azul Mariano (Fiestas Marianas)',
            self::THEME_EMERALD => 'Esmeralda (Esperanza / Solidaridad)',
            self::THEME_ROSE => 'Coral / Fucsia Suave (Gaudete / Infantil)',
            self::THEME_INDIGO => 'Índigo (Vigilia / Adoración)',
            self::THEME_ORANGE => 'Naranja Cálido (Juventud / Integración)',
        ];
    }

    /**
     * Opciones HTML con muestra visual del color para el selector de Filament.
     *
     * @return array<string, string>
     */
    public static function themeColorHtmlOptions(): array
    {
        $options = [];

        foreach (self::themeColorOptions() as $key => $label) {
            $hex = self::THEME_COLOR_HEX[$key] ?? '#D97706';
            $safeLabel = e($label);
            $options[$key] = '<span style="display:inline-flex;align-items:center;gap:0.5rem;">'
                . '<span style="width:0.9rem;height:0.9rem;border-radius:9999px;background:' . $hex . ';border:1px solid rgba(255,255,255,0.35);box-shadow:0 0 0 1px rgba(0,0,0,0.18);flex-shrink:0;"></span>'
                . '<span>' . $safeLabel . '</span>'
                . '</span>';
        }

        return $options;
    }

    /**
     * Efectos visuales para la escena interactiva.
     *
     * @return array<string, string>
     */
    public static function sceneEffectOptions(): array
    {
        return [
            self::EFFECT_GOLDEN_DAWN => 'Amanecer Dorado (golden_dawn)',
            self::EFFECT_STARLIGHT => 'Luz de Estrellas (starlight)',
            self::EFFECT_LIGHT_RAYS => 'Rayos de Luz (light_rays)',
            self::EFFECT_FIRE_PENTECOST => 'Fuego de Pentecostés (fire_pentecost)',
            self::EFFECT_DARK_SKY => 'Cielo Oscurecido (dark_sky)',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SeasonalHighlight $item): void {
            if (($item->isDirty('title') || blank($item->slug)) && filled($item->title)) {
                $baseSlug = Str::slug($item->title);
                $slug = $baseSlug;
                $counter = 2;

                while (static::withTrashed()
                    ->where('slug', $slug)
                    ->when($item->id, fn (Builder $q) => $q->where('id', '!=', $item->id))
                    ->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $item->slug = $slug;
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Calcula la ventana efectiva [start, end] para una fecha de referencia,
     * soportando repetición anual y cruce de año (ej. 25 dic -> 6 ene).
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    public function resolveEffectiveWindow(Carbon $referenceDate): ?array
    {
        if (! $this->start_date || ! $this->end_date) {
            return null;
        }

        $date = $referenceDate->copy()->startOfDay();

        if (! $this->repeat_annually) {
            return [
                $this->start_date->copy()->startOfDay(),
                $this->end_date->copy()->startOfDay(),
            ];
        }

        $startMonth = (int) $this->start_date->month;
        $startDay = (int) $this->start_date->day;
        $endMonth = (int) $this->end_date->month;
        $endDay = (int) $this->end_date->day;

        $crossesYear = ($startMonth > $endMonth) || ($startMonth === $endMonth && $startDay > $endDay);

        if (! $crossesYear) {
            $start = Carbon::create($date->year, $startMonth, min($startDay, Carbon::create($date->year, $startMonth, 1)->daysInMonth))->startOfDay();
            $end = Carbon::create($date->year, $endMonth, min($endDay, Carbon::create($date->year, $endMonth, 1)->daysInMonth))->startOfDay();

            return [$start, $end];
        }

        // Cruza año (ej. 25 dic -> 6 ene): evaluar la ventana iniciada en el año actual y la iniciada en el año anterior
        $candidate1Start = Carbon::create($date->year, $startMonth, min($startDay, Carbon::create($date->year, $startMonth, 1)->daysInMonth))->startOfDay();
        $candidate1End = Carbon::create($date->year + 1, $endMonth, min($endDay, Carbon::create($date->year + 1, $endMonth, 1)->daysInMonth))->startOfDay();

        if ($date->betweenIncluded($candidate1Start, $candidate1End)) {
            return [$candidate1Start, $candidate1End];
        }

        $candidate2Start = Carbon::create($date->year - 1, $startMonth, min($startDay, Carbon::create($date->year - 1, $startMonth, 1)->daysInMonth))->startOfDay();
        $candidate2End = Carbon::create($date->year, $endMonth, min($endDay, Carbon::create($date->year, $endMonth, 1)->daysInMonth))->startOfDay();

        if ($date->betweenIncluded($candidate2Start, $candidate2End)) {
            return [$candidate2Start, $candidate2End];
        }

        return [$candidate1Start, $candidate1End];
    }

    /**
     * Determina si esta novedad está vigente en la fecha indicada.
     */
    public function isActiveOnDate(Carbon $referenceDate): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $window = $this->resolveEffectiveWindow($referenceDate);
        if (! $window) {
            return false;
        }

        [$start, $end] = $window;

        return $referenceDate->copy()->startOfDay()->betweenIncluded($start, $end);
    }

    /**
     * Número de día transcurrido (1-indexed) dentro de la ventana vigente.
     */
    public function currentDayNumberFor(Carbon $referenceDate): int
    {
        $window = $this->resolveEffectiveWindow($referenceDate);
        if (! $window) {
            return 1;
        }

        [$start] = $window;
        $diff = (int) $start->diffInDays($referenceDate->copy()->startOfDay(), false);

        return max(1, $diff + 1);
    }

    /**
     * Días restantes hasta end_date inclusive (0 si termina hoy).
     */
    public function daysRemainingFor(Carbon $referenceDate): int
    {
        $window = $this->resolveEffectiveWindow($referenceDate);
        if (! $window) {
            return 0;
        }

        [, $end] = $window;
        $diff = (int) $referenceDate->copy()->startOfDay()->diffInDays($end, false);

        return max(0, $diff);
    }

    public function getSceneBeforeImageUrlAttribute(): ?string
    {
        return $this->resolvePublicUrl($this->scene_before_image);
    }

    public function getSceneAfterImageUrlAttribute(): ?string
    {
        return $this->resolvePublicUrl($this->scene_after_image);
    }

    protected function resolvePublicUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url(Storage::disk('public')->url($path));
    }
}
