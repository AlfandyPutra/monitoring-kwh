<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MMS Portal | Energy &amp; Maintenance System — PT Mitra Mulia Makmur</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f4f6; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="min-h-screen flex flex-col text-zinc-800 antialiased">

    <!-- Top Header -->
    <header class="bg-zinc-950 text-white border-b-2 border-yellow-400 shadow-sm">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="bg-white px-3 py-1.5 rounded-lg flex items-center gap-2 shrink-0">
                    <svg width="34" height="30" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    <h1 class="text-lg sm:text-xl font-extrabold tracking-tight text-white">PT Mitra Mulia Makmur — Plant Portal</h1>
                    <p class="text-xs text-zinc-400">Integrated Utility Energy Monitoring &amp; Maintenance Downtime System</p>
                </div>
            </div>

            <div class="text-xs text-zinc-300 bg-zinc-900 border border-zinc-800 px-3 py-1.5 rounded-lg tabular-nums">
                {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
            </div>
        </div>
    </header>

    <!-- Main Portal Selection -->
    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col justify-center">
        <div class="mb-8">
            <span class="inline-block bg-yellow-400/20 text-amber-900 border border-yellow-400/50 text-[11px] font-bold uppercase tracking-widest px-3 py-1 rounded-full">
                Dashboard Utama
            </span>
            <h2 class="mt-3 text-2xl sm:text-3xl font-extrabold text-zinc-900 tracking-tight">
                Pilih Modul Monitoring
            </h2>
            <p class="text-sm text-zinc-500 mt-1">
                Silakan pilih salah satu dashboard di bawah untuk memantau konsumsi energi listrik (kWh) atau performa maintenance &amp; downtime mesin.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Modul 1: Energy Monitoring System (kWh) -->
            <a href="{{ route('dashboard') }}"
               class="group bg-zinc-950 text-white rounded-2xl border-2 border-zinc-800 hover:border-yellow-400 p-6 sm:p-7 shadow-lg transition flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div class="w-12 h-12 rounded-xl bg-yellow-400 text-zinc-950 flex items-center justify-center text-2xl font-extrabold shadow-sm">
                            ⚡
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            ● Live Modbus Ready
                        </span>
                    </div>

                    <h3 class="mt-5 text-xl font-extrabold text-white group-hover:text-yellow-400 transition">
                        Energy Monitoring System (kWh)
                    </h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-zinc-400 leading-relaxed">
                        Pemantauan Total kWh, 4 Grup Panel KVA (197 &amp; 2770 kVA), daya aktif (kW), tegangan, arus, Cos φ, Harmonic I &amp; V, serta Export Excel.
                    </p>

                    <div class="mt-5 grid grid-cols-3 gap-3 tabular-nums">
                        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-400">Total kWh (MTD)</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-yellow-400">
                                {{ number_format($energyStats['month_kwh'], 1, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-400">Kapasitas</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-white">
                                {{ number_format($energyStats['total_kva'], 0, ',', '.') }} <span class="text-xs font-medium text-zinc-400">kVA</span>
                            </div>
                        </div>
                        <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-400">Alat Aktif</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-emerald-400">
                                {{ $energyStats['meters_count'] }} <span class="text-xs font-medium text-zinc-400">Unit</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-zinc-800 flex items-center justify-between text-xs">
                    <span class="text-zinc-400">Update: {{ $energyStats['last_update'] }}</span>
                    <span class="font-bold text-yellow-400 group-hover:translate-x-1 transition-transform">
                        Buka Dashboard kWh →
                    </span>
                </div>
            </a>

            <!-- Modul 2: Maintenance Downtime -->
            <a href="{{ route('maintenance.summary') }}"
               class="group bg-white text-zinc-900 rounded-2xl border-2 border-zinc-200 hover:border-zinc-950 p-6 sm:p-7 shadow-sm transition flex flex-col justify-between">
                <div>
                    <div class="flex items-start justify-between gap-4">
                        <div class="w-12 h-12 rounded-xl bg-zinc-950 text-yellow-400 flex items-center justify-center text-2xl font-extrabold shadow-sm">
                            ⚙
                        </div>
                        @if($maintStats['ready'])
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                ● {{ $maintStats['branches_count'] }} Cabang Terintegrasi
                            </span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                ⚠ Perlu Migrate &amp; Seed
                            </span>
                        @endif
                    </div>

                    <h3 class="mt-5 text-xl font-extrabold text-zinc-900 group-hover:text-blue-700 transition">
                        Maintenance Downtime &amp; SPK
                    </h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-zinc-500 leading-relaxed">
                        Monitoring downtime mesin (DT/PM), analisis biaya perbaikan, tracking SPK teknisi, serta progres proyek upgrading &amp; maintenance pabrik.
                    </p>

                    <div class="mt-5 grid grid-cols-3 gap-3 tabular-nums">
                        <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-500">Total Mesin</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-zinc-900">
                                {{ number_format($maintStats['machines_count'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-500">Tiket / SPK</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-zinc-900">
                                {{ number_format($maintStats['tickets_count'], 0, ',', '.') }}
                            </div>
                        </div>
                        <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3">
                            <div class="text-[10px] font-bold uppercase text-zinc-500">Proyek MTC</div>
                            <div class="mt-1 text-base sm:text-lg font-extrabold text-blue-700">
                                {{ number_format($maintStats['projects_count'], 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-zinc-100 flex items-center justify-between text-xs">
                    <span class="text-zinc-500">Total DT Tercatat: <strong>{{ number_format($maintStats['dt_hours'], 1, ',', '.') }} jam</strong></span>
                    <span class="font-bold text-zinc-900 group-hover:text-blue-700 group-hover:translate-x-1 transition-transform">
                        Buka Maintenance Downtime →
                    </span>
                </div>
            </a>
        </div>
    </main>

    <footer class="py-4 text-center text-xs text-zinc-400">
        PT Mitra Mulia Makmur (MMM Plastic) · Integrated Energy &amp; Maintenance Portal
    </footer>
</body>
</html>
