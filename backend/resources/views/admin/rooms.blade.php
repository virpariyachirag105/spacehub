@extends('layouts.app')

@section('title', 'Admin - Rooms & Rates')

@section('content')
<div class="card">
    <h2>Create New Room</h2>
    <form method="POST" action="{{ route('web.admin.rooms.store') }}" class="grid" style="align-items:end;">
        @csrf
        <div>
            <label for="location_id">Location</label>
            <select id="location_id" name="location_id" required>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->currency->value }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="name">Room Name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required>
        </div>
        <div>
            <label for="floor">Floor</label>
            <input id="floor" type="text" name="floor" value="{{ old('floor') }}" required>
        </div>
        <div>
            <label for="capacity">Capacity</label>
            <input id="capacity" type="number" name="capacity" min="1" value="{{ old('capacity', 8) }}" required>
        </div>
        <div>
            <label for="hourly_rate">Hourly Rate (Minor Units)</label>
            <input id="hourly_rate" type="number" name="hourly_rate" min="1" value="{{ old('hourly_rate', 100000) }}" required>
        </div>
        <div>
            <label for="effective_from">Effective From</label>
            <input id="effective_from" type="date" name="effective_from" value="{{ old('effective_from', date('Y-m-d')) }}" required>
        </div>
        <div>
            <button type="submit">Add Room</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>All Rooms &amp; Effective-Dated Rates</h3>
    <table>
        <thead>
            <tr>
                <th>Room</th>
                <th>Location</th>
                <th>Specs</th>
                <th>Rate History</th>
                <th>Add New Rate</th>
            </tr>
        </thead>
        <tbody>
        @foreach($rooms as $room)
            <tr>
                <td><strong>{{ $room->name }}</strong></td>
                <td>{{ $room->location->name }} ({{ $room->location->currency->value }})</td>
                <td>Floor {{ $room->floor }} · Cap {{ $room->capacity }}</td>
                <td>
                    @foreach($room->rates as $rate)
                        <div>
                            {{ \App\Support\Money::format($rate->hourly_rate, $room->location->currency) }}/hr
                            <span class="muted">({{ $rate->effective_from->toDateString() }} → {{ $rate->effective_to?->toDateString() ?? 'Present' }})</span>
                        </div>
                    @endforeach
                </td>
                <td>
                    <form method="POST" action="{{ route('web.admin.rooms.rates.store', $room) }}" style="display:flex;gap:0.4rem;align-items:center;">
                        @csrf
                        <input type="number" name="hourly_rate" min="1" placeholder="Minor units" style="width:120px;" required>
                        <input type="date" name="effective_from" value="{{ date('Y-m-d') }}" style="width:140px;" required>
                        <button type="submit">Update</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
