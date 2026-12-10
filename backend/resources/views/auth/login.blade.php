@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div style="max-width:420px;margin:4rem auto;">
    <div class="card">
        <h2>SpaceHub Sign In</h2>
        <p class="muted">Internal room booking portal for Mumbai &amp; Singapore.</p>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div style="margin-bottom:0.75rem;">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>

            <div style="margin-bottom:1rem;">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>

            <button type="submit" style="width:100%;">Sign In</button>
        </form>
    </div>

    <div class="card muted">
        <strong>Seeded Demo Accounts (password: <code>password</code>)</strong>
        <ul style="margin:0.5rem 0 0;padding-left:1.25rem;">
            <li>Admin: <code>admin@spacehub.test</code></li>
            <li>Mumbai Staff: <code>mumbai.staff@spacehub.test</code></li>
            <li>Singapore Staff: <code>singapore.staff@spacehub.test</code></li>
        </ul>
    </div>
</div>
@endsection
