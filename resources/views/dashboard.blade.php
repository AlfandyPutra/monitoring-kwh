<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Energy Monitoring System | MMM Plastic — Plant Sidoarjo</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f4f4f6;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>

<body class="text-zinc-800 antialiased">

    <!-- Top Header -->
    <header class="bg-zinc-950 text-white border-b-2 border-yellow-400 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex flex-wrap items-center justify-between gap-4">
            <!-- Brand Logo MMM Plastic -->
            <div class="flex items-center gap-3.5">
                <div class="bg-white px-2.5 py-1.5 rounded-lg flex items-center gap-2 shrink-0">
                    <svg width="32" height="28" viewBox="0 0 120 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <polygon points="10,75 32,88 32,58 10,45" fill="#18181B" />
                        <polygon points="10,45 32,58 55,44 33,31" fill="#71717A" />
                        <polygon points="35,60 57,73 57,43 35,30" fill="#FACC15" />
                        <polygon points="35,30 57,43 80,29 58,16" fill="#71717A" />
                        <polygon points="60,45 82,58 82,28 60,15" fill="#18181B" />
                        <polygon points="60,15 82,28 105,14 83,1" fill="#71717A" />
                        <polygon points="85,30 107,43 107,13 85,0" fill="#FACC15" />
                        <polygon points="85,62 107,49 107,35 85,48" fill="#71717A" />
                    </svg>
                    <div class="leading-none pr-0.5">
                        <span class="block text-zinc-900 font-extrabold text-sm tracking-tight">MMM</span>
                        <span class="block text-zinc-500 font-bold text-[8px] tracking-[0.24em] mt-0.5">PLASTIC</span>
                    </div>
                </div>

                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-yellow-400 text-sm font-bold">⚡</span>
                        <h1 class="text-base sm:text-lg font-bold tracking-tight text-white">Energy Monitoring System</h1>
                    </div>
                    <p class="text-xs text-zinc-400">PT Mitra Mulia Makmur — Plant Sidoarjo (Larkin LR-3HD 3Y · Modbus RS485 via USR-DR302)</p>
                </div>
            </div>

            <!-- Right Status & Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-zinc-300 bg-zinc-900 border border-zinc-800 px-3 py-1.5 rounded-lg tabular-nums">
                    Update: <span id="lastUpdateLabel">{{ $lastUpdateLabel }}</span>
                </span>

                <!-- Live Auto-Polling Control (AJAX tanpa reload) -->
                <div class="inline-flex items-center bg-zinc-900 border border-zinc-800 rounded-lg overflow-hidden">
                    <button type="button" id="btnLiveToggle" onclick="toggleLivePolling()"
                        class="px-3 py-1.5 text-xs font-semibold text-zinc-300 hover:text-white flex items-center gap-1.5 transition cursor-pointer tabular-nums">
                        <span id="liveDot" class="w-2 h-2 rounded-full bg-zinc-500 inline-block"></span>
                        <span id="liveLabel">Live: OFF</span>
                    </button>
                    <select id="liveIntervalSelect" onchange="changeLiveInterval(this.value)" title="Interval Live Display (tanpa reload)"
                        class="bg-zinc-950 text-zinc-300 border-l border-zinc-800 text-[11px] font-medium px-2 py-1.5 focus:outline-none cursor-pointer">
                        <option value="1">1 dtk</option>
                        <option value="2" selected>2 dtk</option>
                        <option value="5">5 dtk</option>
                        <option value="10">10 dtk</option>
                    </select>
                </div>

                <form action="{{ route('modbus.fetch') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-yellow-400 hover:bg-yellow-300 text-zinc-950 text-xs font-bold px-3.5 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                        <span>↻</span>
                        <span>Tarik Modbus</span>
                    </button>
                </form>

                <form action="{{ route('simulate.fetch') }}" method="POST">
                    @csrf
                    <button type="submit" title="Generate data dummy untuk pengujian tampilan offline" class="bg-zinc-900 hover:bg-zinc-800 text-zinc-300 border border-zinc-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition cursor-pointer">
                        Simulasi
                    </button>
                </form>

                <button type="button" onclick="openMeterModal()" class="bg-zinc-900 hover:bg-zinc-800 text-yellow-400 border border-yellow-400/50 text-xs font-semibold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span>⚙</span>
                    <span>Kelola Alat</span>
                </button>

                <button type="button" onclick="exportTableToCSV('rekap_kwh_mmm_nganjuk_{{ $month }}.csv')" class="bg-white hover:bg-zinc-100 text-zinc-900 text-xs font-semibold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span>⤓</span>
                    <span>Export</span>
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 space-y-5">

        @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
            <span>✓ {{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold px-2">&times;</button>
        </div>
        @endif

        @if(session('warning'))
        <div class="bg-amber-50 border border-amber-200 text-amber-950 px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
            <span>⚠ {{ session('warning') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-950 font-bold px-2">&times;</button>
        </div>
        @endif

        @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-2.5 rounded-lg text-xs sm:text-sm font-medium flex items-center justify-between gap-3">
            <span>✕ {{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-rose-700 hover:text-rose-950 font-bold px-2">&times;</button>
        </div>
        @endif

        @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-900 px-4 py-2.5 rounded-lg text-xs sm:text-sm">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Live Test Result Banner (populated by AJAX Tes Koneksi) -->
        <div id="testResultBanner" class="hidden rounded-lg px-4 py-3 text-xs sm:text-sm border flex items-start justify-between gap-3">
            <div id="testResultContent"></div>
            <button type="button" onclick="document.getElementById('testResultBanner').classList.add('hidden')" class="font-bold px-2 cursor-pointer">&times;</button>
        </div>

        <!-- Filter Bar -->
        <section class="bg-white rounded-xl border border-zinc-200 p-4 shadow-2xs">
            <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-1.5">Periode Bulan (MTD)</label>
                    <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                        class="w-full border border-zinc-300 rounded-lg px-3 py-2 text-xs sm:text-sm font-medium text-zinc-800 bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                </div>

                <div class="md:col-span-4">
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-1.5">Converter Gateway</label>
                    <select name="converter" onchange="this.form.submit()"
                        class="w-full border border-zinc-300 rounded-lg px-3 py-2 text-xs sm:text-sm font-medium text-zinc-800 bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <option value="ALL" {{ $converter === 'ALL' ? 'selected' : '' }}>
                            Semua Converter ({{ $converters->count() }} Unit)
                        </option>
                        @foreach($converters as $conv)
                        <option value="{{ $conv['name'] }}" {{ $converter === $conv['name'] ? 'selected' : '' }}>
                            {{ $conv['name'] }} ({{ $conv['ip'] }}:{{ $conv['port'] }})
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-zinc-500 uppercase tracking-wider mb-1.5">Filter Panel Listrik</label>
                    <select name="panel" onchange="this.form.submit()"
                        class="w-full border border-zinc-300 rounded-lg px-3 py-2 text-xs sm:text-sm font-medium text-zinc-800 bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        <option value="ALL" {{ $panelCode === 'ALL' ? 'selected' : '' }}>Semua Panel ({{ $allMeters->count() }} Unit)</option>
                        @foreach($allMeters as $item)
                        <option value="{{ $item->panel_code }}" {{ $panelCode === $item->panel_code ? 'selected' : '' }}>
                            {{ $item->panel_code }} — {{ $item->panel_name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <a href="{{ route('dashboard') }}" class="w-full inline-flex items-center justify-center gap-1.5 border border-zinc-300 hover:bg-zinc-50 text-zinc-700 font-semibold text-xs sm:text-sm py-2 px-3 rounded-lg transition">
                        <span>✕</span>
                        <span>Reset Filter</span>
                    </a>
                </div>
            </form>
        </section>

        <!-- Alert Kualitas Daya -->
        @php
        $pfAlertValue = $incomingLatestPf ?? $avgPf;
        $normalCount = max(0, $meters->count() - $anomalyCount);
        @endphp
        @if($anomalyCount > 0 || ($incomingLatestPf !== null && $incomingLatestPf < 0.90))
            <section class="bg-amber-50/80 border border-amber-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 text-amber-950">
                <span class="text-amber-600 font-bold">⚠</span>
                <span>
                    <strong>Perhatian Kualitas Daya:</strong>
                    Faktor daya berada di <strong>{{ number_format((float) $pfAlertValue, 2, ',', '.') }}</strong>
                    (mendekati batas penalti PLN &lt; 0,85).
                </span>
            </div>
            <div class="text-zinc-600 font-medium tabular-nums">
                {{ $anomalyCount }} Anomali Aktif · {{ $normalCount }} Panel Normal
            </div>
            </section>
            @endif

            <!-- 4 KPI Cards -->
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <!-- Card 1: Konsumsi Incoming PLN -->
                <div class="bg-white rounded-xl border border-zinc-200 p-4 flex flex-col justify-between shadow-2xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <span>Konsumsi Incoming PLN</span>
                        <span class="text-amber-500 text-sm">⚡</span>
                    </div>
                    <div class="my-2.5 tabular-nums">
                        <span id="kpiIncomingMtd" class="text-2xl font-extrabold text-zinc-900">{{ number_format($incomingMtdKwh, 2, ',', '.') }}</span>
                        <span class="text-xs font-medium text-zinc-500 ml-1">kWh</span>
                    </div>
                    <div class="pt-2 border-t border-zinc-100 flex items-center justify-between text-xs tabular-nums">
                        <span class="text-zinc-400">Estimasi biaya MTD</span>
                        <span id="kpiEstimatedCost" class="font-bold text-zinc-800">Rp {{ number_format($estimatedCost, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Card 2: Total Distribusi -->
                <div class="bg-white rounded-xl border border-zinc-200 p-4 flex flex-col justify-between shadow-2xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <span>Total Distribusi ({{ $distributionMeters->count() }} Panel)</span>
                        <span class="text-zinc-400 text-xs">▤</span>
                    </div>
                    <div class="my-2.5 tabular-nums">
                        <span id="kpiDistributionMtd" class="text-2xl font-extrabold text-zinc-900">{{ number_format($distributionMtdKwh, 2, ',', '.') }}</span>
                        <span class="text-xs font-medium text-zinc-500 ml-1">kWh</span>
                    </div>
                    <div class="pt-2 border-t border-zinc-100 flex items-center justify-between text-xs tabular-nums">
                        <span class="text-zinc-400">Selisih / losses</span>
                        <span id="kpiLosses" class="font-bold text-emerald-600">
                            {{ number_format($lossesKwh, 2, ',', '.') }} kWh ({{ number_format($lossesPercent, 1, ',', '.') }}%)
                        </span>
                    </div>
                </div>

                <!-- Card 3: Kualitas Daya 3-Fase -->
                <div class="bg-white rounded-xl border border-zinc-200 p-4 flex flex-col justify-between shadow-2xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <span>Kualitas Daya 3-Fase</span>
                        <span id="kpiVoltageBadge" class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full text-[10px] font-semibold">
                            {{ $avgVoltage > 0 ? '● Terbaca' : '○ Menunggu' }}
                        </span>
                    </div>
                    <div class="my-2.5 flex items-baseline gap-2.5 tabular-nums">
                        <span id="kpiAvgVoltage" class="text-2xl font-extrabold text-zinc-900">{{ number_format($avgVoltage, 1, ',', '.') }}</span>
                        <span class="text-xs font-medium text-zinc-500">V</span>
                        <span class="text-zinc-300">·</span>
                        <span class="text-sm font-bold text-zinc-800">PF <span id="kpiAvgPf">{{ number_format($avgPf, 2, ',', '.') }}</span></span>
                    </div>
                    <div class="pt-2 border-t border-zinc-100 flex items-center justify-between text-xs tabular-nums">
                        <span class="text-zinc-400">Toleransi 380V ±5%</span>
                        <span class="font-semibold text-zinc-700">361–399 V</span>
                    </div>
                </div>

                <!-- Card 4: Beban Arus & Alat -->
                <div class="bg-white rounded-xl border border-zinc-200 p-4 flex flex-col justify-between shadow-2xs">
                    <div class="flex items-center justify-between text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                        <span>Beban Arus &amp; Alat</span>
                        <span class="text-zinc-400 text-xs">((•))</span>
                    </div>
                    <div class="my-2.5 flex items-baseline gap-2 tabular-nums">
                        <span id="kpiTotalCurrent" class="text-2xl font-extrabold text-zinc-900">{{ number_format($totalCurrent, 1, ',', '.') }}</span>
                        <span class="text-xs font-medium text-zinc-500">A</span>
                        <span class="text-zinc-300">·</span>
                        <span id="kpiOnlineCount" class="text-xs font-bold text-emerald-600">{{ $meters->count() }}/{{ $allMeters->count() }} Aktif</span>
                    </div>
                    <div class="pt-2 border-t border-zinc-100 flex items-center justify-between text-xs tabular-nums">
                        <span class="text-zinc-400">Beban puncak</span>
                        <span class="font-bold text-zinc-800">
                            {{ number_format($peakCurrent, 1, ',', '.') }} A{{ $peakCurrentTime ? ' (' . $peakCurrentTime . ')' : '' }}
                        </span>
                    </div>
                </div>
            </section>

            <!-- Chart + Gateway Status -->
            <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Grafik Analisis Konsumsi Energi -->
                <div class="lg:col-span-8 bg-white rounded-xl border border-zinc-200 p-5 shadow-2xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                        <div>
                            <h2 class="text-base font-bold text-zinc-900">Analisis Konsumsi Energi (kWh)</h2>
                            <p class="text-xs text-zinc-500 mt-0.5">
                                Pemantauan tren harian Incoming PLN vs distribusi beban per panel ({{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('M Y') }})
                            </p>
                        </div>
                        <div class="inline-flex rounded-lg border border-zinc-200 p-0.5 bg-zinc-50 text-xs font-semibold">
                            <button type="button" id="btnTrenHarian" onclick="switchChartMode('daily')" class="bg-zinc-900 text-white px-3 py-1 rounded-md cursor-pointer">
                                Tren Harian
                            </button>
                            <button type="button" id="btnPorsiPanel" onclick="switchChartMode('panel')" class="text-zinc-600 hover:text-zinc-900 px-3 py-1 rounded-md cursor-pointer">
                                Porsi per Panel
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-3">
                        <div id="chartLegendBox" class="flex items-center gap-4 text-zinc-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-yellow-400 inline-block"></span>
                                Incoming PLN (kWh/hari)
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-zinc-900 inline-block"></span>
                                Total Distribusi Panel
                            </span>
                        </div>
                        <div class="text-zinc-500 tabular-nums">
                            Rata-rata: <strong class="text-zinc-800">{{ number_format($avgDailyKwh, 1, ',', '.') }} kWh/hari</strong>
                        </div>
                    </div>

                    <div class="h-60">
                        <canvas id="energyChart"></canvas>
                    </div>
                </div>

                <!-- Status Gateway Modbus (Dinamis sesuai database) -->
                <div class="lg:col-span-4 bg-zinc-950 text-white rounded-xl p-5 flex flex-col justify-between shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between border-b border-zinc-800 pb-3 mb-4">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-yellow-400">Status Gateway Modbus</h2>
                            <span class="text-[11px] font-mono text-zinc-400 bg-zinc-900 border border-zinc-800 px-2 py-0.5 rounded">
                                Larkin LR-3HD 3Y
                            </span>
                        </div>

                        <div class="space-y-3">
                            @forelse($converters as $conv)
                            <div class="bg-zinc-900/90 border border-zinc-800 rounded-lg p-3.5">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="text-white">{{ $conv['name'] }}</span>
                                    <span class="font-mono text-yellow-400">{{ $conv['ip'] }}:{{ $conv['port'] }}</span>
                                </div>
                                <p class="text-[11px] text-zinc-400 mt-1">RS485 Slave: {{ $conv['slaves'] }}</p>
                                <div class="mt-2.5 pt-2 border-t border-zinc-800/80 flex items-center justify-between text-[11px] tabular-nums">
                                    <span class="text-emerald-400 font-semibold">● {{ $conv['count'] }} Meter Terdaftar</span>
                                    <span class="text-zinc-400 font-mono">Modbus TCP→RTU</span>
                                </div>
                            </div>
                            @empty
                            <div class="bg-zinc-900/60 border border-zinc-800 rounded-lg p-4 text-xs text-zinc-400 text-center">
                                Belum ada gateway terdaftar. Klik <strong>Kelola Alat</strong> untuk menambah.
                            </div>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-zinc-800 flex items-center justify-between text-[11px] text-zinc-400">
                        <span>Switch: Linksys (RJ45 LAN)</span>
                        <span class="font-semibold text-zinc-300">Auto-Poll: 5 mnt</span>
                    </div>
                </div>
            </section>

            <!-- Tabel Rekapitulasi Pembacaan kWh Meter per Panel -->
            <section class="bg-white rounded-xl border border-zinc-200 overflow-hidden shadow-2xs">
                <div class="bg-zinc-950 text-white px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider">
                        Rekapitulasi Pembacaan kWh Meter per Panel
                    </h2>
                    <span class="text-xs text-zinc-400 tabular-nums">
                        {{ $meters->count() }} Unit Terpantau · Larkin LR-3HD 3Y (Reg 35–72)
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table id="panelSummaryTable" class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-zinc-50 border-b border-zinc-200 text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                                <th class="px-4 py-3">Panel</th>
                                <th class="px-4 py-3">Peran</th>
                                <th class="px-4 py-3">Gateway &amp; Slave</th>
                                <th class="px-4 py-3 text-right">Stand Meter Akhir</th>
                                <th class="px-4 py-3 text-right">Pemakaian MTD</th>
                                <th class="px-4 py-3 text-right">Tegangan</th>
                                <th class="px-4 py-3 text-right">Arus</th>
                                <th class="px-4 py-3 text-right">Cos φ</th>
                                <th class="px-4 py-3 text-right">Status</th>
                                <th class="px-4 py-3 text-right no-export">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 text-xs sm:text-sm tabular-nums">
                            @forelse($meters as $meter)
                            @php
                            $latestLog = $meter->energyLogs->first();
                            $mtdUsage = (float) $meter->energyLogs->sum('kwh_usage');
                            $isIncoming = $meter->panel_code === 'INCOMING';
                            $pf = $latestLog ? (float) $latestLog->power_factor : 0.0;
                            $isLowPf = $latestLog && $pf > 0 && $pf < 0.90;
                                @endphp
                                <tr class="hover:bg-zinc-50/80 transition" data-meter-row="{{ $meter->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-zinc-900">{{ $meter->panel_code }}</div>
                                    <div class="text-xs text-zinc-500">{{ $meter->panel_name }}</div>
                                    <span class="inline-block mt-0.5 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 border border-zinc-200">
                                        {{ $meter->meter_type_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if($isIncoming)
                                    <span class="inline-block bg-amber-100 text-amber-900 border border-amber-200 text-[11px] font-semibold px-2.5 py-0.5 rounded-md">
                                        Incoming PLN
                                    </span>
                                    @else
                                    <span class="inline-block bg-zinc-100 text-zinc-700 border border-zinc-200 text-[11px] font-medium px-2.5 py-0.5 rounded-md">
                                        Distribusi
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-semibold text-zinc-800">
                                        {{ $meter->converter_name ?? 'USR-DR302' }} · ID #{{ $meter->slave_id }}
                                    </div>
                                    <div class="text-[11px] font-mono text-zinc-400">{{ $meter->ip_address }}:{{ $meter->port }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-zinc-800" data-field="kwh_total">
                                    {{ $latestLog ? number_format((float) $latestLog->kwh_total, 2, ',', '.') . ' kWh' : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-zinc-900" data-field="mtd_usage">
                                    {{ number_format($mtdUsage, 2, ',', '.') }} kWh
                                </td>
                                <td class="px-4 py-3 text-right text-zinc-700" data-field="voltage_avg">
                                    {{ $latestLog ? number_format((float) $latestLog->voltage_avg, 1, ',', '.') . ' V' : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right text-zinc-700" data-field="current_avg">
                                    {{ $latestLog ? number_format((float) $latestLog->current_avg, 2, ',', '.') . ' A' : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold {{ $isLowPf ? 'text-amber-600' : 'text-zinc-800' }}" data-field="power_factor">
                                    {{ $latestLog ? number_format($pf, 2, ',', '.') : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right" data-field="status">
                                    @if(!$latestLog)
                                    <span class="inline-flex items-center gap-1 text-xs font-medium text-zinc-400">
                                        <span>○</span>
                                        <span>Belum Ada Data</span>
                                    </span>
                                    @elseif($isLowPf)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700">
                                        <span>⚠</span>
                                        <span>PF Rendah</span>
                                    </span>
                                    @else
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600">
                                        <span>●</span>
                                        <span>Normal</span>
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right no-export">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            onclick="testModbusMeter({{ $meter->id }}, '{{ $meter->panel_code }}', this)"
                                            class="bg-zinc-100 hover:bg-yellow-400 hover:text-zinc-950 text-zinc-700 text-[11px] font-semibold px-2.5 py-1 rounded-md border border-zinc-200 transition cursor-pointer">
                                            Tes
                                        </button>
                                        <button type="button"
                                            onclick='openEditMeter(@json($meter))'
                                            class="bg-white hover:bg-zinc-100 text-zinc-700 text-[11px] font-semibold px-2.5 py-1 rounded-md border border-zinc-300 transition cursor-pointer">
                                            Edit
                                        </button>
                                    </div>
                                </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="10" class="px-4 py-8 text-center text-zinc-400 text-sm">
                                        Belum ada data panel yang sesuai dengan filter yang dipilih.
                                    </td>
                                </tr>
                                @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

    </main>

    <!-- Modal Kelola / Tambah / Edit Alat Power Meter -->
    <div id="meterModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-zinc-200 shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-zinc-950 text-white px-5 py-3.5 flex items-center justify-between sticky top-0">
                <h3 id="meterModalTitle" class="text-sm font-bold uppercase tracking-wider text-yellow-400">
                    Kelola Alat Power Meter (Larkin &amp; Selec MFM384)
                </h3>
                <button type="button" onclick="closeMeterModal()" class="text-zinc-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
            </div>

            <div class="p-5 space-y-5">
                <!-- Form Tambah / Edit -->
                <form id="meterForm" method="POST" action="{{ route('meters.store') }}" class="space-y-3.5 bg-zinc-50 border border-zinc-200 rounded-xl p-4">
                    @csrf
                    <input type="hidden" name="_method" id="meterFormMethod" value="POST">

                    <div class="flex items-center justify-between">
                        <h4 id="meterFormHeading" class="text-xs font-bold uppercase tracking-wider text-zinc-700">Tambah Alat Baru</h4>
                        <button type="button" id="btnCancelEdit" onclick="resetMeterForm()" class="hidden text-xs text-zinc-500 hover:text-zinc-900 underline cursor-pointer">
                            Batal Edit
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Kode Panel / Mesin</label>
                            <input type="text" name="panel_code" id="f_panel_code" required placeholder="Contoh: INCOMING / MESIN-01"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Nama Panel / Mesin</label>
                            <input type="text" name="panel_name" id="f_panel_name" required placeholder="Contoh: Mesin HWD700 (Selec MFM384)"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Merek / Tipe Power Meter</label>
                            <select name="meter_type" id="f_meter_type" required
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                                <option value="larkin_lr3hd3y">Larkin LR-3HD 3Y (Modbus FC 03 Holding Registers)</option>
                                <option value="selec_mfm384">Selec MFM384 (Modbus FC 04 Input Registers)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Nama Gateway / Converter</label>
                            <input type="text" name="converter_name" id="f_converter_name" required placeholder="Contoh: USR-DR302 #2"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">IP Address USR-DR302</label>
                            <input type="text" name="ip_address" id="f_ip_address" required placeholder="192.168.0.202"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Port Modbus TCP</label>
                            <input type="number" name="port" id="f_port" required value="502" min="1" max="65535"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Slave ID (RS485: 1–247)</label>
                            <input type="number" name="slave_id" id="f_slave_id" required value="1" min="1" max="247"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-mono bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                    </div>

                    <div id="activeToggleWrap" class="hidden pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-zinc-700 cursor-pointer">
                            <input type="checkbox" name="is_active" id="f_is_active" value="1" checked class="rounded border-zinc-300">
                            <span>Alat aktif (ikut ditarik saat polling Modbus)</span>
                        </label>
                    </div>

                    <div class="pt-1 flex justify-end">
                        <button type="submit" id="meterFormSubmit" class="bg-zinc-950 hover:bg-zinc-800 text-yellow-400 text-xs font-bold px-4 py-2 rounded-lg transition cursor-pointer">
                            + Simpan Alat
                        </button>
                    </div>
                </form>

                <!-- Daftar Alat Terdaftar -->
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-500 mb-2">Daftar Alat Terdaftar ({{ $allMetersForSettings->count() }})</h4>
                    <div class="divide-y divide-zinc-200 border border-zinc-200 rounded-xl overflow-hidden">
                        @foreach($allMetersForSettings as $m)
                        <div class="px-3.5 py-2.5 bg-white flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold text-zinc-900">
                                    {{ $m->panel_code }}
                                    <span class="font-normal text-zinc-500">— {{ $m->panel_name }}</span>
                                    @if(!$m->is_active)
                                    <span class="ml-1 bg-zinc-200 text-zinc-600 px-1.5 py-0.5 rounded text-[10px]">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-zinc-500">
                                    {{ $m->meter_type_label }} · {{ $m->converter_name }} · {{ $m->ip_address }}:{{ $m->port }} · Slave #{{ $m->slave_id }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick='openEditMeter(@json($m))'
                                    class="px-2.5 py-1 rounded border border-zinc-300 hover:bg-zinc-100 text-zinc-700 font-semibold cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('meters.destroy', $m) }}" onsubmit="return confirm('Hapus alat {{ $m->panel_code }} beserta riwayat log-nya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
    $panelLabels = [];
    $panelMtdTotals = [];
    foreach ($meters as $m) {
    $panelLabels[] = $m->panel_code;
    $panelMtdTotals[] = round((float) $m->energyLogs->sum('kwh_usage'), 2);
    }
    @endphp

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        // ============================================================
        // Live Display AJAX (tanpa reload halaman, tanpa spam database)
        // + Auto-Simpan ke DB setiap 5 menit saat Live aktif
        // ============================================================
        let liveEnabled = localStorage.getItem('modbus_live_enabled') === '1';
        let liveIntervalSec = parseInt(localStorage.getItem('modbus_live_interval') || '2', 10);
        if (![1, 2, 5, 10].includes(liveIntervalSec)) {
            liveIntervalSec = 2;
        }
        let liveTimer = null;
        let dbLogTimer = null;
        let liveFetching = false;

        function formatIdNum(num, decimals) {
            return Number(num).toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
        }

        function renderLiveControl() {
            const btn = document.getElementById('btnLiveToggle');
            const dot = document.getElementById('liveDot');
            const label = document.getElementById('liveLabel');
            const select = document.getElementById('liveIntervalSelect');

            if (select) {
                select.value = String(liveIntervalSec);
            }

            if (liveEnabled) {
                btn.classList.remove('text-zinc-300');
                btn.classList.add('text-emerald-400');
                dot.className = 'w-2 h-2 rounded-full bg-emerald-400 animate-pulse inline-block';
                label.innerText = `Live: ON (${liveIntervalSec}s)`;
            } else {
                btn.classList.remove('text-emerald-400');
                btn.classList.add('text-zinc-300');
                dot.className = 'w-2 h-2 rounded-full bg-zinc-500 inline-block';
                label.innerText = 'Live: OFF';
            }
        }

        function applyLiveDataToDom(data) {
            if (data.updated_at) {
                const upd = document.getElementById('lastUpdateLabel');
                if (upd) upd.innerText = data.updated_at;
            }

            if (data.summary) {
                const incEl = document.getElementById('kpiIncomingMtd');
                const costEl = document.getElementById('kpiEstimatedCost');
                const distEl = document.getElementById('kpiDistributionMtd');
                const lossEl = document.getElementById('kpiLosses');
                const vEl = document.getElementById('kpiAvgVoltage');
                const pfEl = document.getElementById('kpiAvgPf');
                const cEl = document.getElementById('kpiTotalCurrent');
                const onlineEl = document.getElementById('kpiOnlineCount');
                const badgeEl = document.getElementById('kpiVoltageBadge');

                if (incEl && data.summary.incoming_mtd_kwh !== undefined) {
                    incEl.innerText = formatIdNum(data.summary.incoming_mtd_kwh, 2);
                }
                if (costEl && data.summary.estimated_cost !== undefined) {
                    costEl.innerText = 'Rp ' + formatIdNum(data.summary.estimated_cost, 0);
                }
                if (distEl && data.summary.distribution_mtd_kwh !== undefined) {
                    distEl.innerText = formatIdNum(data.summary.distribution_mtd_kwh, 2);
                }
                if (lossEl && data.summary.losses_kwh !== undefined) {
                    lossEl.innerText = `${formatIdNum(data.summary.losses_kwh, 2)} kWh (${formatIdNum(data.summary.losses_percent, 1)}%)`;
                }
                if (vEl) vEl.innerText = formatIdNum(data.summary.avg_voltage, 1);
                if (pfEl) pfEl.innerText = formatIdNum(data.summary.avg_pf, 2);
                if (cEl) cEl.innerText = formatIdNum(data.summary.total_current, 1);
                if (onlineEl) onlineEl.innerText = `${data.summary.online_count}/${data.summary.total_count} Online`;
                if (badgeEl) {
                    badgeEl.innerText = data.summary.avg_voltage > 0 ? '● Live' : '○ Offline';
                }
            }

            if (data.meters) {
                Object.entries(data.meters).forEach(([meterId, m]) => {
                    const row = document.querySelector(`tr[data-meter-row="${meterId}"]`);
                    if (!row) return;

                    const kwhCell = row.querySelector('[data-field="kwh_total"]');
                    const mtdCell = row.querySelector('[data-field="mtd_usage"]');
                    const vCell = row.querySelector('[data-field="voltage_avg"]');
                    const cCell = row.querySelector('[data-field="current_avg"]');
                    const pfCell = row.querySelector('[data-field="power_factor"]');
                    const statusCell = row.querySelector('[data-field="status"]');

                    if (m.ok) {
                        if (kwhCell) kwhCell.innerText = `${formatIdNum(m.kwh_total, 2)} kWh`;
                        if (mtdCell && m.mtd_usage !== undefined) mtdCell.innerText = `${formatIdNum(m.mtd_usage, 2)} kWh`;
                        if (vCell) vCell.innerText = `${formatIdNum(m.voltage_avg, 1)} V`;
                        if (cCell) cCell.innerText = `${formatIdNum(m.current_avg, 2)} A`;
                        if (pfCell) {
                            pfCell.innerText = formatIdNum(m.power_factor, 2);
                            pfCell.classList.toggle('text-amber-600', m.power_factor > 0 && m.power_factor < 0.90);
                            pfCell.classList.toggle('text-zinc-800', !(m.power_factor > 0 && m.power_factor < 0.90));
                        }
                        if (statusCell) {
                            if (m.power_factor > 0 && m.power_factor < 0.90) {
                                statusCell.innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700"><span>⚠</span><span>PF Rendah</span></span>`;
                            } else {
                                statusCell.innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600"><span>●</span><span>Live (${m.latency_ms}ms)</span></span>`;
                            }
                        }
                    } else if (statusCell) {
                        statusCell.innerHTML = `<span class="inline-flex items-center gap-1 text-xs font-semibold text-rose-600" title="${m.message || 'Offline'}"><span>●</span><span>Offline</span></span>`;
                    }
                });
            }
        }

        async function runLiveTick() {
            if (!liveEnabled) return;

            const modalOpen = !document.getElementById('meterModal').classList.contains('hidden');
            if (!modalOpen && !liveFetching) {
                liveFetching = true;
                try {
                    const res = await fetch("{{ route('modbus.live') }}", {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        applyLiveDataToDom(data);
                    }
                } catch (err) {
                    // Diamkan & lanjut siklus berikutnya
                } finally {
                    liveFetching = false;
                }
            }

            if (liveEnabled) {
                liveTimer = setTimeout(runLiveTick, liveIntervalSec * 1000);
            }
        }

        function startLiveLoop() {
            stopLiveLoop();
            if (!liveEnabled) return;

            renderLiveControl();
            runLiveTick();

            // Simpan ke database otomatis setiap 5 menit agar histori & grafik tetap terekam rapi
            dbLogTimer = setInterval(async () => {
                if (!liveEnabled) return;
                try {
                    await fetch("{{ route('modbus.fetch') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                    });
                } catch (err) {
                    // Coba lagi 5 menit berikutnya
                }
            }, 5 * 60 * 1000);
        }

        function stopLiveLoop() {
            if (liveTimer) {
                clearTimeout(liveTimer);
                liveTimer = null;
            }
            if (dbLogTimer) {
                clearInterval(dbLogTimer);
                dbLogTimer = null;
            }
        }

        function toggleLivePolling() {
            liveEnabled = !liveEnabled;
            localStorage.setItem('modbus_live_enabled', liveEnabled ? '1' : '0');
            if (liveEnabled) {
                startLiveLoop();
            } else {
                stopLiveLoop();
                renderLiveControl();
            }
        }

        function changeLiveInterval(val) {
            liveIntervalSec = parseInt(val, 10) || 2;
            localStorage.setItem('modbus_live_interval', String(liveIntervalSec));
            renderLiveControl();
            if (liveEnabled) {
                startLiveLoop();
            }
        }

        // Inisialisasi status Live saat halaman dibuka
        renderLiveControl();
        if (liveEnabled) {
            startLiveLoop();
        }

        // Modal Kelola Alat
        function openMeterModal() {
            resetMeterForm();
            document.getElementById('meterModal').classList.remove('hidden');
        }

        function closeMeterModal() {
            document.getElementById('meterModal').classList.add('hidden');
        }

        function resetMeterForm() {
            const form = document.getElementById('meterForm');
            form.action = "{{ route('meters.store') }}";
            document.getElementById('meterFormMethod').value = 'POST';
            document.getElementById('meterFormHeading').innerText = 'Tambah Alat Baru';
            document.getElementById('meterFormSubmit').innerText = '+ Simpan Alat';
            document.getElementById('btnCancelEdit').classList.add('hidden');
            document.getElementById('activeToggleWrap').classList.add('hidden');
            document.getElementById('f_panel_code').value = '';
            document.getElementById('f_panel_name').value = '';
            document.getElementById('f_meter_type').value = 'selec_mfm384';
            document.getElementById('f_converter_name').value = 'USR-DR302 #2';
            document.getElementById('f_ip_address').value = '192.168.0.202';
            document.getElementById('f_port').value = '502';
            document.getElementById('f_slave_id').value = '1';
            document.getElementById('f_is_active').checked = true;
        }

        function openEditMeter(meter) {
            document.getElementById('meterModal').classList.remove('hidden');
            const form = document.getElementById('meterForm');
            form.action = `/meters/${meter.id}`;
            document.getElementById('meterFormMethod').value = 'PUT';
            document.getElementById('meterFormHeading').innerText = `Edit Konfigurasi: ${meter.panel_code}`;
            document.getElementById('meterFormSubmit').innerText = 'Simpan Perubahan';
            document.getElementById('btnCancelEdit').classList.remove('hidden');
            document.getElementById('activeToggleWrap').classList.remove('hidden');

            document.getElementById('f_panel_code').value = meter.panel_code ?? '';
            document.getElementById('f_panel_name').value = meter.panel_name ?? '';
            document.getElementById('f_meter_type').value = meter.meter_type ?? 'larkin_lr3hd3y';
            document.getElementById('f_converter_name').value = meter.converter_name ?? '';
            document.getElementById('f_ip_address').value = meter.ip_address ?? '';
            document.getElementById('f_port').value = meter.port ?? 502;
            document.getElementById('f_slave_id').value = meter.slave_id ?? 1;
            document.getElementById('f_is_active').checked = Boolean(meter.is_active);
        }

        // Tes Koneksi Modbus Live (AJAX)
        async function testModbusMeter(meterId, panelCode, btn) {
            const originalText = btn.innerText;
            btn.disabled = true;
            btn.innerText = '...';

            const banner = document.getElementById('testResultBanner');
            const content = document.getElementById('testResultContent');

            try {
                const res = await fetch(`/meters/${meterId}/test`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();

                banner.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-900', 'bg-rose-50', 'border-rose-200', 'text-rose-900');

                if (data.ok) {
                    const r = data.reading;
                    banner.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
                    content.innerHTML = `
                        <strong>✓ Koneksi OK — ${data.panel} (${data.target}) · ${r.latency_ms} ms</strong><br>
                        <span class="font-mono">
                            kWh: <strong>${r.kwh_total}</strong> |
                            V: <strong>${r.voltage_avg} V</strong> |
                            I: <strong>${r.current_avg} A</strong> |
                            P: <strong>${r.active_power_kw} kW</strong> |
                            PF: <strong>${r.power_factor}</strong> |
                            F: <strong>${r.frequency} Hz</strong>
                        </span>
                    `;
                } else {
                    banner.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-900');
                    content.innerHTML = `<strong>✕ Tes Koneksi Gagal — ${data.panel} (${data.target})</strong><br>${data.message}`;
                }
            } catch (err) {
                banner.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
                banner.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-900');
                content.innerHTML = `<strong>✕ Gagal memanggil endpoint tes (${panelCode}):</strong> ${err.message}`;
            } finally {
                btn.disabled = false;
                btn.innerText = originalText;
            }
        }

        // Chart.js
        const dailyLabels = @json($chartLabels);
        const incomingDailyData = @json($incomingDailySeries);
        const distributionDailyData = @json($distributionDailySeries);

        const panelLabels = @json($panelLabels);
        const panelTotalsData = @json($panelMtdTotals);

        const ctx = document.getElementById('energyChart').getContext('2d');

        let energyChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: dailyLabels,
                datasets: [{
                        label: 'Incoming PLN (kWh/hari)',
                        data: incomingDailyData,
                        backgroundColor: '#facc15',
                        hoverBackgroundColor: '#eab308',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.75
                    },
                    {
                        label: 'Total Distribusi Panel',
                        data: distributionDailyData,
                        backgroundColor: '#18181b',
                        hoverBackgroundColor: '#27272a',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.75
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#18181b',
                        titleColor: '#facc15',
                        bodyColor: '#ffffff',
                        padding: 10,
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#f1f5f9'
                        },
                        ticks: {
                            color: '#71717a',
                            font: {
                                size: 11
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: '#52525b',
                            font: {
                                size: 11
                            }
                        }
                    }
                }
            }
        });

        function switchChartMode(mode) {
            const btnDaily = document.getElementById('btnTrenHarian');
            const btnPanel = document.getElementById('btnPorsiPanel');
            const legendBox = document.getElementById('chartLegendBox');

            if (mode === 'panel') {
                btnPanel.className = 'bg-zinc-900 text-white px-3 py-1 rounded-md cursor-pointer';
                btnDaily.className = 'text-zinc-600 hover:text-zinc-900 px-3 py-1 rounded-md cursor-pointer';
                legendBox.innerHTML = `<span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-yellow-400 inline-block"></span>Pemakaian MTD per Panel (kWh)</span>`;

                energyChart.data.labels = panelLabels;
                energyChart.data.datasets = [{
                    label: 'Pemakaian MTD (kWh)',
                    data: panelTotalsData,
                    backgroundColor: '#facc15',
                    borderColor: '#18181b',
                    borderWidth: 1,
                    borderRadius: 5,
                    barPercentage: 0.55
                }];
            } else {
                btnDaily.className = 'bg-zinc-900 text-white px-3 py-1 rounded-md cursor-pointer';
                btnPanel.className = 'text-zinc-600 hover:text-zinc-900 px-3 py-1 rounded-md cursor-pointer';
                legendBox.innerHTML = `
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-yellow-400 inline-block"></span>Incoming PLN (kWh/hari)</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-zinc-900 inline-block"></span>Total Distribusi Panel</span>
                `;

                energyChart.data.labels = dailyLabels;
                energyChart.data.datasets = [{
                        label: 'Incoming PLN (kWh/hari)',
                        data: incomingDailyData,
                        backgroundColor: '#facc15',
                        hoverBackgroundColor: '#eab308',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.75
                    },
                    {
                        label: 'Total Distribusi Panel',
                        data: distributionDailyData,
                        backgroundColor: '#18181b',
                        hoverBackgroundColor: '#27272a',
                        borderRadius: 4,
                        barPercentage: 0.72,
                        categoryPercentage: 0.75
                    }
                ];
            }

            energyChart.update();
        }

        function exportTableToCSV(filename) {
            const rows = document.querySelectorAll('#panelSummaryTable tr');
            const csv = [];

            for (let i = 0; i < rows.length; i++) {
                const cols = rows[i].querySelectorAll('td:not(.no-export), th:not(.no-export)');
                if (cols.length === 0) continue;
                const row = [];
                for (let j = 0; j < cols.length; j++) {
                    const cleanText = cols[j].innerText
                        .replace(/(\r\n|\n|\r)/gm, ' ')
                        .replace(/\s+/g, ' ')
                        .trim()
                        .replace(/"/g, '""');
                    row.push('"' + cleanText + '"');
                }
                csv.push(row.join(';'));
            }

            const blob = new Blob(['\uFEFF' + csv.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>

</html>