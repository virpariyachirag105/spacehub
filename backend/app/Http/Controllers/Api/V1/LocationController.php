<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LocationResource;
use App\Models\Location;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LocationController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly LocationService $locationService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Location::class);

        /** @var User $user */
        $user = $request->user();
        $perPage = min(
            max((int) $request->integer('per_page', (int) config('spacehub.pagination.per_page', 15)), 1),
            100,
        );

        $locations = $this->locationService->listForUser($user, $perPage);

        return LocationResource::collection($locations);
    }

    // public function show(Location $location): LocationResource
    // {
    //     $this->authorize('view', $location);
    //
    //     return new LocationResource($location);
    // }
}
