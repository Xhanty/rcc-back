<?php

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Configuration\EventResource;
use App\Models\Event;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    use ApiResponse;

    /**
     * Devuelve los próximos 3 eventos públicos para la portada (Home).
     */
    public function eventsHome(): JsonResponse
    {
        $events = Event::query()
            ->with(['eventType', 'prayers', 'songs'])
            ->visibleOnWeb()
            ->where('status', 'published')
            ->whereDate('start_datetime', '>=', Carbon::today())
            ->orderBy('start_datetime', 'ASC')
            ->limit(3)
            ->get();

        return $this->successResponse(
            EventResource::collection($events)
        );
    }

    /**
     * Devuelve el detalle de un evento público por slug.
     */
    public function showBySlug(string $slug): JsonResponse
    {
        $event = Event::query()
            ->with(['eventType', 'prayers', 'songs'])
            ->visibleOnWeb()
            ->whereIn('status', ['published', 'completed'])
            ->where('slug', $slug)
            ->first();

        if (! $event) {
            return $this->errorResponse('Evento no encontrado.', 404);
        }

        return $this->successResponse(
            EventResource::make($event)
        );
    }

    /**
     * Filtra los eventos públicos por año y mes (excluye automáticamente tipos ocultos sin excepción).
     */
    public function filter(Request $request): JsonResponse
    {
        $request->validate([
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ], [
            'year.required' => 'El año es obligatorio.',
            'year.integer' => 'El año debe ser un número entero.',
            'month.required' => 'El mes es obligatorio.',
            'month.integer' => 'El mes debe ser un número entero.',
            'month.min' => 'El mes debe estar entre 1 y 12.',
            'month.max' => 'El mes debe estar entre 1 y 12.',
        ]);

        $year = $request->query('year');
        $month = $request->query('month');

        $events = Event::query()
            ->with(['eventType', 'prayers', 'songs'])
            ->visibleOnWeb()
            ->whereYear('start_datetime', $year)
            ->whereMonth('start_datetime', $month)
            ->whereIn('status', ['published', 'completed'])
            ->orderBy('start_datetime', 'ASC')
            ->get();

        return $this->successResponse(
            EventResource::collection($events)
        );
    }

    /**
     * Devuelve únicamente los años y meses que contienen al menos un evento público visible en la web.
     */
    public function getActiveMonths(): JsonResponse
    {
        $rawData = Event::query()
            ->visibleOnWeb()
            ->selectRaw('YEAR(start_datetime) as year, MONTH(start_datetime) as month')
            ->whereIn('status', ['published', 'completed'])
            ->groupBy('year', 'month')
            ->orderBy('year', 'DESC')
            ->orderBy('month', 'DESC')
            ->get();

        $grouped = $rawData->groupBy('year')->map(function ($items, $year) {
            return [
                'year' => (int) $year,
                'months' => $items->map(fn ($item) => (int) $item->month)->values()->toArray(),
            ];
        })->values()->toArray();

        return $this->successResponse($grouped);
    }
}
