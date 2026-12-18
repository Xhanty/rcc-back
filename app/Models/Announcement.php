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
        'top_bar' => 'Barra Superior Fija',
    ];

    public const ACCENT_COLORS = [
        'amber' => 'Ámbar / Dorado (Campañas y Destacados)',
        'teal' => 'Verde Petróleo (Institucional)',
        'emerald' => 'Esmeralda (Solidaridad / Esperanza)',
        'rose' => 'Terracota / Rosa (Urgente / Especial)',
    ];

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
