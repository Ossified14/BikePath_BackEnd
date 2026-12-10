<?php

namespace Modules\Routes\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Routes\Http\Requests\PublishRouteRequest;
use Modules\Routes\Http\Requests\StoreRouteRequest;
use Modules\Routes\Http\Requests\UpdateRouteRequest;
use Modules\Routes\Http\Resources\RouteResource;
use Modules\Routes\Models\Route;
use Modules\Routes\Services\DistanceCalculatorService;
use Symfony\Component\HttpFoundation\Response;

class RouteController extends Controller
{
    public function __construct(
        private readonly DistanceCalculatorService $distanceCalculator,
    ) {}

    /**
     * Display routes owned by the authenticated user plus published routes from others.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $routes = Route::query()
            ->with('creator')
            ->where(function (Builder $query) use ($user): void {
                $query->where('created_by', $user->id)
                    ->orWhere('is_published', true);
            })
            ->latest()
            ->paginate(15);

        return RouteResource::collection($routes);
    }

    /**
     * Store a newly created route with backend-calculated Haversine distance.
     */
    public function store(StoreRouteRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $distance = $this->distanceCalculator->calculateFromPath($validated['path']);

        $route = Route::query()->create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'difficulty' => $validated['difficulty'],
            'path' => $validated['path'],
            'distance' => $distance,
            'is_published' => false,
            'created_by' => $request->user()->id,
        ]);

        return (new RouteResource($route->load('creator')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Display the specified route if it is published or owned by the authenticated user.
     */
    public function show(Request $request, Route $route): RouteResource|JsonResponse
    {
        if ($route->created_by !== $request->user()->id && ! $route->is_published) {
            return response()->json([
                'message' => 'Forbidden. You are not allowed to view this unpublished route.',
            ], Response::HTTP_FORBIDDEN);
        }

        return new RouteResource($route->load('creator'));
    }

    /**
     * Update the specified route and recalculate distance when path changes.
     */
    public function update(UpdateRouteRequest $request, Route $route): RouteResource
    {
        $validated = $request->validated();

        if (array_key_exists('path', $validated)) {
            $validated['distance'] = $this->distanceCalculator->calculateFromPath($validated['path']);
        }

        $route->update($validated);

        return new RouteResource($route->load('creator'));
    }

    /**
     * Publish or unpublish a route owned by the authenticated user.
     */
    public function publish(PublishRouteRequest $request, Route $route): RouteResource
    {
        $validated = $request->validated();

        $route->update([
            'is_published' => (bool) $validated['is_published'],
        ]);

        return new RouteResource($route->load('creator'));
    }

    /**
     * Remove the specified route from storage.
     */
    public function destroy(Request $request, Route $route): JsonResponse
    {
        $user = $request->user();

        if ($user === null || ($user->id !== $route->created_by && ! $user->isAdmin())) {
            return response()->json([
                'message' => 'Forbidden. You are not allowed to delete this route.',
            ], Response::HTTP_FORBIDDEN);
        }

        $route->delete();

        return response()->json([
            'message' => 'Route deleted successfully.',
        ]);
    }
}
