<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    public const DISPLAY_STYLES = [
        'floating_card' => 'Tarjeta / Botón Flotante (Recomendado)',
        'modal_popup' => 'Ventana Emergente (Popup)',
    ];

    public const ACCENT_COLORS = [
        'amber' => 'Ámbar / Dorado (Campañas y Destacados)',
        'teal' => 'Verde Petróleo (Institucional)',
        'emerald' => 'Esmeralda (Solidaridad / Esperanza)',
        'purple' => 'Morado / Nequi (Pagos / Comunidad)',
        'fuchsia' => 'Coral / Fucsia Suave (Campañas Infantiles)',
        'rose' => 'Terracota / Rosa (Urgente / Especial)',
        'blue' => 'Azul Real (Formación / Avisos)',
        'indigo' => 'Índigo (Retiros / Vigilia)',
        'orange' => 'Naranja Cálido (Integraciones / Eventos)',
    ];

    public const ACCENT_COLOR_HEX = [
        'amber' => '#D97706',
        'teal' => '#1B4D4F',
        'emerald' => '#10B981',
        'purple' => '#9333EA',
        'fuchsia' => '#EC4899',
        'rose' => '#E11D48',
        'blue' => '#2563EB',
        'indigo' => '#6366F1',
        'orange' => '#EA580C',
    ];

    /**
     * Opciones HTML con muestra visual del color para el selector de Filament.
     *
     * @return array<string, string>
     */
    public static function accentColorHtmlOptions(): array
    {
        $options = [];

        foreach (self::ACCENT_COLORS as $key => $label) {
            $hex = self::ACCENT_COLOR_HEX[$key] ?? '#D97706';
            $safeLabel = e($label);
            $options[$key] = '<span style="display:inline-flex;align-items:center;gap:0.5rem;">'
                . '<span style="width:0.9rem;height:0.9rem;border-radius:9999px;background:' . $hex . ';border:1px solid rgba(255,255,255,0.35);box-shadow:0 0 0 1px rgba(0,0,0,0.18);flex-shrink:0;"></span>'
                . '<span>' . $safeLabel . '</span>'
                . '</span>';
        }

        return $options;
    }

    protected $fillable = [
        'title',
        'badge_label',
        'description',
        'image_path',
        'cta_label',
        'cta_url',
        'open_in_new_tab',
        'display_style',
        'accent_color',
        'starts_at',
        'ends_at',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return url(Storage::disk('public')->url($this->image_path));
    }

    public function getDisplayStyleLabelAttribute(): string
    {
        return self::DISPLAY_STYLES[$this->display_style] ?? $this->display_style;
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) {
            return 'Inactivo';
        }

        $now = now();

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return 'Programado';
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return 'Finalizado';
        }

        return 'Vigente';
    }

    public function scopeVisibleOnWeb(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('is_active', true)
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            });
    }
}
