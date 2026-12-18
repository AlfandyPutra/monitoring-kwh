<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Energy Monitoring System | MMM Plastic — Plant Nganjuk</title>
    <script src="{{ asset('vendor/tailwindcss.js') }}"></script>
    <script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; background-color: #f4f4f6; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .dark-picker { color-scheme: dark; }
        .dark-picker::-webkit-calendar-picker-indicator {
            opacity: 0;
            position: absolute;
            right: 0;
            top: 0;
            width: 2.5rem;
            height: 100%;
            cursor: pointer;
        }
    </style>
</head>
<body class="text-zinc-800 antialiased">

    <!-- Top Header -->
    <header class="bg-zinc-950 text-white border-b-2 border-yellow-400 sticky top-0 z-30 shadow-sm">
        <div class="max-w-[1840px] mx-auto px-3 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-4">
            <!-- Brand Logo MMM Plastic -->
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
                    <div class="flex items-center gap-2">
                        <h1 class="text-base sm:text-lg font-bold tracking-tight text-white">Energy Monitoring System</h1>
                    </div>
                    <p class="text-xs text-zinc-400">PT Mitra Mulia Makmur — Monitoring Total kWh &amp; Panel KVA (Larkin &amp; Selec MFM384)</p>
                </div>
            </div>

            <!-- Right Status & Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('portal') }}"
                    class="bg-zinc-900 hover:bg-zinc-800 text-zinc-200 border border-zinc-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition inline-flex items-center gap-1.5">
                    <span>← Portal</span>
                </a>
                <a href="{{ route('maintenance.summary') }}"
                    class="bg-zinc-900 hover:bg-zinc-800 text-amber-300 border border-amber-500/40 text-xs font-semibold px-3 py-1.5 rounded-lg transition inline-flex items-center gap-1.5">
                    <span>⚙ Maintenance</span>
                </a>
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

                <button type="button" onclick="openMeterModal()" class="bg-zinc-900 hover:bg-zinc-800 text-yellow-400 border border-yellow-400/50 text-xs font-semibold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span>⚙</span>
                    <span>Kelola Alat</span>
                </button>

                <a href="{{ route('dashboard.export', ['period' => $period, 'date' => $date, 'month' => $month, 'year' => $year]) }}"
                    class="bg-white hover:bg-zinc-100 text-zinc-900 text-xs font-semibold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 cursor-pointer">
                    <span>⤓</span>
                    <span>Export Excel</span>
                </a>
            </div>
        </div>
    </header>

    <main class="max-w-[1840px] mx-auto px-3 sm:px-5 py-5 space-y-5">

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

        <!-- Live Test Result Banner -->
        <div id="testResultBanner" class="hidden rounded-lg px-4 py-3 text-xs sm:text-sm border flex items-start justify-between gap-3">
            <div id="testResultContent"></div>
            <button type="button" onclick="document.getElementById('testResultBanner').classList.add('hidden')" class="font-bold px-2 cursor-pointer">&times;</button>
        </div>

        <!-- ============================================================ -->
        <!-- 1. HERO UTAMA: TOTAL KWH (Sesuai bagian atas sketsa Manager) -->
        <!-- ============================================================ -->
        <section class="bg-zinc-950 text-white rounded-2xl border border-zinc-800 p-5 sm:p-6 shadow-sm">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                <!-- Total kWh Utama -->
                <div class="lg:col-span-4 flex flex-col justify-center space-y-2">
                    <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-widest text-yellow-400">
                        <span>TOTAL KWH SELURUH PANEL</span>
                        <span class="text-zinc-500">·</span>
                        <span class="text-zinc-300">{{ $periodLabel }}</span>
                    </div>
                    <div class="flex flex-wrap items-baseline gap-2.5 tabular-nums">
                        <span id="heroTotalKwhMtd" class="text-4xl sm:text-5xl font-extrabold tracking-tight text-white">
                            {{ number_format($totalPlantKwhMtd, 2, ',', '.') }}
                        </span>
                        <span class="text-lg font-bold text-yellow-400">kWh</span>
                        @if($trendPercent !== null)
                            @php
                                $isUp = $trendPercent > 0;
                                $trendBadgeClass = $isUp
                                    ? 'bg-amber-500/15 text-amber-300 border-amber-400/30'
                                    : 'bg-emerald-500/15 text-emerald-300 border-emerald-400/30';
                            @endphp
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold border {{ $trendBadgeClass }}">
                                <span>{{ $isUp ? '▲' : '▼' }} {{ $isUp ? '+' : '' }}{{ number_format($trendPercent, 1, ',', '.') }}%</span>
                                <span class="font-normal opacity-80">{{ $prevLabel }}</span>
                            </span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm sm:text-[15px] text-zinc-300 tabular-nums pt-0.5">
                        <span>Hari Ini: <strong id="heroTotalKwhToday" class="text-amber-300 font-bold">{{ number_format($totalPlantKwhToday, 2, ',', '.') }} kWh</strong></span>
                        <span class="text-zinc-600">·</span>
                        <span>Estimasi Biaya: <strong id="heroEstimatedCost" class="text-white font-bold">Rp {{ number_format($estimatedCost, 0, ',', '.') }}</strong></span>
                    </div>
                </div>

                <!-- Ringkasan Beban KVA, Tegangan, PF, Online -->
                <div class="lg:col-span-5 grid grid-cols-2 sm:grid-cols-3 gap-3 tabular-nums">
                    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-3.5 h-full flex flex-col justify-between">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Beban vs Kapasitas</div>
                        <div class="my-1 text-2xl sm:text-3xl font-extrabold text-yellow-400 leading-none">
                            <span id="heroTotalKvaLoad">{{ number_format($totalKvaLoad, 1, ',', '.') }}</span>
                            <span class="text-sm font-semibold text-zinc-400">kVA</span>
                        </div>
                        <div class="text-xs sm:text-sm text-zinc-300 font-medium">
                            dari {{ number_format($totalKvaCapacity, 0, ',', '.') }} kVA
                        </div>
                    </div>

                    <div class="bg-zinc-900 border border-zinc-800 rounded-xl p-3.5 h-full flex flex-col justify-between">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Tegangan &amp; Cos φ</div>
                        <div class="my-1 text-2xl sm:text-3xl font-extrabold text-white leading-none">
                            <span id="heroAvgVoltage">{{ number_format($avgVoltage, 1, ',', '.') }}</span>
                            <span class="text-sm font-semibold text-zinc-400">V</span>
                        </div>
                        <div class="text-xs sm:text-sm text-zinc-300 font-medium">
                            PF <strong id="heroAvgPf" class="text-emerald-400 font-bold">{{ number_format($avgPf, 2, ',', '.') }}</strong>
                        </div>
                    </div>

                    <div class="col-span-2 sm:col-span-1 bg-zinc-900 border border-zinc-800 rounded-xl p-3.5 h-full flex flex-col justify-between">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-400">Arus &amp; Alat</div>
                        <div class="my-1 text-2xl sm:text-3xl font-extrabold text-white leading-none">
                            <span id="heroTotalCurrent">{{ number_format($totalCurrent, 1, ',', '.') }}</span>
                            <span class="text-sm font-semibold text-zinc-400">A</span>
                        </div>
                        <div id="heroOnlineCount" class="text-xs sm:text-sm font-semibold text-emerald-400">
                            {{ $meters->count() }}/{{ $allMeters->count() }} Unit Aktif
                        </div>
                    </div>
                </div>

                <!-- Filter Periode (Harian, Mingguan, Bulanan, Tahunan) -->
                <div class="lg:col-span-3">
                    <form id="periodFilterForm" method="GET" action="{{ route('dashboard') }}" class="bg-zinc-900 border border-zinc-800 rounded-xl p-3.5 h-full flex flex-col justify-between gap-2">
                        <input type="hidden" name="period" id="periodInput" value="{{ $period }}">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Periode Data</span>
                            @if(!$isCurrentPeriod)
                                <a href="{{ route('dashboard') }}" class="text-[10px] font-semibold text-yellow-400 hover:underline">Kembali ke Kini</a>
                            @endif
                        </div>
                        <div class="grid grid-cols-4 gap-1 bg-zinc-950 p-1 rounded-lg border border-zinc-800">
                            @foreach(['day' => 'Harian', 'week' => 'Minggu', 'month' => 'Bulan', 'year' => 'Tahun'] as $pKey => $pLabel)
                                <button type="button" onclick="switchPeriodMode('{{ $pKey }}')"
                                    class="py-1 rounded text-[11px] font-bold transition cursor-pointer {{ $period === $pKey ? 'bg-yellow-400 text-zinc-950' : 'text-zinc-400 hover:text-white' }}">
                                    {{ $pLabel }}
                                </button>
                            @endforeach
                        </div>
                        @if($period === 'day' || $period === 'week')
                            <div class="relative">
                                <input type="date" id="periodDateInput" name="date" value="{{ $date }}" onchange="this.form.submit()"
                                    class="dark-picker w-full bg-zinc-950 border border-zinc-700 rounded-lg pl-2.5 pr-8 py-1.5 text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-yellow-400 cursor-pointer">
                                <svg class="w-4 h-4 text-zinc-200 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        @elseif($period === 'year')
                            <select name="year" onchange="this.form.submit()"
                                class="w-full bg-zinc-950 border border-zinc-700 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-yellow-400 cursor-pointer">
                                @for($y = (int) date('Y') + 1; $y >= 2023; $y--)
                                    <option value="{{ $y }}" {{ $year === $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                                @endfor
                            </select>
                        @else
                            <div class="relative">
                                <input type="month" id="periodMonthInput" name="month" value="{{ $month }}" onchange="this.form.submit()"
                                    class="dark-picker w-full bg-zinc-950 border border-zinc-700 rounded-lg pl-2.5 pr-8 py-1.5 text-xs font-semibold text-white focus:outline-none focus:ring-2 focus:ring-yellow-400 cursor-pointer">
                                <svg class="w-4 h-4 text-zinc-200 pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        </section>

        <!-- Alert Kualitas Daya (Sinkron Live) -->
        @php
            $pfAlertValue = $lowestPf ?? $incomingLatestPf ?? $avgPf;
            $pfAlertPanelLabel = $lowestPfPanel ?? 'Panel';
            $normalCount = max(0, $meters->count() - $anomalyCount);
            $showPfAlert = $anomalyCount > 0 || ($incomingLatestPf !== null && $incomingLatestPf > 0 && $incomingLatestPf < 0.90);
        @endphp
        <section id="pfAlertBanner" class="{{ $showPfAlert ? '' : 'hidden' }} bg-amber-50/90 border border-amber-200 rounded-xl px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 text-amber-950">
                <span class="text-amber-600 font-bold">⚠</span>
                <span>
                    <strong>Perhatian Kualitas Daya:</strong>
                    Faktor daya <strong id="pfAlertPanel">{{ $pfAlertPanelLabel }}</strong> berada di
                    <strong id="pfAlertValue">{{ number_format((float) $pfAlertValue, 2, ',', '.') }}</strong>
                    (mendekati batas penalti PLN &lt; 0,85).
                </span>
            </div>
            <div id="pfAlertCounts" class="text-zinc-600 font-medium tabular-nums">
                {{ $anomalyCount }} Anomali Aktif · {{ $normalCount }} Panel Normal
            </div>
        </section>

        <!-- ============================================================ -->
        <!-- 2. 4 CARD PANEL KVA (Klik untuk lihat Detail & Grafik)        -->
        <!-- ============================================================ -->
        <section class="space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-zinc-800">Panel KVA (Kapasitas &amp; Beban per Grup)</h2>
                    <p class="text-xs text-zinc-500">Klik salah satu card Panel KVA untuk memunculkan grafik dan detail data (kW, kWh, Tegangan, Arus, Cos φ, Harmonic I &amp; V).</p>
                </div>
                <span class="text-xs font-medium text-zinc-500">3× Panel 197 kVA + 1× Panel Utama 2770 kVA</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                @foreach($kvaPanelsData as $idx => $kp)
                    @php
                        $isMain = $kp['capacity_kva'] >= 1000;
                        $loadPct = min(100, max(0, (float) $kp['kva_percent']));
                        $kpPf = (float) $kp['pf_avg'];
                        if ($kp['meter_count'] === 0) {
                            $healthText = '○ Kosong';
                            $healthClass = 'bg-zinc-100 text-zinc-500 border-zinc-200';
                        } elseif ($loadPct > 90 || ($kpPf > 0 && $kpPf < 0.85)) {
                            $healthText = '● Kritis';
                            $healthClass = 'bg-rose-50 text-rose-700 border-rose-200';
                        } elseif ($loadPct >= 80 || ($kpPf > 0 && $kpPf < 0.90)) {
                            $healthText = '⚠ Waspada';
                            $healthClass = 'bg-amber-50 text-amber-700 border-amber-200';
                        } else {
                            $healthText = '● Normal';
                            $healthClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        }
                    @endphp
                    <button type="button"
                        onclick="selectKvaPanel({{ $kp['id'] }}, true)"
                        id="kvaCard-{{ $kp['id'] }}"
                        data-kva-card="{{ $kp['id'] }}"
                        class="text-left bg-white hover:bg-zinc-50 rounded-2xl border-2 border-zinc-200 p-4 sm:p-5 shadow-2xs transition cursor-pointer flex flex-col justify-between group focus:outline-none">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider {{ $isMain ? 'text-amber-700' : 'text-zinc-500' }}">
                                        <span>{{ $isMain ? '★' : '▤' }}</span>
                                        <span>{{ $kp['name'] }}</span>
                                    </span>
                                    <div class="mt-1 flex items-baseline gap-1.5 tabular-nums">
                                        <span class="text-2xl font-extrabold text-zinc-900">{{ number_format($kp['capacity_kva'], 0, ',', '.') }}</span>
                                        <span class="text-xs font-bold text-zinc-500">kVA</span>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-1">
                                    <span data-kp-field="health" class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $healthClass }}">
                                        {{ $healthText }}
                                    </span>
                                    <span data-kp-field="badge" class="text-[10px] font-semibold text-zinc-400 tabular-nums">
                                        {{ $kp['meter_count'] }}/{{ $kp['target_kwh_meters'] }} kWh
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-t border-zinc-100 tabular-nums">
                                <div class="text-[11px] font-semibold text-zinc-400 uppercase">Total kWh (MTD)</div>
                                <div class="text-xl font-extrabold text-zinc-900 mt-0.5" data-kp-field="mtd_kwh">
                                    {{ number_format($kp['mtd_kwh'], 2, ',', '.') }} <span class="text-xs font-semibold text-zinc-500">kWh</span>
                                </div>
                                <div class="text-xs text-amber-700 font-semibold mt-0.5" data-kp-field="today_kwh">
                                    Hari ini: {{ number_format($kp['today_kwh'], 2, ',', '.') }} kWh
                                </div>
                            </div>

                            <!-- Progress Beban kVA + Ringkasan kW · PF -->
                            <div class="mt-3 space-y-1.5 tabular-nums">
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="text-zinc-500">Beban kVA Live</span>
                                    <span class="font-bold text-zinc-800" data-kp-field="kva_load_text">
                                        {{ number_format($kp['kva_load'], 2, ',', '.') }} kVA ({{ number_format($kp['kva_percent'], 1, ',', '.') }}%)
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-zinc-100 rounded-full overflow-hidden">
                                    <div data-kp-field="kva_bar" class="h-full bg-yellow-400 rounded-full transition-all" style="width: {{ $loadPct }}%"></div>
                                </div>
                                <div class="text-[11px] font-semibold text-zinc-600" data-kp-field="kw_pf_text">
                                    {{ number_format($kp['kw_load'], 2, ',', '.') }} kW · PF {{ number_format($kp['pf_avg'], 2, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 pt-2.5 border-t border-zinc-100 flex items-center justify-between text-[11px]">
                            <span class="text-zinc-400 truncate max-w-[65%]" title="{{ $kp['mdp_notes'] }}">{{ $kp['mdp_notes'] }}</span>
                            <span class="font-bold text-zinc-700 group-hover:text-zinc-950">Lihat Detail →</span>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- ============================================================ -->
        <!-- 3. DETAIL PANEL KVA TERPILIH (Tersembunyi sampai Card diklik) -->
        <!-- ============================================================ -->
        <section id="kvaDetailSection" class="hidden bg-white rounded-2xl border-2 border-yellow-400 shadow-sm overflow-hidden">
            <!-- Header Detail -->
            <div class="bg-zinc-950 text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-yellow-400 text-xs font-bold uppercase tracking-wider">Detail Panel KVA</span>
                        <span id="detailPanelBadge" class="bg-yellow-400 text-zinc-950 text-[11px] font-extrabold px-2 py-0.5 rounded">—</span>
                    </div>
                    <h3 id="detailPanelTitle" class="text-base font-bold text-white mt-0.5">Memuat Panel...</h3>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Sub-tab MDP / kWh Meter di dalam Panel KVA terpilih -->
                    <div id="detailMeterTabs" class="flex flex-wrap items-center gap-1.5"></div>
                    <button type="button" onclick="closeKvaDetail()"
                        class="ml-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-zinc-800 hover:bg-zinc-700 text-zinc-200 border border-zinc-700 cursor-pointer transition">
                        ✕ Tutup
                    </button>
                </div>
            </div>

            <div class="p-5 space-y-5">
                <!-- 6 Kartu Parameter Listrik Lengkap sesuai permintaan Manager -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 tabular-nums">
                    <!-- 1. kW (Daya Aktif) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Daya (kW)</div>
                        <div id="detKwVal" class="mt-1.5 text-xl font-extrabold text-zinc-900">0,00 kW</div>
                        <div id="detKwSub" class="text-xs text-zinc-500 mt-1">Beban: 0,00 kVA (0,0%)</div>
                    </div>

                    <!-- 2. kWh -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">kWh (MTD)</div>
                        <div id="detKwhMtdVal" class="mt-1.5 text-xl font-extrabold text-zinc-900">0,00 kWh</div>
                        <div id="detKwhSub" class="text-xs text-amber-700 font-semibold mt-1">Hari ini: 0,00 kWh</div>
                    </div>

                    <!-- 3. Tegangan (V) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Tegangan (V)</div>
                        <div id="detVoltVal" class="mt-1.5 text-xl font-extrabold text-zinc-900">0,0 V</div>
                        <div id="detVoltSub" class="text-xs text-zinc-500 mt-1">Toleransi 380V ±5%</div>
                    </div>

                    <!-- 4. Arus (A) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Arus (A)</div>
                        <div id="detCurrVal" class="mt-1.5 text-xl font-extrabold text-zinc-900">0,00 A</div>
                        <div id="detCurrSub" class="text-xs text-zinc-500 mt-1">Arus rata-rata 3-fase</div>
                    </div>

                    <!-- 5. Cos φ (PF) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Cos φ / PF</div>
                        <div id="detPfVal" class="mt-1.5 text-xl font-extrabold text-zinc-900">0,00</div>
                        <div id="detPfSub" class="text-xs font-semibold text-zinc-500 mt-1">Batas PLN ≥ 0,85</div>
                    </div>

                    <!-- 6. Harmonic I & V (THD %) -->
                    <div class="bg-zinc-50 border border-zinc-200 rounded-xl p-3.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Harmonic I &amp; V</div>
                        <div id="detThdVal" class="mt-1.5 text-base sm:text-lg font-extrabold text-zinc-900 leading-tight">
                            V: — · I: —
                        </div>
                        <div id="detThdSub" class="text-xs text-zinc-500 mt-1">THD-V &lt; 5% · THD-I &lt; 8%</div>
                    </div>
                </div>

                <!-- 2 Grafik Detail: Tren Harian kWh & Grafik Harmonic I & V -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Grafik Tren Konsumsi kWh Panel KVA terpilih -->
                    <div class="lg:col-span-7 bg-zinc-50/70 border border-zinc-200 rounded-xl p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div>
                                <h4 class="text-sm font-bold text-zinc-900">{{ $chartTitle }}</h4>
                                <p id="detailChartSubtitle" class="text-xs text-zinc-500">Tren pada Panel KVA terpilih</p>
                            </div>
                            <span class="text-[11px] font-semibold bg-white border border-zinc-200 px-2.5 py-1 rounded-md text-zinc-600">
                                {{ $periodShortLabel }}
                            </span>
                        </div>
                        <div class="h-60">
                            <canvas id="detailEnergyChart"></canvas>
                        </div>
                    </div>

                    <!-- Grafik Harmonic Arus (I) & Tegangan (V) -->
                    <div class="lg:col-span-5 bg-zinc-50/70 border border-zinc-200 rounded-xl p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <div>
                                    <h4 id="harmonicChartTitle" class="text-sm font-bold text-zinc-900">Grafik Harmonic I &amp; V (THD %)</h4>
                                    <p id="harmonicChartSubtitle" class="text-xs text-zinc-500">
                                        <span class="inline-flex items-center gap-1 mr-2"><span class="w-2 h-2 rounded-xs bg-blue-600 inline-block"></span>THD-V</span>
                                        <span class="inline-flex items-center gap-1 mr-2"><span class="w-2 h-2 rounded-xs bg-orange-600 inline-block"></span>THD-I</span>
                                        <span>vs Batas Acuan</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <div class="inline-flex bg-white border border-zinc-200 rounded-md p-0.5 text-[10px] font-bold">
                                        <button type="button" id="btnHarmonicBar" onclick="setHarmonicChartMode('bar')"
                                            class="px-2 py-0.5 rounded bg-zinc-900 text-yellow-400 transition cursor-pointer">
                                            Bar THD
                                        </button>
                                        <button type="button" id="btnHarmonicWave" onclick="setHarmonicChartMode('wave')"
                                            class="px-2 py-0.5 rounded text-zinc-600 hover:text-zinc-900 transition cursor-pointer">
                                            Waveform 50 Hz
                                        </button>
                                    </div>
                                    <span id="harmonicSourceBadge" class="text-[11px] font-semibold bg-white border border-zinc-200 px-2 py-0.5 rounded-md text-zinc-600">
                                        Live
                                    </span>
                                </div>
                            </div>
                            <div class="h-52 relative">
                                <div id="harmonicBarWrap" class="w-full h-full">
                                    <canvas id="harmonicChart"></canvas>
                                </div>
                                <div id="harmonicWaveWrap" class="w-full h-full hidden">
                                    <canvas id="harmonicWaveformChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <p id="harmonicNote" class="text-[11px] text-zinc-500 mt-2 leading-relaxed">
                            <strong>Batas Acuan (Ref. IEEE 519):</strong> THD-V &lt; 5% (konservatif LV; maks. 8% pada IEEE 519-2014/2022). Untuk arus, standar IEEE 519 mengacu pada <strong>TDD</strong> (5%–20% tergantung rasio I<sub>SC</sub>/I<sub>L</sub>; patokan praktis &lt; 8%).
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ============================================================ -->
        <!-- 4. TABEL REKAPITULASI SEMUA ALAT + STATUS GATEWAY             -->
        <!-- ============================================================ -->
        <section class="bg-white rounded-xl border border-zinc-200 overflow-hidden shadow-2xs">
            <div class="bg-zinc-950 text-white px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider">
                    Rekapitulasi Pembacaan kWh Meter per Panel &amp; Mesin
                </h2>
                <span class="text-xs text-zinc-400 tabular-nums">
                    {{ $meters->count() }} Unit Terpantau · Multi-Meter Modbus (Larkin &amp; Selec MFM384)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table id="panelSummaryTable" class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-zinc-50 border-b border-zinc-200 text-[11px] font-bold text-zinc-500 uppercase tracking-wider">
                            <th class="px-4 py-3">Panel / Mesin</th>
                            <th class="px-4 py-3">Grup KVA</th>
                            <th class="px-4 py-3">Gateway &amp; Slave</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Stand Meter</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Hari Ini</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Pemakaian ({{ $periodShortLabel }})</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right no-export">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 text-xs sm:text-sm tabular-nums">
                        @forelse($meters as $meter)
                            @php
                                $latestLog = $meter->energyLogs->first();
                                $stats = $meterStats[$meter->id] ?? ['today_usage' => 0, 'mtd_usage' => 0];
                                $todayUsage = (float) $stats['today_usage'];
                                $mtdUsage = (float) $stats['mtd_usage'];
                                $pf = $latestLog ? (float) $latestLog->power_factor : 0.0;
                                $isLowPf = $latestLog && $pf > 0 && $pf < 0.90;
                            @endphp
                            <tr class="hover:bg-zinc-50/80 transition" data-meter-row="{{ $meter->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-zinc-900 leading-tight">{{ $meter->panel_code }}</div>
                                    <div class="text-xs text-zinc-500 mt-0.5">{{ $meter->panel_name }}</div>
                                    <div class="mt-1">
                                        <span class="inline-block text-[10px] font-semibold px-1.5 py-0.5 rounded bg-zinc-100 text-zinc-600 border border-zinc-200 whitespace-nowrap">
                                            {{ $meter->meter_type_label }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($meter->kvaPanel)
                                        <span class="inline-block bg-amber-50 text-amber-900 border border-amber-200 text-xs font-semibold px-2.5 py-0.5 rounded-md">
                                            {{ $meter->kvaPanel->name }} ({{ $meter->kvaPanel->capacity_kva }} kVA)
                                        </span>
                                    @else
                                        <span class="text-xs text-zinc-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-zinc-800">
                                        {{ $meter->converter_name ?? 'USR-DR302' }} · ID #{{ $meter->slave_id }}
                                    </div>
                                    <div class="text-[11px] font-mono text-zinc-400">{{ $meter->ip_address }}:{{ $meter->port }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-zinc-800 whitespace-nowrap" data-field="kwh_total">
                                    {{ $latestLog ? number_format((float) $latestLog->kwh_total, 2, ',', '.') . ' kWh' : '—' }}
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-amber-700 whitespace-nowrap" data-field="today_usage">
                                    {{ number_format($todayUsage, 2, ',', '.') }} kWh
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-zinc-900 whitespace-nowrap" data-field="mtd_usage">
                                    {{ number_format($mtdUsage, 2, ',', '.') }} kWh
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap" data-field="status">
                                    @if(!$latestLog)
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-zinc-400">
                                            <span>○</span>
                                            <span>Kosong</span>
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
                                <td class="px-4 py-3 text-right no-export whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            onclick="testModbusMeter({{ $meter->id }}, '{{ $meter->panel_code }}', this)"
                                            class="bg-zinc-100 hover:bg-yellow-400 hover:text-zinc-950 text-zinc-700 text-xs font-semibold px-2.5 py-1 rounded-md border border-zinc-200 transition cursor-pointer">
                                            Tes
                                        </button>
                                        <button type="button"
                                            data-meter-json='@json($meter)'
                                            onclick="openEditMeterFromBtn(this)"
                                            class="bg-white hover:bg-zinc-100 text-zinc-700 text-xs font-semibold px-2.5 py-1 rounded-md border border-zinc-300 transition cursor-pointer">
                                            Edit
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-zinc-400 text-sm">
                                    Belum ada alat power meter terdaftar. Klik <strong>Kelola Alat</strong> untuk menambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Status Gateway Modbus (Ringkas di Bawah) -->
        <section class="bg-zinc-950 text-white rounded-xl p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-yellow-400">Status Gateway Modbus (USR-DR302)</h2>
                <span class="text-[11px] text-zinc-400">Switch: Linksys (RJ45 LAN) · Auto-Poll Background: 5 menit</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @forelse($converters as $conv)
                    <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-3">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-white">{{ $conv['name'] }}</span>
                            <span class="font-mono text-yellow-400">{{ $conv['ip'] }}:{{ $conv['port'] }}</span>
                        </div>
                        <p class="text-[11px] text-zinc-400 mt-1 truncate" title="{{ $conv['slaves'] }}">Slave: {{ $conv['slaves'] }}</p>
                    </div>
                @empty
                    <div class="text-xs text-zinc-400">Belum ada gateway terdaftar.</div>
                @endforelse
            </div>
        </section>

    </main>

    <!-- Modal Kelola / Tambah / Edit Alat Power Meter -->
    <div id="meterModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-zinc-200 shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-zinc-950 text-white px-5 py-3.5 flex items-center justify-between sticky top-0">
                <h3 id="meterModalTitle" class="text-sm font-bold uppercase tracking-wider text-yellow-400">
                    Kelola Alat Power Meter &amp; Grup Panel KVA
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
                            <input type="text" name="panel_code" id="f_panel_code" required placeholder="Contoh: INCOMING / MDP-05"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Nama Panel / Mesin</label>
                            <input type="text" name="panel_name" id="f_panel_name" required placeholder="Contoh: Panel Utama / Mesin 01"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Grup Panel KVA</label>
                            <select name="kva_panel_id" id="f_kva_panel_id"
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                                <option value="">— Tanpa Grup —</option>
                                @foreach($kvaPanels as $kpOption)
                                    <option value="{{ $kpOption->id }}">{{ $kpOption->name }} ({{ $kpOption->capacity_kva }} kVA)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-zinc-600 uppercase mb-1">Merek / Tipe Power Meter</label>
                            <select name="meter_type" id="f_meter_type" required
                                class="w-full border border-zinc-300 rounded-lg px-3 py-1.5 text-xs sm:text-sm font-semibold bg-white focus:outline-none focus:ring-2 focus:ring-yellow-400">
                                <option value="larkin_lr3hd3y">Larkin LR-3HD 3Y (Modbus FC 03)</option>
                                <option value="selec_mfm384">Selec MFM384 (Modbus FC 04)</option>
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
                                    @if($m->kvaPanel)
                                        <span class="ml-1 bg-amber-100 text-amber-900 px-1.5 py-0.5 rounded text-[10px] font-semibold">{{ $m->kvaPanel->name }}</span>
                                    @endif
                                    @if(!$m->is_active)
                                        <span class="ml-1 bg-zinc-200 text-zinc-600 px-1.5 py-0.5 rounded text-[10px]">Nonaktif</span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-zinc-500">
                                    {{ $m->meter_type_label }} · {{ $m->converter_name }} · {{ $m->ip_address }}:{{ $m->port }} · Slave #{{ $m->slave_id }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" data-meter-json='@json($m)' onclick="openEditMeterFromBtn(this)"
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

                <!-- Mode Simulasi Offline -->
                <div class="pt-3 border-t border-zinc-200 flex items-center justify-between gap-3 text-xs text-zinc-500">
                    <span>Mode pengujian offline (menambahkan data dummy ke database):</span>
                    <form action="{{ route('simulate.fetch') }}" method="POST" onsubmit="return confirm('Tambahkan data simulasi dummy ke database?')">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-zinc-300 hover:bg-zinc-100 text-zinc-700 font-semibold cursor-pointer">
                            Generate Simulasi
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Embedded JSON payload (murni JSON agar zero linter warning) -->
    @php
        $bootstrapPayload = [
            'chartLabels'     => $chartLabels,
            'kvaPanels'       => $kvaPanelsData,
            'isCurrentPeriod' => $isCurrentPeriod,
            'storeUrl'        => route('meters.store'),
            'liveUrl'         => route('modbus.live'),
            'fetchUrl'        => route('modbus.fetch'),
            'defaultPanelId'  => collect($kvaPanelsData)->firstWhere('meter_count', '>', 0)['id'] ?? ($kvaPanelsData[0]['id'] ?? null),
        ];
    @endphp
    <script id="dashboardBootstrapData" type="application/json">@json($bootstrapPayload)</script>

    <script>
        const BOOT = JSON.parse(document.getElementById('dashboardBootstrapData').textContent);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        function switchPeriodMode(mode) {
            document.getElementById('periodInput').value = mode;
            document.getElementById('periodFilterForm').submit();
        }

        // State untuk Panel KVA & Sub-Meter yang dipilih (null = tersembunyi sampai card diklik)
        let kvaPanelsState = BOOT.kvaPanels || [];
        let latestLiveMeters = {};
        let selectedKvaPanelId = null;
        let selectedChildMeterId = 'ALL'; // 'ALL' atau meter_id spesifik

        function formatIdNum(num, decimals) {
            return Number(num).toLocaleString('id-ID', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            });
        }

        // ============================================================
        // Chart.js untuk Detail Panel KVA (Konsumsi kWh & Harmonic I/V)
        // ============================================================
        const detailCtx = document.getElementById('detailEnergyChart').getContext('2d');
        const detailEnergyChart = new Chart(detailCtx, {
            type: 'bar',
            data: {
                labels: BOOT.chartLabels,
                datasets: [{
                    label: 'Pemakaian Harian (kWh)',
                    data: [],
                    backgroundColor: '#facc15',
                    hoverBackgroundColor: '#eab308',
                    borderColor: '#18181b',
                    borderWidth: 1,
                    borderRadius: 5,
                    barPercentage: 0.65,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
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
                        grid: { color: '#e4e4e7' },
                        ticks: { color: '#71717a', font: { size: 11 } }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#52525b', font: { size: 11 } }
                    }
                }
            }
        });

        // Plugin khusus untuk menggambar garis batas acuan (5% & 8%) dan nilai % di atas batang
        const harmonicEnhancementsPlugin = {
            id: 'harmonicEnhancements',
            afterDatasetsDraw(chart) {
                const { ctx, chartArea, scales } = chart;
                if (!chartArea || !scales.y) return;

                const yScale = scales.y;
                const thresholds = [
                    { value: 5, label: 'Batas V: 5%', color: '#2563eb' },
                    { value: 8, label: 'Batas I: 8%', color: '#dc2626' },
                ];

                ctx.save();
                thresholds.forEach(t => {
                    if (t.value < yScale.min || t.value > yScale.max) return;
                    const yPos = yScale.getPixelForValue(t.value);

                    ctx.beginPath();
                    ctx.setLineDash([5, 4]);
                    ctx.lineWidth = 1.25;
                    ctx.strokeStyle = t.color;
                    ctx.moveTo(chartArea.left, yPos);
                    ctx.lineTo(chartArea.right, yPos);
                    ctx.stroke();

                    ctx.setLineDash([]);
                    ctx.font = '600 10px Inter, sans-serif';
                    ctx.fillStyle = t.color;
                    ctx.textAlign = 'right';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(t.label, chartArea.right - 2, yPos - 2);
                });

                // Tampilkan angka nilai (%) tepat di atas tiap batang
                const meta = chart.getDatasetMeta(0);
                const dataArr = chart.data.datasets[0]?.data || [];
                ctx.font = '700 10px Inter, sans-serif';
                ctx.fillStyle = '#18181b';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'bottom';

                meta.data.forEach((bar, idx) => {
                    const rawVal = Number(dataArr[idx] ?? 0);
                    const text = `${rawVal.toLocaleString('id-ID', { minimumFractionDigits: rawVal < 10 ? 2 : 1, maximumFractionDigits: 2 })}%`;
                    const textY = Math.max(chartArea.top + 12, bar.y - 4);
                    ctx.fillText(text, bar.x, textY);
                });
                ctx.restore();
            }
        };

        const harmonicCtx = document.getElementById('harmonicChart').getContext('2d');
        const harmonicChart = new Chart(harmonicCtx, {
            type: 'bar',
            data: {
                labels: ['THD-V1', 'THD-V2', 'THD-V3', 'THD-I1', 'THD-I2', 'THD-I3'],
                datasets: [{
                    label: 'Harmonic (%)',
                    data: [0, 0, 0, 0, 0, 0],
                    backgroundColor: ['#2563eb', '#2563eb', '#2563eb', '#ea580c', '#ea580c', '#ea580c'],
                    borderRadius: 4,
                    barPercentage: 0.55,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 18 }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#18181b',
                        titleColor: '#facc15',
                        bodyColor: '#ffffff',
                        callbacks: {
                            label: (ctx) => `${ctx.parsed.y}%`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        suggestedMax: 10,
                        grid: { color: '#e4e4e7' },
                        ticks: {
                            color: '#71717a',
                            font: { size: 11 },
                            callback: (v) => `${v}%`
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#52525b', font: { size: 11 } }
                    }
                }
            },
            plugins: [harmonicEnhancementsPlugin]
        });

        // Waveform Distortion (50 Hz Time-Domain) yang direkonstruksi dari nilai THD-V & THD-I meter
        let harmonicChartMode = 'bar';
        let lastHarmonicValues = { thdV: 0, thdI: 0 };

        const waveformPoints = 120; // 2 siklus 50 Hz (0..40 ms)
        const waveformLabels = Array.from({ length: waveformPoints + 1 }, (_, i) => {
            const ms = (i / waveformPoints) * 40;
            return i % 15 === 0 ? `${ms.toFixed(0)} ms` : '';
        });

        function buildDistortedWave(thdPercent) {
            const k = Math.max(0, Number(thdPercent) || 0) / 100;
            const h3 = 0.45 * k;
            const h5 = 0.78 * k;
            const h7 = 0.43 * k;
            return Array.from({ length: waveformPoints + 1 }, (_, i) => {
                const theta = (i / waveformPoints) * (4 * Math.PI); // 2 siklus
                const val = Math.sin(theta)
                    + h3 * Math.sin(3 * theta)
                    + h5 * Math.sin(5 * theta)
                    + h7 * Math.sin(7 * theta);
                return Number(val.toFixed(4));
            });
        }

        const fundamentalWave = buildDistortedWave(0);
        const harmonicWaveformCtx = document.getElementById('harmonicWaveformChart').getContext('2d');
        const harmonicWaveformChart = new Chart(harmonicWaveformCtx, {
            type: 'line',
            data: {
                labels: waveformLabels,
                datasets: [
                    {
                        label: 'Fundamental (50 Hz)',
                        data: fundamentalWave,
                        borderColor: '#3b82f6',
                        borderWidth: 1.5,
                        borderDash: [4, 4],
                        pointRadius: 0,
                        tension: 0.25,
                    },
                    {
                        label: 'Distorted V (THD-V)',
                        data: fundamentalWave,
                        borderColor: '#2563eb',
                        borderWidth: 1.8,
                        pointRadius: 0,
                        tension: 0.25,
                    },
                    {
                        label: 'Distorted I (THD-I)',
                        data: fundamentalWave,
                        borderColor: '#dc2626',
                        borderWidth: 2,
                        pointRadius: 0,
                        tension: 0.25,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#18181b',
                        titleColor: '#facc15',
                        bodyColor: '#ffffff',
                        mode: 'index',
                        intersect: false,
                    }
                },
                scales: {
                    y: {
                        min: -1.35,
                        max: 1.35,
                        grid: { color: (ctx) => ctx.tick.value === 0 ? '#71717a' : '#e4e4e7' },
                        ticks: {
                            color: '#71717a',
                            font: { size: 10 },
                            stepSize: 0.5,
                            callback: (v) => `${v.toFixed(1)} pu`
                        }
                    },
                    x: {
                        grid: { color: '#f4f4f5' },
                        ticks: {
                            color: '#52525b',
                            font: { size: 10 },
                            maxRotation: 0,
                            autoSkip: false
                        }
                    }
                }
            }
        });

        function updateHarmonicWaveform(thdV, thdI) {
            const vPct = Number(thdV) || 0;
            const iPct = Number(thdI) || 0;
            lastHarmonicValues = { thdV: vPct, thdI: iPct };

            const waveV = buildDistortedWave(vPct);
            const waveI = buildDistortedWave(iPct);
            const peak = Math.max(1.15, ...waveV.map(Math.abs), ...waveI.map(Math.abs));
            const bound = Number((peak * 1.12).toFixed(2));

            harmonicWaveformChart.data.datasets[1].label = `Tegangan (THD-V: ${formatIdNum(vPct, 2)}%)`;
            harmonicWaveformChart.data.datasets[1].data = waveV;
            harmonicWaveformChart.data.datasets[2].label = `Arus (THD-I: ${formatIdNum(iPct, 2)}%)`;
            harmonicWaveformChart.data.datasets[2].data = waveI;
            harmonicWaveformChart.options.scales.y.min = -bound;
            harmonicWaveformChart.options.scales.y.max = bound;
            harmonicWaveformChart.resize();
            harmonicWaveformChart.update();
        }

        function setHarmonicChartMode(mode) {
            harmonicChartMode = mode === 'wave' ? 'wave' : 'bar';
            const barWrap = document.getElementById('harmonicBarWrap');
            const waveWrap = document.getElementById('harmonicWaveWrap');
            const btnBar = document.getElementById('btnHarmonicBar');
            const btnWave = document.getElementById('btnHarmonicWave');
            const titleEl = document.getElementById('harmonicChartTitle');
            const subtitleEl = document.getElementById('harmonicChartSubtitle');
            const noteEl = document.getElementById('harmonicNote');

            if (harmonicChartMode === 'wave') {
                barWrap.classList.add('hidden');
                waveWrap.classList.remove('hidden');
                btnWave.classList.add('bg-zinc-900', 'text-yellow-400');
                btnWave.classList.remove('text-zinc-600');
                btnBar.classList.remove('bg-zinc-900', 'text-yellow-400');
                btnBar.classList.add('text-zinc-600');

                titleEl.innerText = 'Waveform Distortion (50 Hz)';
                subtitleEl.innerHTML = `
                    <span class="inline-flex items-center gap-1 mr-2"><span class="w-3 border-t-2 border-dashed border-blue-500 inline-block"></span>Fundamental 50 Hz</span>
                    <span class="inline-flex items-center gap-1 mr-2"><span class="w-2.5 h-0.5 bg-blue-600 inline-block"></span>THD-V</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2.5 h-0.5 bg-red-600 inline-block"></span>THD-I</span>
                `;
                noteEl.innerHTML = '<strong>Rekonstruksi Waveform (Time Domain 50 Hz):</strong> Disintesis secara matematis dari nilai <strong>THD-V &amp; THD-I</strong> aktual meter (harmonik ganjil ke-3, 5, 7), karena meter Modbus hanya mengirim angka THD%. Saat THD rendah (&lt; 1%), gelombang mendekati sinus murni.';
                updateHarmonicWaveform(lastHarmonicValues.thdV, lastHarmonicValues.thdI);
            } else {
                waveWrap.classList.add('hidden');
                barWrap.classList.remove('hidden');
                btnBar.classList.add('bg-zinc-900', 'text-yellow-400');
                btnBar.classList.remove('text-zinc-600');
                btnWave.classList.remove('bg-zinc-900', 'text-yellow-400');
                btnWave.classList.add('text-zinc-600');

                titleEl.innerText = 'Grafik Harmonic I & V (THD %)';
                subtitleEl.innerHTML = `
                    <span class="inline-flex items-center gap-1 mr-2"><span class="w-2 h-2 rounded-xs bg-blue-600 inline-block"></span>THD-V</span>
                    <span class="inline-flex items-center gap-1 mr-2"><span class="w-2 h-2 rounded-xs bg-orange-600 inline-block"></span>THD-I</span>
                    <span>vs Batas Acuan</span>
                `;
                noteEl.innerHTML = '<strong>Batas Acuan (Ref. IEEE 519):</strong> THD-V &lt; 5% (konservatif LV; maks. 8% pada IEEE 519-2014/2022). Untuk arus, standar IEEE 519 mengacu pada <strong>TDD</strong> (5%–20% tergantung rasio I<sub>SC</sub>/I<sub>L</sub>; patokan praktis &lt; 8%).';
                harmonicChart.resize();
                harmonicChart.update();
            }
        }

        // ============================================================
        // Pilih, Tutup & Render Detail Panel KVA
        // ============================================================
        function selectKvaPanel(panelId, scrollToDetail = false) {
            selectedKvaPanelId = panelId;
            selectedChildMeterId = 'ALL';
            renderSelectedKvaPanel();

            if (scrollToDetail) {
                document.getElementById('kvaDetailSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function closeKvaDetail() {
            selectedKvaPanelId = null;
            selectedChildMeterId = 'ALL';
            renderSelectedKvaPanel();
        }

        function selectChildMeter(meterId) {
            selectedChildMeterId = meterId;
            renderSelectedKvaPanel();
        }

        function renderSelectedKvaPanel() {
            const detailSection = document.getElementById('kvaDetailSection');

            if (selectedKvaPanelId === null) {
                detailSection.classList.add('hidden');
                document.querySelectorAll('[data-kva-card]').forEach(el => {
                    el.classList.remove('border-yellow-400', 'ring-2', 'ring-yellow-400/50');
                    el.classList.add('border-zinc-200');
                });
                return;
            }

            const panel = kvaPanelsState.find(p => p.id === selectedKvaPanelId);
            if (!panel) {
                detailSection.classList.add('hidden');
                return;
            }

            detailSection.classList.remove('hidden');

            // Highlight card terpilih
            document.querySelectorAll('[data-kva-card]').forEach(el => {
                const isSelected = parseInt(el.dataset.kvaCard, 10) === panel.id;
                el.classList.toggle('border-yellow-400', isSelected);
                el.classList.toggle('ring-2', isSelected);
                el.classList.toggle('ring-yellow-400/50', isSelected);
                el.classList.toggle('border-zinc-200', !isSelected);
            });

            document.getElementById('detailPanelBadge').innerText = `${formatIdNum(panel.capacity_kva, 0)} kVA`;
            document.getElementById('detailPanelTitle').innerText = `${panel.name} — ${panel.mdp_notes || ''}`;

            // Render Sub-tab MDP / Meter
            const tabsBox = document.getElementById('detailMeterTabs');
            let tabsHtml = `
                <button type="button" onclick="selectChildMeter('ALL')"
                    class="px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer ${selectedChildMeterId === 'ALL' ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-900 text-zinc-300 hover:bg-zinc-800'}">
                    Gabungan (${panel.meters.length} kWh)
                </button>
            `;
            panel.meters.forEach(m => {
                const active = String(selectedChildMeterId) === String(m.id);
                tabsHtml += `
                    <button type="button" onclick="selectChildMeter(${m.id})"
                        class="px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer ${active ? 'bg-yellow-400 text-zinc-950' : 'bg-zinc-900 text-zinc-300 hover:bg-zinc-800'}">
                        ${m.panel_code}
                    </button>
                `;
            });
            tabsBox.innerHTML = tabsHtml;

            // Hitung metrik yang tampil (Gabungan Panel atau 1 MDP spesifik)
            let kvaVal = panel.kva_load || 0;
            let kwVal = panel.kw_load || 0;
            let kvVal = panel.kv_avg || 0;
            let kwhMtd = panel.mtd_kwh || 0;
            let kwhToday = panel.today_kwh || 0;
            let voltVal = panel.voltage_avg || 0;
            let currVal = panel.current_sum || 0;
            let pfVal = panel.pf_avg || 0;
            let thdV = panel.thd_v_avg;
            let thdI = panel.thd_i_avg;
            let targetCap = panel.capacity_kva;
            let subSubtitle = `Gabungan ${panel.meters.length} meter pada ${panel.name}`;
            let activeEnergySeries = panel.daily_series || [];
            let thdSeries = null;
            let thdSourceText = 'Rata-rata';

            if (selectedChildMeterId !== 'ALL') {
                const child = panel.meters.find(m => String(m.id) === String(selectedChildMeterId));
                if (child) {
                    const liveM = latestLiveMeters[child.id];
                    kvaVal = liveM && liveM.ok ? (liveM.apparent_power_kva ?? 0) : (child.apparent_power_kva ?? 0);
                    kwVal = liveM && liveM.ok ? (liveM.active_power_kw ?? 0) : (child.active_power_kw ?? 0);
                    voltVal = liveM && liveM.ok ? (liveM.voltage_avg ?? 0) : (child.voltage_avg ?? 0);
                    kvVal = voltVal / 1000;
                    kwhMtd = liveM ? (liveM.mtd_usage ?? child.mtd_usage) : child.mtd_usage;
                    kwhToday = liveM ? (liveM.today_usage ?? child.today_usage) : child.today_usage;
                    currVal = liveM && liveM.ok ? (liveM.current_avg ?? 0) : (child.current_avg ?? 0);
                    pfVal = liveM && liveM.ok ? (liveM.power_factor ?? 0) : (child.power_factor ?? 0);
                    thdV = liveM && liveM.ok ? liveM.thd_v : child.thd_v;
                    thdI = liveM && liveM.ok ? liveM.thd_i : child.thd_i;
                    subSubtitle = `${child.panel_code} — ${child.panel_name} (${child.meter_type_label})`;
                    activeEnergySeries = child.daily_series || [];

                    if (liveM && liveM.ok && liveM.details && liveM.details.thd_v1 !== null && liveM.details.thd_v1 !== undefined) {
                        thdSeries = [
                            liveM.details.thd_v1,
                            liveM.details.thd_v2,
                            liveM.details.thd_v3,
                            liveM.details.thd_i1,
                            liveM.details.thd_i2,
                            liveM.details.thd_i3,
                        ];
                        thdSourceText = `${child.panel_code} (Per Fase)`;
                    }
                }
            } else if (panel.meters.length > 0) {
                // Jika mode Gabungan, cek apakah ada meter di panel ini yang punya detail THD per fase
                for (const m of panel.meters) {
                    const liveM = latestLiveMeters[m.id];
                    if (liveM && liveM.ok && liveM.details && liveM.details.thd_v1 !== null && liveM.details.thd_v1 !== undefined) {
                        thdSeries = [
                            liveM.details.thd_v1,
                            liveM.details.thd_v2,
                            liveM.details.thd_v3,
                            liveM.details.thd_i1,
                            liveM.details.thd_i2,
                            liveM.details.thd_i3,
                        ];
                        thdSourceText = m.panel_code;
                        break;
                    }
                }
            }

            const kvaPct = targetCap > 0 ? (kvaVal / targetCap) * 100 : 0;

            // Update 6 Kartu Parameter Detail
            document.getElementById('detKwVal').innerText = `${formatIdNum(kwVal, 2)} kW`;
            document.getElementById('detKwSub').innerText = `Beban: ${formatIdNum(kvaVal, 2)} kVA (${formatIdNum(kvaPct, 1)}%)`;

            document.getElementById('detKwhMtdVal').innerText = `${formatIdNum(kwhMtd, 2)} kWh`;
            document.getElementById('detKwhSub').innerText = `Hari ini: ${formatIdNum(kwhToday, 2)} kWh`;

            document.getElementById('detVoltVal').innerText = `${formatIdNum(voltVal, 1)} V`;
            document.getElementById('detVoltSub').innerText = 'Toleransi 380V ±5% (3-Phase)';

            document.getElementById('detCurrVal').innerText = `${formatIdNum(currVal, 2)} A`;
            document.getElementById('detCurrSub').innerText = 'Arus rata-rata 3-fase';

            const pfEl = document.getElementById('detPfVal');
            const pfSubEl = document.getElementById('detPfSub');
            pfEl.innerText = formatIdNum(pfVal, 2);
            if (pfVal > 0 && pfVal < 0.85) {
                pfEl.className = 'mt-1.5 text-xl font-extrabold text-rose-600';
                pfSubEl.className = 'text-xs font-semibold text-rose-600 mt-1';
                pfSubEl.innerText = '⚠ Penalti PLN (< 0,85)';
            } else if (pfVal > 0 && pfVal < 0.90) {
                pfEl.className = 'mt-1.5 text-xl font-extrabold text-amber-600';
                pfSubEl.className = 'text-xs font-semibold text-amber-600 mt-1';
                pfSubEl.innerText = '⚠ Waspada (< 0,90)';
            } else {
                pfEl.className = 'mt-1.5 text-xl font-extrabold text-emerald-700';
                pfSubEl.className = 'text-xs font-semibold text-emerald-600 mt-1';
                pfSubEl.innerText = pfVal > 0 ? '● Normal (≥ 0,90)' : 'Menunggu data';
            }

            const thdEl = document.getElementById('detThdVal');
            const thdSubEl = document.getElementById('detThdSub');
            if (thdV !== null && thdV !== undefined || thdI !== null && thdI !== undefined) {
                const vStr = thdV !== null && thdV !== undefined ? `${formatIdNum(thdV, 2)}%` : '—';
                const iStr = thdI !== null && thdI !== undefined ? `${formatIdNum(thdI, 2)}%` : '—';
                thdEl.innerText = `V: ${vStr} · I: ${iStr}`;
                thdSubEl.innerText = 'Batas Acuan: V < 5% · I/TDD < 8%';
            } else {
                thdEl.innerText = 'V: — · I: —';
                thdSubEl.innerText = panel.meters.length === 0
                    ? 'Belum ada meter terpasang di grup ini'
                    : 'Menunggu pembacaan harmonic';
            }

            // Update Grafik Tren Harian Panel KVA (mengikuti Gabungan atau MDP spesifik yang diklik)
            // Jika sedang periode berjalan (bulan/minggu ini), sinkronkan batang hari ini dengan nilai live kwhToday
            const liveEnergySeries = [...activeEnergySeries];
            if (liveEnergySeries.length > 0 && @json($isCurrentPeriod) && (@json($period) === 'month' || @json($period) === 'week')) {
                liveEnergySeries[liveEnergySeries.length - 1] = Number((Number(kwhToday) || 0).toFixed(2));
            }
            document.getElementById('detailChartSubtitle').innerText = subSubtitle;
            detailEnergyChart.data.datasets[0].data = liveEnergySeries;
            detailEnergyChart.resize();
            detailEnergyChart.update();

            // Update Grafik Harmonic I & V (warna tegas Biru untuk V, Oranye untuk I + skala dinamis)
            document.getElementById('harmonicSourceBadge').innerText = thdSourceText;
            let activeSeries = [0, 0, 0, 0, 0, 0];
            if (thdSeries) {
                activeSeries = thdSeries;
                harmonicChart.data.labels = ['THD-V1', 'THD-V2', 'THD-V3', 'THD-I1', 'THD-I2', 'THD-I3'];
                harmonicChart.data.datasets[0].data = activeSeries;
                harmonicChart.data.datasets[0].backgroundColor = ['#2563eb', '#2563eb', '#2563eb', '#ea580c', '#ea580c', '#ea580c'];
            } else if (thdV !== null || thdI !== null) {
                activeSeries = [thdV || 0, thdI || 0];
                harmonicChart.data.labels = ['THD Tegangan (V)', 'THD Arus (I)'];
                harmonicChart.data.datasets[0].data = activeSeries;
                harmonicChart.data.datasets[0].backgroundColor = ['#2563eb', '#ea580c'];
            } else {
                harmonicChart.data.labels = ['THD-V1', 'THD-V2', 'THD-V3', 'THD-I1', 'THD-I2', 'THD-I3'];
                harmonicChart.data.datasets[0].data = activeSeries;
                harmonicChart.data.datasets[0].backgroundColor = ['#2563eb', '#2563eb', '#2563eb', '#ea580c', '#ea580c', '#ea580c'];
            }
            const peakThd = Math.max(...activeSeries.map(v => Number(v) || 0));
            harmonicChart.options.scales.y.suggestedMax = peakThd > 10 ? Math.ceil(peakThd * 1.2) : 10;
            harmonicChart.resize();
            harmonicChart.update();

            updateHarmonicWaveform(thdV, thdI);
        }

        // ============================================================
        // Live Display AJAX (tanpa reload halaman, tanpa spam database)
        // ============================================================
        let liveEnabled = localStorage.getItem('modbus_live_enabled') === '1';
        let liveIntervalSec = parseInt(localStorage.getItem('modbus_live_interval') || '2', 10);
        if (![1, 2, 5, 10].includes(liveIntervalSec)) {
            liveIntervalSec = 2;
        }
        let liveTimer = null;
        let dbLogTimer = null;
        let liveFetching = false;

        function renderLiveControl() {
            const btn = document.getElementById('btnLiveToggle');
            const dot = document.getElementById('liveDot');
            const label = document.getElementById('liveLabel');
            const select = document.getElementById('liveIntervalSelect');

            if (select) select.value = String(liveIntervalSec);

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

            if (data.meters) {
                latestLiveMeters = data.meters;
            }

            if (data.summary) {
                const s = data.summary;
                const el = (id) => document.getElementById(id);

                if (BOOT.isCurrentPeriod) {
                    if (el('heroTotalKwhMtd') && s.total_plant_kwh_mtd !== undefined) {
                        el('heroTotalKwhMtd').innerText = formatIdNum(s.total_plant_kwh_mtd, 2);
                    }
                    if (el('heroTotalKwhToday') && s.total_plant_kwh_today !== undefined) {
                        el('heroTotalKwhToday').innerText = `${formatIdNum(s.total_plant_kwh_today, 2)} kWh`;
                    }
                    if (el('heroEstimatedCost') && s.estimated_cost !== undefined) {
                        el('heroEstimatedCost').innerText = 'Rp ' + formatIdNum(s.estimated_cost, 0);
                    }
                }
                if (el('heroTotalKvaLoad') && s.total_kva_load !== undefined) {
                    el('heroTotalKvaLoad').innerText = formatIdNum(s.total_kva_load, 1);
                }
                if (el('heroAvgVoltage')) el('heroAvgVoltage').innerText = formatIdNum(s.avg_voltage, 1);
                if (el('heroAvgPf')) el('heroAvgPf').innerText = formatIdNum(s.avg_pf, 2);
                if (el('heroTotalCurrent')) el('heroTotalCurrent').innerText = formatIdNum(s.total_current, 1);
                if (el('heroOnlineCount')) el('heroOnlineCount').innerText = `${s.online_count}/${s.total_count} Online`;

                // Banner Alert Kualitas Daya (PF)
                const pfBanner = el('pfAlertBanner');
                if (pfBanner && s.anomaly_count !== undefined) {
                    if (s.anomaly_count > 0 && s.lowest_pf !== null) {
                        pfBanner.classList.remove('hidden');
                        if (el('pfAlertPanel')) el('pfAlertPanel').innerText = s.lowest_pf_panel || 'Panel';
                        if (el('pfAlertValue')) el('pfAlertValue').innerText = formatIdNum(s.lowest_pf, 2);
                        if (el('pfAlertCounts')) el('pfAlertCounts').innerText = `${s.anomaly_count} Anomali Aktif · ${s.normal_count} Panel Normal`;
                    } else {
                        pfBanner.classList.add('hidden');
                    }
                }
            }

            // Update 4 Card Panel KVA + State
            if (data.kva_panels) {
                kvaPanelsState.forEach(panel => {
                    const liveP = data.kva_panels[panel.id];
                    if (!liveP) return;

                    if (BOOT.isCurrentPeriod) {
                        panel.mtd_kwh = liveP.mtd_kwh;
                        panel.today_kwh = liveP.today_kwh;
                    }
                    panel.stand_kwh_total = liveP.stand_kwh_total;
                    panel.kva_load = liveP.kva_load;
                    panel.kva_percent = liveP.kva_percent;
                    panel.kw_load = liveP.kw_load;
                    panel.voltage_avg = liveP.voltage_avg;
                    panel.kv_avg = liveP.kv_avg;
                    panel.current_sum = liveP.current_sum;
                    panel.pf_avg = liveP.pf_avg;
                    panel.thd_v_avg = liveP.thd_v_avg;
                    panel.thd_i_avg = liveP.thd_i_avg;

                    const card = document.querySelector(`[data-kva-card="${panel.id}"]`);
                    if (card) {
                        const mtdEl = card.querySelector('[data-kp-field="mtd_kwh"]');
                        const todayEl = card.querySelector('[data-kp-field="today_kwh"]');
                        const kvaTextEl = card.querySelector('[data-kp-field="kva_load_text"]');
                        const kvaBarEl = card.querySelector('[data-kp-field="kva_bar"]');
                        const kwPfEl = card.querySelector('[data-kp-field="kw_pf_text"]');
                        const healthEl = card.querySelector('[data-kp-field="health"]');

                        if (BOOT.isCurrentPeriod) {
                            if (mtdEl) mtdEl.innerHTML = `${formatIdNum(liveP.mtd_kwh, 2)} <span class="text-xs font-semibold text-zinc-500">kWh</span>`;
                            if (todayEl) todayEl.innerText = `Hari ini: ${formatIdNum(liveP.today_kwh, 2)} kWh`;
                        }
                        if (kvaTextEl) kvaTextEl.innerText = `${formatIdNum(liveP.kva_load, 2)} kVA (${formatIdNum(liveP.kva_percent, 1)}%)`;
                        if (kvaBarEl) kvaBarEl.style.width = `${Math.min(100, Math.max(0, liveP.kva_percent))}%`;
                        if (kwPfEl) kwPfEl.innerText = `${formatIdNum(liveP.kw_load, 2)} kW · PF ${formatIdNum(liveP.pf_avg, 2)}`;

                        if (healthEl) {
                            let hText = '● Normal';
                            let hCls = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            if (liveP.meter_count === 0) {
                                hText = '○ Kosong';
                                hCls = 'bg-zinc-100 text-zinc-500 border-zinc-200';
                            } else if (liveP.online_count === 0) {
                                hText = '● Offline';
                                hCls = 'bg-rose-50 text-rose-700 border-rose-200';
                            } else if (liveP.kva_percent > 90 || (liveP.pf_avg > 0 && liveP.pf_avg < 0.85)) {
                                hText = '● Kritis';
                                hCls = 'bg-rose-50 text-rose-700 border-rose-200';
                            } else if (liveP.kva_percent >= 80 || (liveP.pf_avg > 0 && liveP.pf_avg < 0.90)) {
                                hText = '⚠ Waspada';
                                hCls = 'bg-amber-50 text-amber-700 border-amber-200';
                            }
                            healthEl.className = `px-2 py-0.5 rounded-full text-[10px] font-bold border ${hCls}`;
                            healthEl.innerText = hText;
                        }
                    }
                });

                renderSelectedKvaPanel();
            }

            // Update Tabel Rekapitulasi
            if (data.meters) {
                Object.entries(data.meters).forEach(([meterId, m]) => {
                    const row = document.querySelector(`tr[data-meter-row="${meterId}"]`);
                    if (!row) return;

                    const kwhCell = row.querySelector('[data-field="kwh_total"]');
                    const todayCell = row.querySelector('[data-field="today_usage"]');
                    const mtdCell = row.querySelector('[data-field="mtd_usage"]');
                    const kvaCell = row.querySelector('[data-field="apparent_power_kva"]');
                    const kwCell = row.querySelector('[data-field="active_power_kw"]');
                    const vCell = row.querySelector('[data-field="voltage_avg"]');
                    const cCell = row.querySelector('[data-field="current_avg"]');
                    const pfCell = row.querySelector('[data-field="power_factor"]');
                    const thdCell = row.querySelector('[data-field="thd"]');
                    const statusCell = row.querySelector('[data-field="status"]');

                    if (m.ok) {
                        if (kwhCell) kwhCell.innerText = `${formatIdNum(m.kwh_total, 2)} kWh`;
                        if (BOOT.isCurrentPeriod) {
                            if (todayCell && m.today_usage !== undefined) todayCell.innerText = `${formatIdNum(m.today_usage, 2)} kWh`;
                            if (mtdCell && m.mtd_usage !== undefined) mtdCell.innerText = `${formatIdNum(m.mtd_usage, 2)} kWh`;
                        }
                        if (kvaCell && m.apparent_power_kva !== undefined) kvaCell.innerText = `${formatIdNum(m.apparent_power_kva, 2)} kVA`;
                        if (kwCell && m.active_power_kw !== undefined) kwCell.innerText = `${formatIdNum(m.active_power_kw, 2)} kW`;
                        if (vCell) vCell.innerText = `${formatIdNum(m.voltage_avg, 1)} V`;
                        if (cCell) cCell.innerText = `${formatIdNum(m.current_avg, 2)} A`;
                        if (pfCell) {
                            pfCell.innerText = formatIdNum(m.power_factor, 2);
                            pfCell.classList.toggle('text-amber-600', m.power_factor > 0 && m.power_factor < 0.90);
                            pfCell.classList.toggle('text-zinc-800', !(m.power_factor > 0 && m.power_factor < 0.90));
                        }
                        if (thdCell) {
                            if (m.thd_v !== null || m.thd_i !== null) {
                                const tv = m.thd_v !== null ? `${formatIdNum(m.thd_v, 1)}%` : '—';
                                const ti = m.thd_i !== null ? `${formatIdNum(m.thd_i, 1)}%` : '—';
                                thdCell.innerText = `V:${tv} · I:${ti}`;
                            } else {
                                thdCell.innerText = '—';
                            }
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
                    const res = await fetch(BOOT.liveUrl, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        const data = await res.json();
                        applyLiveDataToDom(data);
                    }
                } catch (err) {
                    // Coba lagi siklus berikutnya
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

            dbLogTimer = setInterval(async () => {
                if (!liveEnabled) return;
                try {
                    await fetch(BOOT.fetchUrl, {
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
            form.action = BOOT.storeUrl;
            document.getElementById('meterFormMethod').value = 'POST';
            document.getElementById('meterFormHeading').innerText = 'Tambah Alat Baru';
            document.getElementById('meterFormSubmit').innerText = '+ Simpan Alat';
            document.getElementById('btnCancelEdit').classList.add('hidden');
            document.getElementById('activeToggleWrap').classList.add('hidden');
            document.getElementById('f_panel_code').value = '';
            document.getElementById('f_panel_name').value = '';
            document.getElementById('f_kva_panel_id').value = selectedKvaPanelId ? String(selectedKvaPanelId) : '';
            document.getElementById('f_meter_type').value = 'larkin_lr3hd3y';
            document.getElementById('f_converter_name').value = 'USR-DR302 #1';
            document.getElementById('f_ip_address').value = '192.168.0.201';
            document.getElementById('f_port').value = '502';
            document.getElementById('f_slave_id').value = '1';
            document.getElementById('f_is_active').checked = true;
        }

        function openEditMeterFromBtn(btn) {
            const meter = JSON.parse(btn.dataset.meterJson);
            openEditMeter(meter);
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
            document.getElementById('f_kva_panel_id').value = meter.kva_panel_id ? String(meter.kva_panel_id) : '';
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
                    const thdText = (r.thd_v !== null || r.thd_i !== null)
                        ? ` | THD-V: <strong>${r.thd_v ?? '—'}%</strong> | THD-I: <strong>${r.thd_i ?? '—'}%</strong>`
                        : '';
                    banner.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
                    content.innerHTML = `
                        <strong>✓ Koneksi OK — ${data.panel} [${data.type}] (${data.target}) · ${r.latency_ms} ms</strong><br>
                        <span class="font-mono">
                            kWh: <strong>${r.kwh_total}</strong> |
                            kVA: <strong>${r.apparent_power_kva}</strong> |
                            kW: <strong>${r.active_power_kw}</strong> |
                            V: <strong>${r.voltage_avg} V</strong> |
                            I: <strong>${r.current_avg} A</strong> |
                            PF: <strong>${r.power_factor}</strong>${thdText}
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

            const blob = new Blob(['\uFEFF' + csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Inisialisasi tampilan awal
        renderSelectedKvaPanel();
        renderLiveControl();
        if (liveEnabled) {
            startLiveLoop();
        }
    </script>
</body>
</html>
