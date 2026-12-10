<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SpaceHub') - SpaceHub</title>
    <style>
        :root { --bg: #f8fafc; --card: #ffffff; --border: #e2e8f0; --text: #0f172a; --muted: #64748b; --primary: #2563eb; --danger: #dc2626; --success: #16a34a; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: var(--text); line-height: 1.5; }
        header { background: #0f172a; color: #fff; padding: 0.75rem 1.5rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        header a { color: #cbd5e1; text-decoration: none; margin-right: 1rem; font-size: 0.92rem; }
        header a:hover { color: #fff; }
        .brand { font-weight: 700; color: #fff; font-size: 1.1rem; margin-right: 1.5rem; }
        .container { max-width: 1100px; margin: 1.5rem auto; padding: 0 1rem; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 1.25rem; margin-bottom: 1.25rem; }
        h1, h2, h3 { margin-top: 0; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--muted); }
        input, select { width: 100%; padding: 0.5rem 0.6rem; border: 1px solid var(--border); border-radius: 6px; font-size: 0.92rem; }
        button, .btn { display: inline-block; padding: 0.5rem 0.9rem; border-radius: 6px; border: none; background: var(--primary); color: #fff; font-size: 0.9rem; cursor: pointer; text-decoration: none; }
        .btn-danger { background: var(--danger); }
        .btn-secondary { background: #475569; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { text-align: left; padding: 0.6rem 0.5rem; border-bottom: 1px solid var(--border); vertical-align: top; }
        th { color: var(--muted); font-weight: 600; font-size: 0.8rem; text-transform: uppercase; }
        .badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; background: #e2e8f0; color: #334155; }
        .badge-confirmed { background: #dcfce7; color: #166534; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .alert { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.92rem; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .muted { color: var(--muted); font-size: 0.85rem; }
    </style>
</head>
<body>
@auth
<header>
    <div style="display:flex;align-items:center;flex-wrap:wrap;">
        <span class="brand">SpaceHub</span>
        <a href="{{ route('web.bookings.index') }}">Day View</a>
        <a href="{{ route('web.rooms.available') }}">Find Available</a>
        @if(auth()->user()->isAdmin())
            <a href="{{ route('web.admin.rooms.index') }}">Rooms &amp; Rates</a>
            <a href="{{ route('web.admin.reports.revenue') }}">Revenue Report</a>
            <a href="{{ route('web.admin.currency-rates.index') }}">FX Rates</a>
        @endif
    </div>
    <div style="display:flex;align-items:center;gap:0.75rem;">
        <span style="font-size:0.85rem;color:#cbd5e1;">
            {{ auth()->user()->name }} ({{ strtoupper(auth()->user()->role->value) }}{{ auth()->user()->location ? ' · '.auth()->user()->location->name : '' }})
        </span>
        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" class="btn-secondary">Logout</button>
        </form>
    </div>
</header>
@endauth

<div class="container">
    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-error">
            <ul style="margin:0;padding-left:1.25rem;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</div>
</body>
</html>
