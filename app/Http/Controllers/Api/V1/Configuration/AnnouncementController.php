<?php

namespace App\Http\Controllers\Api\V1\Configuration;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Configuration\AnnouncementResource;
use App\Models\Announcement;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class AnnouncementController extends Controller
{
    use ApiResponse;

    /**
     * Devuelve los anuncios activos y vigentes ordenados por prioridad.
     */
    public function index(): JsonResponse
    {
        $announcements = Announcement::query()
            ->visibleOnWeb()
            ->orderBy('sort_order', 'ASC')
            ->orderBy('created_at', 'DESC')
            ->get();

        return $this->successResponse(
            AnnouncementResource::collection($announcements)
        );
    }
}
