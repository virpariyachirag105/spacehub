<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BookingOverlapException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Room;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use App\Services\LocationService;
use App\Services\RoomService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly BookingService $bookingService,
        private readonly AvailabilityService $availabilityService,
        private readonly LocationService $locationService,
        private readonly RoomService $roomService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);

        /** @var User $user */
        $user = $request->user();
        $user->load('location');

        $defaultTimezone = $user->location !== null ? $user->location->timezone : 'Asia/Kolkata';
        $selectedDate = $request->filled('date')
            ? (string) $request->string('date')
            : CarbonImmutable::now($defaultTimezone)->toDateString();

        $locationId = $request->filled('location_id') ? $request->integer('location_id') : null;
        $roomId = $request->filled('room_id') ? $request->integer('room_id') : null;
        $status = $request->filled('status') ? (string) $request->string('status') : null;

        $filters = array_filter([
            'date' => $selectedDate,
            'location_id' => $locationId,
            'room_id' => $roomId,
            'status' => $status,
        ], static fn (mixed $value): bool => $value !== null);

        $bookings = $this->bookingService->listForUser($user, $filters, 50);
        $locations = $this->locationService->listForUser($user, 50);
        $rooms = $this->roomService->listForUser($user, $locationId, 100);

        return view('bookings.index', [
            'bookings' => $bookings,
            'locations' => $locations,
            'rooms' => $rooms,
            'selectedDate' => $selectedDate,
            'selectedLocationId' => $locationId,
            'selectedRoomId' => $roomId,
            'selectedStatus' => $status,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        /** @var array{room_id: int, title: string, booked_by_name: string, start_time: string, end_time: string} $data */
        $data = $request->validated();

        $room = Room::query()->findOrFail($data['room_id']);
        $this->authorize('createForRoom', [Booking::class, $room]);

        /** @var User $user */
        $user = $request->user();

        try {
            $this->bookingService->createBooking($user, $data);
        } catch (BookingOverlapException $e) {
            return back()
                ->withInput()
                ->withErrors(['start_time' => $e->getMessage()]);
        }

        return redirect()
            ->route('web.bookings.index', ['date' => substr($data['start_time'], 0, 10)])
            ->with('status', 'Booking created successfully.');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $this->authorize('cancel', $booking);

        /** @var User $user */
        $user = $request->user();
        $this->bookingService->cancelBooking($user, $booking);

        return back()->with('status', 'Booking cancelled.');
    }

    public function available(Request $request): View
    {
        $this->authorize('viewAny', Room::class);

        /** @var User $user */
        $user = $request->user();
        $locations = $this->locationService->listForUser($user, 50);

        $results = null;
        $searchError = null;

        if ($request->filled(['date', 'start_time', 'end_time', 'capacity'])) {
            $validated = $request->validate([
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i'],
                'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
                'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            ]);

            try {
                $results = $this->availabilityService->findAvailableRooms(
                    $user,
                    $validated['date'],
                    $validated['start_time'],
                    $validated['end_time'],
                    (int) $validated['capacity'],
                    isset($validated['location_id']) ? (int) $validated['location_id'] : null,
                );
            } catch (ValidationException $e) {
                $searchError = collect($e->errors())->flatten()->first();
            }
        }

        return view('rooms.available', [
            'locations' => $locations,
            'results' => $results,
            'searchError' => $searchError,
            'defaultDate' => CarbonImmutable::now(
                $user->location !== null ? $user->location->timezone : 'Asia/Kolkata'
            )->toDateString(),
            'allLocations' => Location::query()->orderBy('name')->get(),
        ]);
    }
}
