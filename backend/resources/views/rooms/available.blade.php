@extends('layouts.app')

@section('title', 'Find Available Rooms')

@section('content')
<div class="card">
    <h2>Find Available Rooms</h2>
    <form method="GET" action="{{ route('web.rooms.available') }}" class="grid" style="align-items:end;">
        <div>
            <label for="date">Date</label>
            <input id="date" type="date" name="date" value="{{ request('date', $defaultDate) }}" required>
        </div>
        <div>
            <label for="start_time">Start (HH:MM)</label>
            <input id="start_time" type="text" name="start_time" value="{{ request('start_time', '10:00') }}" required>
        </div>
        <div>
            <label for="end_time">End (HH:MM)</label>
            <input id="end_time" type="text" name="end_time" value="{{ request('end_time', '12:00') }}" required>
        </div>
        <div>
            <label for="capacity">Min Capacity</label>
            <input id="capacity" type="number" name="capacity" min="1" value="{{ request('capacity', 4) }}" required>
        </div>
        @if(auth()->user()->isAdmin())
        <div>
            <label for="location_id">Location (Optional)</label>
            <select id="location_id" name="location_id">
                <option value="">All Locations</option>
                @foreach($allLocations as $loc)
                    <option value="{{ $loc->id }}" @selected((int) request('location_id') === $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div>
            <button type="submit">Search</button>
        </div>
    </form>
</div>

@if($searchError)
    <div class="alert alert-error">{{ $searchError }}</div>
@endif

@if($results !== null)
<div class="card">
    <h3>Available Rooms ({{ $results->count() }})</h3>
    <table>
        <thead>
            <tr>
                <th>Room</th>
                <th>Location</th>
                <th>Capacity</th>
                <th>Hourly Rate</th>
                <th>Slot Price</th>
            </tr>
        </thead>
        <tbody>
        @forelse($results as $item)
            <tr>
                <td><strong>{{ $item['room']->name }}</strong> (Floor {{ $item['room']->floor }})</td>
                <td>{{ $item['room']->location->name }} ({{ $item['room']->location->timezone }})</td>
                <td>{{ $item['room']->capacity }}</td>
                <td>{{ \App\Support\Money::format($item['hourly_rate'], $item['room']->location->currency) }}</td>
                <td><strong>{{ \App\Support\Money::format($item['total_price'], $item['room']->location->currency) }}</strong> ({{ $item['duration_minutes'] }} min)</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="muted">No available rooms match your criteria.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
