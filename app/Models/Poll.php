<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Poll extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tag',
        'question',
        'description',
        'banner_image_path',
        'closing_label',
        'closes_at',
        'restrict_by_ip',
        'requires_registration',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'closes_at' => 'datetime',
            'restrict_by_ip' => 'boolean',
            'requires_registration' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PollQuestion::class)->orderBy('sort_order');
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('sort_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function getBannerImageUrlAttribute(): ?string
    {
        if (blank($this->banner_image_path)) {
            return null;
        }

        if (str_starts_with($this->banner_image_path, 'http://') || str_starts_with($this->banner_image_path, 'https://')) {
            return $this->banner_image_path;
        }

        return url(Storage::disk('public')->url($this->banner_image_path));
    }

    public function isOpen(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->closes_at !== null && $this->closes_at->isPast()) {
            return false;
        }

        return true;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('closes_at')
                    ->orWhere('closes_at', '>', now());
            });
    }
}
