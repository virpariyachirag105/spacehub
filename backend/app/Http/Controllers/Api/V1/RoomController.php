<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRoomRateRequest;
use App\Http\Requests\Api\V1\StoreRoomRequest;
use App\Http\Requests\Api\V1\UpdateRoomRequest;
use App\Http\Resources\Api\V1\RoomRateResource;
use App\Http\Resources\Api\V1\RoomResource;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class RoomController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly RoomService $roomService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Room::class);

        /** @var User $user */
        $user = $request->user();
        $locationId = $request->filled('location_id') ? $request->integer('location_id') : null;
        $perPage = min(
            max((int) $request->integer('per_page', (int) config('spacehub.pagination.per_page', 15)), 1),
            100,
        );

        $rooms = $this->roomService->listForUser($user, $locationId, $perPage);

        return RoomResource::collection($rooms);
    }

    // public function show(Room $room): RoomResource
    // {
    //     $this->authorize('view', $room);
    //
    //     $room->load([
    //         'location',
    //         'rates' => static fn ($q) => $q->orderByDesc('effective_from'),
    //     ]);
    //
    //     return new RoomResource($room);
    // }

    public function store(StoreRoomRequest $request): JsonResponse
    {
        $this->authorize('create', Room::class);

        /** @var array{location_id: int, name: string, floor: string, capacity: int, is_active?: bool, hourly_rate: int, effective_from: string} $data */
        $data = $request->validated();
        $room = $this->roomService->createRoom($data);

        return (new RoomResource($room))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateRoomRequest $request, Room $room): RoomResource
    {
        $this->authorize('update', $room);

        /** @var array{name?: string, floor?: string, capacity?: int, is_active?: bool} $data */
        $data = $request->validated();
        $updated = $this->roomService->updateRoom($room, $data);

        return new RoomResource($updated);
    }

    public function storeRate(StoreRoomRateRequest $request, Room $room): JsonResponse
    {
        $this->authorize('manageRate', $room);

        /** @var array{hourly_rate: int, effective_from: string} $data */
        $data = $request->validated();
        $rate = $this->roomService->addRate(
            $room,
            (int) $data['hourly_rate'],
            $data['effective_from'],
        );

        return (new RoomRateResource($rate))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
