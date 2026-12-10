@extends('layouts.app')

@section('title', 'Admin - FX Rates')

@section('content')
<div class="card">
    <h2>Add Exchange Rate</h2>
    <form method="POST" action="{{ route('web.admin.currency-rates.store') }}" class="grid" style="align-items:end;">
        @csrf
        <div>
            <label for="from_currency">From</label>
            <select id="from_currency" name="from_currency">
                @foreach($currencies as $curr)
                    <option value="{{ $curr->value }}">{{ $curr->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="to_currency">To</label>
            <select id="to_currency" name="to_currency">
                @foreach($currencies as $curr)
                    <option value="{{ $curr->value }}" @selected($curr->value === 'USD')>{{ $curr->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rate">Rate</label>
            <input id="rate" type="text" name="rate" placeholder="0.0120000000" required>
        </div>
        <div>
            <label for="effective_from">Effective From</label>
            <input id="effective_from" type="date" name="effective_from" value="{{ date('Y-m-d') }}" required>
        </div>
        <div>
            <button type="submit">Save Rate</button>
        </div>
    </form>
</div>

<div class="card">
    <h3>Stored Exchange Rates</h3>
    <table>
        <thead>
            <tr>
                <th>From</th>
                <th>To</th>
                <th>Rate</th>
                <th>Effective From</th>
            </tr>
        </thead>
        <tbody>
        @foreach($rates as $rate)
            <tr>
                <td>{{ $rate->from_currency->value }}</td>
                <td>{{ $rate->to_currency->value }}</td>
                <td><code>{{ $rate->rate }}</code></td>
                <td>{{ $rate->effective_from->toDateString() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
