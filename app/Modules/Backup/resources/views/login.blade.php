<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Backup System</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Outfit', sans-serif; background-color: #020617; }
        .glass-card { background: rgba(15, 23, 42, 0.65); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.08); }
    </style>
</head>
<body class="text-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full glass-card rounded-3xl p-8 shadow-2xl relative overflow-hidden">
        <div class="absolute -right-20 -top-20 w-48 h-48 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        
        <div class="flex items-center justify-center mb-8">
            <div class="h-16 w-16 rounded-2xl bg-indigo-600 flex items-center justify-center text-white font-black text-3xl shadow-lg shadow-indigo-500/30">
                KJ
            </div>
        </div>
        
        <h2 class="text-2xl font-bold text-center mb-2">Akses Terbatas</h2>
        <p class="text-sm text-slate-400 text-center mb-8">Masukkan password otorisasi untuk mengakses konfigurasi backup.</p>

        @if (session('error'))
        <div class="mb-6 p-3 bg-rose-950/80 border border-rose-800/80 text-rose-300 rounded-xl text-sm text-center">
            {{ session('error') }}
        </div>
        @endif

        <form action="{{ route('backup.auth') }}" method="POST">
            @csrf
            <div class="mb-6">
                <label class="block text-xs font-semibold uppercase text-slate-400 mb-2">Password Backup</label>
                <input type="password" name="password" required autofocus class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-indigo-500 transition duration-200">
            </div>
            
            <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 py-3 rounded-xl font-bold text-white transition duration-200">
                Masuk ke Konfigurasi
            </button>
        </form>
    </div>
</body>
</html>
