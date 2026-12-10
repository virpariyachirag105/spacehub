@extends('layouts.app')

@section('title', 'Bookings Day View')

@section('content')
<div class="card">
    <h2>Day-Wise Bookings</h2>
    <form method="GET" action="{{ route('web.bookings.index') }}" class="grid" style="align-items:end;">
        <div>
            <label for="date">Local Date</label>
            <input id="date" type="date" name="date" value="{{ $selectedDate }}">
        </div>

        @if(auth()->user()->isAdmin())
        <div>
            <label for="location_id">Location</label>
            <select id="location_id" name="location_id">
                <option value="">All Locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected($selectedLocationId === $loc->id)>{{ $loc->name }} ({{ $loc->timezone }})</option>
                @endforeach
            </select>
        </div>
        @endif

        <div>
            <label for="room_id">Room</label>
            <select id="room_id" name="room_id">
                <option value="">All Rooms</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" @selected($selectedRoomId === $room->id)>{{ $room->name }} ({{ $room->location->name }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                <option value="confirmed" @selected($selectedStatus === 'confirmed')>Confirmed</option>
                <option value="cancelled" @selected($selectedStatus === 'cancelled')>Cancelled</option>
            </select>
        </div>

        <div>
            <button type="submit">Filter</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Create Booking (Local Time: 08:00–20:00, Max 4 Hours)</h3>
    <form method="POST" action="{{ route('web.bookings.store') }}" class="grid" style="align-items:end;">
        @csrf
        <div>
            <label for="new_room_id">Room</label>
            <select id="new_room_id" name="room_id" required>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}" @selected((int) old('room_id') === $room->id)>
                        {{ $room->name }} — {{ $room->location->name }} (Cap {{ $room->capacity }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="title">Meeting Title</label>
            <input id="title" type="text" name="title" value="{{ old('title') }}" required>
        </div>
        <div>
            <label for="booked_by_name">Booked By</label>
            <input id="booked_by_name" type="text" name="booked_by_name" value="{{ old('booked_by_name') }}" required>
        </div>
        <div>
            <label for="start_time">Start (YYYY-MM-DD HH:MM)</label>
            <input id="start_time" type="text" name="start_time" value="{{ old('start_time', $selectedDate.' 10:00') }}" required>
        </div>
        <div>
            <label for="end_time">End (YYYY-MM-DD HH:MM)</label>
            <input id="end_time" type="text" name="end_time" value="{{ old('end_time', $selectedDate.' 11:00') }}" required>
        </div>
        <div>
            <button type="submit">Book Room</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Bookings for {{ $selectedDate }}</h3>
    <table>
        <thead>
            <tr>
                <th>Room</th>
                <th>Title &amp; Member</th>
                <th>Local Time</th>
                <th>Price Snapshot</th>
                <th>Status &amp; Audit</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        @forelse($bookings as $booking)
            <tr>
                <td>
                    <strong>{{ $booking->room->name }}</strong><br>
                    <span class="muted">{{ $booking->location->name }} ({{ $booking->location->timezone }})</span>
                </td>
                <td>
                    {{ $booking->title }}<br>
                    <span class="muted">For: {{ $booking->booked_by_name }}</span>
                </td>
                <td>
                    {{ $booking->start_time->setTimezone($booking->location->timezone)->format('Y-m-d H:i') }}
                    –
                    {{ $booking->end_time->setTimezone($booking->location->timezone)->format('H:i') }}<br>
                    <span class="muted">{{ $booking->duration_minutes }} min</span>
                </td>
                <td>
                    {{ \App\Support\Money::format($booking->total_price, $booking->currency) }}<br>
                    <span class="muted">Rate: {{ \App\Support\Money::format($booking->hourly_rate_snapshot, $booking->currency) }}/hr</span>
                </td>
                <td>
                    <span class="badge badge-{{ $booking->status->value }}">{{ strtoupper($booking->status->value) }}</span><br>
                    <span class="muted">By: {{ $booking->creator->name }}</span>
                    @if($booking->canceller)
                        <br><span class="muted">Cancelled by: {{ $booking->canceller->name }}</span>
                    @endif
                </td>
                <td>
                    @if($booking->status === \App\Enums\BookingStatus::Confirmed)
                        <form method="POST" action="{{ route('web.bookings.cancel', $booking) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="btn-danger">Cancel</button>
                        </form>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="muted">No bookings found for the selected filters.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
