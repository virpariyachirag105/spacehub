@extends('layouts.app')

@section('title', 'Admin - Revenue Report')

@section('content')
<div class="card">
    <h2>Revenue Report</h2>
    <form method="GET" action="{{ route('web.admin.reports.revenue') }}" class="grid" style="align-items:end;">
        <div>
            <label for="from">From (Local Date)</label>
            <input id="from" type="date" name="from" value="{{ $from }}" required>
        </div>
        <div>
            <label for="to">To (Local Date)</label>
            <input id="to" type="date" name="to" value="{{ $to }}" required>
        </div>
        <div>
            <label for="currency">Reporting Currency</label>
            <select id="currency" name="currency">
                @foreach($currencies as $curr)
                    <option value="{{ $curr->value }}" @selected($currency === $curr->value)>{{ $curr->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="location_id">Location</label>
            <select id="location_id" name="location_id">
                <option value="">All Locations</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected($locationId === $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <button type="submit">Generate</button>
        </div>
    </form>
</div>

@if($reportError)
    <div class="alert alert-error">{{ $reportError }}</div>
@endif

@if($report)
<div class="card">
    <h3>Total Revenue: {{ $report['formatted_total'] }} ({{ $report['total_bookings'] }} confirmed bookings)</h3>
    <table>
        <thead>
            <tr>
                <th>Location</th>
                <th>Bookings</th>
                <th>Local Revenue</th>
                <th>Converted ({{ $report['currency'] }})</th>
            </tr>
        </thead>
        <tbody>
        @foreach($report['locations'] as $row)
            <tr>
                <td><strong>{{ $row['location_name'] }}</strong></td>
                <td>{{ $row['booking_count'] }}</td>
                <td>{{ \App\Support\Money::format($row['local_total'], \App\Enums\Currency::from($row['local_currency'])) }}</td>
                <td><strong>{{ \App\Support\Money::format($row['converted_total'], \App\Enums\Currency::from($report['currency'])) }}</strong></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
