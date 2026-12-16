<?php

namespace Modules\Weather\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Weather\Http\Requests\CheckTrafficRequest;
use Modules\Weather\Http\Resources\TrafficStatusResource;
use Modules\Weather\Services\TrafficService;
use Symfony\Component\HttpFoundation\Response;

class TrafficController extends Controller
{
    public function __construct(
        private readonly TrafficService $trafficService,
    ) {}

    /**
     * Get real-time traffic conditions along the cyclist's active route polyline.
     */
    public function status(CheckTrafficRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->trafficService->getRouteTraffic(
            lat: (float) $validated['lat'],
            lng: (float) $validated['lng'],
            polyline: $validated['polyline'],
        );

        $statusCode = (int) ($result['status_code'] ?? Response::HTTP_OK);

        return (new TrafficStatusResource($result))
            ->response()
            ->setStatusCode($statusCode);
    }
}
