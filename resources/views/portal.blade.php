<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMS Portal | Pilih Modul — PT Mitra Mulia Makmur</title>
    <script src="{{ asset('vendor/tailwindcss.js') }}"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f4f6; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="min-h-screen flex flex-col text-zinc-800 antialiased">

    <!-- Top Header -->
    <header class="bg-zinc-950 text-white border-b-2 border-yellow-400 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="bg-white px-2.5 py-1.5 rounded-lg flex items-center gap-2 shrink-0">
                    <svg width="32" height="28" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <polygon points="10,75 32,88 32,58 10,45" fill="#18181B"/>
                        <polygon points="10,45 32,58 55,44 33,31" fill="#71717A"/>
                        <polygon points="35,60 57,73 57,43 35,30" fill="#FACC15"/>
                        <polygon points="35,30 57,43 80,29 58,16" fill="#71717A"/>
                        <polygon points="60,45 82,58 82,28 60,15" fill="#18181B"/>
                        <polygon points="60,15 82,28 105,14 83,1" fill="#71717A"/>
                        <polygon points="85,30 107,43 107,13 85,0" fill="#FACC15"/>
                        <polygon points="85,62 107,49 107,35 85,48" fill="#71717A"/>
                    </svg>
                    <div class="leading-none pr-0.5">
                        <span class="block text-zinc-900 font-extrabold text-sm tracking-tight">MMM</span>
                        <span class="block text-zinc-500 font-bold text-[8px] tracking-[0.24em] mt-0.5">PLASTIC</span>
                    </div>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-white">PT Mitra Mulia Makmur — Plant Portal</h1>
                    <p class="text-xs text-zinc-400">Integrated Plant System</p>
                </div>
            </div>

            <div class="text-xs text-zinc-300 bg-zinc-900 border border-zinc-800 px-3 py-1.5 rounded-lg tabular-nums">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </div>
        </div>
    </header>

    <!-- Main Portal Menu -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
        <div class="mb-6">
            <span class="inline-block bg-yellow-400/20 text-amber-900 border border-yellow-400/50 text-[10px] font-bold uppercase tracking-widest px-2.5 py-0.5 rounded-full">
                Dashboard Utama
            </span>
            <h2 class="mt-2 text-xl sm:text-2xl font-extrabold text-zinc-900 tracking-tight">
                Pilih Modul
            </h2>
        </div>

        <!-- Compact Multi-Column Module Grid (siap menampung banyak menu dalam 1 halaman) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">

            <!-- Modul 1: Energy Monitoring System (kWh) -->
            <a href="{{ route('dashboard') }}"
               class="group bg-zinc-950 text-white rounded-2xl border-2 border-zinc-800 hover:border-yellow-400 p-5 shadow-md transition flex flex-col justify-between min-h-[168px]">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-10 h-10 rounded-xl bg-yellow-400 text-zinc-950 flex items-center justify-center text-lg font-extrabold shrink-0">
                        ⚡
                    </div>
                    <span class="text-zinc-500 group-hover:text-yellow-400 group-hover:translate-x-0.5 transition text-sm font-bold">
                        →
                    </span>
                </div>

                <div class="mt-4">
                    <h3 class="text-sm sm:text-base font-extrabold text-white group-hover:text-yellow-400 transition leading-snug">
                        Energy Monitoring (kWh)
                    </h3>
                    <p class="mt-1 text-[11px] text-zinc-400 leading-snug">
                        Monitoring kWh, Panel KVA &amp; Modbus
                    </p>
                    <div class="mt-3 pt-2.5 border-t border-zinc-800/80 flex items-baseline justify-between gap-2 tabular-nums">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Total kWh (MTD)</span>
                        <span class="text-xs sm:text-sm font-extrabold text-yellow-400 whitespace-nowrap">
                            {{ number_format($energyStats['month_kwh'], 1, ',', '.') }} kWh
                        </span>
                    </div>
                </div>
            </a>

            <!-- Modul 2: Maintenance Downtime -->
            <a href="{{ route('maintenance.summary') }}"
               class="group bg-white text-zinc-900 rounded-2xl border-2 border-zinc-200 hover:border-zinc-950 p-5 shadow-sm transition flex flex-col justify-between min-h-[168px]">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-10 h-10 rounded-xl bg-zinc-950 text-yellow-400 flex items-center justify-center text-lg font-extrabold shrink-0">
                        ⚙
                    </div>
                    <span class="text-zinc-400 group-hover:text-zinc-950 group-hover:translate-x-0.5 transition text-sm font-bold">
                        →
                    </span>
                </div>

                <div class="mt-4">
                    <h3 class="text-sm sm:text-base font-extrabold text-zinc-900 group-hover:text-blue-700 transition leading-snug">
                        Maintenance Downtime Machine
                    </h3>
                    <p class="mt-1 text-[11px] text-zinc-500 leading-snug">
                        Monitoring Downtime Mesin, SPK &amp; Proyek
                    </p>
                    <div class="mt-3 pt-2.5 border-t border-zinc-100 flex items-baseline justify-between gap-2 tabular-nums">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Total Downtime (MtD)</span>
                        <span class="text-xs sm:text-sm font-extrabold text-rose-600 whitespace-nowrap">
                            {{ number_format($maintStats['dt_hours'], 1, ',', '.') }} jam
                        </span>
                    </div>
                </div>
            </a>

        </div>
    </main>

    <footer class="py-4 text-center text-xs text-zinc-400">
        PT Mitra Mulia Makmur (MMM Plastic) · Plant Portal
    </footer>
</body>
</html>
