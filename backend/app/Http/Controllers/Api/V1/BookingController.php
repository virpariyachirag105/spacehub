<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AvailableRoomsRequest;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Http\Resources\Api\V1\BookingResource;
use App\Http\Resources\Api\V1\LocationResource;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly BookingService $bookingService,
        private readonly AvailabilityService $availabilityService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Booking::class);

        /** @var User $user */
        $user = $request->user();

        $filters = array_filter([
            'date' => $request->filled('date') ? (string) $request->string('date') : null,
            'location_id' => $request->filled('location_id') ? $request->integer('location_id') : null,
            'room_id' => $request->filled('room_id') ? $request->integer('room_id') : null,
            'status' => $request->filled('status') ? (string) $request->string('status') : null,
        ], static fn (mixed $value): bool => $value !== null);

        $perPage = min(
            max((int) $request->integer('per_page', (int) config('spacehub.pagination.per_page', 15)), 1),
            100,
        );

        $bookings = $this->bookingService->listForUser($user, $filters, $perPage);

        return BookingResource::collection($bookings);
    }

    // public function show(Booking $booking): BookingResource
    // {
    //     $this->authorize('view', $booking);

    //     $booking->load(['location', 'room', 'creator', 'canceller']);

    //     return new BookingResource($booking);
    // }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        /** @var array{room_id: int, title: string, booked_by_name: string, start_time: string, end_time: string} $data */
        $data = $request->validated();

        $room = Room::query()->findOrFail($data['room_id']);
        $this->authorize('create', [Booking::class, $room]);

        /** @var User $user */
        $user = $request->user();
        $booking = $this->bookingService->createBooking($user, $data);

        return (new BookingResource($booking))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function cancel(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('cancel', $booking);

        /** @var User $user */
        $user = $request->user();
        $cancelled = $this->bookingService->cancelBooking($user, $booking);

        return new BookingResource($cancelled);
    }

    public function available(AvailableRoomsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Room::class);

        /** @var User $user */
        $user = $request->user();

        /** @var array{date: string, start_time: string, end_time: string, capacity: int, location_id?: int|null} $data */
        $data = $request->validated();

        $available = $this->availabilityService->findAvailableRooms(
            $user,
            $data['date'],
            $data['start_time'],
            $data['end_time'],
            (int) $data['capacity'],
            isset($data['location_id']) ? (int) $data['location_id'] : null,
        );

        return response()->json([
            'data' => $available->map(static fn (array $item): array => [
                'id' => $item['room']->id,
                'name' => $item['room']->name,
                'floor' => $item['room']->floor,
                'capacity' => $item['room']->capacity,
                'location' => new LocationResource($item['room']->location),
                'hourly_rate' => $item['hourly_rate'],
                'total_price' => $item['total_price'],
                'currency' => $item['currency'],
                'duration_minutes' => $item['duration_minutes'],
            ])->values(),
        ]);
    }
}
