<?php

namespace Modules\Weather\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Weather\Http\Requests\CheckWeatherRequest;
use Modules\Weather\Http\Resources\WeatherAlertResource;
use Modules\Weather\Http\Resources\WeatherStatusResource;
use Modules\Weather\Models\WeatherAlert;
use Modules\Weather\Services\WeatherService;
use Symfony\Component\HttpFoundation\Response;

class WeatherController extends Controller
{
    public function __construct(
        private readonly WeatherService $weatherService,
    ) {}

    /**
     * Get real-time weather status and evaluate severe weather alerts for the cyclist's coordinates.
     */
    public function current(CheckWeatherRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->weatherService->getCurrentWeather(
            lat: (float) $validated['lat'],
            lng: (float) $validated['lng'],
            user: $request->user(),
        );

        $statusCode = (int) ($result['status_code'] ?? Response::HTTP_OK);

        return (new WeatherStatusResource($result))
            ->response()
            ->setStatusCode($statusCode);
    }

    /**
     * List weather alerts belonging to the authenticated cyclist.
     */
    public function alerts(Request $request): AnonymousResourceCollection
    {
        $alerts = WeatherAlert::query()
            ->where('user_id', $request->user()->id)
            ->latest('triggered_at')
            ->paginate(15);

        return WeatherAlertResource::collection($alerts);
    }

    /**
     * Mark one of the authenticated cyclist's weather alerts as read.
     */
    public function markRead(Request $request, WeatherAlert $alert): WeatherAlertResource|JsonResponse
    {
        $user = $request->user();

        if ($user === null || $alert->user_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden. You are not allowed to access this alert.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $alert->is_read) {
            $alert->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }

        return new WeatherAlertResource($alert);
    }
}
