<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreRoomRateRequest;
use App\Http\Requests\Api\V1\StoreRoomRequest;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly RoomService $roomService) {}

    public function index(Request $request): View
    {
        $this->authorize('create', Room::class);

        /** @var User $user */
        $user = $request->user();
        $rooms = $this->roomService->listForUser($user, null, 50);
        $locations = Location::query()->orderBy('name')->get();

        return view('admin.rooms', [
            'rooms' => $rooms,
            'locations' => $locations,
        ]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $this->authorize('create', Room::class);

        /** @var array{location_id: int, name: string, floor: string, capacity: int, is_active?: bool, hourly_rate: int, effective_from: string} $data */
        $data = $request->validated();
        $this->roomService->createRoom($data);

        return redirect()
            ->route('web.admin.rooms.index')
            ->with('status', 'Room created successfully.');
    }

    public function storeRate(StoreRoomRateRequest $request, Room $room): RedirectResponse
    {
        $this->authorize('manageRate', $room);

        /** @var array{hourly_rate: int, effective_from: string} $data */
        $data = $request->validated();
        $this->roomService->addRate($room, (int) $data['hourly_rate'], $data['effective_from']);

        return redirect()
            ->route('web.admin.rooms.index')
            ->with('status', "Rate updated for {$room->name}.");
    }
}
