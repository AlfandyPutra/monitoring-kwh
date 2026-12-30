<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MMS | Maintenance Summary (Month to Date) - PT Mitra Mulia Makmur</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 58 56'%3E%3Cpath d='M5 25.5L32.5 5.5L53 20.5V28L32.5 13L13 27.2V31.8L5 26Z' fill='%238C8E91'/%3E%3Cpath d='M40.5 40.5L53 31.3V39.8L40.5 49Z' fill='%238C8E91'/%3E%3Cpath d='M33 14.8L51.5 28.2V36.8L33 23.4Z' fill='%23FACC15'/%3E%3Cpath d='M23.5 19.2L41.5 32.2V40.6L23.5 27.6Z' fill='%231E1E1E'/%3E%3Cpath d='M14.5 24.5L38.5 41.8V50.5L14.5 33.2Z' fill='%23FACC15'/%3E%3Cpath d='M5 29.5L23 42.5V51L5 38Z' fill='%231E1E1E'/%3E%3C/svg%3E">
    <!-- Load Tailwind CSS & Chart.js (Local Offline Assets) -->
    <script src="{{ asset('vendor/tailwindcss.js') }}"></script>
    <script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
    <!-- Load Google Font Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- MMS Custom Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body class="min-h-screen flex flex-col">

    <!-- Top Navigation Bar -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="w-full px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Brand & Menu Links -->
                <div class="flex items-center gap-4 sm:gap-6">
                    <div class="flex items-center">
                        <!-- Logo Resmi PT Mitra Mulia Makmur (MMM Plastic) -->
                        <img src="{{ asset('assets/logo-mmm.png') }}" alt="MMM Plastic"
                            class="h-10 sm:h-11 w-auto object-contain select-none">
                    </div>

                    <!-- Navigation Links -->
                    <nav class="flex items-center space-x-2 sm:space-x-3 text-xs font-medium text-gray-600">
                        <a href="{{ route('portal') }}" class="px-2.5 py-1 rounded-md bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold transition">← Portal</a>
                        <a href="{{ route('dashboard') }}" class="px-2.5 py-1 rounded-md bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 font-semibold transition">⚡ Monitoring kWh</a>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-3.5 sm:py-4 space-y-3 sm:space-y-3.5">

        <!-- Toast Notification Box (Replaces alert) -->
        <div id="toastBox"
            class="hidden fixed bottom-5 right-5 z-50 bg-slate-800 text-white px-4 py-3 rounded-lg shadow-lg text-sm flex items-center gap-3 transition-opacity duration-300">
            <span id="toastIcon" class="text-emerald-400 font-bold">✓</span>
            <span id="toastMessage">Pesan notifikasi</span>
        </div>

        <!-- Card 1: Title & Filter Panel -->
        <section class="bg-gradient-to-r from-rose-50/70 via-red-50/40 to-white rounded-xl shadow-xs border border-rose-100/90 px-3 py-2.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <!-- Sisi Kiri: Badge Judul Resmi -->
                <div class="flex items-center gap-2.5 shrink-0">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 bg-[#d92546] rounded-lg flex items-center justify-center shadow-xs text-white shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-black text-base sm:text-lg tracking-tight text-[#1b2559] uppercase block leading-none">MAINTENANCE</span>
                            <span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded-full">MtD</span>
                        </div>
                        <span class="text-[10px] text-gray-500 font-medium block mt-0.5">Summary Downtime, Cost &amp; SPK</span>
                    </div>
                </div>

                <!-- Sisi Kanan: Kontrol Filter Lengkap (JENIS/SIZE, Bulan, Single Date, Branch, Asset Name, Reset, Import, Export) -->
                <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
                    <!-- 1. Segmented Pills Kategori / JENIS/SIZE (Kolom AY) -->
                    <div class="inline-flex p-0.5 bg-white rounded-lg border border-gray-200 shadow-2xs h-8 items-center flex-wrap">
                        <button type="button" onclick="setCategoryPill('ALL')" id="catPill-ALL"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-bold bg-[#d92546] text-white rounded-md shadow-xs transition cursor-pointer">
                            Semua
                        </button>
                        <button type="button" onclick="setCategoryPill('INJECTION')" id="catPill-INJECTION"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Injection
                        </button>
                        <button type="button" onclick="setCategoryPill('PRINTING')" id="catPill-PRINTING"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Printing
                        </button>
                        <button type="button" onclick="setCategoryPill('ROBOT')" id="catPill-ROBOT"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Robot
                        </button>
                        <button type="button" onclick="setCategoryPill('UTILITY')" id="catPill-UTILITY"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Utility
                        </button>
                        <button type="button" onclick="setCategoryPill('BLOWING')" id="catPill-BLOWING"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Blowing
                        </button>
                        <button type="button" onclick="setCategoryPill('OTHER')" id="catPill-OTHER"
                            class="cat-pill px-2 sm:px-2.5 py-1 text-xs font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                            Other
                        </button>
                    </div>

                    <!-- 2. Filter BULAN (Kolom AC) -->
                    <div class="relative flex items-center">
                        <select id="filterBulan" onchange="onBulanChanged()"
                            title="Filter berdasarkan kolom BULAN (AC)"
                            class="h-8 px-2.5 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg shadow-2xs focus:border-blue-500 focus:outline-none cursor-pointer">
                            <option value="ALL">Semua Bulan</option>
                            @php
                                $allMonths = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
                                $activeBulan = !empty($bulanOptions) ? end($bulanOptions) : 'NOV';
                            @endphp
                            @foreach ($allMonths as $bln)
                                <option value="{{ $bln }}" {{ $bln === $activeBulan ? 'selected' : '' }}>Bulan: {{ $bln }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- 3. Single Date Picker (Gaya Resmi MMM: Format DD-MM-YYYY) -->
                    <div class="relative flex items-center" id="datePickerContainer">
                        <span class="absolute left-2.5 text-gray-400 pointer-events-none z-10">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h14.25A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5" />
                            </svg>
                        </span>
                        <!-- Input Teks Format Hari-Bulan-Tahun (DD-MM-YYYY) -->
                        <input type="text" id="filterDateDisplay" value="30-11-2026" readonly
                            onclick="toggleDatePickerPopup()"
                            title="Pilih tanggal acuan periode (Format: DD-MM-YYYY)"
                            class="h-8 pl-8 pr-6 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg shadow-2xs focus:border-blue-500 focus:outline-none cursor-pointer w-36">
                        <span class="absolute right-2 text-gray-400 pointer-events-none">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>

                        <!-- Hidden Field untuk Kompatibilitas ISO YYYY-MM-DD -->
                        <input type="hidden" id="filterDate" value="2026-11-30">

                        <!-- Popup Kalender Dropdown Khas MMM (Format DD-MM-YYYY) -->
                        <div id="datePickerPopup"
                            class="hidden absolute top-9.5 right-0 z-50 bg-white border border-gray-200 rounded-xl shadow-xl p-3 w-64 text-xs select-none">
                            <div class="flex items-center justify-between pb-2 mb-2 border-b border-gray-100">
                                <button type="button" onclick="navigateCalendarMonth(-1)"
                                    class="w-6 h-6 rounded-md hover:bg-gray-100 flex items-center justify-center text-gray-600 font-bold transition cursor-pointer">&larr;</button>
                                <span id="calendarMonthYearText" class="font-bold text-gray-800 text-xs">November 2026</span>
                                <button type="button" onclick="navigateCalendarMonth(1)"
                                    class="w-6 h-6 rounded-md hover:bg-gray-100 flex items-center justify-center text-gray-600 font-bold transition cursor-pointer">&rarr;</button>
                            </div>
                            <div class="grid grid-cols-7 gap-1 text-center font-bold text-[10px] text-gray-400 mb-1.5">
                                <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                            </div>
                            <div id="calendarDaysGrid" class="grid grid-cols-7 gap-1 text-center text-xs">
                                <!-- Populated dynamically -->
                            </div>
                            <div class="flex items-center justify-between pt-2 mt-2 border-t border-gray-100 text-[10px]">
                                <button type="button" onclick="selectCalendarMonthEdge('start')"
                                    class="text-gray-500 hover:text-gray-700 font-bold hover:underline cursor-pointer">Awal Bulan</button>
                                <button type="button" onclick="selectCalendarMonthEdge('end')"
                                    class="text-blue-600 hover:text-blue-800 font-bold hover:underline cursor-pointer">Akhir Bulan</button>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Cabang / Branch Code Dropdown (Kolom C) -->
                    <div class="relative flex items-center">
                        <select id="filterBranch" onchange="updateMachineDropdown(); applyFilters();"
                            class="h-8 px-2.5 text-xs font-semibold text-gray-800 bg-white border border-gray-200 rounded-lg shadow-2xs focus:border-blue-500 focus:outline-none cursor-pointer">
                            <option value="ALL">All Plants</option>
                            <option value="MMM">MMM (Sidoarjo)</option>
                            <option value="MMN">MMN (Nganjuk)</option>
                            <option value="MMS">MMS (Serang)</option>
                            <option value="MMG">MMG (Malang)</option>
                        </select>
                    </div>

                    <!-- 4a. Searchable Asset Name / Unit Mesin Combobox (Kolom H) -->
                    <div class="relative flex items-center" id="machineComboboxWrapper">
                        <input type="hidden" id="filterMachineCode" value="ALL">
                        <button type="button" id="machineComboboxBtn" onclick="toggleMachineCombobox()"
                            title="Filter & cari berdasarkan Asset Name / Unit Mesin (Kolom H)"
                            class="h-8 px-2.5 text-xs font-semibold text-gray-800 bg-white hover:bg-gray-50 border border-gray-200 rounded-lg shadow-2xs focus:border-blue-500 focus:outline-none cursor-pointer flex items-center justify-between gap-2 min-w-[165px] max-w-[215px]">
                            <span id="machineComboboxLabel" class="truncate">Semua Asset / Unit</span>
                            <svg class="w-3.5 h-3.5 text-gray-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div id="machineComboboxMenu"
                            class="hidden absolute left-0 top-9 z-50 w-80 sm:w-96 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden">
                            <div class="p-2 border-b border-gray-100 bg-slate-50">
                                <input type="text" id="machineSearchInput" oninput="filterMachineDropdownOptions(this.value)"
                                    placeholder="Ketik kode atau nama mesin (mis. INJ-135, CHL-48)..."
                                    class="w-full h-8 px-2.5 text-xs text-gray-800 bg-white border border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none">
                            </div>
                            <div id="machineComboboxList" class="max-h-64 overflow-y-auto divide-y divide-gray-50 text-xs">
                                <!-- Dynamic Options -->
                            </div>
                        </div>
                    </div>

                    <!-- 4a-bis. Dropdown Gabung RBT & Utility -> Injection (1 Button Ringkas) -->
                    <div class="relative flex items-center" id="mergeMenuWrapper">
                        <button type="button" id="btnMergeDropdown" onclick="toggleMergeMenu()"
                            class="h-8 px-2.5 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 border border-indigo-600 rounded-lg shadow-2xs flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap shrink-0"
                            title="Atur penggabungan downtime Robot (RBT) &amp; Utility (Chiller/Motan) ke mesin Injection">
                            <span id="dotMergeDropdown" class="w-2 h-2 rounded-full bg-emerald-300 transition-colors"></span>
                            <span id="labelMergeDropdown">Gabung: RBT + UTL</span>
                            <svg class="w-3 h-3 opacity-80" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div id="mergeDropdownMenu"
                            class="hidden absolute right-0 top-9 z-50 w-72 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden text-xs">
                            <div class="px-3 py-2 bg-slate-50 border-b border-gray-100 font-bold text-gray-700 uppercase tracking-wider text-[10px]">
                                Penggabungan Downtime ke Mesin Injection
                            </div>
                            <button type="button" onclick="toggleMergeRobotToInj()"
                                class="w-full text-left px-3 py-2.5 hover:bg-indigo-50/70 transition flex items-start justify-between gap-2.5 border-b border-gray-100 cursor-pointer">
                                <div>
                                    <div class="font-bold text-gray-800">Gabung RBT &rarr; INJ</div>
                                    <div class="text-[10px] text-gray-500">Gabungkan DT Robot ke mesin Injection induknya (MMM, MMN, MMS)</div>
                                </div>
                                <span id="badgeMergeRbtState" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700 border border-indigo-200 shrink-0 mt-0.5">ON</span>
                            </button>
                            <button type="button" onclick="toggleMergeUtilityToInj()"
                                class="w-full text-left px-3 py-2.5 hover:bg-cyan-50/70 transition flex items-start justify-between gap-2.5 cursor-pointer">
                                <div>
                                    <div class="font-bold text-gray-800">Gabung UTL &rarr; INJ</div>
                                    <div class="text-[10px] text-gray-500">Sebarkan dampak DT Utility (Chiller &amp; Motan) ke mesin terhubung</div>
                                </div>
                                <span id="badgeMergeUtlState" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-700 border border-cyan-200 shrink-0 mt-0.5">ON</span>
                            </button>
                        </div>
                    </div>

                    <!-- 4b. Tombol Cepat Reset Filter (Ikon ↺) -->
                    <button type="button" onclick="resetFilters()"
                        class="h-8 px-2.5 text-xs font-semibold text-gray-600 hover:text-blue-700 bg-white hover:bg-blue-50/70 border border-gray-200 hover:border-blue-300 rounded-lg shadow-2xs flex items-center gap-1 transition cursor-pointer shrink-0"
                        title="Reset semua filter ke default (Semua Divisi, 01–30 Nov 2026, All Plants)">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span class="hidden xl:inline">Reset</span>
                    </button>

                    <!-- 5. Tombol Import Excel (.XLSX) -->
                    <button type="button" onclick="openImportExcelModal()"
                        class="h-8 px-2.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg shadow-2xs flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap shrink-0 border border-blue-200"
                        title="Import file Excel Ticket Detail (.xlsx)">
                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>Import</span>
                    </button>

                    <!-- 6. Tombol Export Excel (Pilihan Produksi / Utility / Keduanya) -->
                    <div class="relative flex items-center" id="exportMenuWrapper">
                        <button type="button" onclick="toggleExportMenu()"
                            class="h-8 px-3 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-2xs flex items-center gap-1.5 transition cursor-pointer whitespace-nowrap shrink-0 border border-emerald-600"
                            title="Pilih format Export Laporan Bulanan Excel (.XLS)">
                            <svg class="w-3.5 h-3.5 text-emerald-100" fill="none" stroke="currentColor" stroke-width="2"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Export</span>
                            <svg class="w-3 h-3 text-emerald-100" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>
                        <div id="exportDropdownMenu"
                            class="hidden absolute right-0 top-9 z-50 w-72 bg-white border border-gray-200 rounded-xl shadow-lg overflow-hidden text-xs">
                            <div class="px-3 py-2 bg-slate-50 border-b border-gray-100 font-bold text-gray-700 uppercase tracking-wider text-[10px]">
                                Export Laporan Bulanan (Format Mentor)
                            </div>
                            <button type="button" onclick="exportMentorReport('PRODUKSI'); closeExportMenu();"
                                class="w-full text-left px-3 py-2.5 hover:bg-rose-50/70 transition flex items-start gap-2.5 border-b border-gray-100 cursor-pointer">
                                <span class="w-2 h-2 rounded-full bg-red-600 mt-1 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-gray-800">Laporan Mesin Produksi</div>
                                    <div class="text-[10px] text-gray-500">E&amp;M Produksi (Non-Utility): Cost, DT, Pareto 5 &amp; Frekuensi 3 Besar</div>
                                </div>
                            </button>
                            <button type="button" onclick="exportMentorReport('UTILITY'); closeExportMenu();"
                                class="w-full text-left px-3 py-2.5 hover:bg-cyan-50/70 transition flex items-start gap-2.5 border-b border-gray-100 cursor-pointer">
                                <span class="w-2 h-2 rounded-full bg-cyan-600 mt-1 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-gray-800">Laporan Mesin Utility</div>
                                    <div class="text-[10px] text-gray-500">E&amp;M Utility: Cost, DT, Pareto 5 &amp; Rekap SPK Utility</div>
                                </div>
                            </button>
                            <button type="button" onclick="exportMentorReport('BOTH'); closeExportMenu();"
                                class="w-full text-left px-3 py-2.5 hover:bg-emerald-50/70 transition flex items-start gap-2.5 border-b border-gray-100 cursor-pointer">
                                <span class="w-2 h-2 rounded-full bg-emerald-600 mt-1 shrink-0"></span>
                                <div>
                                    <div class="font-bold text-emerald-800">Export Keduanya (Produksi + Utility)</div>
                                    <div class="text-[10px] text-gray-500">Unduh 2 file laporan terpisah (Produksi &amp; Utility) sekaligus</div>
                                </div>
                            </button>
                            <button type="button" onclick="exportToExcel(); closeExportMenu();"
                                class="w-full text-left px-3 py-2 hover:bg-slate-50 transition flex items-center justify-between text-gray-600 cursor-pointer">
                                <span class="font-semibold">Summary Lengkap (Semua Mesin)</span>
                                <span class="text-[10px] text-gray-400">.XLS</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hidden Fields untuk Kompatibilitas Sistem Perhitungan JS -->
            <input type="hidden" id="startDate" value="2026-11-01">
            <input type="hidden" id="endDate" value="2026-11-30">
            <input type="hidden" id="filterCategory" value="ALL">
            <input type="hidden" id="searchInput" value="">
        </section>

        <!-- ====================================================================== -->
        <!-- SLIM EXECUTIVE TAB NAVIGATION (GAYA RESMI DASHBOARD PERUSAHAAN MMM) -->
        <!-- ====================================================================== -->
        <section class="border-b border-gray-200 mt-2 mb-1">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <!-- 4 Tabs Penelusuran Modul (Gaya Resmi MMM Reject: Ikon + Label + Badge Angka) -->
                <div class="flex items-center gap-5 sm:gap-7 shrink-0">
                    <!-- Tab 1: Downtime (DT) - Default Aktif -->
                    <button type="button" id="tabNav_dt" onclick="switchDashboardTab('dt')"
                        class="dashboard-tab-btn flex items-center gap-2 pb-2.5 text-xs sm:text-sm font-bold text-red-600 border-b-2 border-red-600 -mb-px transition cursor-pointer whitespace-nowrap group">
                        <svg class="w-4 h-4 text-red-600 transition" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z" />
                        </svg>
                        <span>Summary Downtime (DT)</span>
                        <span id="kpiDtRepair"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">0 Jam</span>
                    </button>

                    <!-- Tab 2: Biaya (Cost) -->
                    <button type="button" id="tabNav_cost" onclick="switchDashboardTab('cost')"
                        class="dashboard-tab-btn flex items-center gap-2 pb-2.5 text-xs sm:text-sm font-medium text-gray-500 hover:text-amber-700 border-b-2 border-transparent -mb-px transition cursor-pointer whitespace-nowrap group">
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-amber-600 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Summary Biaya (Cost)</span>
                        <span id="kpiTotalCost"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">Rp 0</span>
                    </button>

                    <!-- Tab 3: Status SPK & Workflow -->
                    <button type="button" id="tabNav_spk" onclick="switchDashboardTab('spk')"
                        class="dashboard-tab-btn flex items-center gap-2 pb-2.5 text-xs sm:text-sm font-medium text-gray-500 hover:text-blue-700 border-b-2 border-transparent -mb-px transition cursor-pointer whitespace-nowrap group">
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-blue-600 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Summary Status SPK</span>
                        <span id="kpiTotalSpk"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">0 SPK</span>
                    </button>

                    <!-- Tab 4: Data Project Maintenance -->
                    <button type="button" id="tabNav_prj" onclick="switchDashboardTab('prj')"
                        class="dashboard-tab-btn flex items-center gap-2 pb-2.5 text-xs sm:text-sm font-medium text-gray-500 hover:text-indigo-700 border-b-2 border-transparent -mb-px transition cursor-pointer whitespace-nowrap group">
                        <svg class="w-4 h-4 text-gray-400 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                        <span>Summary Data Project</span>
                        <span id="kpiTotalPrj"
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">0 Project</span>
                    </button>
                </div>

                <!-- Last Updated Indicator (Gaya Resmi MMM Dashboard) -->
                <div class="hidden md:flex items-center gap-1.5 text-xs text-gray-500 pb-2.5 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Last Updated: <strong class="text-gray-700 font-semibold" id="tabNavLastUpdated">24 Nov 2026, 09:00 WIB</strong></span>
                </div>
            </div>

            <!-- Hidden Subtitle Spans for JS Compatibility -->
            <span id="kpiDtSubtitle" class="hidden"></span>
            <span id="kpiCostRatioSubtitle" class="hidden"></span>
            <span id="kpiSpkStatusSubtitle" class="hidden"></span>
            <span id="kpiPrjSubtitle" class="hidden"></span>
        </section>



        <!-- ====================================================================== -->
        <!-- EXECUTIVE SPOTLIGHT PANEL (1 LAYAR - BERGANTI SESUAI KARTU AKTIF) -->
        <!-- ====================================================================== -->

        <!-- ==================== MODUL 1: SPOTLIGHT DOWNTIME (DT) ==================== -->
        <section id="panelView_dt" class="bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-red-100 text-red-600 flex items-center justify-center font-bold shadow-xs">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm sm:text-base font-bold text-gray-800">Analitik Downtime &amp; Problem
                                Breakdown</h3>
                            <span
                                class="text-[10px] font-bold bg-red-100 text-red-700 px-2 py-0.5 rounded period-label">01
                                Nov 2026 — 30 Nov 2026</span>
                        </div>
                        <p class="text-xs text-gray-500">Detail alat sering bermasalah, penyebab gangguan, dan histori
                            tren lonjakan kerusakan (Aturan Request By: Non-Planner = DT • Planner = PM)</p>
                    </div>
                </div>
                <!-- Ringkasan Durasi Modul DT (Presisi 2 Desimal: DT, PM, Total DT+PM) -->
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-bold px-2.5 py-1 bg-red-50 text-red-700 rounded-lg border border-red-200 shadow-2xs">
                        DT: <strong class="text-red-800 font-extrabold" id="dtHeaderDtVal">0.00 Jam</strong>
                    </span>
                    <span class="text-xs font-bold px-2.5 py-1 bg-blue-50 text-blue-700 rounded-lg border border-blue-200 shadow-2xs">
                        PM: <strong class="text-blue-800 font-extrabold" id="dtHeaderPmVal">0.00 Jam</strong>
                    </span>
                    <span class="text-xs font-bold px-2.5 py-1 bg-slate-100 text-slate-800 rounded-lg border border-slate-300 shadow-2xs">
                        Total DT+PM: <strong class="text-slate-900 font-extrabold" id="dtHeaderTotalVal">0.00 Jam</strong>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Col 1: Kategori Masalah & Mesin Sering Bermasalah (5 cols) -->
                <div class="lg:col-span-5 flex flex-col gap-3.5">
                    <!-- Kategori Penyebab Downtime -->
                    <div class="bg-slate-50/90 rounded-xl p-3 border border-slate-200">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Kategori Masalah
                                    DT</span>
                            </div>
                            <span class="text-[10px] text-gray-400">Klik baris untuk rincian</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead
                                    class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2.5">Kategori Masalah</th>
                                        <th class="py-1.5 px-2 text-right">Jam DT</th>
                                        <th class="py-1.5 pr-3 text-right">Share %</th>
                                    </tr>
                                </thead>
                                <tbody id="dtCategoryTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Top Mesin Paling Bermasalah (Worst Machines) -->
                    <div class="bg-slate-50/90 rounded-xl p-3 border border-slate-200 flex-1 flex flex-col">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Pareto Top 5 DT Mesin</span>
                            </div>
                            <span
                                class="text-[10px] text-red-600 font-bold bg-red-50 px-2 py-0.5 rounded border border-red-100">Produksi</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white mb-2.5">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead
                                    class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2 text-center w-7">No</th>
                                        <th class="py-1.5 px-2.5">Unit Mesin</th>
                                        <th class="py-1.5 px-2">Kendala Utama</th>
                                        <th class="py-1.5 pr-3 text-right">Total DT</th>
                                    </tr>
                                </thead>
                                <tbody id="dtWorstMachinesTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Pareto Top 5 DT Utility</span>
                            </div>
                            <span
                                class="text-[10px] text-cyan-700 font-bold bg-cyan-50 px-2 py-0.5 rounded border border-cyan-200">Utility</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white flex-1">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead
                                    class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2 text-center w-7">No</th>
                                        <th class="py-1.5 px-2.5">Unit Mesin</th>
                                        <th class="py-1.5 px-2">Kendala Utama</th>
                                        <th class="py-1.5 pr-3 text-right">Total DT</th>
                                    </tr>
                                </thead>
                                <tbody id="dtWorstUtilityMachinesTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Col 2: DOWNTIME TREND HISTORY Line Chart (7 cols) -->
                <div
                    class="lg:col-span-7 bg-white rounded-xl p-3.5 sm:p-4 border border-gray-200 flex flex-col">
                    <div class="flex-1 flex flex-col min-h-0">
                        <!-- Chart Header with Preset & Stats: Latest, Avg, Peak -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-gray-100 mb-2.5">
                            <div>
                                <span id="dtTrendTitle" class="text-xs font-bold text-gray-800 uppercase tracking-wider block">Downtime
                                    Trend History (Monthly)</span>
                                <span id="dtTrendSubtitle" class="text-[11px] text-gray-500">Histori kurva jam kerusakan riil &amp; target toleransi KPI</span>
                            </div>
                            <!-- Sisi Kanan: Pintasan Periode (Atas) & Stat Badges (Bawah) -->
                            <div class="flex flex-col items-end gap-1.5">
                                <!-- Pintasan Periode (Daily, Weekly, Monthly, Yearly) -->
                                <div class="inline-flex p-0.5 bg-gray-100/90 rounded-lg border border-gray-200/90 shadow-2xs h-7 items-center">
                                    <button type="button" data-preset="daily" onclick="setPeriodPreset('daily')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Daily
                                    </button>
                                    <button type="button" data-preset="weekly" onclick="setPeriodPreset('weekly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Weekly
                                    </button>
                                    <button type="button" data-preset="monthly" onclick="setPeriodPreset('monthly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-bold bg-white text-blue-700 shadow-xs rounded-md transition cursor-pointer border border-gray-200/80">
                                        Monthly
                                    </button>
                                    <button type="button" data-preset="yearly" onclick="setPeriodPreset('yearly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Yearly
                                    </button>
                                </div>
                                <!-- Stat Badges (Gaya Resmi MMM Reject Dashboard: Latest, Avg, Peak) -->
                                <div class="flex items-center gap-1.5 sm:gap-2 text-xs">
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-gray-400 block font-medium leading-none">Latest:</span>
                                        <span id="trendStatLatest" class="font-bold text-cyan-700 text-xs">0.0 Jam</span>
                                    </div>
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-gray-400 block font-medium leading-none">Avg:</span>
                                        <span id="trendStatAvg" class="font-bold text-slate-700 text-xs">0.0 Jam/H</span>
                                    </div>
                                    <div class="bg-red-50 border border-red-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-red-500 block font-medium leading-none">Peak:</span>
                                        <div class="flex items-center gap-1 justify-end">
                                            <span id="trendStatPeak" class="font-bold text-red-600 text-xs">0.0 Jam</span>
                                            <span id="trendStatPeakDate"
                                                class="text-[9px] text-red-500 font-semibold"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Legend Items -->
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2 text-[11px]">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                    <span class="w-3 h-1 rounded-full bg-cyan-600 inline-block"></span>
                                    DT (Kerusakan &amp; Error Mesin)
                                </span>
                                <span class="inline-flex items-center gap-1.5 font-bold text-red-600">
                                    <span class="w-3 border-b-2 border-dashed border-red-500 inline-block"></span>
                                    Target Toleransi KPI (≤ 35 Jam/H)
                                </span>
                            </div>
                            <span class="text-gray-400 text-[10px] italic">*Klik / hover titik kurva untuk melihat rincian lonjakan &amp; mesin penyebab</span>
                        </div>

                        <!-- Line Chart Canvas -->
                        <div class="relative w-full flex-1 min-h-[250px] sm:min-h-[280px]">
                            <canvas id="dtTrendLineChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ==================== FREKUENSI MASALAH BERULANG (TOP 3 KEJADIAN DT — NON-UTILITY) ==================== -->
        <section id="sectionRecurringFreq"
            class="bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-purple-600"></span>
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 tracking-tight">Frekuensi Masalah Berulang (Top 3 Kejadian DT — Produksi)</h3>
                </div>
                <span class="text-[11px] text-purple-700 font-bold bg-purple-50 px-2.5 py-1 rounded-lg border border-purple-200">Top 3 Frekuensi • Klik baris untuk rincian tiket</span>
            </div>
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                        <tr>
                            <th class="py-2 px-2 text-center w-8">No</th>
                            <th class="py-2 px-3">Unit Mesin</th>
                            <th class="py-2 px-3">Pola Masalah Berulang</th>
                            <th class="py-2 px-3 text-center">Frekuensi</th>
                            <th class="py-2 px-3 text-right">Total DT</th>
                            <th class="py-2 pr-3 text-right">Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody id="dtRecurringFreqTableBody" class="divide-y divide-gray-100 text-gray-700">
                        <!-- Dynamic Rows -->
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ==================== KLASIFIKASI DOWNTIME MESIN UTILITY (CHILLER & UTILITY) ==================== -->
        <section id="sectionUtilityDtClassification"
            class="bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3 scroll-mt-20">
            <!-- Header Section -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-cyan-100 text-cyan-700 flex items-center justify-center font-bold shadow-xs shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm sm:text-base font-bold text-gray-800 tracking-tight">Klasifikasi Downtime Mesin Utility (Chiller &amp; Utility)</h3>
                            <span class="text-[10px] font-bold bg-cyan-50 text-cyan-700 px-2 py-0.5 rounded border border-cyan-200" id="utilityDtTotalUnitsBadge">0 Unit Utility</span>
                        </div>
                        <p class="text-xs text-gray-500">Pengelompokan mesin Utility berdasarkan durasi tiket DT: <strong>DT &gt; 30 Menit (&gt; 0,5 Jam)</strong>, <strong>DT ≤ 30 Menit (≤ 0,5 Jam)</strong>, dan <strong>No DT / Tidak Terganggu</strong></p>
                    </div>
                </div>

                <!-- Controls: Scope Filter (Semua Utility / Khusus Chiller / Motan) & Search -->
                <div class="flex items-center gap-2 flex-wrap">
                    <div class="inline-flex p-0.5 bg-slate-100 rounded-lg border border-gray-200 text-xs">
                        <button type="button" id="btnUtilityScope_ALL" onclick="setUtilityDtScope('ALL')"
                            class="px-2.5 py-1 rounded-md font-bold bg-white text-cyan-700 shadow-2xs transition cursor-pointer">
                            Semua Utility
                        </button>
                        <button type="button" id="btnUtilityScope_CHILLER" onclick="setUtilityDtScope('CHILLER')"
                            class="px-2.5 py-1 rounded-md font-medium text-gray-600 hover:text-gray-900 transition cursor-pointer">
                            Chiller
                        </button>
                        <button type="button" id="btnUtilityScope_MOTAN" onclick="setUtilityDtScope('MOTAN')"
                            class="px-2.5 py-1 rounded-md font-medium text-gray-600 hover:text-gray-900 transition cursor-pointer">
                            Motan
                        </button>
                    </div>
                    <div class="relative">
                        <input type="text" id="utilityDtSearchInput" oninput="setUtilityDtSearch(this.value)"
                            placeholder="Cari kode / nama mesin..."
                            class="h-8 pl-7 pr-2.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:border-cyan-500 w-44 sm:w-52 bg-white">
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2 top-2.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- 3 Kartu Ringkasan Kategori DT Utility (Klik untuk Filter Tabel) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                <!-- Card 1: DT > 30 Menit (> 0.5 Jam) -->
                <button type="button" id="utilityDtCard_GT30" onclick="setUtilityDtBucket('GT30')"
                    class="text-left bg-red-50/70 hover:bg-red-50 border-2 border-red-200 rounded-xl p-3 transition-all cursor-pointer flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-600"></span>
                            <span class="text-xs font-bold text-red-800 uppercase tracking-wide">DT &gt; 30 Menit (&gt; 0,5 Jam)</span>
                        </div>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span id="utilityDtCount_GT30" class="text-2xl font-black text-red-700">0</span>
                            <span class="text-xs font-semibold text-red-700/80">Mesin</span>
                        </div>
                        <span id="utilityDtHours_GT30" class="text-[11px] font-medium text-red-600 block mt-0.5">Total DT: 0.00 Jam</span>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-1 rounded-lg bg-white/90 text-red-700 border border-red-200 shrink-0">Filter &rarr;</span>
                </button>

                <!-- Card 2: DT <= 30 Menit (<= 0.5 Jam) -->
                <button type="button" id="utilityDtCard_LTE30" onclick="setUtilityDtBucket('LTE30')"
                    class="text-left bg-amber-50/70 hover:bg-amber-50 border-2 border-amber-200 rounded-xl p-3 transition-all cursor-pointer flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            <span class="text-xs font-bold text-amber-800 uppercase tracking-wide">DT ≤ 30 Menit (0,5 Jam ke Bawah)</span>
                        </div>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span id="utilityDtCount_LTE30" class="text-2xl font-black text-amber-700">0</span>
                            <span class="text-xs font-semibold text-amber-700/80">Mesin</span>
                        </div>
                        <span id="utilityDtHours_LTE30" class="text-[11px] font-medium text-amber-700 block mt-0.5">Total DT: 0.00 Jam</span>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-1 rounded-lg bg-white/90 text-amber-700 border border-amber-200 shrink-0">Filter &rarr;</span>
                </button>

                <!-- Card 3: No DT / Tidak Terganggu -->
                <button type="button" id="utilityDtCard_NODT" onclick="setUtilityDtBucket('NODT')"
                    class="text-left bg-emerald-50/70 hover:bg-emerald-50 border-2 border-emerald-200 rounded-xl p-3 transition-all cursor-pointer flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                            <span class="text-xs font-bold text-emerald-800 uppercase tracking-wide">No DT / Tidak Terganggu</span>
                        </div>
                        <div class="mt-1 flex items-baseline gap-2">
                            <span id="utilityDtCount_NODT" class="text-2xl font-black text-emerald-700">0</span>
                            <span class="text-xs font-semibold text-emerald-700/80">Mesin</span>
                        </div>
                        <span id="utilityDtHours_NODT" class="text-[11px] font-medium text-emerald-700 block mt-0.5">0.00 Jam DT • Operasional Normal</span>
                    </div>
                    <span class="text-[10px] font-bold px-2 py-1 rounded-lg bg-white/90 text-emerald-700 border border-emerald-200 shrink-0">Filter &rarr;</span>
                </button>
            </div>

            <!-- Sub-Toolbar: Filter Tab Aktif & Show Entries -->
            <div class="flex flex-wrap items-center justify-between gap-2.5 mb-2.5 bg-slate-50/80 px-3 py-2 rounded-lg border border-slate-200">
                <div class="flex items-center gap-1.5 flex-wrap text-xs">
                    <span class="text-gray-500 font-semibold mr-1">Tampilkan:</span>
                    <button type="button" id="utilityDtTab_ALL" onclick="setUtilityDtBucket('ALL')"
                        class="px-2.5 py-1 rounded-md font-bold bg-slate-800 text-white transition cursor-pointer">
                        Semua (<span id="utilityDtTabCount_ALL">0</span>)
                    </button>
                    <button type="button" id="utilityDtTab_GT30" onclick="setUtilityDtBucket('GT30')"
                        class="px-2.5 py-1 rounded-md font-semibold text-red-700 bg-white hover:bg-red-50 border border-red-200 transition cursor-pointer">
                        DT &gt; 30 Mnt (<span id="utilityDtTabCount_GT30">0</span>)
                    </button>
                    <button type="button" id="utilityDtTab_LTE30" onclick="setUtilityDtBucket('LTE30')"
                        class="px-2.5 py-1 rounded-md font-semibold text-amber-800 bg-white hover:bg-amber-50 border border-amber-200 transition cursor-pointer">
                        DT ≤ 30 Mnt (<span id="utilityDtTabCount_LTE30">0</span>)
                    </button>
                    <button type="button" id="utilityDtTab_NODT" onclick="setUtilityDtBucket('NODT')"
                        class="px-2.5 py-1 rounded-md font-semibold text-emerald-700 bg-white hover:bg-emerald-50 border border-emerald-200 transition cursor-pointer">
                        No DT (<span id="utilityDtTabCount_NODT">0</span>)
                    </button>
                </div>

                <div class="flex items-center gap-2 text-xs">
                    <span class="text-gray-600 font-medium">Show</span>
                    <select id="pageSizeUtilityDt" onchange="changeUtilityDtPageSize(this.value)"
                        class="border border-gray-300 rounded px-2 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="all">All</option>
                    </select>
                    <span class="text-gray-600 font-medium">entries</span>
                </div>
            </div>

            <!-- Tabel Klasifikasi DT Utility -->
            <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                        <tr>
                            <th class="py-2 px-2 text-center w-10">No</th>
                            <th class="py-2 px-2.5 text-center w-20">Cabang</th>
                            <th class="py-2 px-3">Unit Mesin Utility</th>
                            <th class="py-2 px-3">Mesin Terhubung / Terdampak</th>
                            <th class="py-2 px-3 text-center whitespace-nowrap w-36">Kategori DT</th>
                            <th class="py-2 px-2.5 text-center whitespace-nowrap w-20">Tiket DT</th>
                            <th class="py-2 px-3 text-right whitespace-nowrap w-32">Durasi DT</th>
                            <th class="py-2 px-3">Kendala Utama / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="utilityDtClassificationTableBody" class="divide-y divide-gray-100 text-gray-700">
                        <!-- Dynamic Rows -->
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 px-1 text-xs text-gray-500">
                <div id="utilityDtPaginationInfo">Menampilkan 0 entri</div>
                <div id="utilityDtPaginationControls" class="flex items-center gap-1"></div>
            </div>
        </section>

        <!-- ==================== MODUL 2: SPOTLIGHT BIAYA (COST & RASIO) ==================== -->
        <section id="panelView_cost"
            class="hidden bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center font-bold">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-800">Analitik Rasio Biaya & Rekap Cost
                            Maintenance</h3>
                        <p class="text-xs text-gray-500">Rasio biaya kerusakan (DT) vs preventive (PM) & komparasi
                            bulanan</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span
                        class="text-xs font-bold px-2.5 py-1 bg-amber-50 text-amber-800 rounded-lg border border-amber-200 shadow-2xs">
                        Total Biaya: <strong class="text-amber-900 font-extrabold" id="costHeaderTotalVal">Rp 0</strong>
                    </span>
                    <span
                        class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 bg-slate-50 text-slate-700 rounded-lg border border-slate-200 shadow-2xs">
                        <span class="text-amber-700 font-bold" id="costHeaderDtPct">DT: 0%</span>
                        <span class="text-gray-300">•</span>
                        <span class="text-blue-700 font-bold" id="costHeaderPmPct">PM: 0%</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Col 1: Breakdown Kategori Biaya & Top Cost Machines (5 cols) -->
                <div class="lg:col-span-5 flex flex-col gap-3.5">
                    <!-- Kategori Pengeluaran Biaya (Injection, Printing, Mechanical, Electrical, etc.) -->
                    <div class="bg-amber-50/50 rounded-xl p-3 border border-amber-200/80">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Kategori Pengeluaran Biaya</span>
                            </div>
                            <span class="text-[10px] text-gray-400">Klik baris untuk rincian</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2.5">Kategori Biaya</th>
                                        <th class="py-1.5 px-2 text-right">Total Biaya</th>
                                        <th class="py-1.5 pr-3 text-right">Share %</th>
                                    </tr>
                                </thead>
                                <tbody id="costCategoryTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Top Mesin Penyerap Biaya Terbesar (Top Cost Machines) -->
                    <div class="bg-amber-50/50 rounded-xl p-3 border border-amber-200/80 flex-1 flex flex-col">
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Pareto Top 5 Cost Mesin</span>
                            </div>
                            <span class="text-[10px] text-amber-700 font-bold bg-amber-100/70 px-2 py-0.5 rounded border border-amber-200">Produksi</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white mb-2.5">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2 text-center w-7">No</th>
                                        <th class="py-1.5 px-2.5">Unit Mesin</th>
                                        <th class="py-1.5 px-2">Sparepart / Tindakan</th>
                                        <th class="py-1.5 pr-3 text-right">Total Biaya</th>
                                    </tr>
                                </thead>
                                <tbody id="costTopMachinesTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                        <div class="flex items-center justify-between mb-1.5">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                                <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Pareto Top 5 Cost Utility</span>
                            </div>
                            <span class="text-[10px] text-cyan-700 font-bold bg-cyan-50 px-2 py-0.5 rounded border border-cyan-200">Utility</span>
                        </div>
                        <div class="overflow-hidden rounded-lg border border-gray-200 bg-white flex-1">
                            <table class="w-full text-xs text-left border-collapse">
                                <thead class="bg-slate-100/90 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                    <tr>
                                        <th class="py-1.5 px-2 text-center w-7">No</th>
                                        <th class="py-1.5 px-2.5">Unit Mesin</th>
                                        <th class="py-1.5 px-2">Sparepart / Tindakan</th>
                                        <th class="py-1.5 pr-3 text-right">Total Biaya</th>
                                    </tr>
                                </thead>
                                <tbody id="costTopUtilityMachinesTableBody" class="divide-y divide-gray-100 text-gray-700">
                                    <!-- Dynamic Rows -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Col 2: COST TREND HISTORY Line Chart (7 cols) -->
                <div
                    class="lg:col-span-7 bg-white rounded-xl p-3.5 sm:p-4 border border-gray-200 flex flex-col">
                    <div class="flex-1 flex flex-col min-h-0">
                        <!-- Chart Header with Preset & Stats: Latest, Avg, Peak -->
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-gray-100 mb-2.5">
                            <div>
                                <span id="costTrendTitle" class="text-xs font-bold text-gray-800 uppercase tracking-wider block">Cost
                                    Trend History (Monthly)</span>
                                <span id="costTrendSubtitle" class="text-[11px] text-gray-500">Histori kurva pengeluaran biaya perbaikan &amp; target toleransi anggaran KPI</span>
                            </div>
                            <!-- Sisi Kanan: Pintasan Periode (Atas) & Stat Badges (Bawah) -->
                            <div class="flex flex-col items-end gap-1.5">
                                <!-- Pintasan Periode (Daily, Weekly, Monthly, Yearly) -->
                                <div class="inline-flex p-0.5 bg-gray-100/90 rounded-lg border border-gray-200/90 shadow-2xs h-7 items-center">
                                    <button type="button" data-preset="daily" onclick="setPeriodPreset('daily')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Daily
                                    </button>
                                    <button type="button" data-preset="weekly" onclick="setPeriodPreset('weekly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Weekly
                                    </button>
                                    <button type="button" data-preset="monthly" onclick="setPeriodPreset('monthly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-bold bg-white text-blue-700 shadow-xs rounded-md transition cursor-pointer border border-gray-200/80">
                                        Monthly
                                    </button>
                                    <button type="button" data-preset="yearly" onclick="setPeriodPreset('yearly')"
                                        class="preset-btn px-2.5 py-0.5 text-[11px] font-medium text-gray-600 hover:text-gray-900 rounded-md transition cursor-pointer">
                                        Yearly
                                    </button>
                                </div>
                                <!-- Stat Badges: Latest, Avg, Peak -->
                                <div class="flex items-center gap-1.5 sm:gap-2 text-xs">
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-gray-400 block font-medium leading-none">Latest:</span>
                                        <span id="costTrendStatLatest" class="font-bold text-amber-700 text-xs">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-gray-400 block font-medium leading-none">Avg:</span>
                                        <span id="costTrendStatAvg" class="font-bold text-slate-700 text-xs">Rp 0/H</span>
                                    </div>
                                    <div class="bg-red-50 border border-red-200 px-2 py-0.5 rounded-md text-right">
                                        <span class="text-[9px] text-red-500 block font-medium leading-none">Peak:</span>
                                        <div class="flex items-center gap-1 justify-end">
                                            <span id="costTrendStatPeak" class="font-bold text-red-600 text-xs">Rp 0</span>
                                            <span id="costTrendStatPeakDate" class="text-[9px] text-red-500 font-semibold"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Legend Items -->
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2 text-[11px]">
                            <div class="flex items-center gap-3">
                                <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                    <span class="w-3 h-1 rounded-full bg-amber-500 inline-block"></span>
                                    Biaya Maintenance (IDR)
                                </span>
                                <span class="inline-flex items-center gap-1.5 font-bold text-red-600">
                                    <span class="w-4 border-b-2 border-dashed border-red-500 inline-block"></span>
                                    Target Anggaran KPI (≤ Rp 12 Jt/H)
                                </span>
                            </div>
                            <span class="text-gray-400 italic text-[10px]">*Klik / hover titik kurva untuk rincian mesin &amp; pengeluaran terbesar</span>
                        </div>

                        <!-- Line Chart Canvas -->
                        <div class="relative w-full flex-1 min-h-[250px] sm:min-h-[280px]">
                            <canvas id="costTrendLineChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PLANT COST HIGHLIGHTS & DETAILS (GAYA RESMI GAMBAR 2 ORION MMS) -->
            <div class="mt-3 pt-2.5 border-t border-gray-100">
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <h4 class="text-xs sm:text-sm font-bold text-gray-800 tracking-tight">Plant Cost Highlights &amp; Details</h4>
                    </div>
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline-block">Rekapitulasi pengeluaran biaya perbaikan &amp; pemeliharaan 4 pabrik</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <!-- Card MMM -->
                    <div id="costPlantCard_MMM" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-blue-400 hover:shadow-xs transition">
                        <div class="h-1 bg-blue-600 w-full"></div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMM</span>
                                        <span class="text-[11px] text-gray-500">Sidoarjo</span>
                                    </div>
                                    <span id="costPlantShare_MMM" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">0% Share</span>
                                </div>
                                <div class="mt-1.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Maintenance Cost</span>
                                    <h4 id="costPlantTotal_MMM" class="text-lg font-black text-gray-900 mt-0.5">Rp 0</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-0.5 font-medium">
                                        <span id="costPlantDt_MMM">DT: Rp 0</span>
                                        <span id="costPlantPm_MMM">PM: Rp 0</span>
                                    </div>
                                </div>
                                <div class="mt-2 space-y-1.5 text-xs">
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Highest Cost Machine</span>
                                        <span id="costPlantTopMachine_MMM" class="font-bold text-gray-800 block truncate mt-0.5">-</span>
                                        <span id="costPlantTopMachineVal_MMM" class="text-[11px] text-amber-700 font-semibold block">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">🔧 Top Sparepart / Action</span>
                                        <span id="costPlantTopPart_MMM" class="font-medium text-gray-700 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantCostBreakdown('MMM')"
                                class="w-full mt-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMM Cost Breakdown</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMN -->
                    <div id="costPlantCard_MMN" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-purple-400 hover:shadow-xs transition">
                        <div class="h-1 bg-purple-600 w-full"></div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMN</span>
                                        <span class="text-[11px] text-gray-500">Nganjuk</span>
                                    </div>
                                    <span id="costPlantShare_MMN" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200">0% Share</span>
                                </div>
                                <div class="mt-1.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Maintenance Cost</span>
                                    <h4 id="costPlantTotal_MMN" class="text-lg font-black text-gray-900 mt-0.5">Rp 0</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-0.5 font-medium">
                                        <span id="costPlantDt_MMN">DT: Rp 0</span>
                                        <span id="costPlantPm_MMN">PM: Rp 0</span>
                                    </div>
                                </div>
                                <div class="mt-2 space-y-1.5 text-xs">
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Highest Cost Machine</span>
                                        <span id="costPlantTopMachine_MMN" class="font-bold text-gray-800 block truncate mt-0.5">-</span>
                                        <span id="costPlantTopMachineVal_MMN" class="text-[11px] text-purple-700 font-semibold block">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">🔧 Top Sparepart / Action</span>
                                        <span id="costPlantTopPart_MMN" class="font-medium text-gray-700 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantCostBreakdown('MMN')"
                                class="w-full mt-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMN Cost Breakdown</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMS -->
                    <div id="costPlantCard_MMS" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-amber-400 hover:shadow-xs transition">
                        <div class="h-1 bg-amber-500 w-full"></div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMS</span>
                                        <span class="text-[11px] text-gray-500">Serang</span>
                                    </div>
                                    <span id="costPlantShare_MMS" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">0% Share</span>
                                </div>
                                <div class="mt-1.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Maintenance Cost</span>
                                    <h4 id="costPlantTotal_MMS" class="text-lg font-black text-gray-900 mt-0.5">Rp 0</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-0.5 font-medium">
                                        <span id="costPlantDt_MMS">DT: Rp 0</span>
                                        <span id="costPlantPm_MMS">PM: Rp 0</span>
                                    </div>
                                </div>
                                <div class="mt-2 space-y-1.5 text-xs">
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Highest Cost Machine</span>
                                        <span id="costPlantTopMachine_MMS" class="font-bold text-gray-800 block truncate mt-0.5">-</span>
                                        <span id="costPlantTopMachineVal_MMS" class="text-[11px] text-amber-700 font-semibold block">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">🔧 Top Sparepart / Action</span>
                                        <span id="costPlantTopPart_MMS" class="font-medium text-gray-700 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantCostBreakdown('MMS')"
                                class="w-full mt-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMS Cost Breakdown</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMG -->
                    <div id="costPlantCard_MMG" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-emerald-400 hover:shadow-xs transition">
                        <div class="h-1 bg-emerald-600 w-full"></div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-1.5 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMG</span>
                                        <span class="text-[11px] text-gray-500">Malang</span>
                                    </div>
                                    <span id="costPlantShare_MMG" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">0% Share</span>
                                </div>
                                <div class="mt-1.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Maintenance Cost</span>
                                    <h4 id="costPlantTotal_MMG" class="text-lg font-black text-gray-900 mt-0.5">Rp 0</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-0.5 font-medium">
                                        <span id="costPlantDt_MMG">DT: Rp 0</span>
                                        <span id="costPlantPm_MMG">PM: Rp 0</span>
                                    </div>
                                </div>
                                <div class="mt-2 space-y-1.5 text-xs">
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Highest Cost Machine</span>
                                        <span id="costPlantTopMachine_MMG" class="font-bold text-gray-800 block truncate mt-0.5">-</span>
                                        <span id="costPlantTopMachineVal_MMG" class="text-[11px] text-emerald-700 font-semibold block">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 p-1.5 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">🔧 Top Sparepart / Action</span>
                                        <span id="costPlantTopPart_MMG" class="font-medium text-gray-700 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantCostBreakdown('MMG')"
                                class="w-full mt-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMG Cost Breakdown</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <!-- ==================== MODUL 3: SPOTLIGHT STATUS SPK & WORKFLOW ==================== -->
        <section id="panelView_spk"
            class="hidden bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-800">Status SPK & Posisi Tiket Kerja
                            Maintenance</h3>
                        <p class="text-xs text-gray-500">Pemberitahuan posisi alur tiket kerja: Open, Assignment,
                            Waiting to Close, & Closed</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span
                        class="text-xs font-bold px-2.5 py-1 bg-blue-50 text-blue-800 rounded-lg border border-blue-200 shadow-2xs">
                        Total SPK: <strong class="text-blue-900 font-extrabold" id="spkHeaderTotalVal">0 SPK</strong>
                    </span>
                    <span
                        class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 bg-slate-50 text-slate-700 rounded-lg border border-slate-200 shadow-2xs">
                        <span class="text-emerald-700 font-bold" id="spkHeaderClosedVal">0% Closed</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-amber-700 font-bold" id="spkHeaderPendingVal">0 Pending</span>
                    </span>
                </div>
            </div>

            <!-- 4 STATUS PIPELINE WORKFLOW (SESUAI ORION MMS GAMBAR 2) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <!-- Status 1: OPEN -->
                <div id="spkWorkflowCard_OPEN" onclick="toggleWorkflowStatusDetail('OPEN')"
                    class="bg-amber-50/80 hover:bg-amber-100/90 border-2 border-amber-300 hover:border-amber-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-amber-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                            </svg>
                            1. OPEN
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    </div>
                    <div class="mt-2">
                        <span id="spkCount_open" class="text-2xl font-black text-amber-800">2</span>
                        <span class="text-xs font-semibold text-gray-500 ml-1">Tiket</span>
                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] font-semibold text-gray-500">
                            <span class="text-amber-700 font-bold" id="spkCardDt_OPEN">DT: 0</span>
                            <span class="text-gray-300">•</span>
                            <span class="text-blue-700 font-bold" id="spkCardPm_OPEN">PM: 0</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-amber-900/80 mt-1 font-medium">Pekerjaan belum dikerjakan namun sudah ada
                        SPK-nya</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-amber-200/80 flex items-center justify-between text-[11px] font-bold text-amber-800 group-hover:underline">
                        <span id="spkAction_OPEN">Buka 2 Tiket Open ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 2: ASSIGNMENT -->
                <div id="spkWorkflowCard_PROSES" onclick="toggleWorkflowStatusDetail('PROSES')"
                    class="bg-blue-50/80 hover:bg-blue-100/90 border-2 border-blue-300 hover:border-blue-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-blue-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-blue-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
                            </svg>
                            2. ASSIGNMENT
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500 animate-pulse"></span>
                    </div>
                    <div class="mt-2">
                        <span id="spkCount_progress" class="text-2xl font-black text-blue-800">32</span>
                        <span class="text-xs font-semibold text-gray-500 ml-1">Tiket</span>
                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] font-semibold text-gray-500">
                            <span class="text-amber-700 font-bold" id="spkCardDt_PROSES">DT: 0</span>
                            <span class="text-gray-300">•</span>
                            <span class="text-blue-700 font-bold" id="spkCardPm_PROSES">PM: 0</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-blue-900/80 mt-1 font-medium">Menentukan siapa yang mengerjakan project
                        atau project sedang berjalan</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-blue-200/80 flex items-center justify-between text-[11px] font-bold text-blue-800 group-hover:underline">
                        <span id="spkAction_PROSES">Buka 32 Tiket Assignment ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 3: WAITING TO CLOSE -->
                <div id="spkWorkflowCard_OUTSTANDING" onclick="toggleWorkflowStatusDetail('OUTSTANDING')"
                    class="bg-purple-50/80 hover:bg-purple-100/90 border-2 border-purple-300 hover:border-purple-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-purple-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-purple-600 inline" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            3. WAITING TO CLOSE
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    </div>
                    <div class="mt-2">
                        <span id="spkCount_waiting" class="text-2xl font-black text-purple-800">33</span>
                        <span class="text-xs font-semibold text-gray-500 ml-1">Tiket</span>
                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] font-semibold text-gray-500">
                            <span class="text-amber-700 font-bold" id="spkCardDt_OUTSTANDING">DT: 0</span>
                            <span class="text-gray-300">•</span>
                            <span class="text-blue-700 font-bold" id="spkCardPm_OUTSTANDING">PM: 0</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-purple-900/80 mt-1 font-medium">Pekerjaan sudah selesai namun menunggu
                        disetujui</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-purple-200/80 flex items-center justify-between text-[11px] font-bold text-purple-800 group-hover:underline">
                        <span id="spkAction_OUTSTANDING">Buka 33 Tiket Waiting to Close ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 4: CLOSED -->
                <div id="spkWorkflowCard_CLOSED" onclick="toggleWorkflowStatusDetail('CLOSED')"
                    class="bg-emerald-50/80 hover:bg-emerald-100/90 border-2 border-emerald-400 hover:border-emerald-500 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            4. CLOSED
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    </div>
                    <div class="mt-2">
                        <span id="spkCount_closed" class="text-2xl font-black text-emerald-800">1.123</span>
                        <span class="text-xs font-semibold text-gray-500 ml-1">Tiket</span>
                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] font-semibold text-gray-500">
                            <span class="text-amber-700 font-bold" id="spkCardDt_CLOSED">DT: 0</span>
                            <span class="text-gray-300">•</span>
                            <span class="text-blue-700 font-bold" id="spkCardPm_CLOSED">PM: 0</span>
                        </div>
                    </div>
                    <p class="text-[11px] text-emerald-900/80 mt-1 font-medium">Pekerjaan sudah disetujui dan dinyatakan
                        selesai (closed)</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-emerald-200/80 flex items-center justify-between text-[11px] font-bold text-emerald-800 group-hover:underline">
                        <span id="spkAction_CLOSED">Buka 1.123 Tiket Closed ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </div>

            <!-- CONTAINER DETAIL TIKET WORKFLOW SESUAI STATUS (COLLAPSIBLE / ACCORDION) -->
            <div id="spkWorkflowDetailContainer"
                class="hidden mb-4 bg-white rounded-xl shadow-xs border border-gray-200 p-4 transition-all">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-3 border-b border-gray-200">
                    <div class="flex items-center gap-2.5">
                        <span id="workflowBadgeStatus"
                            class="px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-300">1.
                            OPEN</span>
                        <div>
                            <h4 id="workflowDetailTitle" class="text-sm font-bold text-gray-900">Rincian Tiket Status:
                                OPEN</h4>
                            <p id="workflowDetailSubtitle" class="text-xs text-gray-500">Pekerjaan belum dikerjakan
                                namun sudah ada SPK-nya</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="closeWorkflowDetail()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition cursor-pointer">
                            <span>Tutup Rincian Tiket</span>
                            <span class="font-bold text-sm leading-none">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Toolbar: Show Entries, Filter DT vs PM, & Filter Cari Tiket -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 mb-3 bg-slate-50/80 p-2.5 rounded-lg border border-slate-200">
                    <div class="flex items-center gap-3 flex-wrap">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-700 font-medium">Show</span>
                            <select id="pageSizeWorkflow" onchange="changePageSize('workflow', this.value)"
                                class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="all">All</option>
                            </select>
                            <span class="text-xs text-gray-700 font-medium">entries</span>
                        </div>

                        <!-- Filter Tab DT vs PM persis seperti Menu Cost -->
                        <div class="flex items-center bg-gray-200/80 p-0.5 rounded-lg border border-gray-300 text-xs">
                            <button type="button" id="btnWorkflowType_ALL" onclick="setWorkflowTypeFilter('ALL')"
                                class="px-2.5 py-1 rounded-md font-bold transition bg-white text-gray-900 shadow-2xs cursor-pointer">
                                Semua (<span id="workflowTypeCount_ALL">0</span>)
                            </button>
                            <button type="button" id="btnWorkflowType_DT" onclick="setWorkflowTypeFilter('DT')"
                                class="px-2.5 py-1 rounded-md font-semibold text-gray-600 hover:text-amber-800 transition cursor-pointer">
                                DT / Kerusakan (<span id="workflowTypeCount_DT">0</span>)
                            </button>
                            <button type="button" id="btnWorkflowType_PM" onclick="setWorkflowTypeFilter('PM')"
                                class="px-2.5 py-1 rounded-md font-semibold text-gray-600 hover:text-blue-800 transition cursor-pointer">
                                PM / Regular (<span id="workflowTypeCount_PM">0</span>)
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <input type="text" id="workflowSearchInput" oninput="handleWorkflowSearch(this.value)"
                                placeholder="Cari no tiket / mesin / problem..."
                                class="w-64 text-xs pl-8 pr-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 bg-white">
                            <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                        <span class="text-xs text-gray-500">Total: <strong id="workflowShowingCount"
                                class="text-gray-800">0</strong> tiket</span>
                    </div>
                </div>

                <!-- Banner header -->
                <div id="workflowTableBanner"
                    class="bg-amber-500 text-white font-bold text-center py-2 px-4 rounded-t-lg text-xs sm:text-sm uppercase tracking-wide">
                    DAFTAR TIKET WORKFLOW: 1. OPEN (BELUM DIKERJAKAN / SUDAH ADA SPK)
                </div>

                <!-- Table -->
                <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-800 text-white font-semibold">
                            <tr>
                                <th class="py-2.5 px-3 border-r border-slate-700 w-12 text-center">No</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 whitespace-nowrap w-44">No. Tiket MMS
                                </th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-24">Tanggal</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-20">Cabang</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 whitespace-nowrap">Unit Mesin</th>
                                <th class="py-2.5 px-3 border-r border-slate-700">Kategori</th>
                                <th class="py-2.5 px-3 border-r border-slate-700">Uraian Problem / Kendala</th>
                                <th class="py-2.5 px-3 border-r border-slate-700">Tindakan / Sparepart</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-right w-20 whitespace-nowrap">Jam
                                    DT</th>
                                <th class="py-2.5 px-3 text-center w-28 whitespace-nowrap">Status Tiket</th>
                            </tr>
                        </thead>
                        <tbody id="workflowTableBody" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 px-1 text-xs text-gray-600">
                    <div id="paginationInfoWorkflow">Menampilkan 0 entri</div>
                    <div id="paginationControlsWorkflow" class="flex items-center gap-1"></div>
                </div>
            </div>

            <!-- RINGKASAN PROGRESS & TIPE WORKLOAD -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Col 1: Tingkat Penyelesaian Tiket (6 cols) -->
                <div class="lg:col-span-6 bg-slate-50/80 rounded-xl p-3.5 border border-slate-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-700">Tingkat Penyelesaian (Completion Rate)</span>
                        <span id="spkCompletionPct"
                            class="text-xs font-black text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded">94.4%
                            Tuntas</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden flex mb-3">
                        <div id="spkBarClosed" class="bg-emerald-500 h-3" style="width: 94.4%"></div>
                        <div id="spkBarWaiting" class="bg-purple-500 h-3" style="width: 2.8%"></div>
                        <div id="spkBarProgress" class="bg-blue-500 h-3" style="width: 2.7%"></div>
                        <div id="spkBarOpen" class="bg-amber-500 h-3" style="width: 0.1%"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="bg-white p-2 rounded-lg border border-gray-200">
                            <span class="block text-[10px] text-gray-500">Respon Time</span>
                            <span class="block text-xs font-bold text-gray-800 mt-0.5">15 Menit</span>
                        </div>
                        <div class="bg-white p-2 rounded-lg border border-gray-200">
                            <span class="block text-[10px] text-gray-500">Rata-rata MTTR</span>
                            <span class="block text-xs font-bold text-gray-800 mt-0.5">1.8 Jam</span>
                        </div>
                        <div class="bg-white p-2 rounded-lg border border-gray-200">
                            <span class="block text-[10px] text-gray-500">Tiket Emergency</span>
                            <span class="block text-xs font-bold text-red-600 mt-0.5">8 Tiket</span>
                        </div>
                    </div>
                </div>

                <!-- Col 2: Komposisi Tipe Tiket (6 cols) -->
                <div class="lg:col-span-6 bg-slate-50/80 rounded-xl p-3.5 border border-slate-200">
                    <span class="text-xs font-bold text-gray-700 block mb-2">Komposisi Workload Tiket (Sesuai Dashboard
                        MMS):</span>
                    <div class="space-y-2 text-xs">
                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-blue-700">Maintenance Mesin (DT & PM)</span>
                                <span class="text-gray-800">1.092 Tiket (91.8%)</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: 91.8%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-amber-700">Workshop & Fabrikasi Bengkel</span>
                                <span class="text-gray-800">85 Tiket (7.1%)</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                <div class="bg-amber-500 h-2 rounded-full" style="width: 7.1%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between font-semibold mb-1">
                                <span class="text-indigo-700">Project & Modifikasi Mesin</span>
                                <span class="text-gray-800">13 Tiket (1.1%)</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                                <div class="bg-indigo-600 h-2 rounded-full" style="width: 1.1%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PLANT SPK PERFORMANCE & HIGHLIGHTS (GAYA RESMI GAMBAR 2) -->
            <div class="mt-4 pt-4 border-t border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                        <h4 class="text-xs sm:text-sm font-bold text-gray-800 tracking-tight">Plant SPK Performance &amp; Highlights</h4>
                    </div>
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline-block">Realisasi penuntasan tiket kerja SPK per cabang pabrik</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <!-- Card MMM -->
                    <div id="spkPlantCard_MMM" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-blue-400 hover:shadow-xs transition">
                        <div class="h-1 bg-blue-600 w-full"></div>
                        <div class="p-3.5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMM</span>
                                        <span class="text-[11px] text-gray-500">Sidoarjo</span>
                                    </div>
                                    <span id="spkPlantRate_MMM" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">0% Closed</span>
                                </div>
                                <div class="mt-2.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Tiket SPK</span>
                                    <h4 id="spkPlantTotal_MMM" class="text-lg font-black text-gray-900 mt-0.5">0 SPK</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-1 font-medium">
                                        <span id="spkPlantClosed_MMM">Closed: 0</span>
                                        <span id="spkPlantPending_MMM" class="text-amber-600 font-bold">Pending: 0</span>
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2 text-xs">
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Tiket Butuh Tindakan</span>
                                        <span id="spkPlantPendingDetail_MMM" class="font-bold text-amber-700 block truncate mt-0.5">0 Open • 0 Assignment</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚙️ Mesin Terbanyak Tiket SPK</span>
                                        <span id="spkPlantTopMachine_MMM" class="font-medium text-gray-800 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantSpkBreakdown('MMM')"
                                class="w-full mt-3 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMM SPK Details</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMN -->
                    <div id="spkPlantCard_MMN" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-purple-400 hover:shadow-xs transition">
                        <div class="h-1 bg-purple-600 w-full"></div>
                        <div class="p-3.5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMN</span>
                                        <span class="text-[11px] text-gray-500">Nganjuk</span>
                                    </div>
                                    <span id="spkPlantRate_MMN" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200">0% Closed</span>
                                </div>
                                <div class="mt-2.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Tiket SPK</span>
                                    <h4 id="spkPlantTotal_MMN" class="text-lg font-black text-gray-900 mt-0.5">0 SPK</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-1 font-medium">
                                        <span id="spkPlantClosed_MMN">Closed: 0</span>
                                        <span id="spkPlantPending_MMN" class="text-amber-600 font-bold">Pending: 0</span>
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2 text-xs">
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Tiket Butuh Tindakan</span>
                                        <span id="spkPlantPendingDetail_MMN" class="font-bold text-amber-700 block truncate mt-0.5">0 Open • 0 Assignment</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚙️ Mesin Terbanyak Tiket SPK</span>
                                        <span id="spkPlantTopMachine_MMN" class="font-medium text-gray-800 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantSpkBreakdown('MMN')"
                                class="w-full mt-3 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMN SPK Details</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMS -->
                    <div id="spkPlantCard_MMS" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-amber-400 hover:shadow-xs transition">
                        <div class="h-1 bg-amber-500 w-full"></div>
                        <div class="p-3.5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMS</span>
                                        <span class="text-[11px] text-gray-500">Serang</span>
                                    </div>
                                    <span id="spkPlantRate_MMS" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">0% Closed</span>
                                </div>
                                <div class="mt-2.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Tiket SPK</span>
                                    <h4 id="spkPlantTotal_MMS" class="text-lg font-black text-gray-900 mt-0.5">0 SPK</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-1 font-medium">
                                        <span id="spkPlantClosed_MMS">Closed: 0</span>
                                        <span id="spkPlantPending_MMS" class="text-amber-600 font-bold">Pending: 0</span>
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2 text-xs">
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Tiket Butuh Tindakan</span>
                                        <span id="spkPlantPendingDetail_MMS" class="font-bold text-amber-700 block truncate mt-0.5">0 Open • 0 Assignment</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚙️ Mesin Terbanyak Tiket SPK</span>
                                        <span id="spkPlantTopMachine_MMS" class="font-medium text-gray-800 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantSpkBreakdown('MMS')"
                                class="w-full mt-3 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMS SPK Details</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>

                    <!-- Card MMG -->
                    <div id="spkPlantCard_MMG" class="bg-white rounded-xl border border-gray-200 shadow-2xs overflow-hidden flex flex-col justify-between hover:border-emerald-400 hover:shadow-xs transition">
                        <div class="h-1 bg-emerald-600 w-full"></div>
                        <div class="p-3.5 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 text-sm">MMG</span>
                                        <span class="text-[11px] text-gray-500">Malang</span>
                                    </div>
                                    <span id="spkPlantRate_MMG" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">0% Closed</span>
                                </div>
                                <div class="mt-2.5">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Total Tiket SPK</span>
                                    <h4 id="spkPlantTotal_MMG" class="text-lg font-black text-gray-900 mt-0.5">0 SPK</h4>
                                    <div class="flex items-center justify-between text-[11px] text-gray-500 mt-1 font-medium">
                                        <span id="spkPlantClosed_MMG">Closed: 0</span>
                                        <span id="spkPlantPending_MMG" class="text-amber-600 font-bold">Pending: 0</span>
                                    </div>
                                </div>
                                <div class="mt-3 space-y-2 text-xs">
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚠️ Tiket Butuh Tindakan</span>
                                        <span id="spkPlantPendingDetail_MMG" class="font-bold text-amber-700 block truncate mt-0.5">0 Open • 0 Assignment</span>
                                    </div>
                                    <div class="bg-slate-50 p-2 rounded-lg border border-slate-100">
                                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">⚙️ Mesin Terbanyak Tiket SPK</span>
                                        <span id="spkPlantTopMachine_MMG" class="font-medium text-gray-800 block truncate mt-0.5">-</span>
                                    </div>
                                </div>
                            </div>
                            <button type="button" onclick="openPlantSpkBreakdown('MMG')"
                                class="w-full mt-3 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg flex items-center justify-between px-3 transition cursor-pointer shadow-xs">
                                <span>View MMG SPK Details</span>
                                <span>&gt;</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <!-- ==================== MODUL 4: SPOTLIGHT DATA PROJECT ==================== -->
        <section id="panelView_prj"
            class="hidden bg-white rounded-xl shadow-xs border border-gray-200 p-3.5 sm:p-4 mt-3">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-2.5 border-b border-gray-100 mb-3">
                <div class="flex items-center gap-2.5">
                    <div
                        class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-800">Monitoring Data Project Maintenance &
                            Upgrading</h3>
                        <p class="text-xs text-gray-500">Pemberitahuan posisi status proyek: Open, Assignment,
                            Waiting to Close, & Closed</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span
                        class="text-xs font-bold px-2.5 py-1 bg-indigo-50 text-indigo-800 rounded-lg border border-indigo-200 shadow-2xs">
                        Total Proyek: <strong class="text-indigo-900 font-extrabold" id="prjHeaderTotalVal">13 Proyek</strong>
                    </span>
                    <span
                        class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 bg-slate-50 text-slate-700 rounded-lg border border-slate-200 shadow-2xs">
                        <span class="text-emerald-700 font-bold" id="prjHeaderCompletedVal">8 Selesai</span>
                        <span class="text-slate-300">•</span>
                        <span class="text-amber-700 font-bold" id="prjHeaderActiveVal">5 Berjalan</span>
                    </span>
                </div>
            </div>

            <!-- 4 STATUS PIPELINE PROJECT (SESUAI WORKFLOW MMS: OPEN, ASSIGNMENT, WAITING TO CLOSE, CLOSED) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <!-- Status 1: 1. OPEN (WARNA KUNING) -->
                <div id="prjCard_open" onclick="toggleProjectStatusDetail('OPEN')"
                    class="bg-amber-50/80 hover:bg-amber-100/90 border-2 border-amber-300 hover:border-amber-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-amber-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                            </svg>
                            1. OPEN
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                    </div>
                    <div class="mt-2 text-center sm:text-left">
                        <span id="prjCount_open" class="text-2xl font-black text-amber-800">1 Proyek</span>
                    </div>
                    <p class="text-[11px] text-amber-900/80 mt-1 font-medium">Proyek belum dikerjakan namun sudah ada
                        perencanaannya / SPK</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-amber-200/80 flex items-center justify-between text-[11px] font-bold text-amber-800 group-hover:underline">
                        <span id="prjAction_open">Buka 1 Proyek Open ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 2: 2. ASSIGNMENT (WARNA BIRU) -->
                <div id="prjCard_progress" onclick="toggleProjectStatusDetail('PROSES')"
                    class="bg-blue-50/80 hover:bg-blue-100/90 border-2 border-blue-300 hover:border-blue-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-blue-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-blue-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z" />
                            </svg>
                            2. ASSIGNMENT
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500 animate-pulse"></span>
                    </div>
                    <div class="mt-2 text-center sm:text-left">
                        <span id="prjCount_progress" class="text-2xl font-black text-blue-800">3 Proyek</span>
                    </div>
                    <p class="text-[11px] text-blue-900/80 mt-1 font-medium">Menentukan siapa yang mengerjakan project
                        atau project sedang berjalan</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-blue-200/80 flex items-center justify-between text-[11px] font-bold text-blue-800 group-hover:underline">
                        <span id="prjAction_progress">Buka 3 Proyek Assignment ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 3: 3. WAITING TO CLOSE (WARNA UNGU) -->
                <div id="prjCard_outstanding" onclick="toggleProjectStatusDetail('OUTSTANDING')"
                    class="bg-purple-50/80 hover:bg-purple-100/90 border-2 border-purple-300 hover:border-purple-400 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-purple-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-purple-600 inline" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            3. WAITING TO CLOSE
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span>
                    </div>
                    <div class="mt-2 text-center sm:text-left">
                        <span id="prjCount_outstanding" class="text-2xl font-black text-purple-800">1 Proyek</span>
                    </div>
                    <p class="text-[11px] text-purple-900/80 mt-1 font-medium">Pekerjaan proyek sudah selesai namun
                        menunggu disetujui</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-purple-200/80 flex items-center justify-between text-[11px] font-bold text-purple-800 group-hover:underline">
                        <span id="prjAction_outstanding">Buka 1 Proyek Waiting to Close ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>

                <!-- Status 4: 4. CLOSED (WARNA HIJAU) -->
                <div id="prjCard_completed" onclick="toggleProjectStatusDetail('SELESAI')"
                    class="bg-emerald-50/80 hover:bg-emerald-100/90 border-2 border-emerald-400 hover:border-emerald-500 rounded-xl p-3 flex flex-col justify-between cursor-pointer transition-all hover:shadow-md hover:-translate-y-0.5 group">
                    <div class="flex items-center justify-between">
                        <span
                            class="text-xs font-bold text-emerald-800 uppercase tracking-wide flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 inline" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                    clip-rule="evenodd" />
                            </svg>
                            4. CLOSED
                        </span>
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    </div>
                    <div class="mt-2 text-center sm:text-left">
                        <span id="prjCount_completed" class="text-2xl font-black text-emerald-800">8 Proyek</span>
                    </div>
                    <p class="text-[11px] text-emerald-900/80 mt-1 font-medium">Proyek sudah disetujui dan dinyatakan
                        selesai (closed)</p>
                    <div
                        class="mt-2.5 pt-2 border-t border-emerald-200/80 flex items-center justify-between text-[11px] font-bold text-emerald-800 group-hover:underline">
                        <span id="prjAction_completed">Buka 8 Proyek Closed ▼</span>
                        <span>&rarr;</span>
                    </div>
                </div>
            </div>

            <!-- CONTAINER DETAIL PROYEK WORKFLOW SESUAI STATUS (COLLAPSIBLE / ACCORDION) -->
            <div id="prjWorkflowDetailContainer"
                class="hidden mb-4 bg-white rounded-xl shadow-xs border border-gray-200 p-4 transition-all">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 mb-3 border-b border-gray-200">
                    <div class="flex items-center gap-2.5">
                        <span id="prjWorkflowBadgeStatus"
                            class="px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider bg-indigo-100 text-indigo-800 border border-indigo-300">SEMUA
                            PROYEK</span>
                        <div>
                            <h4 id="prjWorkflowDetailTitle" class="text-sm font-bold text-gray-900">Rincian Seluruh
                                Proyek Maintenance & Upgrading</h4>
                            <p id="prjWorkflowDetailSubtitle" class="text-xs text-gray-500">Klik baris proyek untuk
                                melihat lembar sasaran objektif, milestone, dan dampak efisiensi</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleProjectStatusDetail('ALL')"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 transition cursor-pointer">
                            <span>Tampilkan Semua Proyek</span>
                        </button>
                        <button type="button" onclick="closePrjWorkflowDetail()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 hover:bg-gray-200 text-gray-700 transition cursor-pointer">
                            <span>Tutup Rincian</span>
                            <span class="font-bold text-sm leading-none">&times;</span>
                        </button>
                    </div>
                </div>

                <!-- Toolbar: Show Entries & Filter Cari Proyek -->
                <div
                    class="flex flex-wrap items-center justify-between gap-3 mb-3 bg-slate-50/80 p-2.5 rounded-lg border border-slate-200">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-700 font-medium">Show</span>
                        <select id="pageSizePrjWorkflow" onchange="changePageSize('prj', this.value)"
                            class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="all">All</option>
                        </select>
                        <span class="text-xs text-gray-700 font-medium">entries</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="relative">
                            <input type="text" id="prjSearchInput" oninput="handlePrjSearch(this.value)"
                                placeholder="Cari kode / nama proyek / PIC..."
                                class="w-64 text-xs pl-8 pr-3 py-1.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-indigo-500 bg-white">
                            <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2" fill="none" stroke="currentColor"
                                stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                        <span class="text-xs text-gray-500">Total: <strong id="prjWorkflowShowingCount"
                                class="text-gray-800">0</strong> proyek</span>
                    </div>
                </div>

                <!-- Banner header -->
                <div id="prjWorkflowTableBanner"
                    class="bg-indigo-600 text-white font-bold text-center py-2 px-4 rounded-t-lg text-xs sm:text-sm uppercase tracking-wide">
                    DAFTAR SELURUH PROYEK STRATEGIS MAINTENANCE & UPGRADING
                </div>

                <!-- Table -->
                <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-800 text-white font-semibold">
                            <tr>
                                <th class="py-2.5 px-3 border-r border-slate-700 w-12 text-center">No</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-20">Cabang</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 whitespace-nowrap w-36">Kode Proyek
                                </th>
                                <th class="py-2.5 px-3 border-r border-slate-700">Nama Proyek & Deskripsi Rinci</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 w-24">Kategori</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 whitespace-nowrap">PIC / Tim Pelaksana
                                </th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-28">Progress</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-28">Status</th>
                                <th class="py-2.5 px-3 border-r border-slate-700 text-center w-24 whitespace-nowrap">
                                    Target</th>
                                <th class="py-2.5 px-3 text-center w-20 whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="prjWorkflowTableBody" class="divide-y divide-gray-200"></tbody>
                    </table>
                </div>

                <!-- Pagination footer -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 px-1 text-xs text-gray-600">
                    <div id="paginationInfoPrj">Menampilkan 0 entri</div>
                    <div id="paginationControlsPrj" class="flex items-center gap-1"></div>
                </div>
            </div>
            <!-- OVERVIEW PROJECT STRATEGIS -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <div
                    class="lg:col-span-5 bg-slate-50/90 rounded-xl p-3.5 border border-slate-200 flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-bold text-gray-700 block mb-1">Rata-rata Progress Keseluruhan:</span>
                        <div class="flex items-baseline gap-2 mb-1.5">
                            <span id="prjAvgProgress" class="text-3xl font-black text-indigo-600">82.3%</span>
                            <span class="text-xs font-semibold text-gray-500">Terselesaikan</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden mb-3">
                            <div id="prjAvgProgressBar"
                                class="bg-indigo-600 h-2.5 rounded-full transition-all duration-500"
                                style="width: 82.3%"></div>
                        </div>
                        <p class="text-xs text-gray-600 bg-white p-2.5 rounded-lg border border-gray-200">
                            <strong>Dampak Efisiensi:</strong> Pemasangan central chiller & servo drive berhasil
                            memangkas jam breakdown lini Injection hingga <strong>35%</strong>.
                        </p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-slate-200 text-xs">
                        <span class="font-bold text-gray-700 block mb-1">Sebaran Proyek per Cabang:</span>
                        <div id="prjBranchDistribution"
                            class="flex flex-wrap justify-between gap-1 text-gray-600 font-medium">
                            <span>MMM Sidoarjo: <strong>8 Proyek</strong></span>
                            <span>MMG Gresik: <strong>2 Proyek</strong></span>
                            <span>MMS Serang: <strong>2 Proyek</strong></span>
                            <span>MMN Ngoro: <strong>1 Proyek</strong></span>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-7 bg-white rounded-xl p-3.5 border border-gray-200">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Highlight Proyek Utama
                            (Klik untuk Detail):</span>
                        <span class="text-[11px] text-indigo-600 font-semibold cursor-pointer hover:underline"
                            onclick="toggleProjectStatusDetail('ALL')">Lihat Semua →</span>
                    </div>
                    <div id="prjHighlightList" class="space-y-2 text-xs">
                        <!-- Populated dynamically via renderHighlightProjects() -->
                    </div>
                </div>
            </div>

        </section>



        <!-- ====================================================================== -->
        <!-- COLLAPSIBLE DETAIL ACCORDIONS (DEFAULT TERTUTUP - 100% 1 LAYAR NYAMAN) -->
        <!-- ====================================================================== -->

        <!-- DETAIL 1: TABEL DOWNTIME (TOP 5 + REKAP JAM DT) -->
        <div id="dtDetailContainer" class="hidden mt-4 space-y-4">
            <div
                class="bg-red-50 border border-red-200 rounded-lg p-2.5 flex items-center justify-between text-xs text-red-800">
                <span class="font-medium">📋 Rincian Log Rekap Downtime Seluruh Unit Mesin
                    <button type="button" onclick="toggleDetailTable('dt')"
                        class="text-red-700 font-bold hover:underline cursor-pointer">Tutup Detail ▲</button>
            </div>



            <!-- BAGIAN 2: TABEL REKAP DOWNTIME MESIN (JAM) -->
            <div class="bg-white rounded-xl shadow-xs border border-gray-200 p-4">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-700 font-medium">Show</span>
                        <select id="pageSizeDt" onchange="changePageSize('dt', this.value)"
                            class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="all">All</option>
                        </select>
                        <span class="text-xs text-gray-700 font-medium">entries</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs text-gray-500">Urutan: <strong class="text-gray-700">Total Jam Downtime
                                Tertinggi → Terendah</strong></span>
                        <span class="text-[11px] bg-gray-100 text-gray-600 px-2.5 py-1 rounded font-medium">Satuan: Jam
                            (Klik baris untuk detail log)</span>
                    </div>
                </div>
                <div class="mms-banner-yellow font-bold text-center py-2 px-4 rounded-t-lg text-sm uppercase">Rekap
                    Downtime Mesin (Jam)</div>
                <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                    <table class="w-full text-xs sm:text-sm text-left border-collapse">
                        <thead class="mms-thead-blue">
                            <tr>
                                <th class="py-2.5 px-3 border-r border-blue-400/40 w-12 text-center">No</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-20">Cabang</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40 whitespace-nowrap">Kode Mesin</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40">Nama / Spesifikasi Unit</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40">Kategori</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40 text-right whitespace-nowrap">
                                    Downtime (Jam)</th>
                                <th class="py-2.5 px-3 border-r border-blue-400/40 text-right whitespace-nowrap">PM
                                    (Jam)</th>
                                <th class="py-2.5 px-3 text-right font-bold bg-[#365fa8] whitespace-nowrap">Total Jam
                                </th>
                            </tr>
                        </thead>
                        <tbody id="dtHoursTableBody" class="divide-y divide-gray-200"></tbody>
                        <tfoot id="dtHoursTableFoot"
                            class="bg-slate-100 font-bold text-gray-800 border-t-2 border-gray-300"></tfoot>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3.5 px-1 text-xs text-gray-600">
                    <div id="paginationInfoDt">Menampilkan 0 entri</div>
                    <div id="paginationControlsDt" class="flex items-center gap-1"></div>
                </div>
            </div>
        </div>

        <!-- DETAIL 2: TABEL BIAYA MAINTENANCE (COST) -->
        <div id="costDetailContainer" class="hidden mt-4 bg-white rounded-xl shadow-xs border border-gray-200 p-4">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                <span class="text-xs font-bold text-amber-800">📋 Rincian Lengkap Biaya Pemeliharaan & Detail Problem
                    Perbaikan</span>
                <button type="button" onclick="toggleDetailTable('cost')"
                    class="text-amber-700 font-bold text-xs hover:underline cursor-pointer">Tutup Rincian Biaya
                    ▲</button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-700 font-medium">Show</span>
                    <select id="pageSizeCost" onchange="changePageSize('cost', this.value)"
                        class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="all">All</option>
                    </select>
                    <span class="text-xs text-gray-700 font-medium">entries</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-gray-500">Urutan: <strong class="text-gray-700">Total Cost Terbesar →
                            Terkecil</strong></span>
                    <span class="text-[11px] bg-gray-100 text-gray-600 px-2.5 py-0.5 rounded font-medium">Satuan: Rupiah
                        (IDR) • Dilengkapi Rincian Problem & Spare Part</span>
                </div>
            </div>
            <div class="mms-banner-yellow font-bold text-center py-2 px-4 rounded-t-lg text-sm uppercase">
                Rekap Cost Maintenance (IDR) & Detail Problem Perbaikan
            </div>
            <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                <table class="w-full text-xs sm:text-sm text-left border-collapse">
                    <thead class="mms-thead-blue">
                        <tr>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 w-12 text-center">No</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-20">Cabang</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 whitespace-nowrap">Kode Mesin</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">Nama / Spesifikasi Unit</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">Kategori</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-right whitespace-nowrap">Cost DT
                                Perbaikan</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-right whitespace-nowrap">Cost
                                Preventive (PM)</th>
                            <th
                                class="py-2.5 px-3 border-r border-blue-400/40 text-right font-bold bg-[#365fa8] whitespace-nowrap">
                                Total Cost (IDR)</th>
                            <th class="py-2.5 px-3 min-w-[280px]">Alasan / Detail Problem Perbaikan & Spare Part</th>
                        </tr>
                    </thead>
                    <tbody id="costTableBody" class="divide-y divide-gray-200"></tbody>
                    <tfoot id="costTableFoot" class="bg-slate-100 font-bold text-gray-800 border-t-2 border-gray-300">
                    </tfoot>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3.5 px-1 text-xs text-gray-600">
                <div id="paginationInfoCost">Menampilkan 0 entri</div>
                <div id="paginationControlsCost" class="flex items-center gap-1"></div>
            </div>
        </div>

        <!-- DETAIL 3: TABEL SPK PER MESIN -->
        <div id="spkDetailContainer" class="hidden mt-4 bg-white rounded-xl shadow-xs border border-gray-200 p-4">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                <span class="text-xs font-bold text-blue-800">📋 Rincian Realisasi SPK & Posisi Tiket Kerja per
                    Mesin</span>
                <button type="button" onclick="toggleDetailTable('spk')"
                    class="text-blue-700 font-bold text-xs hover:underline cursor-pointer">Tutup Rincian SPK ▲</button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-700 font-medium">Show</span>
                    <select id="pageSizeSpk" onchange="changePageSize('spk', this.value)"
                        class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="all">All</option>
                    </select>
                    <span class="text-xs text-gray-700 font-medium">entries</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-gray-500">Perbandingan: <strong class="text-gray-700">SPK Perbaikan (DT)
                            vs SPK Preventive (PM)</strong></span>
                    <span class="text-xs text-gray-500">Total: <strong id="showingCount">0</strong> entri mesin</span>
                </div>
            </div>
            <div class="mms-banner-yellow font-bold text-center py-2 px-4 rounded-t-lg text-sm uppercase">Jumlah
                Realisasi SPK per Mesin</div>
            <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                <table class="w-full text-xs sm:text-sm text-left border-collapse">
                    <thead class="mms-thead-blue">
                        <tr>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 w-12 text-center">No</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-20">Cabang</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 whitespace-nowrap">Kode Mesin</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">Nama / Spesifikasi Unit</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">Kategori</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center whitespace-nowrap">Jumlah SPK
                                DT</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center whitespace-nowrap">Jumlah SPK
                                PM</th>
                            <th class="py-2.5 px-3 text-center font-bold bg-[#365fa8] whitespace-nowrap">Total SPK</th>
                        </tr>
                    </thead>
                    <tbody id="spkTableBody" class="divide-y divide-gray-200"></tbody>
                    <tfoot id="spkTableFoot" class="bg-slate-100 font-bold text-gray-800 border-t-2 border-gray-300">
                    </tfoot>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3.5 px-1 text-xs text-gray-600">
                <div id="paginationInfoSpk">Menampilkan 0 entri</div>
                <div id="paginationControlsSpk" class="flex items-center gap-1"></div>
            </div>
        </div>

        <!-- DETAIL 4: TABEL DATA PROJECT LENGKAP -->
        <div id="prjDetailContainer" class="hidden mt-4 bg-white rounded-xl shadow-xs border border-gray-200 p-4">
            <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100">
                <span class="text-xs font-bold text-indigo-800">📋 Rincian 13 Proyek Maintenance, Modifikasi &
                    Upgrading</span>
                <button type="button" onclick="toggleDetailTable('prj')"
                    class="text-indigo-700 font-bold text-xs hover:underline cursor-pointer">Tutup Daftar Proyek
                    ▲</button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-700 font-medium">Show</span>
                    <select id="pageSizePrj" onchange="changePageSize('prj', this.value)"
                        class="border border-sky-400 focus:ring-1 focus:ring-sky-500 rounded px-2.5 py-1 text-xs bg-white text-gray-800 font-semibold cursor-pointer shadow-2xs">
                        <option value="10" selected>10</option>
                        <option value="25">25</option>
                        <option value="all">All</option>
                    </select>
                    <span class="text-xs text-gray-700 font-medium">entries</span>
                </div>
                <div class="text-xs text-gray-500">Total: <strong id="prjShowingCount">13</strong> proyek terdaftar
                </div>
            </div>
            <div class="mms-banner-yellow font-bold text-center py-2 px-4 rounded-t-lg text-sm uppercase">
                Daftar Proyek Maintenance, Upgrading & Modifikasi
            </div>
            <div class="overflow-x-auto border border-t-0 border-gray-200 rounded-b-lg">
                <table class="w-full text-xs sm:text-sm text-left border-collapse">
                    <thead class="mms-thead-blue">
                        <tr>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 w-12 text-center">No</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-20">Cabang</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 whitespace-nowrap">Kode Proyek</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 min-w-[220px]">Nama Proyek & Scope
                                Pekerjaan</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">Kategori</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40">PIC Teknisi</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-28">Progress</th>
                            <th class="py-2.5 px-3 border-r border-blue-400/40 text-center w-24">Status</th>
                            <th class="py-2.5 px-3 text-center whitespace-nowrap">Target Selesai</th>
                        </tr>
                    </thead>
                    <tbody id="prjTableBody" class="divide-y divide-gray-200"></tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3.5 px-1 text-xs text-gray-600">
                <div id="paginationInfoPrj">Menampilkan 0 entri</div>
                <div id="paginationControlsPrj" class="flex items-center gap-1"></div>
            </div>
        </div>
    </main>

    <!-- Footer (Menyerupai MMS Footer) -->
    <footer class="bg-white border-t border-gray-200 py-3 px-4 sm:px-6 lg:px-8 mt-4 text-xs text-gray-500">
        <div class="w-full flex flex-col sm:flex-row items-center justify-between gap-2">
            <div>
                Copyright © 2026 <strong class="text-gray-800">PT Mitra Mulia Makmur (MMM Plastic)</strong>. All rights
                reserved.
            </div>
            <div class="bg-gray-100 px-3 py-1 rounded text-gray-700 font-medium">
                MMM Management System • Prototype MtD v1.0
            </div>
        </div>
    </footer>

    <!-- ====================================================================== -->
    <!-- MODAL RINCIAN STATUS MESIN PER PABRIK & KATEGORI (RUNNING / BREAKDOWN / NO ORDER) -->
    <!-- ====================================================================== -->
    <div id="breakdownMachinesModal" onclick="closeBreakdownMachinesOnBackdrop(event)"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden   flex items-center justify-center p-3 sm:p-5 transition-opacity duration-200">
        <div
            class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-6xl max-h-[88vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <!-- Modal Header -->
            <div id="breakdownModalHeader"
                class="p-4 sm:p-5 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-red-50/60">
                <div class="flex items-center gap-2.5">
                    <div id="breakdownModalIcon"
                        class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center font-bold text-sm shadow-2xs">
                        ⚠️
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="breakdownModalTitle" class="text-base sm:text-lg font-bold text-gray-800">Daftar
                                Mesin Breakdown</h3>
                            <span id="breakdownModalCountBadge"
                                class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">4
                                Mesin</span>
                        </div>
                        <p id="breakdownModalSubtitle" class="text-xs text-gray-500 mt-0.5">Unit mesin yang sedang dalam
                            penanganan perbaikan teknisi</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text" id="breakdownModalSearch" oninput="filterMachineStatusModal(this.value)"
                        placeholder="Cari kode / nama mesin..."
                        class="px-3 py-1.5 text-xs bg-white border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/40 w-44 sm:w-56">
                    <button type="button" onclick="closeBreakdownMachinesModal()"
                        class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer shadow-xs shrink-0">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body Table -->
            <div class="overflow-y-auto p-4 sm:p-5 flex-1">
                <div class="overflow-hidden rounded-xl border border-gray-200 shadow-2xs">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead
                            class="bg-slate-100/90 text-gray-700 font-semibold text-[11px] uppercase border-b border-gray-200">
                            <tr>
                                <th class="py-2.5 px-3 text-center w-12">No</th>
                                <th class="py-2.5 px-3">Kode Mesin</th>
                                <th class="py-2.5 px-3">Nama Unit Mesin</th>
                                <th id="breakdownModalCol4Header" class="py-2.5 px-3">Masalah Utama / Tiket SPK</th>
                                <th class="py-2.5 px-3 text-right">Downtime MtD</th>
                                <th class="py-2.5 pr-4 pl-2 text-center w-28">Status</th>
                            </tr>
                        </thead>
                        <tbody id="breakdownModalTableBody" class="divide-y divide-gray-100 text-gray-800">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-3 bg-gray-50 border-t border-gray-200 flex items-center justify-between gap-2">
                <span id="breakdownModalFooterHint" class="text-xs text-gray-500 italic">Klik baris mesin untuk melihat catatan riwayat tiket perbaikan lengkap</span>
                <button type="button" onclick="closeBreakdownMachinesModal()"
                    class="px-4 py-1.5 bg-gray-800 hover:bg-gray-900 text-white font-semibold text-xs rounded-lg transition cursor-pointer shadow-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- MODAL DEEP-DIVE BREAKDOWN CABANG PABRIK (GAYA RESMI GAMBAR 1 MMM) -->
    <!-- ====================================================================== -->
    <div id="plantCostBreakdownModal" onclick="closePlantCostModalOnBackdrop(event)"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-2.5 sm:p-5 transition-opacity duration-200">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-7xl max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <!-- Modal Header (Gaya Resmi MMM) -->
            <div class="p-3.5 sm:p-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <span id="plantModalBranchBadge" class="px-2.5 py-1 rounded-lg text-xs sm:text-sm font-black bg-blue-600 text-white shadow-xs">MMM</span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 id="plantModalTitle" class="text-sm sm:text-base font-bold text-gray-900 tracking-tight">Cost &amp; Maintenance Breakdown — MMM (Sidoarjo)</h3>
                            <span id="plantModalShareBadge" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">56.0% Share</span>
                        </div>
                        <p id="plantModalSubtitle" class="text-[11px] text-gray-500">Rincian performa pengeluaran biaya pemeliharaan, kategori masalah &amp; tren harian pabrik</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold px-3 py-1 bg-amber-50 text-amber-800 rounded-lg border border-amber-200 shadow-2xs">
                        Total Biaya: <strong id="plantModalTotalVal" class="text-amber-900 font-extrabold">Rp 0</strong>
                    </span>
                    <button type="button" onclick="closePlantCostBreakdownModal()"
                        class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer shadow-xs">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="flex-1 overflow-y-auto p-3.5 sm:p-5 space-y-4 bg-slate-50/50">
                <!-- 2 Columns Layout: Left Tables (5 cols) & Right Plant Trend Chart (7 cols) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    <!-- Sisi Kiri: 5 cols -->
                    <div class="lg:col-span-5 flex flex-col justify-between gap-3">
                        <!-- Card 1: Rasio DT vs PM Pabrik Ini -->
                        <div class="bg-amber-50/60 rounded-xl p-3 border border-amber-200/80 bg-white">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-bold text-amber-900 uppercase tracking-wider">Komposisi Pengeluaran Pabrik</span>
                                <span id="plantModalPeriodBadge" class="text-[10px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded">01 - 10 Nov 2026</span>
                            </div>
                            <div class="flex justify-between text-xs font-semibold mb-1">
                                <span class="text-amber-800">DT (Kerusakan): <span id="plantModalDtPct">0%</span></span>
                                <span class="text-blue-700">PM (Perawatan): <span id="plantModalPmPct">0%</span></span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2.5 flex overflow-hidden">
                                <div id="plantModalDtBar" class="bg-amber-500 h-2.5 transition-all duration-300" style="width: 50%"></div>
                                <div id="plantModalPmBar" class="bg-blue-500 h-2.5 transition-all duration-300" style="width: 50%"></div>
                            </div>
                            <div class="flex justify-between text-[11px] text-gray-500 mt-1 font-medium">
                                <span id="plantModalDtVal">DT: Rp 0</span>
                                <span id="plantModalPmVal">PM: Rp 0</span>
                            </div>
                        </div>

                        <!-- Card 2: Kategori Biaya di Pabrik Ini -->
                        <div class="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-amber-600"></span>
                                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Kategori Pengeluaran Pabrik</span>
                                </div>
                                <span class="text-[10px] text-gray-400">Klik baris untuk rincian</span>
                            </div>
                            <div class="overflow-hidden rounded-lg border border-gray-200">
                                <table class="w-full text-xs text-left border-collapse">
                                    <thead class="bg-slate-100 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                        <tr>
                                            <th class="py-1.5 px-2.5">Kategori</th>
                                            <th class="py-1.5 px-2 text-right">Biaya (IDR)</th>
                                            <th class="py-1.5 pr-3 text-right">Share %</th>
                                        </tr>
                                    </thead>
                                    <tbody id="plantModalCategoryTableBody" class="divide-y divide-gray-100 text-gray-700">
                                        <!-- Dynamic Rows -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Card 3: Top Mesin Paling Boros di Pabrik Ini -->
                        <div class="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                            <div class="flex items-center justify-between mb-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wider">Top 5 Mesin Penyerap Biaya</span>
                                </div>
                                <span class="text-[10px] text-gray-400">Klik baris untuk rincian</span>
                            </div>
                            <div class="overflow-hidden rounded-lg border border-gray-200">
                                <table class="w-full text-xs text-left border-collapse">
                                    <thead class="bg-slate-100 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                        <tr>
                                            <th class="py-1.5 px-2 text-center w-7">No</th>
                                            <th class="py-1.5 px-2">Mesin</th>
                                            <th class="py-1.5 px-2">Sparepart / Kendala</th>
                                            <th class="py-1.5 pr-3 text-right">Total Biaya</th>
                                        </tr>
                                    </thead>
                                    <tbody id="plantModalTopMachinesTableBody" class="divide-y divide-gray-100 text-gray-700">
                                        <!-- Dynamic Rows -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sisi Kanan: 7 cols (Grafik Tren Harian Khusus Pabrik Ini) -->
                    <div class="lg:col-span-7 bg-white rounded-xl p-3.5 sm:p-4 border border-gray-200 flex flex-col shadow-2xs">
                        <div class="flex-1 flex flex-col min-h-0">
                            <!-- Header Grafik & Badges Stat -->
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-gray-100 mb-2.5">
                                <div>
                                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wider block" id="plantModalTrendHeader">COST TREND HISTORY (DAILY) — MMM</span>
                                    <span class="text-[11px] text-gray-500">Histori kurva pengeluaran harian &amp; toleransi anggaran cabang</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs">
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-1 rounded-md text-right">
                                        <span class="text-[10px] text-gray-400 block font-medium leading-none">Latest:</span>
                                        <span id="plantModalStatLatest" class="font-bold text-amber-700">Rp 0</span>
                                    </div>
                                    <div class="bg-slate-50 border border-slate-200 px-2 py-1 rounded-md text-right">
                                        <span class="text-[10px] text-gray-400 block font-medium leading-none">Avg:</span>
                                        <span id="plantModalStatAvg" class="font-bold text-slate-700">Rp 0/H</span>
                                    </div>
                                    <div class="bg-red-50 border border-red-200 px-2 py-1 rounded-md text-right">
                                        <span class="text-[10px] text-red-500 block font-medium leading-none">Peak:</span>
                                        <div class="flex items-center gap-1 justify-end">
                                            <span id="plantModalStatPeak" class="font-bold text-red-600">Rp 0</span>
                                            <span id="plantModalStatPeakDate" class="text-[10px] text-red-500 font-semibold"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Legend -->
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2 text-[11px]">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                        <span class="w-3 h-1 rounded-full bg-amber-500 inline-block"></span>
                                        Biaya Maintenance Pabrik
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 font-bold text-red-600">
                                        <span class="w-4 border-b-2 border-dashed border-red-500 inline-block"></span>
                                        Target Toleransi Pabrik
                                    </span>
                                </div>
                                <span class="text-gray-400 italic text-[10px]">*Klik / hover titik kurva untuk melihat rincian lonjakan &amp; mesin penyebab</span>
                            </div>

                            <!-- Canvas Grafik Garis Khusus Plant -->
                            <div class="relative w-full flex-1 min-h-[360px] sm:min-h-[420px]">
                                <canvas id="plantCostModalTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Bar: Tombol Buka Pop-up Rincian Seluruh Tiket SPK Cabang Ini -->
                <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-2xs">
                    <button type="button" onclick="openPlantTicketsListModal()"
                        class="w-full py-2.5 px-4 bg-slate-100 hover:bg-blue-50 text-gray-800 text-xs font-bold flex items-center justify-between transition cursor-pointer group">
                        <div class="flex items-center gap-2">
                            <span>📋</span>
                            <span>Rincian Seluruh Tiket SPK Pemeliharaan di Cabang Ini (<span id="plantModalTicketCount">0</span> Tiket)</span>
                        </div>
                        <span id="plantModalToggleTicketsText" class="text-blue-700 group-hover:text-blue-800 font-semibold text-xs flex items-center gap-1">
                            <span>Buka Daftar Tiket</span>
                            <span>↗</span>
                        </span>
                    </button>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-3 border-t border-gray-200 bg-slate-50 flex items-center justify-between text-xs text-gray-500">
                <span id="plantModalFooterText">Menampilkan data breakdown analitis cabang</span>
                <button type="button" onclick="closePlantCostBreakdownModal()"
                    class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition cursor-pointer shadow-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- POP-UP RINCIAN SELURUH TIKET SPK CABANG (TANPA SCROLL KE BAWAH) -->
    <!-- ====================================================================== -->
    <div id="plantTicketsListModal" onclick="closePlantTicketsListModalOnBackdrop(event)"
        class="fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-2.5 sm:p-5 transition-opacity duration-200">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-7xl 2xl:max-w-[1440px] max-h-[90vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/90">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="plantTicketsModalTitle" class="text-base sm:text-lg font-bold text-gray-800">Rincian Tiket SPK Pemeliharaan</h3>
                            <span id="plantTicketsModalCostBadge"
                                class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Total: Rp 0</span>
                        </div>
                        <p id="plantTicketsModalSubtitle" class="text-xs text-gray-500 mt-0.5">Daftar lengkap tiket perbaikan &amp; pembelian sparepart pada cabang terpilih</p>
                    </div>
                </div>
                <button type="button" onclick="closePlantTicketsListModal()"
                    class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer shadow-xs">
                    ✕
                </button>
            </div>

            <!-- Filter Bar & Active Specific Filter Banner -->
            <div class="px-5 py-3 border-b border-gray-100 bg-white space-y-2.5">
                <div id="plantModalActiveFilterBanner" class="hidden items-center justify-between bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg text-xs">
                    <div class="flex items-center gap-1.5 text-amber-900 font-semibold">
                        <span>🔎 Filter Aktif:</span>
                        <span id="plantModalActiveFilterText" class="font-bold underline text-amber-950">-</span>
                        <span id="plantModalActiveFilterCount" class="text-[11px] bg-amber-200/80 text-amber-900 px-2 py-0.2 rounded-full font-bold">0 Tiket</span>
                    </div>
                    <button type="button" onclick="clearPlantModalSpecificFilter()" class="text-xs font-bold text-red-600 hover:text-red-800 cursor-pointer flex items-center gap-1">
                        <span>✕ Tampilkan Semua Tiket Cabang</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center bg-slate-200/80 p-0.5 rounded-lg text-xs font-semibold">
                        <button type="button" id="btnFilterPlantTicket_ALL" onclick="setPlantTicketFilter('ALL')"
                            class="px-3 py-1 rounded-md transition text-slate-900 bg-white shadow-2xs font-bold cursor-pointer">Semua</button>
                        <button type="button" id="btnFilterPlantTicket_DT" onclick="setPlantTicketFilter('DT')"
                            class="px-3 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer">DT / Kerusakan</button>
                        <button type="button" id="btnFilterPlantTicket_PM" onclick="setPlantTicketFilter('PM')"
                            class="px-3 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer">PM / Perawatan</button>
                    </div>
                    <input type="text" id="plantModalTicketSearchInput" oninput="filterPlantModalTickets(this.value)"
                        placeholder="Cari No SPK, mesin, kendala, sparepart..."
                        class="px-3 py-1.5 text-xs border border-gray-300 rounded-lg focus:outline-hidden focus:ring-2 focus:ring-blue-500/40 w-56 sm:w-72 bg-white" />
                </div>
            </div>

            <!-- Spacious Scrollable Table Body -->
            <div class="flex-1 overflow-y-auto px-5 py-3">
                <div class="overflow-x-auto border border-gray-200 rounded-xl shadow-2xs">
                    <table class="w-full text-left text-xs border-separate border-spacing-0">
                        <thead class="sticky top-0 z-10 bg-slate-100 text-gray-700 font-bold uppercase text-[10px]">
                            <tr>
                                <th class="py-2.5 pl-3 pr-2 text-center w-10 bg-slate-100 border-b border-gray-200">No</th>
                                <th class="py-2.5 px-2.5 w-36 bg-slate-100 border-b border-gray-200">No SPK</th>
                                <th class="py-2.5 px-2 text-center w-24 bg-slate-100 border-b border-gray-200">Tanggal</th>
                                <th class="py-2.5 px-2.5 w-32 bg-slate-100 border-b border-gray-200">Mesin / Unit</th>
                                <th class="py-2.5 px-3 bg-slate-100 border-b border-gray-200">Kendala / Problem</th>
                                <th class="py-2.5 px-3 bg-slate-100 border-b border-gray-200">Sparepart &amp; Tindakan</th>
                                <th class="py-2.5 pr-4 pl-2 text-right w-28 bg-slate-100 border-b border-gray-200">Biaya</th>
                            </tr>
                        </thead>
                        <tbody id="plantModalTicketsTableBody" class="divide-y divide-gray-100 text-gray-800 bg-white">
                            <!-- Dynamic rows -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-5 py-3 border-t border-gray-200 bg-slate-50 flex items-center justify-between text-xs text-gray-500">
                <span id="plantTicketsModalFooterInfo">Menampilkan 0 tiket SPK</span>
                <button type="button" onclick="closePlantTicketsListModal()"
                    class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition cursor-pointer shadow-xs">
                    Kembali
                </button>
            </div>
        </div>
    </div>

    <!-- ====================================================================== -->
    <!-- MODAL DRILLDOWN DETAIL DOWNTIME (BREAKDOWN SPK & TINDAKAN) -->
    <!-- ====================================================================== -->
    <div id="dtBreakdownModal" onclick="closeDtBreakdownOnBackdrop(event)"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-2.5 sm:p-4 2xl:p-6 transition-opacity duration-200">
        <div
            class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-7xl 2xl:max-w-[1440px] max-h-[92vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <!-- Modal Header -->
            <div
                class="p-4 sm:p-5 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <span class="w-3 h-3 rounded-full bg-cyan-600 inline-block"></span>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 id="dtBreakdownModalTitle" class="text-base sm:text-lg font-bold text-gray-800">Detail
                                Breakdown Kerusakan</h3>
                            <span id="dtBreakdownModalHoursBadge"
                                class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">Total
                                DT: 0 Jam</span>
                        </div>
                        <p id="dtBreakdownModalSubtitle" class="text-xs text-gray-500 mt-0.5">Rincian tiket SPK
                            kerusakan riil, alarm &amp; error mesin (Murni DT)</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Filter Tipe Biaya (Khusus Cost Mode): Semua, DT (Kerusakan), PM (Perawatan) -->
                    <div id="costBreakdownTypeFilterGroup" class="hidden items-center bg-slate-200/80 p-0.5 rounded-lg text-xs font-semibold">
                        <button type="button" id="btnFilterCostType_ALL" onclick="setCostBreakdownTypeFilter('ALL')"
                            class="px-2.5 py-1 rounded-md transition text-slate-900 bg-white shadow-2xs font-bold cursor-pointer">
                            Semua (<span id="costTypeCount_ALL">0</span>)
                        </button>
                        <button type="button" id="btnFilterCostType_DT" onclick="setCostBreakdownTypeFilter('DT')"
                            class="px-2.5 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer">
                            DT / Kerusakan (<span id="costTypeCount_DT">0</span>)
                        </button>
                        <button type="button" id="btnFilterCostType_PM" onclick="setCostBreakdownTypeFilter('PM')"
                            class="px-2.5 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer">
                            PM / Perawatan (<span id="costTypeCount_PM">0</span>)
                        </button>
                    </div>

                    <span id="dtBreakdownItemCount"
                        class="text-xs text-gray-500 font-medium hidden sm:inline-block">1-10 of 15 Items</span>
                    <div class="relative">
                        <input type="text" id="dtBreakdownSearchInput" oninput="filterDtBreakdownTable(this.value)"
                            placeholder="Cari SPK / problem..."
                            class="pl-7 pr-2.5 py-1 text-xs border border-gray-300 rounded-lg focus:outline-hidden focus:ring-1 focus:ring-blue-500 w-36 sm:w-48 bg-white" />
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2 top-2" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <button type="button" onclick="closeDtBreakdownModal()"
                        class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer shadow-xs">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Table Content (Zero padding on scroll container so sticky header sticks directly without bleed-through) -->
            <div class="flex-1 overflow-y-auto relative bg-white">
                <table class="w-full text-left text-xs border-separate border-spacing-0 table-auto">
                    <thead class="sticky top-0 z-20 bg-slate-100 text-gray-700 font-bold uppercase tracking-wider text-[11px] shadow-2xs">
                        <tr class="bg-slate-100">
                            <th class="sticky top-0 z-20 py-3 pl-4 pr-2 text-center w-12 bg-slate-100 border-b border-gray-200">No.</th>
                            <th class="sticky top-0 z-20 py-3 px-3 w-40 whitespace-nowrap bg-slate-100 border-b border-gray-200">No SPK</th>
                            <th class="sticky top-0 z-20 py-3 px-2 text-center w-24 whitespace-nowrap bg-slate-100 border-b border-gray-200">Tanggal</th>
                            <th class="sticky top-0 z-20 py-3 px-3 w-32 whitespace-nowrap bg-slate-100 border-b border-gray-200">Mesin / Unit</th>
                            <th class="sticky top-0 z-20 py-3 px-3 min-w-[200px] bg-slate-100 border-b border-gray-200">Problem / Kendala</th>
                            <th class="sticky top-0 z-20 py-3 px-3 min-w-[220px] bg-slate-100 border-b border-gray-200">Tindakan / Sparepart</th>
                            <th id="dtBreakdownColHeader" class="sticky top-0 z-20 py-3 px-3 text-right w-32 whitespace-nowrap bg-slate-100 border-b border-gray-200">Downtime (Jam)</th>
                            <th class="sticky top-0 z-20 py-3 pl-2 pr-5 text-right w-24 whitespace-nowrap bg-slate-100 border-b border-gray-200">% Kontribusi</th>
                        </tr>
                    </thead>
                    <tbody id="dtBreakdownTableBody" class="divide-y divide-gray-200 text-gray-800">
                        <!-- Dynamic rows -->
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer -->
            <div
                class="p-3 border-t border-gray-200 bg-slate-50 flex items-center justify-between text-xs text-gray-500">
                <span id="dtBreakdownSummaryText">Menampilkan seluruh tiket kerusakan terkait</span>
                <button type="button" onclick="closeDtBreakdownModal()"
                    class="px-3 py-1 bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold rounded-lg transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Detail Mesin (Muncul saat baris mesin diklik) -->
    <div id="machineModal" onclick="closeModalOnBackdrop(event)"
        class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-gray-200 overflow-hidden"
            onclick="event.stopPropagation()">
            <!-- Modal Header -->
            <div class="bg-[#4472c4] text-white px-6 py-4 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-2">
                        <span id="modalCategoryBadge"
                            class="px-2 py-0.5 text-[10px] font-bold uppercase bg-white/20 rounded">Category</span>
                        <span id="modalPeriodBadge" class="text-xs text-blue-100">Periode</span>
                    </div>
                    <h3 id="modalTitle" class="text-lg font-bold mt-1">Kode Mesin — Nama Unit</h3>
                </div>
                <button onclick="closeModal()" class="text-white/80 hover:text-white p-1 rounded-lg cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-4 text-sm max-h-[75vh] overflow-y-auto">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-red-50 border border-red-100 rounded-xl p-3">
                        <span class="text-xs text-red-600 font-semibold block">DT Perbaikan & Cost</span>
                        <strong id="modalDtInfo" class="text-base text-gray-900 mt-0.5 block">0 Jam • Rp 0</strong>
                    </div>
                    <div class="bg-blue-50 border border-blue-100 rounded-xl p-3">
                        <span class="text-xs text-blue-600 font-semibold block">DT Preventive (PM) & Cost</span>
                        <strong id="modalPmInfo" class="text-base text-gray-900 mt-0.5 block">0 Jam • Rp 0</strong>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase text-gray-500 mb-1.5">Catatan Problem & Sparepart Terpakai
                        (Periode Terpilih)</h4>
                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 text-gray-700 space-y-2">
                        <p id="modalProblemText" class="font-medium text-gray-900"></p>
                        <p id="modalSparepartText" class="text-xs text-gray-600"></p>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-bold uppercase text-gray-500 mb-2">Log Aktivitas & Kejadian Harian (Sesuai
                        Rentang Tanggal)</h4>
                    <div id="modalLogsList" class="space-y-2">
                        <!-- Rendered via JS -->
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-end">
                <button onclick="closeModal()"
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold rounded-lg cursor-pointer">
                    Tutup Detail
                </button>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL DETAIL PROYEK MAINTENANCE & UPGRADING ==================== -->
    <div id="projectDetailModal"
        class="hidden fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
        <div
            class="relative w-full max-w-2xl bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden animate-in fade-in zoom-in-95 duration-150">
            <!-- Header -->
            <div
                class="bg-gradient-to-r from-slate-900 via-indigo-950 to-indigo-900 text-white p-5 flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-2 mb-1.5">
                        <span id="prjModalCategoryBadge"
                            class="px-2 py-0.5 text-[10px] font-bold uppercase bg-white/20 rounded">Injection</span>
                        <span id="prjModalBranchBadge"
                            class="px-2 py-0.5 text-[10px] font-bold uppercase bg-indigo-500/40 rounded">MMM</span>
                        <span id="prjModalStatusBadge"
                            class="px-2 py-0.5 text-[10px] font-bold uppercase bg-emerald-500 text-white rounded">SELESAI</span>
                    </div>
                    <h3 id="prjModalTitle" class="text-base sm:text-lg font-bold">PRJ-26-MMM-001: Retrofit Inverter &
                        Servo Drive Mesin INJ-87</h3>
                    <p id="prjModalDesc" class="text-xs text-indigo-200/90 mt-1">Penggantian inverter lama dengan servo
                        drive efisiensi energi</p>
                </div>
                <button onclick="closeProjectModal()"
                    class="text-white/80 hover:text-white p-1 rounded-lg cursor-pointer transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs">
                <!-- Progress & Key Info Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="bg-indigo-50/80 p-3 rounded-xl border border-indigo-100 text-center">
                        <span class="block text-[10px] font-semibold text-gray-500 uppercase">Progress Proyek</span>
                        <strong id="prjModalProgressPct"
                            class="block text-xl font-black text-indigo-700 mt-0.5">75%</strong>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-center">
                        <span class="block text-[10px] font-semibold text-gray-500 uppercase">Target Selesai</span>
                        <strong id="prjModalTarget" class="block text-xs font-bold text-gray-800 mt-1.5">25 Nov
                            2026</strong>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-center sm:col-span-2">
                        <span class="block text-[10px] font-semibold text-gray-500 uppercase">PIC / Tim Pelaksana</span>
                        <strong id="prjModalPic" class="block text-xs font-bold text-gray-800 mt-1.5">Hendra & Tim
                            Listrik</strong>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div>
                    <div class="flex justify-between items-center mb-1 text-[11px] font-semibold text-gray-700">
                        <span>Tingkat Penyelesaian Fisik</span>
                        <span id="prjModalProgressBarText">75%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                        <div id="prjModalProgressBar"
                            class="h-2.5 rounded-full bg-indigo-600 transition-all duration-500" style="width: 75%">
                        </div>
                    </div>
                </div>

                <!-- Detail Sasaran & Mesin Target -->
                <div class="bg-slate-50 rounded-xl p-3.5 border border-slate-200 space-y-2">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-gray-400 block tracking-wider">Unit Mesin /
                            Area Target</span>
                        <span id="prjModalMachine" class="text-xs font-bold text-gray-800">INJ-87 LIEN YU (LY305)</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block tracking-wider">Estimasi Dampak
                            Efisiensi (KPI Sasaran B1)</span>
                        <p id="prjModalImpact"
                            class="text-xs text-emerald-800 font-semibold mt-0.5 bg-emerald-50 p-2 rounded-lg border border-emerald-200">
                            Penghematan konsumsi daya listrik servo 18% & reduksi cycle time 1.2 detik
                        </p>
                    </div>
                </div>

                <!-- Milestone & Log Tahapan -->
                <div>
                    <span class="text-xs font-bold text-gray-800 uppercase tracking-wide block mb-2.5">Milestone &
                        Tahapan Eksekusi Proyek:</span>
                    <div id="prjModalMilestonesList" class="space-y-2">
                        <!-- Populated dynamically -->
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="p-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                <button onclick="closeProjectModal()"
                    class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white font-semibold text-xs rounded-xl shadow-xs transition cursor-pointer">
                    Tutup Rincian Proyek
                </button>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL DETAIL DAMPAK MESIN UTILITY -> MESIN TERHUBUNG ==================== -->
    <div id="utilityImpactModal" onclick="if(event.target.id==='utilityImpactModal') closeUtilityImpactModal()"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-2.5 sm:p-4 transition-opacity duration-200">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="p-4 sm:p-5 border-b border-gray-200 bg-cyan-50/70 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-cyan-600 text-white flex items-center justify-center font-black text-xs shadow-xs shrink-0" id="utlImpactModalKey">
                        CHL
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="utlImpactModalTitle" class="text-base sm:text-lg font-bold text-gray-900">Detail Dampak Utility</h3>
                            <span id="utlImpactModalCategoryBadge" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">DT &gt; 30 Menit</span>
                        </div>
                        <p id="utlImpactModalSubtitle" class="text-xs text-gray-600 mt-0.5">Keterkaitan mesin Utility dengan mesin produksi berdasarkan mapping Asset &amp; Ticket Detail</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span id="utlImpactModalDtBadge" class="px-3 py-1 rounded-lg text-xs font-bold bg-white text-red-700 border border-red-200 shadow-2xs">DT Utility: 0.00 Jam</span>
                    <button type="button" onclick="closeUtilityImpactModal()"
                        class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs transition cursor-pointer shadow-xs">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 bg-slate-50/40">
                <!-- Ringkasan Dampak -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block">Durasi DT Mesin Utility</span>
                        <strong id="utlImpactStatDt" class="text-lg font-black text-red-600 block mt-0.5">0.00 Jam</strong>
                        <span id="utlImpactStatSpk" class="text-[11px] text-gray-500">0 Tiket DT pada periode aktif</span>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block">Mesin Produksi Terhubung</span>
                        <strong id="utlImpactStatConnected" class="text-lg font-black text-cyan-700 block mt-0.5">0 Mesin</strong>
                        <span id="utlImpactStatConnectedNote" class="text-[11px] text-gray-500">Sesuai mapping ASSET ALL PLANT</span>
                    </div>
                    <div class="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-gray-400 block">Estimasi Dampak ke Produksi</span>
                        <strong id="utlImpactStatAffected" class="text-lg font-black text-amber-700 block mt-0.5">0.00 Jam</strong>
                        <span id="utlImpactStatAffectedNote" class="text-[11px] text-gray-500">Mesin aktif terdampak (non-No Order)</span>
                    </div>
                </div>

                <!-- Bagian 1: Daftar Mesin Produksi Terhubung -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-2xs">
                    <div class="px-3.5 py-2.5 bg-slate-100/90 border-b border-gray-200 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-cyan-600"></span>
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Mesin Produksi Terhubung &amp; Status Dampak</h4>
                        </div>
                        <span class="text-[11px] text-gray-500">Klik baris mesin untuk buka riwayat tiketnya</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                <tr>
                                    <th class="py-2 px-3 w-10 text-center">No</th>
                                    <th class="py-2 px-3">Mesin Produksi</th>
                                    <th class="py-2 px-3 text-center">Status Mesin</th>
                                    <th class="py-2 px-3 text-right">Dampak DT Utility</th>
                                    <th class="py-2 px-3 text-right">DT Mandiri (Tgl Sama)</th>
                                    <th class="py-2 px-3">Keterangan Dampak</th>
                                </tr>
                            </thead>
                            <tbody id="utlImpactConnectedTableBody" class="divide-y divide-gray-100 text-gray-700"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Bagian 2: Daftar Tiket DT Mesin Utility (dari Ticket Detail) -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-2xs">
                    <div class="px-3.5 py-2.5 bg-slate-100/90 border-b border-gray-200 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-red-600"></span>
                            <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Rincian Tiket DT Mesin Utility (Ticket Detail)</h4>
                        </div>
                        <span id="utlImpactTicketsCountBadge" class="text-[11px] font-semibold text-gray-500">0 Tiket</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 text-gray-600 font-semibold text-[11px] uppercase border-b border-gray-200">
                                <tr>
                                    <th class="py-2 px-3 w-10 text-center">No</th>
                                    <th class="py-2 px-3 whitespace-nowrap">No SPK</th>
                                    <th class="py-2 px-3 text-center whitespace-nowrap">Tanggal</th>
                                    <th class="py-2 px-3">Problem / Kendala</th>
                                    <th class="py-2 px-3">Tindakan / Sparepart</th>
                                    <th class="py-2 px-3 text-right whitespace-nowrap">Durasi DT</th>
                                </tr>
                            </thead>
                            <tbody id="utlImpactTicketsTableBody" class="divide-y divide-gray-100 text-gray-700"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3 bg-slate-50 border-t border-gray-200 flex items-center justify-between text-xs text-gray-500">
                <span>Mapping keterkaitan mengacu pada sheet <strong>ASSET ALL PLANT</strong> &amp; data <strong>Ticket Detail</strong></span>
                <button type="button" onclick="closeUtilityImpactModal()"
                    class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold rounded-lg transition cursor-pointer shadow-xs">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL IMPORT EXCEL TICKET DETAIL (.XLSX) ==================== -->
    <div id="importExcelModal" onclick="if(event.target.id==='importExcelModal') closeImportExcelModal()"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-5">
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 bg-blue-50/70 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-gray-800">Import Data Kartu Mesin (.xlsx)</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Membaca sheet <strong>Ticket Detail</strong> (Request By PLANNER → PM, selainnya → DT)</p>
                </div>
                <button type="button" onclick="closeImportExcelModal()"
                    class="w-7 h-7 rounded-lg bg-red-500 hover:bg-red-600 text-white flex items-center justify-center font-bold text-xs cursor-pointer">✕</button>
            </div>
            <form id="importExcelForm" onsubmit="submitImportExcel(event)" class="p-5 space-y-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Pilih File Excel (.xlsx / .xlsm)</label>
                    <input type="file" id="importExcelFileInput" name="file" accept=".xlsx,.xlsm,.xls" required
                        class="block w-full text-xs text-gray-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-lg cursor-pointer">
                    <p class="text-[11px] text-gray-500 mt-1.5">Baris dengan <code>Request By</code> kosong otomatis diabaikan dan <code>Total Time</code> kosong diperlakukan sebagai 0.</p>
                </div>
                <div id="importExcelResultBox" class="hidden p-3 rounded-xl text-xs border"></div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeImportExcelModal()"
                        class="px-3.5 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold text-xs rounded-lg cursor-pointer">Tutup</button>
                    <button type="submit" id="btnSubmitImportExcel"
                        class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow-xs cursor-pointer">Proses Import</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ==================== JAVASCRIPT DATA & LOGIC MODULES ==================== -->
    <!-- 1. Master Data Sets -->
    <!-- Live Data dari MySQL Database (mmm_maintenance) via Laravel Controller -->
    <script id="mmm-machines-data" type="application/json">
        @json($masterMachines)
    </script>   
    <script id="mmm-logs-data" type="application/json">
        @json($dailyMaintenanceLogs)
    </script>
    <script id="mmm-projects-data" type="application/json">
        @json($maintenanceProjectsList)
    </script>
    <script>
        const masterMachines = JSON.parse(document.getElementById('mmm-machines-data').textContent || '[]');
        const dailyMaintenanceLogs = JSON.parse(document.getElementById('mmm-logs-data').textContent || '[]');
        const maintenanceProjectsList = JSON.parse(document.getElementById('mmm-projects-data').textContent || '[]');
    </script>

    <!-- 2. Feature & Visualization Modules -->
    <script src="{{ asset('js/modules/charts.js') }}?v={{ filemtime(public_path('js/modules/charts.js')) }}"></script>
    <script src="{{ asset('js/modules/workflow-spk.js') }}?v={{ filemtime(public_path('js/modules/workflow-spk.js')) }}"></script>
    <script src="{{ asset('js/modules/project-module.js') }}?v={{ filemtime(public_path('js/modules/project-module.js')) }}"></script>
    <script src="{{ asset('js/modules/export-tools.js') }}?v={{ filemtime(public_path('js/modules/export-tools.js')) }}"></script>

    <!-- 3. Core Dashboard Controller -->
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
</body>

</html>