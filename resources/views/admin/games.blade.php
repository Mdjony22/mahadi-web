<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ \App\Models\Setting::get('site_name') ?: config('app.name', 'Platform') }} Admin - Games Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background: #0f172a; color: #f8fafc; display: flex; min-height: 100vh; }
        .sidebar { width: 250px; background: #1e293b; padding: 20px; border-right: 1px solid #334155; }
        .sidebar h2 { color: #f59e0b; margin-bottom: 25px; font-size: 20px; text-align: center; }
        .sidebar a { display: block; padding: 12px 14px; color: #cbd5e1; text-decoration: none; border-radius: 8px; margin-bottom: 8px; font-size: 14px; font-weight: 600; }
        .sidebar a.active, .sidebar a:hover { background: #f59e0b; color: #000; }
        .main-content { flex: 1; padding: 25px; overflow-y: auto; }
        .card { background: #1e293b; padding: 20px; border-radius: 12px; border: 1px solid #334155; margin-bottom: 20px; }
        input, select { padding: 10px; border-radius: 8px; background: #0f172a; border: 1px solid #334155; color: #fff; margin-bottom: 10px; width: 100%; font-size: 13px; }
        button { background: #f59e0b; color: #000; padding: 10px 20px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; }
        .table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; margin-top: 15px; }
        .table th, .table td { padding: 10px; border-bottom: 1px solid #334155; }
        .table th { color: #94a3b8; background: #0f172a; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fa-solid fa-bolt text-amber-400"></i> {{ strtoupper(\App\Models\Setting::get('site_name') ?: config('app.name', 'Platform')) }} ADMIN</h2>
        <a href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-chart-pie me-2"></i> Overview Dashboard</a>
        <a href="{{ route('admin.users') }}"><i class="fa-solid fa-users me-2"></i> User Management</a>
        <a href="{{ route('admin.deposits') }}"><i class="fa-solid fa-credit-card me-2"></i> Deposit Center</a>
        <a href="{{ route('admin.withdrawals') }}"><i class="fa-solid fa-money-bill-wave me-2"></i> Withdrawal Center</a>
        <a href="{{ route('admin.games') }}" class="active"><i class="fa-solid fa-gamepad me-2"></i> Games & Categories</a>
        <a href="{{ route('admin.sliders') }}"><i class="fa-solid fa-images me-2"></i> Sliders & Banners</a>
        <a href="{{ route('admin.settings') }}"><i class="fa-solid fa-gear me-2"></i> System Settings</a>
        <a href="{{ route('home') }}" style="margin-top: 30px; background: #ef4444; color: #fff; text-align: center;"><i class="fa-solid fa-arrow-left me-1"></i> Back to Site</a>
    </div>

    <div class="main-content">
        <h1><i class="fa-solid fa-gamepad text-amber-400 me-2"></i> Game Content Manager</h1>
        @if(session('success'))
            <div style="background: #10b981; color: #fff; padding: 10px; border-radius: 8px; margin-bottom: 15px;">{{ session('success') }}</div>
        @endif

        <div class="card">
            <h3 style="color:#f59e0b; margin-bottom:12px;">Add New Game</h3>
            <form action="{{ route('admin.games.store') }}" method="POST">
                @csrf
                <input type="text" name="name" placeholder="Game Name" required>
                <select name="game_category_id" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name_en }} ({{ $cat->name_bn }})</option>
                    @endforeach
                </select>
                <input type="text" name="thumbnail" placeholder="Thumbnail Image URL" required>
                <input type="text" name="provider" placeholder="Game Provider (e.g. Pragmatic, JILI)" value="Internal">
                <label style="display: flex; gap: 8px; align-items: center; margin-bottom: 15px; color:#cbd5e1; font-size:13px;">
                    <input type="checkbox" name="is_hot" style="width: auto; margin:0;"> Display on Hot Games Section
                </label>
                <button type="submit">SAVE GAME</button>
            </form>
        </div>

        <div class="card">
            <h3 style="color:#f59e0b;">Active Games Library</h3>
            <table class="table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Provider</th>
                        <th>Hot Tag</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($games as $game)
                        <tr>
                            <td><img src="{{ $game->thumbnail }}" style="width: 40px; height: 35px; border-radius: 4px; object-fit:cover;"></td>
                            <td><strong>{{ $game->name }}</strong></td>
                            <td>{{ $game->category->name_en ?? 'N/A' }}</td>
                            <td>{{ $game->provider }}</td>
                            <td>{{ $game->is_hot ? '🔥 Hot' : 'Normal' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
