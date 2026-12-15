<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class EventType extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'show_on_web',
    ];

    protected function casts(): array
    {
        return [
            'show_on_web' => 'boolean',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    protected static function booted(): void
    {
        static::creating(function (EventType $eventType): void {
            if (empty($eventType->slug) && ! empty($eventType->name)) {
                $eventType->slug = Str::slug($eventType->name);
            }
        });
    }
}
