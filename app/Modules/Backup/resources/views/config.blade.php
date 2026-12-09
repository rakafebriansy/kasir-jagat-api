<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Backup & Sinkronisasi | Kasir Jagat</title>
    
    <!-- Google Fonts & Tailwind CSS -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        slate: {
                            750: '#1e293b',
                            850: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background-color: #020617;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.1) 0px, transparent 50%);
        }
        .glass-card {
            background: rgba(15, 23, 42, 0.65);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .btn-gradient {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            box-shadow: 0 4px 20px -2px rgba(99, 102, 241, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 24px -2px rgba(99, 102, 241, 0.6);
        }
        .btn-gradient-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 20px -2px rgba(16, 185, 129, 0.4);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-gradient-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 24px -2px rgba(16, 185, 129, 0.6);
        }
    </style>
</head>
<body class="text-slate-100 min-h-screen py-10 px-4 md:px-8">
    <div class="max-w-6xl mx-auto">
        <!-- Top Branding Header -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10 pb-6 border-b border-slate-800">
            <div class="flex items-center gap-4">
                <div class="h-12 w-12 rounded-2xl bg-indigo-600 flex items-center justify-center text-white font-black text-2xl shadow-lg shadow-indigo-500/30">
                    KJ
                </div>
                <div>
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight bg-gradient-to-r from-indigo-400 via-purple-400 to-emerald-400 bg-clip-text text-transparent">
                        KASIR JAGAT BACKUP SYSTEM
                    </h1>
                    <p class="text-sm text-slate-400 mt-1 font-medium tracking-wide">
                        Pusat Kontrol Automasi Backup & Pemulihan Database
                    </p>
                </div>
            </div>
            
            <div class="flex gap-3">
                <form action="{{ route('backup.run') }}" method="POST" id="manualBackupForm" onsubmit="showBackupLoading()">
                    @csrf
                    @if(\Illuminate\Support\Facades\Cache::has('backup_running_status'))
                        <button type="button" disabled class="bg-slate-800 border border-slate-700 px-5 py-3 rounded-xl text-sm font-semibold flex items-center gap-2 cursor-not-allowed text-slate-400">
                            <svg class="w-4 h-4 animate-spin text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 19m-4.22-4.22a5 5 0 11-7.07 0m7.07 0L12 12m0 0L8.5 15.5M12 12l3.5 3.5"></path>
                            </svg>
                            Sedang Berjalan di Latar...
                        </button>
                    @else
                        <button type="submit" class="btn-gradient-success px-5 py-3 rounded-xl text-sm font-semibold flex items-center gap-2 cursor-pointer text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 19m-4.22-4.22a5 5 0 11-7.07 0m7.07 0L12 12m0 0L8.5 15.5M12 12l3.5 3.5"></path>
                            </svg>
                            Mulai Backup Manual
                        </button>
                    @endif
                </form>
            </div>
        </header>

        <!-- Dynamic Success/Error Notifications -->
        @if (session('success'))
        <div class="mb-8 p-4 bg-emerald-950/80 border border-emerald-800/80 text-emerald-300 rounded-2xl flex items-start gap-3 shadow-lg shadow-emerald-950/20 animate-pulse">
            <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div class="text-sm font-semibold">{{ session('success') }}</div>
        </div>
        @endif

        @if (session('error') || $errors->any())
        <div class="mb-8 p-4 bg-rose-950/80 border border-rose-800/80 text-rose-300 rounded-2xl flex flex-col gap-2 shadow-lg shadow-rose-950/20">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <div class="text-sm font-semibold">
                    {{ session('error') ?: 'Terjadi kesalahan validasi data:' }}
                </div>
            </div>
            @if($errors->any())
                <ul class="list-disc pl-9 text-xs text-rose-400 space-y-1 font-medium">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        @endif

        <!-- Main Workspace Grid Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-10">
            
            <!-- LEFT PANEL: Configuration (7 Cols) -->
            <div class="lg:col-span-7 flex flex-col gap-8">
                
                <!-- Card 1: Configuration Form -->
                <div class="glass-card rounded-3xl p-6 md:p-8 shadow-2xl relative overflow-hidden">
                    <div class="absolute -right-20 -top-20 w-48 h-48 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    
                    <h2 class="text-lg font-bold text-slate-100 flex items-center gap-2 mb-6">
                        <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        Konfigurasi Metode & Waktu Backup
                    </h2>
                    
                    <form action="{{ route('backup.settings.save') }}" method="POST" class="space-y-6">
                        @csrf
                        
                        <!-- Target Backup -->
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">Tujuan Penyimpanan Backup</label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                
                                <!-- Local Option -->
                                <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 select-none bg-slate-900/50 hover:bg-slate-800/30 {{ $setting->backup_target === 'local' ? 'border-indigo-600 bg-indigo-950/20' : 'border-slate-800' }}" id="label-target-local">
                                    <input type="radio" name="backup_target" value="local" class="sr-only" {{ $setting->backup_target === 'local' ? 'checked' : '' }} onchange="updateTargetStyle('local')">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-bold text-slate-200">Local Only</span>
                                        <div class="h-4 w-4 rounded-full border flex items-center justify-center {{ $setting->backup_target === 'local' ? 'border-indigo-500 bg-indigo-500' : 'border-slate-600' }}" id="radio-dot-local">
                                            <div class="h-1.5 w-1.5 rounded-full bg-white"></div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 leading-normal">Simpan database .sql di direktori server lokal.</span>
                                </label>
                                
                                <!-- Drive Option -->
                                <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 select-none bg-slate-900/50 hover:bg-slate-800/30 {{ $setting->backup_target === 'drive' ? 'border-indigo-600 bg-indigo-950/20' : 'border-slate-800' }}" id="label-target-drive">
                                    <input type="radio" name="backup_target" value="drive" class="sr-only" {{ $setting->backup_target === 'drive' ? 'checked' : '' }} onchange="updateTargetStyle('drive')">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-bold text-slate-200">Telegram Bot</span>
                                        <div class="h-4 w-4 rounded-full border flex items-center justify-center {{ $setting->backup_target === 'drive' ? 'border-indigo-500 bg-indigo-500' : 'border-slate-600' }}" id="radio-dot-drive">
                                            <div class="h-1.5 w-1.5 rounded-full bg-white"></div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 leading-normal">Kirim langsung ke Telegram & bersihkan lokal.</span>
                                </label>
                                
                                <!-- Both Option -->
                                <label class="relative flex flex-col p-4 rounded-2xl border-2 cursor-pointer transition-all duration-200 select-none bg-slate-900/50 hover:bg-slate-800/30 {{ $setting->backup_target === 'both' ? 'border-indigo-600 bg-indigo-950/20' : 'border-slate-800' }}" id="label-target-both">
                                    <input type="radio" name="backup_target" value="both" class="sr-only" {{ $setting->backup_target === 'both' ? 'checked' : '' }} onchange="updateTargetStyle('both')">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-sm font-bold text-slate-200">Keduanya (Dual)</span>
                                        <div class="h-4 w-4 rounded-full border flex items-center justify-center {{ $setting->backup_target === 'both' ? 'border-indigo-500 bg-indigo-500' : 'border-slate-600' }}" id="radio-dot-both">
                                            <div class="h-1.5 w-1.5 rounded-full bg-white"></div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 leading-normal">Simpan salinan lokal & upload cadangan ke Telegram Bot.</span>
                                </label>
                                
                            </div>
                        </div>

                        <!-- Schedule Interval Selection -->
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Frekuensi Eksekusi</label>
                                <select name="backup_frequency" id="backup_frequency" onchange="updateCronString()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition duration-200">
                                    <option value="daily" {{ $setting->backup_frequency == 'daily' ? 'selected' : '' }}>Harian</option>
                                    <option value="weekly" {{ $setting->backup_frequency == 'weekly' ? 'selected' : '' }}>Mingguan</option>
                                    <option value="monthly" {{ $setting->backup_frequency == 'monthly' ? 'selected' : '' }}>Bulanan</option>
                                </select>
                            </div>
                            
                            <div id="backup_day_container" class="{{ $setting->backup_frequency == 'daily' ? 'hidden' : 'block' }}">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Hari / Tanggal</label>
                                <select name="backup_day" id="backup_day" onchange="updateCronString()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition duration-200">
                                    <!-- Options will be populated by JS based on frequency -->
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Jam Eksekusi</label>
                                <select name="backup_hour" id="backup_hour" onchange="updateCronString()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition duration-200">
                                    @for ($h = 0; $h < 24; $h++)
                                        <option value="{{ $h }}" {{ $setting->backup_hour == $h ? 'selected' : '' }}>
                                            {{ str_pad($h, 2, '0', STR_PAD_LEFT) }}:00 (Jam {{ str_pad($h, 2, '0', STR_PAD_LEFT) }})
                                        </option>
                                    @endfor
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Menit Eksekusi</label>
                                <select name="backup_minute" id="backup_minute" onchange="updateCronString()" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 focus:outline-none focus:border-indigo-500 transition duration-200">
                                    @for ($m = 0; $m < 60; $m += 5)
                                        <option value="{{ $m }}" {{ $setting->backup_minute == $m ? 'selected' : '' }}>
                                            Menit Ke-{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <!-- Webhook Secret Security Key -->
                        <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-4">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-xs font-semibold uppercase tracking-wider text-indigo-400">Webhook Secret Key (Keamanan cPanel)</label>
                                <span class="text-[10px] text-slate-500 font-bold bg-slate-800 px-2.5 py-0.5 rounded-full">Otomatis Aktif</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $setting->secret_key }}" class="w-full bg-slate-950/60 border border-slate-800 rounded-xl px-3 py-2 text-xs font-mono text-slate-400 select-all focus:outline-none">
                            </div>
                            <p class="text-[9.5px] text-slate-500 mt-1.5 leading-normal">
                                Kunci pengaman unik ini melindungi URL webhook backup Anda agar tidak bisa di-trigger oleh pihak lain.
                            </p>
                        </div>

                        <!-- Telegram Credentials Container (Visible only if Drive or Both selected) -->
                        <div id="drive-configs-container" class="space-y-4 pt-4 border-t border-slate-850 {{ $setting->backup_target === 'local' ? 'hidden' : '' }}">
                            
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 flex justify-between">
                                    Token Bot Telegram
                                    @if($setting->has_bot_token)
                                        <span class="text-[10px] text-emerald-400 font-bold bg-emerald-900/30 px-2 py-0.5 rounded">Telah Dikonfigurasi</span>
                                    @endif
                                </label>
                                <input type="text" name="telegram_bot_token" placeholder="{{ $setting->has_bot_token ? 'Telah tersimpan. Isi baru untuk mengubah...' : 'Contoh: 123456789:ABCdefGHIjklMNOpqrsTUVwxyz' }}" value="" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-650 focus:outline-none focus:border-indigo-500 transition duration-200">
                                @error('telegram_bot_token')
                                    <p class="text-xs text-rose-500 mt-1.5 font-medium">{{ $message }}</p>
                                @enderror
                                <p class="text-[10px] text-slate-500 mt-1.5 leading-normal">
                                    Isi dengan Token Bot Telegram Anda yang didapatkan dari @BotFather. Biarkan kosong jika tidak ingin mengubah konfigurasi saat ini.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2 flex justify-between">
                                    Chat ID Telegram
                                    @if($setting->has_chat_id)
                                        <span class="text-[10px] text-emerald-400 font-bold bg-emerald-900/30 px-2 py-0.5 rounded">Telah Dikonfigurasi</span>
                                    @endif
                                </label>
                                <input type="text" name="telegram_chat_id" placeholder="{{ $setting->has_chat_id ? 'Telah tersimpan. Isi baru untuk mengubah...' : 'Contoh: -1001234567890' }}" value="" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-200 placeholder-slate-650 focus:outline-none focus:border-indigo-500 transition duration-200">
                                @error('telegram_chat_id')
                                    <p class="text-xs text-rose-500 mt-1.5 font-medium">{{ $message }}</p>
                                @enderror
                                <p class="text-[10px] text-slate-500 mt-1.5 leading-normal">
                                    Masukkan Chat ID tujuan pengiriman file backup (bisa grup, channel, atau ID pengguna pribadi). Tambahkan tanda minus (-) di depan jika berupa ID Grup/Channel. Biarkan kosong jika tidak ingin mengubah konfigurasi saat ini.
                                </p>
                            </div>
                        </div>

                        <!-- Save Action Button -->
                        <button type="submit" class="btn-gradient w-full py-3.5 rounded-2xl text-sm font-bold text-white tracking-wide cursor-pointer">
                            Simpan Seluruh Pengaturan
                        </button>

                    </form>
                </div>
            </div>

            <!-- RIGHT PANEL: cPanel Cron Job Generator (5 Cols) -->
            <div class="lg:col-span-5 flex flex-col gap-8">
                
                <!-- Card 2: Interactive Cron Job Generator -->
                <div class="glass-card rounded-3xl p-6 md:p-8 shadow-2xl relative overflow-hidden">
                    <div class="absolute -right-20 -top-20 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    
                    <h2 class="text-lg font-bold text-slate-100 flex items-center gap-2 mb-4">
                        <svg class="w-5 h-5 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        cPanel Cron Job Generator
                    </h2>
                    
                    <p class="text-xs text-slate-400 mb-6 leading-relaxed">
                        Gunakan string perintah di bawah ini untuk didaftarkan ke menu **Cron Jobs** di cPanel hosting Anda agar proses backup berjalan otomatis setiap hari.
                    </p>

                    <div class="space-y-6">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-indigo-400">PILIHAN 1: PHP Artisan Command (Rekomendasi)</span>
                                <span class="text-[9px] font-semibold text-emerald-400 bg-emerald-950 px-2 py-0.5 rounded-md">CLI Internal</span>
                            </div>
                            <div class="relative bg-slate-950/90 rounded-2xl p-4 border border-slate-800">
                                <code id="cron-cli-code" class="block text-[10.5px] font-mono text-slate-300 break-all leading-normal select-all select-none">
                                    0 2 * * * php {{ base_path('artisan') }} backup:run >/dev/null 2>&1
                                </code>
                                <p class="mt-2 text-[10px] text-slate-400">Jika versi PHP default server berbeda, ganti <code>php</code> dengan path PHP situs Anda.</p>
                                <button onclick="copyText('cron-cli-code')" class="mt-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-750 text-slate-400 hover:text-white text-[10px] font-semibold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path>
                                    </svg>
                                    Salin Command
                                </button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-400">PILIHAN 2: Secure Webhook</span>
                                <span class="text-[9px] font-semibold text-slate-400 bg-slate-850 px-2 py-0.5 rounded-md">Penjadwal Eksternal</span>
                            </div>
                            <div class="relative bg-slate-950/90 rounded-2xl p-4 border border-slate-800">
                                <code id="cron-webhook-code" class="block text-[10.5px] font-mono text-slate-300 break-all leading-normal select-all select-none">
                                    0 2 * * * curl -s -H "X-Backup-Key: {{ $setting->secret_key }}" "{{ url('/api/backup/run') }}" >/dev/null 2>&1
                                </code>
                                <button onclick="copyText('cron-webhook-code')" class="mt-3 flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-750 text-slate-400 hover:text-white text-[10px] font-semibold transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path>
                                    </svg>
                                    Salin Command
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Backup Loading Modal / HUD -->
                <div id="backup-loading-hud" class="hidden glass-card rounded-3xl p-6 shadow-2xl flex flex-col items-center justify-center text-center py-10 animate-pulse border border-emerald-800">
                    <div class="animate-spin rounded-full h-12 w-12 border-4 border-indigo-500 border-t-transparent mb-4"></div>
                    <h3 class="text-sm font-bold text-slate-100">Sedang Memproses Backup Database...</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-[280px]">
                        Harap tunggu beberapa saat, sistem sedang mencadangkan data dan melakukan enkripsi serta unggah ke server luar.
                    </p>
                </div>
            </div>
        </div>

        <!-- LOWER SECTION: Backup Execution History & Logs -->
        <section class="glass-card rounded-3xl p-6 md:p-8 shadow-2xl">
            <h2 class="text-lg font-bold text-slate-100 flex items-center gap-2 mb-6 border-b border-slate-800 pb-4">
                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Log Histori Pencadangan Database (50 Data Terakhir)
            </h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-800 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-4">Tanggal Backup</th>
                            <th class="py-3 px-4">Nama File</th>
                            <th class="py-3 px-4">Target</th>
                            <th class="py-3 px-4">Ukuran File</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-850 text-xs font-medium">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-900/30 transition">
                                <td class="py-4 px-4 text-slate-400 font-mono text-[11px]">
                                    {{ $log->created_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s') }}
                                </td>
                                <td class="py-4 px-4 text-slate-200 max-w-[220px] truncate" title="{{ $log->filename }}">
                                    {{ $log->filename }}
                                </td>
                                <td class="py-4 px-4 uppercase text-[10px]">
                                    @if($log->target === 'local')
                                        <span class="text-indigo-400 bg-indigo-950/40 px-2.5 py-0.5 rounded-full border border-indigo-900/30">Local</span>
                                    @elseif($log->target === 'drive')
                                        <span class="text-emerald-400 bg-emerald-950/40 px-2.5 py-0.5 rounded-full border border-emerald-900/30">Drive</span>
                                    @else
                                        <span class="text-amber-400 bg-amber-950/40 px-2.5 py-0.5 rounded-full border border-amber-900/30">Dual</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-slate-300">
                                    {{ $log->size_bytes ? round($log->size_bytes / 1024 / 1024, 2) . ' MB' : '-' }}
                                </td>
                                <td class="py-4 px-4">
                                    @if ($log->status === 'success')
                                        <span class="text-emerald-400 bg-emerald-950/40 px-2.5 py-0.5 rounded-full flex items-center gap-1 w-max font-bold">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Sukses
                                        </span>
                                    @else
                                        <div class="flex flex-col gap-1 w-max">
                                            <span class="text-rose-400 bg-rose-950/40 px-2.5 py-0.5 rounded-full flex items-center gap-1 font-bold">
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-400"></span> Gagal
                                            </span>
                                            @if($log->error_message)
                                                <span class="text-[9.5px] text-rose-500 font-medium max-w-[200px] truncate block" title="{{ $log->error_message }}">
                                                    Error: {{ $log->error_message }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <div class="flex justify-center gap-2">
                                        @if ($log->status === 'success' && ($log->target === 'local' || $log->target === 'both'))
                                            <a href="{{ route('backup.download', $log->id) }}" class="p-2 bg-indigo-950 border border-indigo-900/50 hover:bg-indigo-900/60 text-indigo-400 hover:text-indigo-200 rounded-lg transition" title="Unduh File Lokal">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                                </svg>
                                            </a>
                                        @endif
                                        <form action="{{ route('backup.delete', $log->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan backup ini? File backup lokal (jika ada) akan dihapus secara permanen.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 bg-rose-950/40 border border-rose-900/40 hover:bg-rose-900/50 text-rose-400 hover:text-rose-200 rounded-lg transition cursor-pointer" title="Hapus Log & File">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-slate-500">
                                    Belum ada log aktifitas pencadangan database.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- Interactive JavaScript -->
    <script>
        const secretKey = "{{ $setting->secret_key }}";
        const appUrl = "{{ url('/') }}";
        const artisanPath = "{{ base_path('artisan') }}";

        function updateTargetStyle(target) {
            // Reset active classes
            ['local', 'drive', 'both'].forEach(t => {
                const label = document.getElementById('label-target-' + t);
                const dot = document.getElementById('radio-dot-' + t);
                
                label.classList.remove('border-indigo-600', 'bg-indigo-950/20');
                label.classList.add('border-slate-800');
                
                dot.classList.remove('border-indigo-500', 'bg-indigo-500');
                dot.classList.add('border-slate-600');
            });

            // Set active
            const activeLabel = document.getElementById('label-target-' + target);
            const activeDot = document.getElementById('radio-dot-' + target);
            
            activeLabel.classList.remove('border-slate-800');
            activeLabel.classList.add('border-indigo-600', 'bg-indigo-950/20');
            
            activeDot.classList.remove('border-slate-600');
            activeDot.classList.add('border-indigo-500', 'bg-indigo-500');

            // Hide/Show Google Drive options
            const driveContainer = document.getElementById('drive-configs-container');
            if (target === 'local') {
                driveContainer.classList.add('hidden');
            } else {
                driveContainer.classList.remove('hidden');
            }
        }

        const currentSettingDay = {{ $setting->backup_day ?? 1 }};

        function updateDayOptions() {
            const freq = document.getElementById('backup_frequency').value;
            const container = document.getElementById('backup_day_container');
            const daySelect = document.getElementById('backup_day');
            
            daySelect.innerHTML = '';
            
            if (freq === 'daily') {
                container.classList.add('hidden');
            } else if (freq === 'weekly') {
                container.classList.remove('hidden');
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                days.forEach((d, i) => {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.textContent = `Setiap ${d}`;
                    if (currentSettingDay == i) opt.selected = true;
                    daySelect.appendChild(opt);
                });
            } else if (freq === 'monthly') {
                container.classList.remove('hidden');
                for (let i = 1; i <= 31; i++) {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.textContent = `Tanggal ${i} Setiap Bulan`;
                    if (currentSettingDay == i) opt.selected = true;
                    daySelect.appendChild(opt);
                }
            }
            updateCronString();
        }

        function updateCronString() {
            const freq = document.getElementById('backup_frequency').value;
            const day = document.getElementById('backup_day').value || 1;
            const hour = document.getElementById('backup_hour').value;
            const minute = document.getElementById('backup_minute').value;
            
            let cronSchedule = '';
            if (freq === 'daily') {
                cronSchedule = `${minute} ${hour} * * *`;
            } else if (freq === 'weekly') {
                cronSchedule = `${minute} ${hour} * * ${day}`;
            } else if (freq === 'monthly') {
                cronSchedule = `${minute} ${hour} ${day} * *`;
            }

            // Update option 1 (Webhook Curl)
            const webhookCode = document.getElementById('cron-webhook-code');
            const webhookUrl = `${appUrl}/api/backup/run`;
            webhookCode.textContent = `${cronSchedule} curl -s -H "X-Backup-Key: ${secretKey}" "${webhookUrl}" >/dev/null 2>&1`;

            // Update option 2 (Artisan CLI)
            const cliCode = document.getElementById('cron-cli-code');
            cliCode.textContent = `${cronSchedule} php ${artisanPath} backup:run >/dev/null 2>&1`;
        }

        function copyText(elementId) {
            const codeElement = document.getElementById(elementId);
            const textToCopy = codeElement.textContent.trim();
            
            navigator.clipboard.writeText(textToCopy).then(() => {
                alert('Command cron job berhasil disalin ke clipboard!');
            }).catch(err => {
                console.error('Gagal menyalin: ', err);
            });
        }

        function showBackupLoading() {
            const hud = document.getElementById('backup-loading-hud');
            hud.classList.remove('hidden');
            hud.scrollIntoView({ behavior: 'smooth' });
        }

        // Initialize cron string on load
        window.addEventListener('DOMContentLoaded', () => {
            updateDayOptions();
            document.getElementById('backup_frequency').addEventListener('change', updateDayOptions);
        });
    </script>
</body>
</html>
