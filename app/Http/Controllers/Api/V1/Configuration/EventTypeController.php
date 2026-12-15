<?php

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Configuration\EventTypeResource;
use App\Models\EventType;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventTypeController extends Controller
{
    use ApiResponse;

    /**
     * Devuelve los tipos de eventos visibles en la página web (o todos si se pasa ?include_hidden=1).
     */
    public function index(Request $request): JsonResponse
    {
        $query = EventType::query()->orderBy('name');

        if (! $request->boolean('include_hidden')) {
            $query->where(function ($q): void {
                $q->where('show_on_web', true)
                    ->orWhereHas('events', function ($e): void {
                        $e->where('show_on_web_override', true)
                            ->whereIn('status', ['published', 'completed']);
                    });
            });
        }

        $eventTypes = $query->get();

        return $this->successResponse(
            EventTypeResource::collection($eventTypes)
        );
    }
}
