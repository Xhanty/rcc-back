<?php

namespace App\Http\Resources\V1\Configuration;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'badge_label' => $this->badge_label,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'cta_label' => $this->cta_label,
            'cta_url' => $this->cta_url,
            'open_in_new_tab' => (bool) $this->open_in_new_tab,
            'display_style' => in_array($this->display_style, ['floating_card', 'modal_popup'], true)
                ? $this->display_style
                : 'floating_card',
            'accent_color' => $this->accent_color,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'sort_order' => (int) $this->sort_order,
        ];
    }
}
