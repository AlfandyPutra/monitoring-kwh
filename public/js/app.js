/**
 * MMS (Maintenance Management System) - MtD Module
 * PT Mitra Mulia Makmur (MMM Plastic)
 * Main Application Controller (State, Calculations, Filter Orchestration, Renderers)
 */
        // ============================================================================
        // 2. STATE MANAGEMENT
        // ============================================================================
        let currentAggregatedList = [];
        let currentTotals = {};
        let mergeRobotToInj = true;
        let mergeUtilityToInj = true;

        // Mapping unit Utility (Chiller & Motan) -> Mesin Produksi sesuai sheet "ASSET ALL PLANT"
        const UTILITY_TO_INJ_MAP_BY_BRANCH = {
            MMM: {
                'CHL-01': { standby: true, targets: [] },
                'CHL-02': { standby: false, targets: ['INJ-118'] },
                'CHL-03': { standby: true, targets: [] },
                'CHL-04': { standby: false, targets: ['INJ-97', 'INJ-98'] },
                'CHL-05': { standby: false, targets: ['INJ-93', 'INJ-94'] },
                'CHL-06': { standby: false, targets: ['INJ-114', 'INJ-115'] },
                'CHL-08': { standby: true, targets: [] },
                'CHL-09': { standby: false, targets: ['INJ-177', 'INJ-178'] },
                'CHL-11': { standby: false, targets: ['INJ-143', 'INJ-144'] },
                'CHL-12': { standby: false, targets: ['INJ-86', 'INJ-87', 'INJ-132'] },
                'CHL-13': { standby: false, targets: ['INJ-103', 'INJ-137', 'INJ-138'] },
                'CHL-14': { standby: false, targets: ['INJ-140', 'INJ-141'] },
                'CHL-21': { standby: false, targets: ['INJ-78'] },
                'CHL-22': { standby: false, targets: ['INJ-88', 'INJ-92'] },
                'CHL-23': { standby: false, targets: ['INJ-116', 'INJ-117'] },
                'CHL-24': { standby: false, targets: ['INJ-85', 'INJ-51'] },
                'CHL-25': { standby: false, targets: ['INJ-99', 'INJ-128'] },
                'CHL-27': { standby: false, targets: ['INJ-153', 'INJ-155'] },
                'CHL-28': { standby: false, targets: ['INJ-95', 'INJ-96'] },
                'CHL-32': { standby: false, targets: ['INJ-104', 'INJ-105'] },
                'CHL-33': { standby: true, targets: [] },
                'CHL-37': { standby: false, targets: ['INJ-175', 'INJ-176'] },
                'CHL-43': { standby: false, targets: ['INJ-131'] },
                'CHL-44': { standby: false, targets: ['INJ-142', 'INJ-145'] },
                'CHL-45': { standby: false, targets: ['INJ-133'] },
                'CHL-46': { standby: false, targets: ['INJ-83'] },
                'CHL-47': { standby: false, targets: ['INJ-111', 'INJ-112', 'INJ-113'] },
                'CHL-48': { standby: false, targets: ['INJ-134', 'INJ-135'] },
                'CHL-49': { standby: false, targets: ['INJ-106', 'INJ-107', 'INJ-108'] },
                'CHL-50': { standby: false, targets: ['MC. PELLET'] },
                'CHL-51': { standby: false, targets: ['INJ-135', 'INJ-136'] },
                'CHL-53': { standby: false, targets: ['INJ-139'] },
                'CHL-55': { standby: false, targets: ['INJ-179'] },
                'MOT-01': { standby: false, targets: ['INJ-178', 'INJ-177', 'INJ-176', 'INJ-175', 'INJ-140', 'INJ-141', 'INJ-143', 'INJ-144', 'INJ-145'] },
                'MOT-02': { standby: false, targets: ['INJ-78', 'INJ-83', 'INJ-133', 'INJ-139', 'INJ-179', 'INJ-183'] }
            },
            MMS: {
                'CHL-35': { standby: false, targets: ['INJ-159'] }
            },
            MMN: {
                'CHL-07': { standby: false, targets: [] },
                'CHL-10': { standby: false, targets: [] },
                'CHL-31': { standby: false, targets: [] },
                'CHL-52': { standby: false, targets: [] },
                'CHL-56': { standby: false, targets: [] },
                'CHL-57': { standby: false, targets: [] }
            }
        };

        const UTILITY_ASSET_CODE_TO_KEY = {
            'IPKSDA0550': 'CHL-01', 'IPKSDA0549': 'CHL-02', 'MSNSDA0050': 'CHL-03',
            'IPKSDA0504': 'CHL-04', 'IPKSDA1023': 'CHL-05', 'IPKSDA0506': 'CHL-06',
            'MSNNJK0013': 'CHL-07', 'MSNSDA0402': 'CHL-08', 'IPKNJK0001': 'CHL-09',
            'MSNNJK0028': 'CHL-10', 'IPKNJK0002': 'CHL-11', 'MSNSDA0103': 'CHL-12',
            'MSNSDA0106': 'CHL-13', 'MSNSDA0224': 'CHL-14', 'IPKSDA0610': 'CHL-21',
            'IPKSDA0612': 'CHL-22', 'IPKSDA0705': 'CHL-23', 'IPKSDA0727': 'CHL-24',
            'IPKNJK0010': 'CHL-25', 'IPKNJK0011': 'CHL-27', 'IPKNJK0012': 'CHL-28',
            'IPKNJK0013': 'CHL-31', 'IPKNJK0014': 'CHL-32', 'IPKNJK0005': 'CHL-33',
            'IPKSDA0493': 'CHL-35', 'IPKNJK0015': 'CHL-37', 'IPKSDA0873': 'CHL-44',
            'IPKSDA0944': 'CHL-45', 'IPKSDA0966': 'CHL-46', 'MSNSDA0029': 'CHL-47',
            'MSNSDA0248': 'CHL-48', 'MSNSDA0360': 'CHL-49', 'MSNSDA0040': 'CHL-50',
            'MSNNJK0045': 'CHL-52', 'MSNSDA0071': 'CHL-53', 'IPKSDA0494': 'CHL-55',
            'IPKNJK0006': 'CHL-56', 'IPKNJK0007': 'CHL-57',
            'IPKSDA0838': 'MOT-01', 'IPKSDA1514': 'MOT-02'
        };

        function extractUtilityCanonicalKey(itemOrLog) {
            if (!itemOrLog) return null;
            const hay = `${itemOrLog.unitName || ''} ${itemOrLog.assetName || ''} ${itemOrLog.code || ''}`.toUpperCase();
            const match = hay.match(/\b(CHL|MOT)[-\s]?0*(\d+)\b/);
            if (match) {
                return `${match[1]}-${String(match[2]).padStart(2, '0')}`;
            }
            const codeUpper = String(itemOrLog.code || '').trim().toUpperCase();
            if (UTILITY_ASSET_CODE_TO_KEY[codeUpper]) {
                return UTILITY_ASSET_CODE_TO_KEY[codeUpper];
            }
            return null;
        }

        let _utlTargetCache = null;
        function resolveProductionMachineByLabel(branch, label) {
            const prefix = String(label || '').trim().toUpperCase();
            if (!prefix) return null;
            if (!_utlTargetCache) _utlTargetCache = {};
            const cacheKey = `${branch || 'ALL'}__${prefix}`;
            if (_utlTargetCache[cacheKey] !== undefined) return _utlTargetCache[cacheKey];

            const candidates = branch ? masterMachines.filter(m => m.branch === branch) : masterMachines;
            const altAliases = prefix === 'INJ-128' ? ['I128-LY155', 'I128'] : [];

            const found = candidates.find(m => {
                const codeUpper = String(m.code || '').toUpperCase();
                const nameUpper = String(m.unitName || '').toUpperCase();
                if (codeUpper === prefix || nameUpper === prefix || nameUpper.startsWith(prefix + ' ') || nameUpper.startsWith(prefix + '-')) {
                    return true;
                }
                return altAliases.some(al => codeUpper === al || nameUpper.startsWith(al));
            }) || null;

            _utlTargetCache[cacheKey] = found;
            return found;
        }

        function getUtilityMappingInfo(branch, itemOrLog) {
            const key = extractUtilityCanonicalKey(itemOrLog);
            if (!key) return { key: null, mapped: false, isStandby: false, targets: [], resolvedTargets: [] };

            const branchMap = UTILITY_TO_INJ_MAP_BY_BRANCH[branch];
            let entry = branchMap ? branchMap[key] : null;
            let resolvedBranch = branch;
            if (!entry) {
                for (const [bCode, bMap] of Object.entries(UTILITY_TO_INJ_MAP_BY_BRANCH)) {
                    if (bMap[key]) {
                        entry = bMap[key];
                        resolvedBranch = bCode;
                        break;
                    }
                }
            }
            if (!entry) {
                return { key, mapped: false, isStandby: false, targets: [], resolvedTargets: [] };
            }

            const resolvedTargets = (entry.targets || []).map(label => {
                const machine = resolveProductionMachineByLabel(resolvedBranch, label);
                return {
                    label,
                    machine,
                    code: machine ? machine.code : label,
                    unitName: machine ? machine.unitName : label,
                    operationalStatus: machine?.operationalStatus || null
                };
            });

            return {
                key,
                mapped: true,
                isStandby: !!entry.standby,
                targets: entry.targets || [],
                resolvedTargets
            };
        }

        // Mapping unit gabungan Robot -> Injection untuk 3 Plant (MMM Sidoarjo/Buduran, MMN Nganjuk, MMS Serang)
        const ROBOT_TO_INJ_MAP_BY_BRANCH = {
            MMM: {
                'RBT-01': 'INJ-131',
                'RBT-02': 'INJ-134',
                'RBT-03': 'INJ-136',
                'RBT-04': 'INJ-183',
                'RBT-05': 'INJ-78',
                'RBT-09': 'INJ-118',
                'RBT-10': 'INJ-103',
                'RBT-12': 'INJ-108',
                'RBT-13': 'INJ-107',
                'RBT-14': 'I128-LY155',
                'RBT-15': 'INJ-83',
                'RBT-16': 'INJ-145',
                'RBT-18': 'INJ-106',
                'RBT-22': 'INJ-144',
                'RBT-23': 'INJ-99',
                'RBT-24': 'INJ-141',
                'RBT-28': 'INJ-178',
                'RBT-29': 'INJ-176',
                'RBT-30': 'INJ-177',
                'RBT-32': 'INJ-138',
                'RBT-34': 'INJ-105',
                'RBT-35': 'INJ-104',
                'RBT-36': 'INJ-140',
                'RBT-37': 'INJ-175',
                'RBT-40': 'INJ-117',
                'RBT-41': 'INJ-116',
                'RBT-42': 'INJ-135',
                'RBT-43': 'INJ-142',
                'RBT-44': 'INJ-88',
                'RBT-45': 'INJ-92',
                'RBT-46': 'INJ-143',
                'RBT-47': 'INJ-179',
                'RBT-48': 'INJ-139',
                'RBT-49': 'INJ-133',
                'RBT-54': 'INJ-155',
                'RBT-55': 'INJ-153'
            },
            MMN: {
                'RBT-08': 'INJ-174',
                'RBT-25': 'INJ-158',
                'RBT-33': 'INJ-157',
                'RBT-38': 'INJ-180',
                'RBT-39': 'INJ-152',
                'RBT-50': 'INJ-162',
                'RBT-51': 'INJ-154',
                'RBT-52': 'INJ-156'
            },
            MMS: {
                'RBT-06': 'INJ-129',
                'RBT-07': 'INJ-130',
                'RBT-11': 'INJ-43',
                'RBT-17': 'INJ-148',
                'RBT-19': 'INJ-151',
                'RBT-20': 'INJ-149',
                'RBT-21': 'INJ-150',
                'RBT-26': 'INJ-42',
                'RBT-27': 'INJ-146',
                'RBT-31': 'INJ-147',
                'RBT-53': 'INJ-159'
            }
        };

        let _injTargetCache = null;
        function getMergedInjTargetMachine(branch, rbtKey) {
            const branchMap = ROBOT_TO_INJ_MAP_BY_BRANCH[branch];
            if (!branchMap) return null;
            const targetPrefix = branchMap[rbtKey];
            if (!targetPrefix) return null;
            if (!_injTargetCache) {
                _injTargetCache = {};
                Object.entries(ROBOT_TO_INJ_MAP_BY_BRANCH).forEach(([bCode, map]) => {
                    _injTargetCache[bCode] = {};
                    const bMachines = masterMachines.filter(m => m.branch === bCode);
                    Object.values(map).forEach(prefix => {
                        if (_injTargetCache[bCode][prefix]) return;
                        const found = bMachines.find(m => {
                            const codeUpper = String(m.code || '').toUpperCase();
                            const nameUpper = String(m.unitName || '').toUpperCase();
                            return codeUpper === prefix || nameUpper.startsWith(prefix + ' ') || nameUpper === prefix;
                        });
                        if (found) _injTargetCache[bCode][prefix] = found;
                    });
                });
            }
            return (_injTargetCache[branch] && _injTargetCache[branch][targetPrefix]) || null;
        }

        function resolveMergedLog(log) {
            if (!mergeRobotToInj || !log || !ROBOT_TO_INJ_MAP_BY_BRANCH[log.branch]) return log;
            const hay = `${log.assetName || ''} ${log.code || ''}`.toUpperCase();
            let rbtKey = null;
            const match = hay.match(/\b(RBT-\d+)\b/);
            if (match) {
                rbtKey = match[1];
            } else if (/\bMRB-0*47\b/.test(hay)) {
                rbtKey = 'RBT-47';
            }
            if (!rbtKey) return log;
            const target = getMergedInjTargetMachine(log.branch, rbtKey);
            if (!target) return log;
            return {
                ...log,
                code: target.code,
                assetName: target.unitName,
                jenisSize: 'INJECTION',
                mergedFromCode: log.code,
                mergedFromAsset: rbtKey
            };
        }

        // Daftar mesin produksi yang ditandai No Order secara manual oleh user (disimpan di localStorage)
        const UTILITY_NO_ORDER_STORAGE_KEY = 'mmm_utility_no_order_machines_v1';
        let utilityNoOrderSet = new Set();
        try {
            const saved = JSON.parse(localStorage.getItem(UTILITY_NO_ORDER_STORAGE_KEY) || '[]');
            if (Array.isArray(saved)) utilityNoOrderSet = new Set(saved);
        } catch (e) {
            utilityNoOrderSet = new Set();
        }

        function isUtilityTargetNoOrder(branch, targetLabel) {
            return utilityNoOrderSet.has(`${branch || 'MMM'}__${String(targetLabel || '').trim().toUpperCase()}`);
        }

        function toggleUtilityTargetNoOrder(branch, targetLabel, utilityMachineCode, event) {
            if (event) event.stopPropagation();
            const key = `${branch || 'MMM'}__${String(targetLabel || '').trim().toUpperCase()}`;
            if (utilityNoOrderSet.has(key)) {
                utilityNoOrderSet.delete(key);
            } else {
                utilityNoOrderSet.add(key);
            }
            try {
                localStorage.setItem(UTILITY_NO_ORDER_STORAGE_KEY, JSON.stringify([...utilityNoOrderSet]));
            } catch (e) {}

            applyFilters();
            if (utilityMachineCode) {
                openUtilityImpactModal(utilityMachineCode);
            }
        }

        function getEffectiveDailyLogs() {
            const baseLogs = mergeRobotToInj ? dailyMaintenanceLogs.map(resolveMergedLog) : dailyMaintenanceLogs;
            if (!mergeUtilityToInj) return baseLogs;

            const result = [];
            baseLogs.forEach(log => {
                result.push(log);
                if (!isActualDtLog(log) || Number(log.dtRepair || 0) <= 0) return;
                if (normalizeJenisSize(log.jenisSize || log.category || '') !== 'UTILITY') return;

                const mapInfo = getUtilityMappingInfo(log.branch, log);
                if (!mapInfo.mapped || mapInfo.isStandby || mapInfo.resolvedTargets.length === 0) return;

                mapInfo.resolvedTargets.forEach(t => {
                    if (!t.machine) return;
                    if (isUtilityTargetNoOrder(log.branch, t.label)) return;
                    result.push({
                        ...log,
                        code: t.machine.code,
                        assetName: t.machine.unitName,
                        jenisSize: normalizeJenisSize(t.machine.jenisSize || t.machine.category || 'INJECTION') || 'INJECTION',
                        costDt: 0,
                        costPm: 0,
                        mergedFromCode: log.code,
                        mergedFromAsset: `UTL: ${mapInfo.key}`,
                        isUtilityImpactLog: true,
                        problem: `[Dampak ${mapInfo.key}] ${log.problem || 'Downtime Utility'}`
                    });
                });
            });
            return result;
        }

        function toggleMergeMenu() {
            const menu = document.getElementById('mergeDropdownMenu');
            if (menu) menu.classList.toggle('hidden');
        }

        function closeMergeMenu() {
            const menu = document.getElementById('mergeDropdownMenu');
            if (menu) menu.classList.add('hidden');
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('mergeMenuWrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                closeMergeMenu();
            }
        });

        function syncMergeDropdownUI() {
            const btn = document.getElementById('btnMergeDropdown');
            const dot = document.getElementById('dotMergeDropdown');
            const label = document.getElementById('labelMergeDropdown');
            const rbtBadge = document.getElementById('badgeMergeRbtState');
            const utlBadge = document.getElementById('badgeMergeUtlState');

            const anyActive = mergeRobotToInj || mergeUtilityToInj;

            if (btn) {
                btn.classList.remove('bg-indigo-600', 'hover:bg-indigo-700', 'border-indigo-600', 'bg-cyan-600', 'hover:bg-cyan-700', 'border-cyan-600', 'text-white', 'bg-white', 'hover:bg-gray-50', 'text-gray-700', 'border-gray-200');
                if (mergeRobotToInj) {
                    btn.classList.add('bg-indigo-600', 'hover:bg-indigo-700', 'border-indigo-600', 'text-white');
                } else if (mergeUtilityToInj) {
                    btn.classList.add('bg-cyan-600', 'hover:bg-cyan-700', 'border-cyan-600', 'text-white');
                } else {
                    btn.classList.add('bg-white', 'hover:bg-gray-50', 'text-gray-700', 'border-gray-200');
                }
            }
            if (dot) {
                dot.classList.toggle('bg-emerald-300', anyActive);
                dot.classList.toggle('bg-gray-300', !anyActive);
            }
            if (label) {
                if (mergeRobotToInj && mergeUtilityToInj) {
                    label.textContent = 'Gabung: RBT + UTL';
                } else if (mergeRobotToInj) {
                    label.textContent = 'Gabung: RBT → INJ';
                } else if (mergeUtilityToInj) {
                    label.textContent = 'Gabung: UTL → INJ';
                } else {
                    label.textContent = 'Gabung → INJ';
                }
            }
            if (rbtBadge) {
                rbtBadge.textContent = mergeRobotToInj ? 'ON' : 'OFF';
                rbtBadge.className = mergeRobotToInj
                    ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700 border border-indigo-200 shrink-0 mt-0.5'
                    : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500 border border-gray-200 shrink-0 mt-0.5';
            }
            if (utlBadge) {
                utlBadge.textContent = mergeUtilityToInj ? 'ON' : 'OFF';
                utlBadge.className = mergeUtilityToInj
                    ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-100 text-cyan-700 border border-cyan-200 shrink-0 mt-0.5'
                    : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-500 border border-gray-200 shrink-0 mt-0.5';
            }
        }

        function toggleMergeUtilityToInj() {
            mergeUtilityToInj = !mergeUtilityToInj;
            syncMergeDropdownUI();
            applyFilters();
            showToast(mergeUtilityToInj
                ? 'Gabung UTL → INJ AKTIF: DT Utility (Chiller & Motan) disebarkan ke mesin produksi terhubung.'
                : 'Gabung UTL → INJ NONAKTIF: Menampilkan DT murni sesuai Ticket Detail.'
            );
        }

        function toggleMergeRobotToInj() {
            mergeRobotToInj = !mergeRobotToInj;
            syncMergeDropdownUI();
            applyFilters();
            showToast(mergeRobotToInj
                ? 'Gabung RBT → INJ AKTIF.'
                : 'Gabung RBT → INJ NONAKTIF.'
            );
        }
        const tablePaginationState = {
            dt: { page: 1, pageSize: 10 },
            cost: { page: 1, pageSize: 10 },
            spk: { page: 1, pageSize: 10 },
            workflow: { page: 1, pageSize: 10 },
            prj: { page: 1, pageSize: 10 }
        };

        // ============================================================================
        // 3. UTILITY & FORMATTING HELPERS
        // ============================================================================
        function formatIDR(num) {
            return 'Rp ' + Math.round(num || 0).toLocaleString('id-ID');
        }

        function formatDateIndo(dateStr) {
            if (!dateStr) return '-';
            const parts = dateStr.split('-');
            if (parts.length !== 3) return dateStr;
            const months = [
                'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'
            ];
            const day = parts[2];
            const mIdx = parseInt(parts[1], 10) - 1;
            const year = parts[0];
            return `${day} ${months[mIdx] || ''} ${year}`;
        }

        function getBranchBadge(branch) {
            const styles = {
                'MMM': 'bg-blue-100 text-blue-800 border-blue-300',
                'MMN': 'bg-emerald-100 text-emerald-800 border-emerald-300',
                'MMS': 'bg-amber-100 text-amber-800 border-amber-300',
                'MMG': 'bg-purple-100 text-purple-800 border-purple-300'
            };
            const cls = styles[branch] || 'bg-gray-100 text-gray-700 border-gray-300';
            return `<span class="px-1.5 py-0.5 text-[10px] font-bold rounded border ${cls}">${branch || '-'}</span>`;
        }

        function getCategoryBadge(category) {
            const styles = {
                'Injection': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                'Printing': 'bg-purple-50 text-purple-700 border-purple-200',
                'Utility': 'bg-amber-50 text-amber-800 border-amber-200',
                'Robot': 'bg-rose-50 text-rose-700 border-rose-200',
                'Auxiliary': 'bg-cyan-50 text-cyan-700 border-cyan-200',
                'Lain-lain': 'bg-teal-50 text-teal-700 border-teal-200'
            };
            const cls = styles[category] || 'bg-gray-100 text-gray-700 border-gray-200';
            return `<span class="px-2 py-0.5 text-[11px] font-semibold rounded border ${cls}">${category}</span>`;
        }

        function showToast(message, isError = false) {
            const toast = document.getElementById('toastBox');
            const icon = document.getElementById('toastIcon');
            const msg = document.getElementById('toastMessage');

            msg.textContent = message;
            icon.textContent = isError ? '⚠' : '✓';
            icon.className = isError ? 'text-amber-400 font-bold' : 'text-emerald-400 font-bold';

            toast.classList.remove('hidden');
            clearTimeout(window.toastTimer);
            window.toastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }

        let currentActivePreset = 'monthly';

        function clearActivePreset() {
            document.querySelectorAll('.preset-btn').forEach(btn => {
                btn.classList.remove('bg-white', 'text-blue-700', 'font-bold', 'shadow-xs', 'border', 'border-gray-200/80');
                btn.classList.add('text-gray-600', 'font-medium');
            });
        }

        // Hitung rentang [startDate, endDate] secara dinamis berdasarkan 1 tanggal acuan terpilih
        function calculateDateRangeFromSelected(baseDateStr, preset) {
            if (!baseDateStr) baseDateStr = '2026-11-30';
            const parts = baseDateStr.split('-');
            const year = parseInt(parts[0], 10);
            const month = parseInt(parts[1], 10);
            const day = parseInt(parts[2], 10);
            const endDate = baseDateStr;
            let startDate = baseDateStr;
            let label = '';

            if (preset === 'daily') {
                startDate = endDate;
                label = `Harian (${formatDateIndo(endDate)})`;
            } else if (preset === 'weekly') {
                // Mengurangi 6 hari ke belakang (7 hari terakhir hingga tanggal terpilih)
                const d = new Date(year, month - 1, day);
                d.setDate(d.getDate() - 6);
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const dt = String(d.getDate()).padStart(2, '0');
                startDate = `${y}-${m}-${dt}`;
                label = `Mingguan (7 Hari: ${formatDateIndo(startDate)} — ${formatDateIndo(endDate)})`;
            } else if (preset === 'yearly') {
                startDate = `${year}-01-01`;
                label = `Tahunan YtD (${formatDateIndo(startDate)} — ${formatDateIndo(endDate)})`;
            } else { // monthly (default)
                const m = String(month).padStart(2, '0');
                startDate = `${year}-${m}-01`;
                label = `Bulanan MtD (${formatDateIndo(startDate)} — ${formatDateIndo(endDate)})`;
            }

            return { startDate, endDate, label };
        }

        // ============================================================================
        // CUSTOM DATEPICKER CONTROLLER (FORMAT RESMI DD-MM-YYYY: HARI-BULAN-TAHUN)
        // ============================================================================
        let calendarViewYear = 2026;
        let calendarViewMonth = 10; // 0-indexed: 10 is November

        const monthNamesIndo = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        function toggleDatePickerPopup() {
            const popup = document.getElementById('datePickerPopup');
            if (!popup) return;
            const isHidden = popup.classList.contains('hidden');
            if (isHidden) {
                const curVal = document.getElementById('filterDate')?.value || '2026-11-30';
                const parts = curVal.split('-');
                if (parts.length === 3) {
                    calendarViewYear = parseInt(parts[0], 10);
                    calendarViewMonth = parseInt(parts[1], 10) - 1;
                }
                renderCustomCalendar();
                popup.classList.remove('hidden');
            } else {
                popup.classList.add('hidden');
            }
        }

        function hideDatePickerPopup() {
            const popup = document.getElementById('datePickerPopup');
            if (popup) popup.classList.add('hidden');
        }

        function navigateCalendarMonth(step) {
            calendarViewMonth += step;
            if (calendarViewMonth < 0) {
                calendarViewMonth = 11;
                calendarViewYear--;
            } else if (calendarViewMonth > 11) {
                calendarViewMonth = 0;
                calendarViewYear++;
            }
            renderCustomCalendar();
        }

        function renderCustomCalendar() {
            const headerText = document.getElementById('calendarMonthYearText');
            const grid = document.getElementById('calendarDaysGrid');
            if (!headerText || !grid) return;

            headerText.textContent = `${monthNamesIndo[calendarViewMonth]} ${calendarViewYear}`;

            const curVal = document.getElementById('filterDate')?.value || '2026-11-30';

            const firstDayOfWeek = new Date(calendarViewYear, calendarViewMonth, 1).getDay();
            const daysInMonth = new Date(calendarViewYear, calendarViewMonth + 1, 0).getDate();

            let html = '';

            for (let i = 0; i < firstDayOfWeek; i++) {
                html += `<div class="p-1.5 text-transparent select-none">-</div>`;
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const mm = String(calendarViewMonth + 1).padStart(2, '0');
                const dd = String(d).padStart(2, '0');
                const isoStr = `${calendarViewYear}-${mm}-${dd}`;
                const isSelected = isoStr === curVal;

                // Izinkan pemilihan seluruh tanggal pada kalender bulan yang sedang dilihat
                const isOutOfRange = false;

                if (isOutOfRange) {
                    html += `<div class="p-1.5 text-gray-300 cursor-not-allowed text-[11px] select-none">${d}</div>`;
                } else if (isSelected) {
                    html += `<button type="button" onclick="selectCalendarDate('${isoStr}')"
                        class="p-1.5 bg-blue-600 text-white font-bold rounded-lg shadow-2xs text-[11px] cursor-pointer hover:bg-blue-700 transition">${d}</button>`;
                } else {
                    html += `<button type="button" onclick="selectCalendarDate('${isoStr}')"
                        class="p-1.5 text-gray-700 hover:bg-blue-50 hover:text-blue-700 font-semibold rounded-lg text-[11px] cursor-pointer transition">${d}</button>`;
                }
            }

            grid.innerHTML = html;
        }

        function selectCalendarDate(isoStr) {
            const filterDateEl = document.getElementById('filterDate');
            const filterDisplayEl = document.getElementById('filterDateDisplay');
            if (!filterDateEl || !filterDisplayEl) return;

            filterDateEl.value = isoStr;
            const parts = isoStr.split('-');
            if (parts.length === 3) {
                // Format DD-MM-YYYY (Hari-Bulan-Tahun) persis seperti Dashboard MMM
                filterDisplayEl.value = `${parts[2]}-${parts[1]}-${parts[0]}`;
            }

            hideDatePickerPopup();
            onSingleDateChanged();
        }

        function selectCalendarMonthEdge(edge) {
            const mm = String(calendarViewMonth + 1).padStart(2, '0');
            const day = edge === 'start'
                ? '01'
                : String(new Date(calendarViewYear, calendarViewMonth + 1, 0).getDate()).padStart(2, '0');
            selectCalendarDate(`${calendarViewYear}-${mm}-${day}`);
        }

        // Tutup popup saat klik di luar
        document.addEventListener('click', function (e) {
            const container = document.getElementById('datePickerContainer');
            const popup = document.getElementById('datePickerPopup');
            if (container && popup && !container.contains(e.target)) {
                popup.classList.add('hidden');
            }
        });

        // Handler perubahan tanggal tunggal pada input #filterDate
        function onSingleDateChanged() {
            const filterDateEl = document.getElementById('filterDate');
            const baseDate = filterDateEl ? filterDateEl.value : '2026-11-30';
            const { startDate, endDate, label } = calculateDateRangeFromSelected(baseDate, currentActivePreset);

            if (document.getElementById('startDate')) document.getElementById('startDate').value = startDate;
            if (document.getElementById('endDate')) document.getElementById('endDate').value = endDate;

            tablePaginationState.dt = { page: 1, pageSize: 10 };
            tablePaginationState.cost = { page: 1, pageSize: 10 };
            tablePaginationState.spk = { page: 1, pageSize: 10 };
            if (document.getElementById('pageSizeDt')) document.getElementById('pageSizeDt').value = '10';
            if (document.getElementById('pageSizeCost')) document.getElementById('pageSizeCost').value = '10';
            if (document.getElementById('pageSizeSpk')) document.getElementById('pageSizeSpk').value = '10';

            applyFilters();
            showToast(`Filter tanggal diubah: ${label}`);
        }

        function setPeriodPreset(type) {
            currentActivePreset = type;
            clearActivePreset();

            const filterDateEl = document.getElementById('filterDate');
            const baseDate = filterDateEl ? filterDateEl.value : '2026-11-30';
            const { startDate, endDate, label } = calculateDateRangeFromSelected(baseDate, type);

            if (document.getElementById('startDate')) document.getElementById('startDate').value = startDate;
            if (document.getElementById('endDate')) document.getElementById('endDate').value = endDate;

            tablePaginationState.dt = { page: 1, pageSize: 10 };
            tablePaginationState.cost = { page: 1, pageSize: 10 };
            tablePaginationState.spk = { page: 1, pageSize: 10 };
            if (document.getElementById('pageSizeDt')) document.getElementById('pageSizeDt').value = '10';
            if (document.getElementById('pageSizeCost')) document.getElementById('pageSizeCost').value = '10';
            if (document.getElementById('pageSizeSpk')) document.getElementById('pageSizeSpk').value = '10';

            document.querySelectorAll(`.preset-btn[data-preset="${type}"]`).forEach(btn => {
                btn.classList.remove('text-gray-600', 'font-medium');
                btn.classList.add('bg-white', 'text-blue-700', 'font-bold', 'shadow-xs', 'border', 'border-gray-200/80');
            });

            applyFilters();
            showToast(`Pintasan periode: ${label}`);
        }

        function setDatePreset(start, end, label) {
            document.getElementById('startDate').value = start;
            document.getElementById('endDate').value = end;

            tablePaginationState.dt = { page: 1, pageSize: 10 };
            tablePaginationState.cost = { page: 1, pageSize: 10 };
            tablePaginationState.spk = { page: 1, pageSize: 10 };
            if (document.getElementById('pageSizeDt')) document.getElementById('pageSizeDt').value = '10';
            if (document.getElementById('pageSizeCost')) document.getElementById('pageSizeCost').value = '10';
            if (document.getElementById('pageSizeSpk')) document.getElementById('pageSizeSpk').value = '10';

            clearActivePreset();
            applyFilters();
            showToast(`Menampilkan periode ${label}`);
        }
        function normalizeJenisSize(val) {
            const upper = String(val || '').trim().toUpperCase();
            if (!upper) return '';
            if (upper === 'LAIN-LAIN') return 'OTHER';
            return upper;
        }

        function matchesCategoryFilter(itemOrLog, selectedCat) {
            if (!selectedCat || selectedCat === 'ALL') return true;
            const target = normalizeJenisSize(selectedCat);
            const direct = normalizeJenisSize(itemOrLog?.jenisSize || itemOrLog?.category || '');
            if (direct === target) return true;
            if (itemOrLog?.code) {
                const m = masterMachines.find(mac => mac.code === itemOrLog.code);
                if (m && normalizeJenisSize(m.jenisSize || m.category || '') === target) {
                    return true;
                }
            }
            return false;
        }

        function matchesBulanFilter(log, selectedBulan) {
            if (!selectedBulan || selectedBulan === 'ALL') return true;
            const target = String(selectedBulan).trim().toUpperCase();
            const logBulan = String(log?.bulan || '').trim().toUpperCase();
            return logBulan ? logBulan === target : true;
        }

        function syncDateRangeFromBulan(bulanVal) {
            const logs = (typeof dailyMaintenanceLogs !== 'undefined' && Array.isArray(dailyMaintenanceLogs))
                ? dailyMaintenanceLogs
                : [];
            const matching = bulanVal === 'ALL'
                ? logs
                : logs.filter(l => String(l.bulan || '').toUpperCase() === String(bulanVal).toUpperCase());

            const dates = matching
                .map(l => l.date)
                .filter(d => typeof d === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(d))
                .sort();

            if (dates.length > 0) {
                const firstIso = dates[0];
                const lastIso = dates[dates.length - 1];
                const startEl = document.getElementById('startDate');
                const endEl = document.getElementById('endDate');
                const filterDateEl = document.getElementById('filterDate');
                const filterDisplayEl = document.getElementById('filterDateDisplay');

                if (startEl) startEl.value = firstIso;
                if (endEl) endEl.value = lastIso;
                if (filterDateEl) filterDateEl.value = lastIso;
                const parts = lastIso.split('-');
                if (parts.length === 3) {
                    calendarViewYear = parseInt(parts[0], 10);
                    calendarViewMonth = parseInt(parts[1], 10) - 1;
                    if (filterDisplayEl) {
                        filterDisplayEl.value = `${parts[2]}-${parts[1]}-${parts[0]}`;
                    }
                }
            }
        }

        function onBulanChanged() {
            const bulanVal = document.getElementById('filterBulan')?.value || 'ALL';
            syncDateRangeFromBulan(bulanVal);
            applyFilters();
            showToast(`Filter bulan: ${bulanVal === 'ALL' ? 'Semua Bulan' : bulanVal}`);
        }

        function setCategoryPill(cat) {
            const normalizedCat = cat === 'ALL' ? 'ALL' : normalizeJenisSize(cat);
            const input = document.getElementById('filterCategory');
            if (input) input.value = normalizedCat;

            document.querySelectorAll('.cat-pill').forEach(btn => {
                btn.classList.remove('bg-[#d92546]', 'text-white', 'font-bold', 'shadow-xs');
                btn.classList.add('text-gray-600', 'font-medium', 'hover:text-gray-900');
            });

            const active = document.getElementById(`catPill-${normalizedCat}`) || document.getElementById(`catPill-${cat}`);
            if (active) {
                active.classList.remove('text-gray-600', 'font-medium', 'hover:text-gray-900');
                active.classList.add('bg-[#d92546]', 'text-white', 'font-bold', 'shadow-xs');
            }

            updateMachineDropdown();
            applyFilters();
            showToast(`Filter JENIS/SIZE: ${normalizedCat === 'ALL' ? 'Semua' : normalizedCat}`);
        }

        let _availableMachinesForDropdown = [];

        function updateMachineDropdown() {
            const branchEl = document.getElementById('filterBranch');
            const selectedBranch = branchEl ? branchEl.value : 'ALL';
            const catEl = document.getElementById('filterCategory');
            const selectedCat = catEl ? catEl.value : 'ALL';
            const machineInput = document.getElementById('filterMachineCode');
            if (!machineInput) return;

            _availableMachinesForDropdown = masterMachines.filter(m => {
                const matchBranch = (selectedBranch === 'ALL') || (m.branch === selectedBranch);
                const matchCategory = matchesCategoryFilter(m, selectedCat);
                return matchBranch && matchCategory;
            });

            if (machineInput.value !== 'ALL' && !_availableMachinesForDropdown.some(m => m.code === machineInput.value)) {
                machineInput.value = 'ALL';
            }

            syncMachineComboboxLabel();
            const searchKw = document.getElementById('machineSearchInput')?.value || '';
            renderMachineComboboxList(searchKw);
        }

        function syncMachineComboboxLabel() {
            const labelEl = document.getElementById('machineComboboxLabel');
            const machineInput = document.getElementById('filterMachineCode');
            if (!labelEl || !machineInput) return;
            if (machineInput.value === 'ALL') {
                labelEl.textContent = `Semua Asset (${_availableMachinesForDropdown.length})`;
                return;
            }
            const found = masterMachines.find(m => m.code === machineInput.value);
            labelEl.textContent = found ? `[${found.branch}] ${found.code} — ${found.unitName}` : machineInput.value;
        }

        function renderMachineComboboxList(keyword = '') {
            const listEl = document.getElementById('machineComboboxList');
            const currentVal = document.getElementById('filterMachineCode')?.value || 'ALL';
            if (!listEl) return;

            const kw = String(keyword || '').toLowerCase().trim();
            const matched = kw === ''
                ? _availableMachinesForDropdown
                : _availableMachinesForDropdown.filter(m => {
                    const hay = `[${m.branch}] ${m.code} ${m.unitName}`.toLowerCase();
                    return hay.includes(kw);
                });

            let html = '';
            if (kw === '') {
                const activeAllCls = currentVal === 'ALL' ? 'bg-blue-50 text-blue-700 font-bold' : 'text-gray-700 hover:bg-slate-50 font-semibold';
                html += `<button type="button" onclick="selectMachineOption('ALL')" class="w-full text-left px-3 py-2 ${activeAllCls} transition cursor-pointer block">Semua Asset (${_availableMachinesForDropdown.length})</button>`;
            }

            if (matched.length === 0) {
                html += `<div class="px-3 py-4 text-center text-gray-400 italic">Tidak ada mesin yang cocok dengan "${kw}"</div>`;
            } else {
                html += matched.map(m => {
                    const isActive = m.code === currentVal;
                    const cls = isActive ? 'bg-blue-50 text-blue-700 font-bold' : 'text-gray-700 hover:bg-slate-50';
                    return `<button type="button" onclick="selectMachineOption('${String(m.code).replace(/'/g, "\\'")}')" class="w-full text-left px-3 py-1.5 ${cls} transition cursor-pointer block truncate" title="[${m.branch}] ${m.code} — ${m.unitName}">[${m.branch}] <span class="font-semibold">${m.code}</span> — ${m.unitName}</button>`;
                }).join('');
            }

            listEl.innerHTML = html;
        }

        function toggleMachineCombobox() {
            const menu = document.getElementById('machineComboboxMenu');
            if (!menu) return;
            const willOpen = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !willOpen);
            if (willOpen) {
                const searchInput = document.getElementById('machineSearchInput');
                if (searchInput) {
                    renderMachineComboboxList(searchInput.value);
                    setTimeout(() => searchInput.focus(), 20);
                }
            }
        }

        function closeMachineCombobox() {
            const menu = document.getElementById('machineComboboxMenu');
            if (menu) menu.classList.add('hidden');
        }

        function filterMachineDropdownOptions(keyword) {
            renderMachineComboboxList(keyword);
        }

        function selectMachineOption(code) {
            const machineInput = document.getElementById('filterMachineCode');
            if (machineInput) machineInput.value = code || 'ALL';
            syncMachineComboboxLabel();
            closeMachineCombobox();
            applyFilters();
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('machineComboboxWrapper');
            if (wrapper && !wrapper.contains(e.target)) {
                closeMachineCombobox();
            }
        });

        // ============================================================================
        // 4. AGGREGATION & BUSINESS CALCULATION ENGINE
        // ============================================================================
        // Aturan Bisnis Baru Mentor:
        // Penentu kategori adalah Request By (kolom E), BUKAN teks Problem / Employee.
        // - Kosong -> diabaikan (bukan DT & bukan PM, durasi = 0)
        // - Mengandung "PLANNER" (case-insensitive) -> PM / Perawatan (DT = 0)
        // - Selain "PLANNER" (dan tidak kosong) -> Downtime (DT) (PM = 0)
        function isEmptyRequestLog(log) {
            if (!log) return true;
            if (log.isEmpty === true) return true;
            if (log.requestBy !== undefined && log.requestBy !== null) {
                return String(log.requestBy).trim() === '';
            }
            return (log.spkDt === 0 && log.spkPm === 0);
        }

        function isPmLog(log) {
            if (!log || isEmptyRequestLog(log)) return false;
            if (log.requestBy !== undefined && log.requestBy !== null) {
                return String(log.requestBy).toUpperCase().includes('PLANNER');
            }
            return log.spkPm === 1 && log.spkDt === 0;
        }

        function isActualDtLog(log) {
            if (!log || isEmptyRequestLog(log) || isPmLog(log)) return false;
            return true;
        }

        function computeAggregates(startDate, endDate, branch, category, machineCode, keyword, bulan = 'ALL') {
            const targetMachines = masterMachines.filter(m => {
                const matchBranch = (branch === 'ALL') || (m.branch === branch);
                const matchCode = (machineCode === 'ALL') || (m.code === machineCode);
                return matchBranch && matchCode;
            });

            const effectiveLogs = getEffectiveDailyLogs();
            let aggregated = targetMachines.map(machine => {
                const logs = effectiveLogs.filter(log =>
                    !isEmptyRequestLog(log) &&
                    log.code === machine.code &&
                    ((branch === 'ALL') || (log.branch === branch)) &&
                    (!startDate || log.date >= startDate) &&
                    (!endDate || log.date <= endDate) &&
                    matchesBulanFilter(log, bulan) &&
                    matchesCategoryFilter(log, category)
                );

                // Jika filter kategori aktif namun mesin ini tidak punya log yang cocok dan kategori mesin juga tidak cocok, tandai untuk di-exclude
                const machineMatchesCat = matchesCategoryFilter(machine, category);

                const dtRepair = logs.reduce((sum, l) => sum + (isActualDtLog(l) ? Number(l.dtRepair || 0) : 0), 0);
                const dtPm = logs.reduce((sum, l) => sum + (isPmLog(l) ? (Number(l.pmRegular || 0) + Number(l.pmDaily || 0)) : 0), 0);
                const totalHours = dtRepair + dtPm;

                const costDt = logs.reduce((sum, l) => sum + (isActualDtLog(l) ? Number(l.costDt || 0) : 0), 0);
                const costPm = logs.reduce((sum, l) => sum + (isPmLog(l) ? Number(l.costPm || 0) : 0), 0);
                const totalCost = costDt + costPm;

                const spkDt = logs.filter(l => isActualDtLog(l)).length;
                const spkPm = logs.filter(l => isPmLog(l)).length;
                const totalSpk = spkDt + spkPm;

                // Problem summary khusus kerusakan riil (mengabaikan PM dari PLANNER)
                const uniqueProblems = [...new Set(logs.filter(l => l.problem && l.problem !== '-' && isActualDtLog(l)).map(l => `[${l.date.slice(8, 10)}/${l.date.slice(5, 7)}] ${l.problem}`))];
                const problemSummary = uniqueProblems.length > 0
                    ? uniqueProblems.slice(0, 3).join('; ') + (uniqueProblems.length > 3 ? ` (+${uniqueProblems.length - 3} lainnya)` : '')
                    : 'Tidak ada catatan kerusakan pada periode ini';

                const uniqueParts = [...new Set(logs.filter(l => l.sparepart && l.sparepart !== '-').map(l => l.sparepart))];
                const sparepartSummary = uniqueParts.length > 0
                    ? uniqueParts.slice(0, 3).join('; ') + (uniqueParts.length > 3 ? ` (+${uniqueParts.length - 3} lainnya)` : '')
                    : '-';

                return {
                    ...machine,
                    _include: machineMatchesCat || logs.length > 0,
                    logs,
                    dtRepair,
                    dtPm,
                    totalHours,
                    costDt,
                    costPm,
                    totalCost,
                    spkDt,
                    spkPm,
                    totalSpk,
                    problemSummary,
                    sparepartSummary
                };
            }).filter(item => item._include);

            if (keyword) {
                const q = keyword.toLowerCase();
                aggregated = aggregated.filter(item =>
                    item.code.toLowerCase().includes(q) ||
                    item.unitName.toLowerCase().includes(q) ||
                    item.branch.toLowerCase().includes(q) ||
                    item.problemSummary.toLowerCase().includes(q) ||
                    item.sparepartSummary.toLowerCase().includes(q)
                );
            }

            const totals = {
                dtRepair: aggregated.reduce((s, i) => s + i.dtRepair, 0),
                dtPm: aggregated.reduce((s, i) => s + i.dtPm, 0),
                costDt: aggregated.reduce((s, i) => s + i.costDt, 0),
                costPm: aggregated.reduce((s, i) => s + i.costPm, 0),
                spkDt: aggregated.reduce((s, i) => s + i.spkDt, 0),
                spkPm: aggregated.reduce((s, i) => s + i.spkPm, 0),
            };
            totals.totalHours = totals.dtRepair + totals.dtPm;
            totals.totalCost = totals.costDt + totals.costPm;
            totals.totalSpk = totals.spkDt + totals.spkPm;

            return { aggregated, totals };
        }

        // ============================================================================
        // 5. VIEW RENDERERS
        // ============================================================================
        function renderEmptyRow(colSpan, message) {
            return `<tr><td colspan="${colSpan}" class="py-4 text-center text-gray-500">${message}</td></tr>`;
        }

        function renderKpiCards(totals) {
            const dtEl = document.getElementById('kpiDtRepair');
            if (dtEl) dtEl.textContent = `${totals.dtRepair.toFixed(2)} Jam`;

            const dtHeaderDt = document.getElementById('dtHeaderDtVal');
            const dtHeaderPm = document.getElementById('dtHeaderPmVal');
            const dtHeaderTotal = document.getElementById('dtHeaderTotalVal');
            if (dtHeaderDt) dtHeaderDt.textContent = `${totals.dtRepair.toFixed(2)} Jam`;
            if (dtHeaderPm) dtHeaderPm.textContent = `${totals.dtPm.toFixed(2)} Jam`;
            if (dtHeaderTotal) dtHeaderTotal.textContent = `${totals.totalHours.toFixed(2)} Jam`;

            const dtSub = document.getElementById('kpiDtSubtitle');
            if (dtSub) {
                const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
                const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
                const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
                const category = document.getElementById('filterCategory') ? document.getElementById('filterCategory').value : 'ALL';
                const bulan = document.getElementById('filterBulan') ? document.getElementById('filterBulan').value : 'ALL';
                const machineCode = document.getElementById('filterMachineCode') ? document.getElementById('filterMachineCode').value : 'ALL';
                const pureDtTickets = getEffectiveDailyLogs().filter(l => {
                    const matchBranch = (branch === 'ALL') || (l.branch === branch);
                    const matchDate = (!startDate || l.date >= startDate) && (!endDate || l.date <= endDate);
                    const matchCode = (machineCode === 'ALL') || (l.code === machineCode);
                    return matchBranch && matchDate && matchCode && matchesCategoryFilter(l, category) && matchesBulanFilter(l, bulan) && isActualDtLog(l);
                }).length;
                dtSub.textContent = `${pureDtTickets} Tiket Kerusakan & Gangguan (Non-Planner)`;
            }

            const costEl = document.getElementById('kpiTotalCost');
            if (costEl) costEl.textContent = formatIDR(totals.totalCost);

            const spkEl = document.getElementById('kpiTotalSpk');
            if (spkEl) spkEl.textContent = `${totals.totalSpk} SPK`;

            const branchEl = document.getElementById('filterBranch');
            const selectedBranch = branchEl ? branchEl.value : 'ALL';
            let branchProjects = maintenanceProjectsList;
            if (selectedBranch !== 'ALL') {
                branchProjects = branchProjects.filter(p => p.branch === selectedBranch);
            }
            const prjEl = document.getElementById('kpiTotalPrj');
            if (prjEl) prjEl.textContent = `${branchProjects.length} Project`;
            const prjSub = document.getElementById('kpiPrjSubtitle');
            if (prjSub) {
                const doneCount = branchProjects.filter(p => p.status === 'SELESAI').length;
                const progCount = branchProjects.filter(p => p.status === 'PROSES').length;
                const outCount = branchProjects.filter(p => p.status === 'OUTSTANDING').length;
                prjSub.textContent = selectedBranch === 'ALL'
                    ? `${doneCount} Closed • ${progCount} Assignment • ${outCount} Waiting`
                    : `Proyek Cabang ${selectedBranch}: ${branchProjects.length} Terdaftar • ${doneCount} Closed`;
            }

            // Update panelView_prj header badges
            const prjHeaderTotal = document.getElementById('prjHeaderTotalVal');
            const prjHeaderCompleted = document.getElementById('prjHeaderCompletedVal');
            const prjHeaderActive = document.getElementById('prjHeaderActiveVal');
            if (prjHeaderTotal) prjHeaderTotal.textContent = `${branchProjects.length} Proyek`;
            const donePrjCount = branchProjects.filter(p => p.status === 'SELESAI').length;
            const activeProjectsCount = branchProjects.length - donePrjCount;
            if (prjHeaderCompleted) prjHeaderCompleted.textContent = `${donePrjCount} Selesai`;
            if (prjHeaderActive) prjHeaderActive.textContent = `${activeProjectsCount} Berjalan`;
            const isPrjOpen = !document.getElementById('prjWorkflowDetailContainer')?.classList.contains('hidden');
            const cardPrjActionText = document.getElementById('cardPrjActionText');
            const cardPrjActionIcon = document.getElementById('cardPrjActionIcon');
            if (cardPrjActionText) {
                cardPrjActionText.textContent = isPrjOpen
                    ? `Tutup Rincian ${branchProjects.length} Project`
                    : `Buka Rincian ${branchProjects.length} Project`;
            }
            if (cardPrjActionIcon) {
                if (isPrjOpen) cardPrjActionIcon.classList.add('rotate-180');
                else cardPrjActionIcon.classList.remove('rotate-180');
            }
        }

        // ============================================================================
        // 5.1 EXECUTIVE MODULAR DASHBOARD CONTROLLER (DT, BIAYA, SPK, PROJECT)
        // ============================================================================
        let currentActiveDashboardTab = 'dt'; // 'dt', 'cost', 'spk', 'prj'

        // FUNGSI GANTI FOKUS MODUL (SLIM TAB BAR RESMI PERUSAHAAN MMM)
        function switchDashboardTab(tabId) {
            currentActiveDashboardTab = tabId;
            const tabs = ['dt', 'cost', 'spk', 'prj'];

            const TAB_THEME = {
                dt:   { border: 'border-red-600',    text: 'text-red-600' },
                cost: { border: 'border-amber-500',  text: 'text-amber-600' },
                spk:  { border: 'border-blue-600',   text: 'text-blue-600' },
                prj:  { border: 'border-indigo-600', text: 'text-indigo-600' }
            };
            const allActiveBorders = ['border-red-600', 'border-amber-500', 'border-blue-600', 'border-indigo-600'];
            const allActiveTexts = ['text-red-600', 'text-amber-600', 'text-blue-600', 'text-indigo-600'];

            tabs.forEach(t => {
                const tabBtn = document.getElementById(`tabNav_${t}`);
                const panel = document.getElementById(`panelView_${t}`);
                const theme = TAB_THEME[t] || TAB_THEME.dt;

                if (t === tabId) {
                    if (tabBtn) {
                        tabBtn.classList.remove('border-transparent', 'text-gray-500', 'font-medium', ...allActiveBorders, ...allActiveTexts);
                        tabBtn.classList.add(theme.border, theme.text, 'font-bold');
                        const icon = tabBtn.querySelector('svg');
                        if (icon) {
                            icon.classList.remove('text-gray-400', 'group-hover:text-amber-600', 'group-hover:text-blue-600', 'group-hover:text-indigo-600', ...allActiveTexts);
                            icon.classList.add(theme.text);
                        }
                    }
                    if (panel) panel.classList.remove('hidden');
                } else {
                    if (tabBtn) {
                        tabBtn.classList.remove('font-bold', ...allActiveBorders, ...allActiveTexts);
                        tabBtn.classList.add('border-transparent', 'text-gray-500', 'font-medium');
                        const icon = tabBtn.querySelector('svg');
                        if (icon) {
                            icon.classList.remove(...allActiveTexts);
                            icon.classList.add('text-gray-400');
                        }
                    }
                    if (panel) panel.classList.add('hidden');
                }
            });

            // Sinkronisasi visibility Frekuensi Masalah Berulang & Klasifikasi DT Utility (tampil di bawah grafik pada tab DT)
            const secRecurring = document.getElementById('sectionRecurringFreq');
            if (secRecurring) {
                if (tabId === 'dt') {
                    secRecurring.classList.remove('hidden');
                } else {
                    secRecurring.classList.add('hidden');
                }
            }
            const secUtilityDt = document.getElementById('sectionUtilityDtClassification');
            if (secUtilityDt) {
                if (tabId === 'dt') {
                    secUtilityDt.classList.remove('hidden');
                } else {
                    secUtilityDt.classList.add('hidden');
                }
            }

            if (tabId === 'dt') {
                if (typeof renderDtTrendLineChart === 'function') renderDtTrendLineChart();
            }
            if (tabId === 'cost') {
                setTimeout(() => {
                    if (typeof renderDailyCostTrendChart === 'function') renderDailyCostTrendChart();
                }, 40);
            }
            if (tabId === 'spk') {
                closeWorkflowDetail();
            }
            if (tabId === 'prj') {
                closePrjWorkflowDetail();
                renderPrjTable();
            }
        }

        // ============================================================================
        // 5.1.B SILENT AUTO-CYCLE CONTROLLER (ROTATION EVERY 6 SECONDS ON IDLE)
        // ============================================================================
        const KIOSK_SETTINGS = {
            tabs: ['dt', 'cost', 'spk', 'prj'],
            cycleIntervalMs: 6000,   // Berpindah setiap 6 detik
            idleResumeMs: 10000      // Jika kursor diam selama 10 detik, auto-slide lanjut lagi
        };

        let isKioskEnabled = false;          // Status auto-cycle (dimatikan sesuai instruksi user)
        let isKioskUserInteracting = false;   // Sedang dijeda karena user sedang gerak mouse/klik
        let kioskIdleTimer = null;           // Timer deteksi kursor diam untuk resume
        let kioskCycleTimer = null;          // Timer pergantian tab setiap 6 detik

        function initKioskAutoCycle() {
            setupKioskEventListeners();
            // startKioskCycle(); // Dinonaktifkan: tidak auto-slide otomatis
        }

        function startKioskCycle() {
            if (!isKioskEnabled) return;
            stopKioskCycle();

            kioskCycleTimer = setInterval(() => {
                advanceKioskTab();
            }, KIOSK_SETTINGS.cycleIntervalMs);
        }

        function advanceKioskTab() {
            const currentIndex = KIOSK_SETTINGS.tabs.indexOf(currentActiveDashboardTab);
            const nextIndex = (currentIndex + 1) % KIOSK_SETTINGS.tabs.length;
            const nextTab = KIOSK_SETTINGS.tabs[nextIndex];
            switchDashboardTab(nextTab);
        }

        function stopKioskCycle() {
            if (kioskCycleTimer) {
                clearInterval(kioskCycleTimer);
                kioskCycleTimer = null;
            }
        }

        function pauseKioskOnInteraction() {
            if (!isKioskEnabled) return;

            // Hentikan timer putaran otomatis
            stopKioskCycle();
            isKioskUserInteracting = true;

            // Reset timer idle resume
            if (kioskIdleTimer) clearTimeout(kioskIdleTimer);

            // Bila kursor diam / tidak ada interaksi selama 10 detik, lanjutkan kembali
            kioskIdleTimer = setTimeout(() => {
                isKioskUserInteracting = false;
                if (isKioskEnabled) {
                    startKioskCycle();
                }
            }, KIOSK_SETTINGS.idleResumeMs);
        }

        function toggleKioskAutoCycle(forceState) {
            if (typeof forceState === 'boolean') {
                isKioskEnabled = forceState;
            } else {
                isKioskEnabled = !isKioskEnabled;
            }

            if (!isKioskEnabled) {
                stopKioskCycle();
                if (kioskIdleTimer) clearTimeout(kioskIdleTimer);
            } else {
                isKioskUserInteracting = false;
                startKioskCycle();
            }
        }

        function setupKioskEventListeners() {
            // Pantau pergerakan mouse, klik, scroll, dan sentuhan
            const events = ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart'];
            events.forEach(evt => {
                window.addEventListener(evt, () => {
                    if (isKioskEnabled) {
                        pauseKioskOnInteraction();
                    }
                }, { passive: true });
            });
        }

        // FUNGSI TOGGLE DETAIL TABEL (COLLAPSIBLE / ACCORDION)
        function toggleDetailTable(type) {
            if (type === 'prj') {
                const container = document.getElementById('prjWorkflowDetailContainer');
                if (container && !container.classList.contains('hidden')) {
                    closePrjWorkflowDetail();
                } else {
                    switchDashboardTab('prj');
                    toggleProjectStatusDetail('ALL');
                }
                return;
            }
            if (type === 'spk') {
                const container = document.getElementById('spkWorkflowDetailContainer');
                if (container && !container.classList.contains('hidden')) {
                    closeWorkflowDetail();
                } else {
                    switchDashboardTab('spk');
                    toggleWorkflowStatusDetail('OPEN');
                }
                return;
            }
            const containerId = `${type}DetailContainer`;
            const container = document.getElementById(containerId);
            const btnText = document.getElementById(`btnToggle${capitalize(type)}Text`);
            const cardText = document.getElementById(`card${capitalize(type)}ActionText`);
            const cardIcon = document.getElementById(`card${capitalize(type)}ActionIcon`);
            if (!container) return;

            const isHidden = container.classList.contains('hidden');
            if (isHidden) {
                container.classList.remove('hidden');
                const titleMap = { dt: 'Detail Tabel DT', cost: 'Detail Biaya', spk: 'Detail Tabel SPK', prj: 'Rincian Project' };
                if (btnText) btnText.textContent = `Tutup ${titleMap[type] || 'Detail'} ▲`;
                if (cardText) cardText.textContent = `Tutup ${titleMap[type] || 'Detail'}`;
                if (cardIcon) cardIcon.classList.add('rotate-180');
                setTimeout(() => {
                    container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 80);
            } else {
                container.classList.add('hidden');
                const titleMap = { dt: 'Detail Tabel DT', cost: 'Detail Biaya', spk: 'Detail Tabel SPK', prj: 'Rincian Project' };
                if (btnText) btnText.textContent = `Buka ${titleMap[type] || 'Detail'} ▼`;
                if (cardText) cardText.textContent = `Buka ${titleMap[type] || 'Detail'}`;
                if (cardIcon) cardIcon.classList.remove('rotate-180');
            }
        }

        function capitalize(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        // ============================================================================
        // KATEGORI PROBLEM DOWNTIME & DRILLDOWN BREAKDOWN (GAYA RESMI DASHBOARD MMM)
        // ============================================================================
        const PROBLEM_CATEGORIES = {
            mechanical: {
                key: 'mechanical',
                name: 'Mekanikal & Hidrolik',
                short: 'Mekanikal',
                keywords: ['tiebar', 'hidrolik', 'valve', 'selang', 'platen', 'oli', 'cylinder', 'baut', 'leak', 'bocor', 'seal', 'pompa', 'press', 'mechanical', 'bearing', 'rantai', 'gear'],
                color: '#0284c7'
            },
            barrel_heater: {
                key: 'barrel_heater',
                name: 'Barel, Nozzle & Heater Suhu',
                short: 'Barel & Suhu',
                keywords: ['barel', 'barrel', 'nozzle', 'heater', 'suhu', 'termokopel', 'overheat', 'tc', 'pemanas', 'hopper', 'dryer', 'band heater'],
                color: '#ea580c'
            },
            electrical_servo: {
                key: 'electrical_servo',
                name: 'Elektrikal, Inverter & Servo Drive',
                short: 'Elektrikal & Servo',
                keywords: ['servo', 'inverter', 'plc', 'kabel', 'trip', 'motor', 'mcb', 'listrik', 'fuse', 'kontaktor', 'power', 'grounding', 'fasa', 'drive', 'alarm'],
                color: '#9333ea'
            },
            utility: {
                key: 'utility',
                name: 'Utility (Chiller & Kompresor)',
                short: 'Utility & Chiller',
                keywords: ['chiller', 'kompresor', 'freon', 'angin', 'cooling', 'water', 'pipa', 'evaporator', 'kondensor', 'fan', 'utility'],
                color: '#0d9488'
            },
            sensor_other: {
                key: 'sensor_other',
                name: 'Sensor, Mould & Lainnya',
                short: 'Sensor / Mould',
                keywords: ['sensor', 'mould', 'matras', 'cetakan', 'robot', 'ejector', 'lampu', 'andon', 'limit switch', 'core', 'air blow'],
                color: '#64748b'
            }
        };

        function classifyProblem(problemText) {
            if (!problemText) return PROBLEM_CATEGORIES.sensor_other;
            const p = problemText.toLowerCase();
            for (const catKey of ['barrel_heater', 'electrical_servo', 'utility', 'mechanical']) {
                const cat = PROBLEM_CATEGORIES[catKey];
                for (const kw of cat.keywords) {
                    if (p.includes(kw)) return cat;
                }
            }
            return PROBLEM_CATEGORIES.sensor_other;
        }

        let activeBreakdownData = {
            title: '',
            hours: 0,
            allLogs: [],
            filteredLogs: []
        };

        function openMachineBreakdownModal(machineCode) {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const machine = masterMachines.find(m => m.code === machineCode) || { code: machineCode, unitName: 'Unit Mesin' };

            // Ambil hanya tiket kerusakan nyata/unconditional (Abaikan PM / Perawatan Regular)
            const logs = getEffectiveDailyLogs().filter(l =>
                l.code === machineCode &&
                (!startDate || l.date >= startDate) &&
                (!endDate || l.date <= endDate) &&
                isActualDtLog(l)
            );

            // Urutkan dari jam downtime terbesar ke terkecil
            logs.sort((a, b) => (b.dtRepair || 0) - (a.dtRepair || 0));

            const totalDt = logs.reduce((sum, l) => sum + (l.dtRepair || 0), 0);
            activeBreakdownData = {
                title: `Mesin ${machine.code} — ${machine.unitName || ''}`,
                hours: totalDt,
                isCostMode: false,
                isSpkMode: false,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Rincian seluruh tiket kerusakan & riwayat perbaikan mesin ${machine.code} (Murni DT)`;

            showDtBreakdownModal();
        }

        function openCategoryBreakdownModal(catKey) {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
            const category = document.getElementById('filterCategory') ? document.getElementById('filterCategory').value : 'ALL';
            const bulan = document.getElementById('filterBulan') ? document.getElementById('filterBulan').value : 'ALL';
            const machineCode = document.getElementById('filterMachineCode') ? document.getElementById('filterMachineCode').value : 'ALL';
            const cat = PROBLEM_CATEGORIES[catKey] || PROBLEM_CATEGORIES.sensor_other;

            // Ambil hanya tiket DT (Request By bukan PLANNER & tidak kosong) sesuai filter aktif
            const logs = getEffectiveDailyLogs().filter(l => {
                if (!isActualDtLog(l)) return false;
                const matchBranch = (branch === 'ALL') || (l.branch === branch);
                const matchDate = (!startDate || l.date >= startDate) && (!endDate || l.date <= endDate);
                const matchCode = (machineCode === 'ALL') || (l.code === machineCode);
                const matchCat = classifyProblem(l.problem).key === catKey;
                return matchBranch && matchDate && matchCode && matchesCategoryFilter(l, category) && matchesBulanFilter(l, bulan) && matchCat;
            });

            // Urutkan dari jam downtime terbesar ke terkecil
            logs.sort((a, b) => (b.dtRepair || 0) - (a.dtRepair || 0));

            const totalDt = logs.reduce((sum, l) => sum + (l.dtRepair || 0), 0);
            activeBreakdownData = {
                title: `Kategori: ${cat.name}`,
                hours: totalDt,
                isCostMode: false,
                isSpkMode: false,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Rincian tiket SPK kerusakan riil kategori ${cat.name} (Murni DT)`;

            showDtBreakdownModal();
        }

        function normalizeRecurringProblemKey(problemText) {
            const raw = String(problemText || '').split(' — ')[0].toUpperCase();
            let cleaned = raw
                .replace(/\bSTATIK\b/g, 'STATIC')
                .replace(/\bEROR\b/g, 'ERROR')
                .replace(/\bISOLATING\b/g, 'OSCILATING')
                .replace(/\bNO\.?\s*(\d+)\b/g, 'NO $1')
                .replace(/[^A-Z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();

            if (cleaned.includes('ETHERCAT')) return 'ALARM ETHERCAT';
            if (cleaned.includes('STATIC')) return 'STATIC ERROR / BOCOR';
            if (cleaned.includes('OSCILATING')) return 'ROLL OSCILATING MACET';

            const stopWords = new Set(['ROBOT', 'VARIABEL', 'MESIN', 'ALARM', 'ERROR', 'LEMAH', 'BOCOR', 'RUSAK', 'TIDAK', 'BISA', 'PADA', 'DAN', 'YANG', 'KE', 'DI', 'NOT']);
            const tokens = cleaned.split(' ').filter(t => t.length > 1 && !stopWords.has(t));
            return (tokens.slice(0, 3).join(' ') || cleaned || 'LAINNYA');
        }

        let _lastRecurringGroups = [];

        function renderRecurringFrequencyTop3(activeLogs) {
            const tbody = document.getElementById('dtRecurringFreqTableBody');
            if (!tbody) return;

            const selectedCat = document.getElementById('filterCategory')?.value || 'ALL';
            const excludeUtility = normalizeJenisSize(selectedCat) !== 'UTILITY';

            const groupMap = {};
            const seenSpkPerGroup = {};

            activeLogs.forEach(l => {
                if (!isActualDtLog(l)) return;
                if (excludeUtility && normalizeJenisSize(l.jenisSize || l.category || '') === 'UTILITY') return;
                const probUpper = String(l.problem || '').toUpperCase();
                if (probUpper.includes('PERAWATAN RUTIN') || probUpper.includes('PERAWATAN HARIAN') || probUpper.includes('PERAWATAN REGULAR')) return;

                const pKey = normalizeRecurringProblemKey(l.problem);
                const gKey = `${l.code}__${pKey}`;
                if (!groupMap[gKey]) {
                    const mInfo = masterMachines.find(m => m.code === l.code);
                    groupMap[gKey] = {
                        code: l.code,
                        unitName: l.assetName || mInfo?.unitName || l.code,
                        branch: l.branch,
                        problemKey: pKey,
                        count: 0,
                        dtHours: 0,
                        costTotal: 0,
                        logs: []
                    };
                    seenSpkPerGroup[gKey] = new Set();
                }

                const spkKey = l.ticketCode && l.ticketCode !== '-' ? l.ticketCode : `${l.date}_${groupMap[gKey].logs.length}`;
                if (!seenSpkPerGroup[gKey].has(spkKey)) {
                    seenSpkPerGroup[gKey].add(spkKey);
                    groupMap[gKey].count += 1;
                }
                groupMap[gKey].dtHours += Number(l.dtRepair || 0);
                groupMap[gKey].costTotal += Number(l.costDt || 0) + Number(l.costPm || 0);
                groupMap[gKey].logs.push(l);
            });

            // Pastikan 1 mesin hanya muncul 1 kali (ambil pola masalah berulang terbanyak per mesin)
            const sortedGroups = Object.values(groupMap)
                .filter(g => g.count >= 2 && g.dtHours > 0)
                .sort((a, b) => b.count - a.count || b.dtHours - a.dtHours);

            const seenMachines = new Set();
            _lastRecurringGroups = [];
            for (const g of sortedGroups) {
                if (seenMachines.has(g.code)) continue;
                seenMachines.add(g.code);
                _lastRecurringGroups.push(g);
                if (_lastRecurringGroups.length >= 3) break;
            }

            if (_lastRecurringGroups.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="py-3 text-center text-gray-400 italic">Belum ada gangguan berulang (≥ 2 kali) pada filter aktif.</td></tr>';
                return;
            }

            tbody.innerHTML = _lastRecurringGroups.map((g, idx) => `
                <tr onclick="openRecurringGroupModal(${idx})" class="hover:bg-purple-50/60 cursor-pointer transition">
                    <td class="py-1.5 px-2 text-center font-bold text-gray-400">${idx + 1}</td>
                    <td class="py-1.5 px-3 font-bold text-blue-700 whitespace-nowrap">
                        [${g.branch}] ${g.code}
                        <span class="text-[10px] font-normal text-gray-500 block truncate max-w-[200px]">${g.unitName}</span>
                    </td>
                    <td class="py-1.5 px-3 text-gray-800 font-medium">${g.problemKey}</td>
                    <td class="py-1.5 px-3 text-center whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-purple-100 text-purple-800 border border-purple-200">${g.count}x Kejadian</span>
                    </td>
                    <td class="py-1.5 px-3 text-right font-bold text-red-600 whitespace-nowrap">${g.dtHours.toFixed(2)} Jam</td>
                    <td class="py-1.5 pr-3 text-right font-semibold text-amber-700 whitespace-nowrap">${formatIDR(g.costTotal)}</td>
                </tr>
            `).join('');
        }

        function openRecurringGroupModal(groupIdx) {
            const g = _lastRecurringGroups[groupIdx];
            if (!g) return;
            const logs = [...g.logs].sort((a, b) => (b.date > a.date ? 1 : -1));
            activeBreakdownData = {
                title: `Frekuensi Berulang (${g.count}x): ${g.code} — ${g.problemKey}`,
                hours: g.dtHours,
                isCostMode: false,
                isSpkMode: false,
                allLogs: logs,
                filteredLogs: logs
            };
            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Rincian ${g.count} kejadian berulang pada unit ${g.unitName}`;
            showDtBreakdownModal();
        }

        // ============================================================================
        // KLASIFIKASI DOWNTIME MESIN UTILITY (DT > 30 MNT, DT <= 30 MNT, NO DT)
        // ============================================================================
        const utilityDtState = {
            bucket: 'ALL',     // 'ALL' | 'GT30' | 'LTE30' | 'NODT'
            scope: 'ALL',      // 'ALL' | 'CHILLER'
            search: '',
            page: 1,
            pageSize: 10,
            lastAggregated: []
        };

        function isChillerMachine(m) {
            const hay = `${m?.code || ''} ${m?.unitName || ''}`.toUpperCase();
            return hay.includes('CHILLER') || /\bCHL[-\s]?\d*/.test(hay);
        }

        function isMotanMachine(m) {
            const hay = `${m?.code || ''} ${m?.unitName || ''}`.toUpperCase();
            return hay.includes('MOTAN') || /\bMOT[-\s]?\d*/.test(hay);
        }

        function classifyUtilityDtBucket(dtRepair) {
            const dt = Math.round(Number(dtRepair || 0) * 10000) / 10000;
            if (dt > 0.5) return 'GT30';
            if (dt > 0) return 'LTE30';
            return 'NODT';
        }

        function scrollUtilitySectionIntoView() {
            const sec = document.getElementById('sectionUtilityDtClassification');
            if (!sec) return;
            requestAnimationFrame(() => {
                sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }

        function setUtilityDtBucket(bucket) {
            utilityDtState.bucket = (utilityDtState.bucket === bucket && bucket !== 'ALL') ? 'ALL' : bucket;
            utilityDtState.page = 1;
            renderUtilityDtClassification(utilityDtState.lastAggregated);
            scrollUtilitySectionIntoView();
        }

        function setUtilityDtScope(scope) {
            utilityDtState.scope = scope || 'ALL';
            utilityDtState.page = 1;

            ['ALL', 'CHILLER', 'MOTAN'].forEach(s => {
                const btn = document.getElementById(`btnUtilityScope_${s}`);
                if (!btn) return;
                if (s === utilityDtState.scope) {
                    btn.className = 'px-2.5 py-1 rounded-md font-bold bg-white text-cyan-700 shadow-2xs transition cursor-pointer';
                } else {
                    btn.className = 'px-2.5 py-1 rounded-md font-medium text-gray-600 hover:text-gray-900 transition cursor-pointer';
                }
            });

            renderUtilityDtClassification(utilityDtState.lastAggregated);
            scrollUtilitySectionIntoView();
        }

        function setUtilityDtSearch(keyword) {
            utilityDtState.search = String(keyword || '').trim().toLowerCase();
            utilityDtState.page = 1;
            renderUtilityDtClassification(utilityDtState.lastAggregated);
        }

        function changeUtilityDtPageSize(val) {
            utilityDtState.pageSize = val === 'all' ? Infinity : parseInt(val, 10) || 10;
            utilityDtState.page = 1;
            renderUtilityDtClassification(utilityDtState.lastAggregated);
            scrollUtilitySectionIntoView();
        }

        function goToUtilityDtPage(page) {
            utilityDtState.page = page;
            renderUtilityDtClassification(utilityDtState.lastAggregated);
            scrollUtilitySectionIntoView();
        }

        function updateUtilityDtActiveStyles() {
            const cardRingMap = {
                GT30: ['ring-2', 'ring-red-500', 'border-red-500', 'shadow-sm'],
                LTE30: ['ring-2', 'ring-amber-500', 'border-amber-500', 'shadow-sm'],
                NODT: ['ring-2', 'ring-emerald-500', 'border-emerald-500', 'shadow-sm']
            };
            const cardDefaultBorder = {
                GT30: 'border-red-200',
                LTE30: 'border-amber-200',
                NODT: 'border-emerald-200'
            };

            ['GT30', 'LTE30', 'NODT'].forEach(b => {
                const card = document.getElementById(`utilityDtCard_${b}`);
                if (!card) return;
                card.classList.remove(...cardRingMap[b], cardDefaultBorder[b]);
                if (utilityDtState.bucket === b) {
                    card.classList.add(...cardRingMap[b]);
                } else {
                    card.classList.add(cardDefaultBorder[b]);
                }
            });

            const tabBase = {
                ALL: {
                    active: 'px-2.5 py-1 rounded-md font-bold bg-slate-800 text-white transition cursor-pointer',
                    idle: 'px-2.5 py-1 rounded-md font-semibold text-gray-700 bg-white hover:bg-gray-100 border border-gray-200 transition cursor-pointer'
                },
                GT30: {
                    active: 'px-2.5 py-1 rounded-md font-bold bg-red-600 text-white border border-red-600 transition cursor-pointer',
                    idle: 'px-2.5 py-1 rounded-md font-semibold text-red-700 bg-white hover:bg-red-50 border border-red-200 transition cursor-pointer'
                },
                LTE30: {
                    active: 'px-2.5 py-1 rounded-md font-bold bg-amber-500 text-white border border-amber-500 transition cursor-pointer',
                    idle: 'px-2.5 py-1 rounded-md font-semibold text-amber-800 bg-white hover:bg-amber-50 border border-amber-200 transition cursor-pointer'
                },
                NODT: {
                    active: 'px-2.5 py-1 rounded-md font-bold bg-emerald-600 text-white border border-emerald-600 transition cursor-pointer',
                    idle: 'px-2.5 py-1 rounded-md font-semibold text-emerald-700 bg-white hover:bg-emerald-50 border border-emerald-200 transition cursor-pointer'
                }
            };

            ['ALL', 'GT30', 'LTE30', 'NODT'].forEach(b => {
                const tab = document.getElementById(`utilityDtTab_${b}`);
                if (!tab) return;
                tab.className = utilityDtState.bucket === b ? tabBase[b].active : tabBase[b].idle;
            });
        }

        function renderUtilityDtClassification(aggregated) {
            utilityDtState.lastAggregated = Array.isArray(aggregated) ? aggregated : [];

            const tbody = document.getElementById('utilityDtClassificationTableBody');
            if (!tbody) return;

            let utilityMachines = utilityDtState.lastAggregated.filter(
                m => normalizeJenisSize(m?.jenisSize || m?.category || '') === 'UTILITY'
            );

            if (utilityDtState.scope === 'CHILLER') {
                utilityMachines = utilityMachines.filter(isChillerMachine);
            } else if (utilityDtState.scope === 'MOTAN') {
                utilityMachines = utilityMachines.filter(isMotanMachine);
            }

            const enriched = utilityMachines.map(m => ({
                ...m,
                dtBucket: classifyUtilityDtBucket(m.dtRepair),
                mapInfo: getUtilityMappingInfo(m.branch, m)
            }));

            const gt30List = enriched.filter(m => m.dtBucket === 'GT30');
            const lte30List = enriched.filter(m => m.dtBucket === 'LTE30');
            const nodtList = enriched.filter(m => m.dtBucket === 'NODT');

            const gt30Hours = gt30List.reduce((s, m) => s + Number(m.dtRepair || 0), 0);
            const lte30Hours = lte30List.reduce((s, m) => s + Number(m.dtRepair || 0), 0);

            const setText = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            };

            const scopeLabel = utilityDtState.scope === 'CHILLER' ? 'Chiller' : (utilityDtState.scope === 'MOTAN' ? 'Motan' : 'Utility');
            setText('utilityDtTotalUnitsBadge', `${enriched.length} Unit ${scopeLabel}`);
            setText('utilityDtCount_GT30', String(gt30List.length));
            setText('utilityDtCount_LTE30', String(lte30List.length));
            setText('utilityDtCount_NODT', String(nodtList.length));

            setText('utilityDtHours_GT30', `Total DT: ${gt30Hours.toFixed(2)} Jam (${Math.round(gt30Hours * 60)} Menit)`);
            setText('utilityDtHours_LTE30', `Total DT: ${lte30Hours.toFixed(2)} Jam (${Math.round(lte30Hours * 60)} Menit)`);
            const nodtWithTicket = nodtList.filter(m => m.spkDt > 0).length;
            setText(
                'utilityDtHours_NODT',
                nodtWithTicket > 0
                    ? `0.00 Jam DT • ${nodtWithTicket} mesin ada tiket 0 jam`
                    : '0.00 Jam DT • Operasional Normal'
            );

            setText('utilityDtTabCount_ALL', String(enriched.length));
            setText('utilityDtTabCount_GT30', String(gt30List.length));
            setText('utilityDtTabCount_LTE30', String(lte30List.length));
            setText('utilityDtTabCount_NODT', String(nodtList.length));

            updateUtilityDtActiveStyles();

            let filtered = utilityDtState.bucket === 'ALL'
                ? enriched
                : enriched.filter(m => m.dtBucket === utilityDtState.bucket);

            if (utilityDtState.search) {
                const kw = utilityDtState.search;
                filtered = filtered.filter(m =>
                    String(m.code || '').toLowerCase().includes(kw) ||
                    String(m.unitName || '').toLowerCase().includes(kw) ||
                    String(m.branch || '').toLowerCase().includes(kw) ||
                    String(m.problemSummary || '').toLowerCase().includes(kw) ||
                    (m.mapInfo?.targets || []).some(t => t.toLowerCase().includes(kw))
                );
            }

            const bucketOrder = { GT30: 0, LTE30: 1, NODT: 2 };
            filtered.sort((a, b) => {
                const ord = bucketOrder[a.dtBucket] - bucketOrder[b.dtBucket];
                if (ord !== 0) return ord;
                if (b.dtRepair !== a.dtRepair) return b.dtRepair - a.dtRepair;
                if (b.spkDt !== a.spkDt) return b.spkDt - a.spkDt;
                return `${a.branch}_${a.code}`.localeCompare(`${b.branch}_${b.code}`);
            });

            const infoEl = document.getElementById('utilityDtPaginationInfo');
            const ctrlEl = document.getElementById('utilityDtPaginationControls');

            if (filtered.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="py-5 text-center text-gray-400 italic">Tidak ada mesin Utility yang cocok pada kategori / filter ini.</td></tr>';
                if (infoEl) infoEl.textContent = 'Menampilkan 0 entri';
                if (ctrlEl) ctrlEl.innerHTML = '';
                return;
            }

            const pageSize = utilityDtState.pageSize;
            const totalPages = pageSize === Infinity ? 1 : Math.ceil(filtered.length / pageSize) || 1;
            const activePage = Math.min(Math.max(1, utilityDtState.page), totalPages);
            utilityDtState.page = activePage;

            const startIdx = pageSize === Infinity ? 0 : (activePage - 1) * pageSize;
            const paged = pageSize === Infinity ? filtered : filtered.slice(startIdx, startIdx + pageSize);

            tbody.innerHTML = paged.map((m, idx) => {
                const minutes = Math.round(Number(m.dtRepair || 0) * 60);
                const safeCode = String(m.code || '').replace(/'/g, "\\'");
                const clickHandler = `openUtilityImpactModal('${safeCode}')`;
                const mapInfo = m.mapInfo || { mapped: false, isStandby: false, resolvedTargets: [] };
                const hasDt = Number(m.dtRepair || 0) > 0;

                let connectedHtml = '<span class="text-[11px] text-gray-400 italic">Belum di-mapping</span>';
                if (mapInfo.isStandby) {
                    connectedHtml = '<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">STAND BY</span>';
                } else if (mapInfo.resolvedTargets.length > 0) {
                    const maxShow = 3;
                    const visible = mapInfo.resolvedTargets.slice(0, maxShow);
                    const extra = mapInfo.resolvedTargets.length - visible.length;
                    const chips = visible.map(t => {
                        const isNoOrder = isUtilityTargetNoOrder(m.branch, t.label);
                        let chipCls = 'bg-cyan-50 text-cyan-800 border-cyan-200';
                        if (hasDt) {
                            chipCls = isNoOrder
                                ? 'bg-slate-100 text-slate-500 border-slate-200 line-through'
                                : 'bg-rose-50 text-rose-700 border-rose-200';
                        } else if (isNoOrder) {
                            chipCls = 'bg-amber-50 text-amber-700 border-amber-200';
                        }
                        return `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border ${chipCls}" title="${t.label}${isNoOrder ? ' (Ditandai No Order)' : ''}">${t.label}${isNoOrder ? ' (No Ord)' : ''}</span>`;
                    }).join(' ');
                    const extraChip = extra > 0
                        ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">+${extra} lagi</span>`
                        : '';
                    const activeCount = mapInfo.resolvedTargets.filter(t => !isUtilityTargetNoOrder(m.branch, t.label)).length;
                    const impactSub = hasDt
                        ? `<span class="block text-[10px] font-semibold ${activeCount > 0 ? 'text-rose-600' : 'text-slate-500'} mt-0.5">${activeCount > 0 ? `${activeCount} mesin terdampak (${m.dtRepair.toFixed(2)}j/mesin)` : 'Semua mesin terhubung No Order'}</span>`
                        : `<span class="block text-[10px] text-gray-400 mt-0.5">${mapInfo.resolvedTargets.length} mesin terhubung</span>`;
                    connectedHtml = `<div class="flex flex-wrap gap-1">${chips}${extraChip}</div>${impactSub}`;
                }

                let badgeHtml = '';
                let durationHtml = '';
                let noteHtml = '';

                if (m.dtBucket === 'GT30') {
                    badgeHtml = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-red-100 text-red-700 border border-red-200"><span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>DT &gt; 30 Menit</span>';
                    durationHtml = `<span class="font-bold text-red-600">${m.dtRepair.toFixed(2)} Jam</span><span class="block text-[10px] text-red-500 font-medium">${minutes} menit</span>`;
                    noteHtml = `<span class="text-gray-700 line-clamp-1 block max-w-[280px]" title="${m.problemSummary || ''}">${m.problemSummary || '-'}</span>`;
                } else if (m.dtBucket === 'LTE30') {
                    badgeHtml = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>DT ≤ 30 Menit</span>';
                    durationHtml = `<span class="font-bold text-amber-700">${m.dtRepair.toFixed(2)} Jam</span><span class="block text-[10px] text-amber-600 font-medium">${minutes} menit</span>`;
                    noteHtml = `<span class="text-gray-700 line-clamp-1 block max-w-[280px]" title="${m.problemSummary || ''}">${m.problemSummary || '-'}</span>`;
                } else {
                    badgeHtml = '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>No DT / Tdk Ganggu</span>';
                    durationHtml = '<span class="font-bold text-emerald-700">0.00 Jam</span><span class="block text-[10px] text-emerald-600 font-medium">0 menit</span>';
                    if (m.spkDt > 0) {
                        noteHtml = `<span class="text-emerald-800 font-medium line-clamp-1 block max-w-[280px]" title="${m.problemSummary || ''}">Ada ${m.spkDt} tiket DT (0 jam / tidak ganggu): ${m.problemSummary || '-'}</span>`;
                    } else if (m.spkPm > 0) {
                        noteHtml = `<span class="text-blue-700 font-medium">Tidak ada DT • Terjadwal ${m.spkPm} tiket PM (${m.dtPm.toFixed(2)} Jam)</span>`;
                    } else {
                        noteHtml = '<span class="text-gray-400 italic">Tidak ada tiket DT pada periode ini</span>';
                    }
                }

                return `
                    <tr onclick="${clickHandler}" class="hover:bg-cyan-50/50 cursor-pointer transition align-top">
                        <td class="py-2 px-2 text-center font-semibold text-gray-400">${startIdx + idx + 1}</td>
                        <td class="py-2 px-2.5 text-center">${getBranchBadge(m.branch)}</td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <span class="font-bold text-blue-700 block">${m.code}</span>
                            <span class="text-[11px] text-gray-500 block truncate max-w-[200px]" title="${m.unitName || ''}">${m.unitName || '-'}</span>
                        </td>
                        <td class="py-2 px-3 min-w-[180px]">${connectedHtml}</td>
                        <td class="py-2 px-3 text-center whitespace-nowrap">${badgeHtml}</td>
                        <td class="py-2 px-2.5 text-center whitespace-nowrap">
                            <span class="font-bold ${m.spkDt > 0 ? 'text-gray-800' : 'text-gray-400'}">${m.spkDt}</span>
                            <span class="text-[10px] text-gray-400"> SPK</span>
                        </td>
                        <td class="py-2 px-3 text-right whitespace-nowrap">${durationHtml}</td>
                        <td class="py-2 px-3 text-xs">${noteHtml}</td>
                    </tr>
                `;
            }).join('');

            const endIdx = Math.min(startIdx + paged.length, filtered.length);
            if (infoEl) infoEl.textContent = `Menampilkan ${startIdx + 1}–${endIdx} dari ${filtered.length} mesin Utility`;

            if (ctrlEl) {
                if (totalPages <= 1) {
                    ctrlEl.innerHTML = '';
                } else {
                    const btnCls = (disabled) => disabled
                        ? 'px-2 py-1 rounded border border-gray-200 text-gray-300 cursor-not-allowed'
                        : 'px-2 py-1 rounded border border-gray-200 bg-white text-gray-700 hover:bg-gray-100 cursor-pointer font-semibold';
                    ctrlEl.innerHTML = `
                        <button type="button" ${activePage <= 1 ? 'disabled' : `onclick="goToUtilityDtPage(${activePage - 1})"`} class="${btnCls(activePage <= 1)}">&lsaquo; Prev</button>
                        <span class="px-2 py-1 text-gray-600 font-semibold">Hal ${activePage} / ${totalPages}</span>
                        <button type="button" ${activePage >= totalPages ? 'disabled' : `onclick="goToUtilityDtPage(${activePage + 1})"`} class="${btnCls(activePage >= totalPages)}">Next &rsaquo;</button>
                    `;
                }
            }
        }

        function openUtilityImpactModal(machineCode) {
            const modal = document.getElementById('utilityImpactModal');
            if (!modal) return;

            const startDate = document.getElementById('startDate')?.value || '';
            const endDate = document.getElementById('endDate')?.value || '';
            const bulan = document.getElementById('filterBulan')?.value || 'ALL';

            const machine = utilityDtState.lastAggregated.find(m => m.code === machineCode)
                || masterMachines.find(m => m.code === machineCode)
                || { code: machineCode, unitName: machineCode, branch: 'MMM', dtRepair: 0, spkDt: 0, logs: [] };

            const mapInfo = getUtilityMappingInfo(machine.branch, machine);

            // Ambil tiket DT murni mesin Utility ini pada periode aktif (dari Ticket Detail)
            const utlDtLogs = dailyMaintenanceLogs.filter(l =>
                !isEmptyRequestLog(l) &&
                isActualDtLog(l) &&
                l.code === machine.code &&
                (!startDate || l.date >= startDate) &&
                (!endDate || l.date <= endDate) &&
                matchesBulanFilter(l, bulan)
            ).sort((a, b) => (b.dtRepair || 0) - (a.dtRepair || 0) || (b.date > a.date ? 1 : -1));

            const totalUtlDt = utlDtLogs.reduce((s, l) => s + Number(l.dtRepair || 0), 0);
            const utlDtDates = new Set(utlDtLogs.filter(l => Number(l.dtRepair || 0) > 0).map(l => l.date));
            const bucket = classifyUtilityDtBucket(totalUtlDt);

            const setText = (id, text) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            };

            setText('utlImpactModalKey', mapInfo.key || 'UTL');
            setText('utlImpactModalTitle', `[${machine.branch}] ${machine.code} — ${machine.unitName || ''}`);
            setText('utlImpactModalDtBadge', `DT Utility: ${totalUtlDt.toFixed(2)} Jam (${Math.round(totalUtlDt * 60)} Mnt)`);

            const catBadge = document.getElementById('utlImpactModalCategoryBadge');
            if (catBadge) {
                if (bucket === 'GT30') {
                    catBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200';
                    catBadge.textContent = 'DT > 30 Menit';
                } else if (bucket === 'LTE30') {
                    catBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200';
                    catBadge.textContent = 'DT ≤ 30 Menit';
                } else {
                    catBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200';
                    catBadge.textContent = 'No DT / Tidak Terganggu';
                }
            }

            setText('utlImpactStatDt', `${totalUtlDt.toFixed(2)} Jam (${Math.round(totalUtlDt * 60)} Mnt)`);
            setText('utlImpactStatSpk', `${utlDtLogs.length} Tiket DT pada periode aktif`);

            const activeTargets = mapInfo.resolvedTargets.filter(t => !isUtilityTargetNoOrder(machine.branch, t.label));
            const totalAffectedMachineHours = (!mapInfo.isStandby && totalUtlDt > 0)
                ? totalUtlDt * activeTargets.length
                : 0;

            if (mapInfo.isStandby) {
                setText('utlImpactStatConnected', 'STAND BY');
                setText('utlImpactStatConnectedNote', 'Unit cadangan — tidak mengganggu mesin produksi');
                setText('utlImpactStatAffected', '0.00 Jam');
                setText('utlImpactStatAffectedNote', 'Tidak ada mesin produksi terdampak');
            } else {
                setText('utlImpactStatConnected', `${mapInfo.resolvedTargets.length} Mesin`);
                setText('utlImpactStatConnectedNote', mapInfo.mapped
                    ? `${activeTargets.length} aktif • ${mapInfo.resolvedTargets.length - activeTargets.length} No Order`
                    : 'Belum ada mapping mesin di sheet ASSET ALL PLANT');
                setText('utlImpactStatAffected', `${totalAffectedMachineHours.toFixed(2)} Jam`);
                setText('utlImpactStatAffectedNote', totalUtlDt > 0
                    ? `${activeTargets.length} mesin × ${totalUtlDt.toFixed(2)} Jam DT Utility`
                    : 'Tidak ada dampak (Utility No DT)');
            }

            // Render Tabel 1: Mesin Produksi Terhubung
            const connTbody = document.getElementById('utlImpactConnectedTableBody');
            if (connTbody) {
                if (mapInfo.isStandby) {
                    connTbody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-slate-500 italic">Unit Utility ini berstatus <strong>STAND BY</strong> sehingga tidak terhubung ke mesin produksi aktif.</td></tr>';
                } else if (mapInfo.resolvedTargets.length === 0) {
                    connTbody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-gray-400 italic">Belum ada data keterkaitan mesin produksi untuk unit ini pada mapping ASSET ALL PLANT.</td></tr>';
                } else {
                    const safeUtlCode = String(machine.code || '').replace(/'/g, "\\'");
                    const safeBranch = String(machine.branch || 'MMM').replace(/'/g, "\\'");
                    connTbody.innerHTML = mapInfo.resolvedTargets.map((t, idx) => {
                        const isNoOrder = isUtilityTargetNoOrder(machine.branch, t.label);
                        const safeLabel = String(t.label || '').replace(/'/g, "\\'");
                        const statusPill = isNoOrder
                            ? `<button type="button" onclick="toggleUtilityTargetNoOrder('${safeBranch}', '${safeLabel}', '${safeUtlCode}', event)" title="Klik untuk ubah kembali ke Aktif" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 hover:bg-amber-200 text-amber-800 border border-amber-300 transition cursor-pointer">No Order ↺</button>`
                            : `<button type="button" onclick="toggleUtilityTargetNoOrder('${safeBranch}', '${safeLabel}', '${safeUtlCode}', event)" title="Klik jika mesin ini sedang No Order (tidak produksi)" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 hover:bg-amber-50 text-emerald-700 hover:text-amber-800 border border-emerald-200 hover:border-amber-300 transition cursor-pointer">Aktif • Set No Order</button>`;

                        // Cek DT mandiri mesin produksi ini pada tanggal yang sama dengan DT Utility
                        const ownSameDateLogs = t.machine && utlDtDates.size > 0
                            ? dailyMaintenanceLogs.filter(l =>
                                !isEmptyRequestLog(l) &&
                                isActualDtLog(l) &&
                                l.code === t.machine.code &&
                                utlDtDates.has(l.date) &&
                                Number(l.dtRepair || 0) > 0
                            )
                            : [];
                        const ownSameDateDt = ownSameDateLogs.reduce((s, l) => s + Number(l.dtRepair || 0), 0);

                        const impactDt = (!isNoOrder && totalUtlDt > 0) ? totalUtlDt : 0;
                        const impactHtml = impactDt > 0
                            ? `<span class="font-bold text-red-600">+${impactDt.toFixed(2)} Jam</span><span class="block text-[10px] text-red-500">${Math.round(impactDt * 60)} menit</span>`
                            : '<span class="font-semibold text-gray-400">0.00 Jam</span>';

                        const ownDtHtml = ownSameDateDt > 0
                            ? `<span class="font-bold text-amber-700">${ownSameDateDt.toFixed(2)} Jam</span><span class="block text-[10px] text-amber-600">${ownSameDateLogs.length} SPK mandiri</span>`
                            : '<span class="text-gray-400">0.00 Jam</span>';

                        let noteText = 'Operasional normal (Utility No DT)';
                        if (totalUtlDt > 0) {
                            if (isNoOrder) {
                                noteText = 'Sedang No Order — tidak terdampak DT Utility';
                            } else if (ownSameDateDt > 0) {
                                noteText = `Terdampak DT ${mapInfo.key} (${totalUtlDt.toFixed(2)}j) + ada DT mandiri (${ownSameDateDt.toFixed(2)}j) di tanggal sama`;
                            } else {
                                noteText = `Potensi terdampak DT ${mapInfo.key} selama ${totalUtlDt.toFixed(2)} Jam`;
                            }
                        }

                        const safeTargetCode = t.machine ? String(t.machine.code).replace(/'/g, "\\'") : '';
                        const rowClick = safeTargetCode ? `onclick="closeUtilityImpactModal(); openMachineModal('${safeTargetCode}')"` : '';
                        const rowCursor = safeTargetCode ? 'hover:bg-blue-50/50 cursor-pointer' : '';

                        return `
                            <tr ${rowClick} class="${rowCursor} transition">
                                <td class="py-2 px-3 text-center font-bold text-gray-400">${idx + 1}</td>
                                <td class="py-2 px-3 whitespace-nowrap">
                                    <span class="font-bold text-blue-700 block">${t.label}</span>
                                    <span class="text-[10px] text-gray-500 block truncate max-w-[200px]">${t.machine ? t.unitName : 'Unit belum ada di master DB'}</span>
                                </td>
                                <td class="py-2 px-3 text-center whitespace-nowrap">${statusPill}</td>
                                <td class="py-2 px-3 text-right whitespace-nowrap">${impactHtml}</td>
                                <td class="py-2 px-3 text-right whitespace-nowrap">${ownDtHtml}</td>
                                <td class="py-2 px-3 text-xs text-gray-700">${noteText}</td>
                            </tr>
                        `;
                    }).join('');
                }
            }

            // Render Tabel 2: Daftar Tiket DT Mesin Utility
            setText('utlImpactTicketsCountBadge', `${utlDtLogs.length} Tiket DT`);
            const tktTbody = document.getElementById('utlImpactTicketsTableBody');
            if (tktTbody) {
                if (utlDtLogs.length === 0) {
                    tktTbody.innerHTML = '<tr><td colspan="6" class="py-4 text-center text-gray-400 italic">Tidak ada tiket DT untuk mesin Utility ini pada periode aktif.</td></tr>';
                } else {
                    tktTbody.innerHTML = utlDtLogs.map((l, idx) => `
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-2 px-3 text-center font-bold text-gray-400">${idx + 1}</td>
                            <td class="py-2 px-3 font-mono font-bold text-blue-700 whitespace-nowrap">${l.ticketCode || '-'}</td>
                            <td class="py-2 px-3 text-center text-gray-600 whitespace-nowrap">${formatDateIndo(l.date)}</td>
                            <td class="py-2 px-3 text-gray-800">${l.problem || '-'}</td>
                            <td class="py-2 px-3 text-gray-600 text-[11px]">${l.sparepart || '-'}</td>
                            <td class="py-2 px-3 text-right font-bold ${Number(l.dtRepair || 0) > 0 ? 'text-red-600' : 'text-emerald-700'} whitespace-nowrap">${Number(l.dtRepair || 0).toFixed(2)} Jam</td>
                        </tr>
                    `).join('');
                }
            }

            modal.classList.remove('hidden');
        }

        function closeUtilityImpactModal() {
            const modal = document.getElementById('utilityImpactModal');
            if (modal) modal.classList.add('hidden');
        }

        function openPmBreakdownModal() {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
            const category = document.getElementById('filterCategory') ? document.getElementById('filterCategory').value : 'ALL';
            const bulan = document.getElementById('filterBulan') ? document.getElementById('filterBulan').value : 'ALL';
            const machineCode = document.getElementById('filterMachineCode') ? document.getElementById('filterMachineCode').value : 'ALL';

            const logs = getEffectiveDailyLogs().filter(l => {
                if (!isPmLog(l)) return false;
                const matchBranch = (branch === 'ALL') || (l.branch === branch);
                const matchDate = (!startDate || l.date >= startDate) && (!endDate || l.date <= endDate);
                const matchCode = (machineCode === 'ALL') || (l.code === machineCode);
                return matchBranch && matchDate && matchCode && matchesCategoryFilter(l, category) && matchesBulanFilter(l, bulan);
            });

            logs.sort((a, b) => (b.pmRegular || 0) - (a.pmRegular || 0));
            const totalPm = logs.reduce((sum, l) => sum + (l.pmRegular || 0), 0);

            activeBreakdownData = {
                title: 'Rincian Tiket PM / Perawatan Rutin (PLANNER)',
                hours: totalPm,
                isCostMode: false,
                isSpkMode: false,
                isPmMode: true,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = 'Seluruh tiket Request By PLANNER pada filter aktif (termasuk tiket Rp 0)';

            showDtBreakdownModal();
        }

        let currentPlantModalBranch = 'MMM';
        let currentPlantModalLogs = [];
        let plantModalTicketFilterType = 'ALL';

        function openPlantCostBreakdown(branch) {
            currentPlantModalBranch = branch;
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branchNameMap = { MMM: 'Sidoarjo', MMN: 'Nganjuk', MMS: 'Serang', MMG: 'Malang' };
            const branchColorMap = {
                MMM: 'bg-blue-600',
                MMN: 'bg-purple-600',
                MMS: 'bg-amber-500',
                MMG: 'bg-emerald-600'
            };

            const allActiveLogs = getEffectiveDailyLogs().filter(l =>
                (!startDate || l.date >= startDate) &&
                (!endDate || l.date <= endDate) &&
                ((l.costDt || 0) > 0 || (l.costPm || 0) > 0)
            );
            const grandTotalCost = allActiveLogs.reduce((s, l) => s + (l.costDt || 0) + (l.costPm || 0), 0) || 1;

            const logs = allActiveLogs.filter(l => l.branch === branch);
            logs.sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));

            currentPlantModalLogs = logs;

            const dtCost = logs.reduce((s, l) => s + (l.costDt || 0), 0);
            const pmCost = logs.reduce((s, l) => s + (l.costPm || 0), 0);
            const totalCost = dtCost + pmCost;
            const sharePct = ((totalCost / grandTotalCost) * 100).toFixed(1);
            const dtPct = totalCost > 0 ? (dtCost / totalCost * 100) : 0;
            const pmPct = totalCost > 0 ? (pmCost / totalCost * 100) : 0;

            // 1. Header Modal
            const badgeEl = document.getElementById('plantModalBranchBadge');
            if (badgeEl) {
                badgeEl.textContent = branch;
                badgeEl.className = `px-2.5 py-1 rounded-lg text-xs sm:text-sm font-black text-white shadow-xs ${branchColorMap[branch] || 'bg-blue-600'}`;
            }
            const titleEl = document.getElementById('plantModalTitle');
            if (titleEl) titleEl.textContent = `Cost & Maintenance Breakdown — ${branch} (${branchNameMap[branch] || ''})`;
            const shareBadge = document.getElementById('plantModalShareBadge');
            if (shareBadge) shareBadge.textContent = `${sharePct}% Share`;
            const totalVal = document.getElementById('plantModalTotalVal');
            if (totalVal) totalVal.textContent = formatIDR(totalCost);

            // 2. Card 1: Rasio DT vs PM
            const periodLabelEl = document.getElementById('plantModalPeriodBadge');
            if (periodLabelEl) {
                const sLabel = startDate ? formatDateIndo(startDate) : '01 Nov 2026';
                const eLabel = endDate ? formatDateIndo(endDate) : '10 Nov 2026';
                periodLabelEl.textContent = `${sLabel} — ${eLabel}`;
            }
            const dtPctEl = document.getElementById('plantModalDtPct');
            const pmPctEl = document.getElementById('plantModalPmPct');
            if (dtPctEl) dtPctEl.textContent = `${dtPct.toFixed(1)}%`;
            if (pmPctEl) pmPctEl.textContent = `${pmPct.toFixed(1)}%`;
            const dtBar = document.getElementById('plantModalDtBar');
            const pmBar = document.getElementById('plantModalPmBar');
            if (dtBar) dtBar.style.width = `${dtPct}%`;
            if (pmBar) pmBar.style.width = `${pmPct}%`;
            const dtValEl = document.getElementById('plantModalDtVal');
            const pmValEl = document.getElementById('plantModalPmVal');
            if (dtValEl) dtValEl.textContent = `DT: ${formatIDR(dtCost)}`;
            if (pmValEl) pmValEl.textContent = `PM: ${formatIDR(pmCost)}`;

            plantModalSpecificFilter = null;

            // 3. Card 2: Kategori Biaya di Pabrik Ini (#plantModalCategoryTableBody)
            const catTbody = document.getElementById('plantModalCategoryTableBody');
            if (catTbody) {
                const catTotals = {};
                Object.keys(PROBLEM_CATEGORIES).forEach(k => {
                    catTotals[k] = { ...PROBLEM_CATEGORIES[k], cost: 0, count: 0 };
                });
                logs.forEach(l => {
                    const c = (l.costDt || 0) + (l.costPm || 0);
                    if (c <= 0) return;
                    const cat = classifyProblem(l.problem);
                    if (catTotals[cat.key]) {
                        catTotals[cat.key].cost += c;
                        catTotals[cat.key].count += 1;
                    }
                });
                const sortedCats = Object.values(catTotals).sort((a, b) => b.cost - a.cost);
                const plantCostBasis = Math.max(1, totalCost);
                catTbody.innerHTML = sortedCats.map(cat => {
                    const sh = ((cat.cost / plantCostBasis) * 100).toFixed(1);
                    return `
                        <tr onclick="filterPlantModalByCategory('${cat.key}')" class="hover:bg-amber-100/70 cursor-pointer transition">
                            <td class="py-1.5 px-2.5 font-medium text-gray-800">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full inline-block shrink-0" style="background-color: ${cat.color}"></span>
                                    <span class="truncate max-w-[150px]" title="${cat.name}">${cat.name}</span>
                                </div>
                            </td>
                            <td class="py-1.5 px-2 text-right font-bold text-gray-900 whitespace-nowrap">${formatIDR(cat.cost)}</td>
                            <td class="py-1.5 pr-3 text-right font-semibold text-gray-600 whitespace-nowrap">${sh}%</td>
                        </tr>
                    `;
                }).join('');
            }

            // 4. Card 3: Top 5 Mesin Paling Boros di Pabrik Ini (#plantModalTopMachinesTableBody)
            const topTbody = document.getElementById('plantModalTopMachinesTableBody');
            if (topTbody) {
                const machineTotals = {};
                logs.forEach(l => {
                    const c = (l.costDt || 0) + (l.costPm || 0);
                    if (c <= 0) return;
                    if (!machineTotals[l.code]) {
                        const mObj = masterMachines.find(m => m.code === l.code) || { code: l.code, name: l.code, unitName: '' };
                        machineTotals[l.code] = {
                            code: l.code,
                            unitName: mObj.unitName || mObj.name || '',
                            totalCost: 0,
                            costDt: 0,
                            costPm: 0,
                            topPart: l.sparepart || l.problem || '-'
                        };
                    }
                    machineTotals[l.code].totalCost += c;
                    machineTotals[l.code].costDt += (l.costDt || 0);
                    machineTotals[l.code].costPm += (l.costPm || 0);
                });
                const top5Machines = Object.values(machineTotals).sort((a, b) => b.totalCost - a.totalCost).slice(0, 5);
                if (top5Machines.length === 0) {
                    topTbody.innerHTML = '<tr><td colspan="4" class="py-4 text-center text-gray-400 italic">Tidak ada data mesin.</td></tr>';
                } else {
                    topTbody.innerHTML = top5Machines.map((m, idx) => {
                        const dtShare = m.totalCost > 0 ? (m.costDt / m.totalCost * 100) : 0;
                        const tagHtml = dtShare >= 75
                            ? '<span class="text-[9px] font-bold text-amber-700 bg-amber-50 px-1 py-0.2 rounded border border-amber-200 block mt-0.5">DT Dominan</span>'
                            : (dtShare <= 25 ? '<span class="text-[9px] font-bold text-blue-700 bg-blue-50 px-1 py-0.2 rounded border border-blue-200 block mt-0.5">PM Dominan</span>'
                            : '<span class="text-[9px] font-semibold text-slate-500 bg-slate-50 px-1 py-0.2 rounded border border-slate-200 block mt-0.5">DT & PM</span>');
                        return `
                            <tr onclick="filterPlantModalByMachine('${m.code}')" class="hover:bg-amber-100/70 cursor-pointer transition">
                                <td class="py-1.5 px-2 text-center font-bold text-gray-400">${idx + 1}</td>
                                <td class="py-1.5 px-2 font-bold text-gray-800 whitespace-nowrap">
                                    ${m.code}
                                    <span class="text-[10px] font-normal text-gray-500 block truncate max-w-[110px]">${m.unitName}</span>
                                </td>
                                <td class="py-1.5 px-2 text-gray-600 text-[11px] truncate max-w-[150px]" title="${m.topPart}">${m.topPart}</td>
                                <td class="py-1.5 pr-3 text-right whitespace-nowrap">
                                    <span class="font-bold text-amber-700">${formatIDR(m.totalCost)}</span>
                                    ${tagHtml}
                                </td>
                            </tr>
                        `;
                    }).join('');
                }
            }

            // 5. Right Column: Plant Trend History Chart
            const trendHeader = document.getElementById('plantModalTrendHeader');
            const presetUpper = (currentActivePreset || 'monthly').toUpperCase();
            if (trendHeader) trendHeader.textContent = `COST TREND HISTORY (${presetUpper}) — ${branch} (${branchNameMap[branch] || ''})`;

            // Hitung data harian khusus pabrik ini
            const sDate = startDate ? new Date(startDate) : new Date('2026-11-01');
            const eDate = endDate ? new Date(endDate) : new Date('2026-11-10');
            const pLabels = [];
            const pValues = [];
            const pSpikes = [];
            const cur = new Date(sDate);
            const mNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];

            while (cur <= eDate) {
                const yyyy = cur.getFullYear();
                const mm = String(cur.getMonth() + 1).padStart(2, '0');
                const dd = String(cur.getDate()).padStart(2, '0');
                const dStr = `${yyyy}-${mm}-${dd}`;
                pLabels.push(`${dd} ${mNames[cur.getMonth()]}`);

                const bLogsOnDate = logs.filter(l => l.date === dStr);
                const dCost = bLogsOnDate.reduce((sum, l) => sum + (l.costDt || 0) + (l.costPm || 0), 0);
                const dCostDt = bLogsOnDate.reduce((sum, l) => sum + (l.costDt || 0), 0);
                const dCostPm = bLogsOnDate.reduce((sum, l) => sum + (l.costPm || 0), 0);
                pValues.push(dCost);

                const topBLog = [...bLogsOnDate].sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)))[0];
                const topBCause = topBLog
                    ? `${topBLog.code}: ${topBLog.sparepart || topBLog.problem || 'Perbaikan Mesin'}`
                    : 'Operasional Standar';

                pSpikes.push({
                    cost: dCost,
                    costDt: dCostDt,
                    costPm: dCostPm,
                    cause: topBCause,
                    topCode: topBLog ? topBLog.code : '',
                    date: dStr
                });
                cur.setDate(cur.getDate() + 1);
            }

            const pCountDays = Math.max(1, pValues.length);
            const pSum = pValues.reduce((a, b) => a + b, 0);
            const pAvg = pSum / pCountDays;
            const pPeak = pValues.length > 0 ? Math.max(...pValues) : 0;
            const pPeakIdx = pValues.indexOf(pPeak);
            const pPeakDate = (pPeakIdx >= 0 && pPeak > 0) ? pLabels[pPeakIdx] : '-';
            const pLatest = pValues.length > 0 ? pValues[pValues.length - 1] : 0;

            const stLatest = document.getElementById('plantModalStatLatest');
            const stAvg = document.getElementById('plantModalStatAvg');
            const stPeak = document.getElementById('plantModalStatPeak');
            const stPeakDate = document.getElementById('plantModalStatPeakDate');
            if (stLatest) stLatest.textContent = formatIDR(pLatest);
            if (stAvg) stAvg.textContent = `${formatIDR(pAvg)}/H`;
            if (stPeak) stPeak.textContent = formatIDR(pPeak);
            if (stPeakDate) stPeakDate.textContent = `(${pPeakDate})`;

            // Spikes Container
            const spikesContainer = document.getElementById('plantModalSpikesContainer');
            if (spikesContainer) {
                const targetThreshold = (branch === 'MMM') ? 6000000 : 2500000;
                const activeSpikes = pSpikes.filter(s => s.cost > targetThreshold);
                if (activeSpikes.length === 0) {
                    spikesContainer.innerHTML = '<span class="text-[11px] text-gray-400 italic">Pengeluaran harian cabang ini terkendali dalam batas toleransi.</span>';
                } else {
                    spikesContainer.innerHTML = activeSpikes.map(sp => {
                        const dL = `${sp.date.slice(8, 10)} Nov`;
                        return `
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 text-left whitespace-nowrap shadow-2xs">
                                <span class="font-bold">📅 ${dL}:</span>
                                <span class="font-black text-amber-700">${formatIDR(sp.cost)}</span>
                                <span class="text-gray-300">|</span>
                                <span class="truncate max-w-[170px] font-medium text-slate-700">${sp.cause}</span>
                            </div>
                        `;
                    }).join('');
                }
            }

            // Render Chart
            setTimeout(() => {
                const plantTarget = (branch === 'MMM') ? 6000000 : 2500000;
                if (typeof renderPlantCostModalTrendChart === 'function') {
                    renderPlantCostModalTrendChart(pLabels, pValues, pSpikes, plantTarget);
                }
            }, 60);

            // 6. Accordion Tiket SPK
            const ticketCountEl = document.getElementById('plantModalTicketCount');
            if (ticketCountEl) ticketCountEl.textContent = logs.length;
            plantModalTicketFilterType = 'ALL';
            renderPlantModalTicketsTable(logs);

            // Open Modal
            const modal = document.getElementById('plantCostBreakdownModal');
            if (modal) modal.classList.remove('hidden');
        }

        function closePlantCostBreakdownModal() {
            closePlantTicketsListModal();
            const modal = document.getElementById('plantCostBreakdownModal');
            if (modal) modal.classList.add('hidden');
            if (typeof plantCostModalChartInstance !== 'undefined' && plantCostModalChartInstance) {
                plantCostModalChartInstance.destroy();
                plantCostModalChartInstance = null;
            }
        }

        function closePlantCostModalOnBackdrop(e) {
            if (e.target.id === 'plantCostBreakdownModal') {
                closePlantCostBreakdownModal();
            }
        }

        function openPlantTicketsListModal() {
            const modal = document.getElementById('plantTicketsListModal');
            if (!modal) return;

            const searchInput = document.getElementById('plantModalTicketSearchInput');
            if (searchInput) searchInput.value = '';

            // Sinkronkan judul modal dengan cabang yang sedang dibuka
            const branchTitleEl = document.getElementById('plantModalTitle');
            const ticketsTitleEl = document.getElementById('plantTicketsModalTitle');
            if (ticketsTitleEl) {
                const branchLabel = branchTitleEl ? branchTitleEl.textContent.replace(/^Cost & Maintenance Breakdown —\s*/i, '') : currentPlantModalBranch;
                ticketsTitleEl.textContent = `Rincian Tiket SPK — ${branchLabel}`;
            }

            applyPlantModalTicketsFilter();
            modal.classList.remove('hidden');
        }

        function closePlantTicketsListModal() {
            const modal = document.getElementById('plantTicketsListModal');
            if (modal) modal.classList.add('hidden');
        }

        function closePlantTicketsListModalOnBackdrop(e) {
            if (e.target.id === 'plantTicketsListModal') {
                closePlantTicketsListModal();
            }
        }

        function togglePlantModalTicketsTable() {
            openPlantTicketsListModal();
        }

        let plantModalSpecificFilter = null;

        function filterPlantModalByCategory(catKey) {
            const cat = PROBLEM_CATEGORIES[catKey] || PROBLEM_CATEGORIES.sensor_other;
            plantModalSpecificFilter = { type: 'cat', key: catKey, label: `Kategori ${cat.name}` };
            openPlantTicketsListModal();
        }

        function filterPlantModalByMachine(machineCode) {
            const mObj = masterMachines.find(m => m.code === machineCode) || { code: machineCode, unitName: '' };
            plantModalSpecificFilter = { type: 'machine', code: machineCode, label: `Mesin ${machineCode} (${mObj.unitName || ''})` };
            openPlantTicketsListModal();
        }

        function clearPlantModalSpecificFilter() {
            plantModalSpecificFilter = null;
            applyPlantModalTicketsFilter();
        }

        function openPlantTicketsAccordionWithFilter() {
            openPlantTicketsListModal();
        }

        function setPlantTicketFilter(type) {
            plantModalTicketFilterType = type;
            ['ALL', 'DT', 'PM'].forEach(t => {
                const btn = document.getElementById(`btnFilterPlantTicket_${t}`);
                if (!btn) return;
                if (t === type) {
                    btn.className = 'px-2.5 py-1 rounded-md transition text-slate-900 bg-white shadow-2xs font-bold cursor-pointer';
                } else {
                    btn.className = 'px-2.5 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer';
                }
            });
            applyPlantModalTicketsFilter();
        }

        function filterPlantModalTickets(keyword) {
            applyPlantModalTicketsFilter();
        }

        function applyPlantModalTicketsFilter() {
            const banner = document.getElementById('plantModalActiveFilterBanner');
            const filterText = document.getElementById('plantModalActiveFilterText');
            const filterCount = document.getElementById('plantModalActiveFilterCount');
            const searchInput = document.getElementById('plantModalTicketSearchInput');
            const kw = (searchInput ? searchInput.value : '').toLowerCase().trim();

            let logs = currentPlantModalLogs;

            // Filter spesifik (Kategori atau Mesin)
            if (plantModalSpecificFilter) {
                if (plantModalSpecificFilter.type === 'cat') {
                    logs = logs.filter(l => classifyProblem(l.problem).key === plantModalSpecificFilter.key);
                } else if (plantModalSpecificFilter.type === 'machine') {
                    logs = logs.filter(l => l.code === plantModalSpecificFilter.code);
                }
                if (banner) {
                    banner.classList.remove('hidden');
                    banner.classList.add('flex');
                }
                if (filterText) filterText.textContent = plantModalSpecificFilter.label;
                if (filterCount) filterCount.textContent = `${logs.length} Tiket`;
            } else {
                if (banner) {
                    banner.classList.add('hidden');
                    banner.classList.remove('flex');
                }
            }

            // Filter tipe (ALL / DT / PM)
            if (plantModalTicketFilterType === 'DT') {
                logs = logs.filter(l => !isPmLog(l));
            } else if (plantModalTicketFilterType === 'PM') {
                logs = logs.filter(l => isPmLog(l));
            }

            // Filter keyword
            if (kw) {
                logs = logs.filter(l =>
                    (l.ticketCode && l.ticketCode.toLowerCase().includes(kw)) ||
                    (l.problem && l.problem.toLowerCase().includes(kw)) ||
                    (l.sparepart && l.sparepart.toLowerCase().includes(kw)) ||
                    (l.code && l.code.toLowerCase().includes(kw)) ||
                    (l.date && l.date.includes(kw))
                );
            }

            renderPlantModalTicketsTable(logs);
        }

        function togglePlantTicketDetailRow(idx) {
            const detailRow = document.getElementById(`plantTicketDetailRow_${idx}`);
            const chevronEl = document.getElementById(`plantTicketChevron_${idx}`);
            const mainRow = document.getElementById(`plantTicketMainRow_${idx}`);
            if (!detailRow) return;

            const isHidden = detailRow.classList.contains('hidden');
            detailRow.classList.toggle('hidden');

            if (chevronEl) {
                chevronEl.textContent = isHidden ? '▾' : '▸';
                chevronEl.classList.toggle('text-blue-600', isHidden);
                chevronEl.classList.toggle('text-gray-400', !isHidden);
            }
            if (mainRow) {
                mainRow.classList.toggle('bg-blue-50/70', isHidden);
            }
        }

        function formatSparepartDetailList(rawText) {
            if (!rawText || rawText === '-') {
                return '<p class="text-xs text-gray-400 italic">Tidak ada catatan sparepart atau tindakan tambahan.</p>';
            }
            // Pisahkan antara daftar sparepart dan bagian Tindakan (biasanya dipisah tanda "•")
            const mainSections = String(rawText).split('•').map(s => s.trim()).filter(Boolean);
            return mainSections.map(sec => {
                if (sec.toLowerCase().startsWith('tindakan:')) {
                    const actionBody = sec.replace(/^tindakan:\s*/i, '').trim();
                    return `
                        <div class="mt-2 pt-2 border-t border-slate-200/80">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-700 block mb-0.5">Tindakan Perbaikan:</span>
                            <p class="text-xs text-gray-700 leading-relaxed">${actionBody}</p>
                        </div>
                    `;
                }
                const items = sec.split(';').map(i => i.trim()).filter(Boolean);
                if (items.length <= 1) {
                    return `<p class="text-xs text-gray-700 leading-relaxed">${sec}</p>`;
                }
                return `
                    <ul class="space-y-1 text-xs text-gray-700">
                        ${items.map(it => `
                            <li class="flex items-start gap-1.5 leading-snug">
                                <span class="text-amber-600 font-bold mt-0.5">•</span>
                                <span>${it}</span>
                            </li>
                        `).join('')}
                    </ul>
                `;
            }).join('');
        }

        function renderPlantModalTicketsTable(logs) {
            const tbody = document.getElementById('plantModalTicketsTableBody');
            const costBadge = document.getElementById('plantTicketsModalCostBadge');
            const footerInfo = document.getElementById('plantTicketsModalFooterInfo');

            const sumCost = logs.reduce((s, l) => s + (l.costDt || 0) + (l.costPm || 0), 0);
            if (costBadge) costBadge.textContent = `Total: ${formatIDR(sumCost)} (${logs.length} Tiket)`;
            if (footerInfo) footerInfo.textContent = `Menampilkan ${logs.length} tiket SPK pemeliharaan`;

            if (!tbody) return;
            if (logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400 italic">Tidak ada tiket yang cocok dengan filter ini.</td></tr>';
                return;
            }
            tbody.innerHTML = logs.map((log, idx) => {
                const isPm = isPmLog(log);
                const cost = (log.costDt || 0) + (log.costPm || 0);
                const typeBadge = isPm
                    ? '<span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200 mt-0.5">PM • Perawatan</span>'
                    : '<span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-amber-50 text-amber-800 border border-amber-200 mt-0.5">DT • Kerusakan</span>';
                const costValHtml = isPm
                    ? `<span class="font-bold text-blue-700 whitespace-nowrap">${formatIDR(cost)}</span>`
                    : `<span class="font-bold text-amber-700 whitespace-nowrap">${formatIDR(cost)}</span>`;
                const formattedDate = log.date ? `${log.date.slice(8, 10)}/${log.date.slice(5, 7)}/${log.date.slice(0, 4)}` : '-';

                const mObj = masterMachines.find(m => m.code === log.code) || { unitName: '' };
                const sparepartHtml = formatSparepartDetailList(log.sparepart);

                return `
                    <tr class="hover:bg-blue-50/40 transition border-b border-gray-100 align-top">
                        <td class="py-2.5 pl-3 pr-2 text-center font-bold text-gray-400 whitespace-nowrap">${idx + 1}</td>
                        <td class="py-2.5 px-2.5 whitespace-nowrap">
                            <span class="font-mono font-bold text-blue-700 block">${log.ticketCode || '-'}</span>
                            ${typeBadge}
                        </td>
                        <td class="py-2.5 px-2 text-center text-gray-600 whitespace-nowrap">${formattedDate}</td>
                        <td class="py-2.5 px-2.5 whitespace-nowrap">
                            <span class="font-bold text-gray-800 block">${log.code}</span>
                            <span class="text-[10px] text-gray-500 block truncate max-w-[120px]" title="${mObj.unitName || ''}">${mObj.unitName || ''}</span>
                        </td>
                        <td class="py-2.5 px-3 text-gray-800 leading-relaxed min-w-[200px]">${log.problem || '-'}</td>
                        <td class="py-2.5 px-3 text-gray-600 min-w-[240px]">${sparepartHtml}</td>
                        <td class="py-2.5 pr-4 pl-2 text-right whitespace-nowrap">${costValHtml}</td>
                    </tr>
                `;
            }).join('');
        }

        function openCostCategoryBreakdown(catKey) {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
            const cat = PROBLEM_CATEGORIES[catKey] || PROBLEM_CATEGORIES.sensor_other;

            const logs = getEffectiveDailyLogs().filter(l => {
                const cost = (l.costDt || 0) + (l.costPm || 0);
                if (cost <= 0) return false;
                const matchBranch = (branch === 'ALL') || (l.branch === branch);
                const matchDate = (!startDate || l.date >= startDate) && (!endDate || l.date <= endDate);
                const matchCat = classifyProblem(l.problem).key === catKey;
                return matchBranch && matchDate && matchCat;
            });

            logs.sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));
            const totalCost = logs.reduce((sum, l) => sum + (l.costDt || 0) + (l.costPm || 0), 0);

            activeBreakdownData = {
                title: `Kategori Biaya: ${cat.name}`,
                hours: totalCost,
                isCostMode: true,
                isSpkMode: false,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Rincian tiket pengeluaran biaya perbaikan & pembelian sparepart kategori ${cat.name}`;

            showDtBreakdownModal();
        }

        function openMachineCostBreakdown(machineCode) {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
            const machine = masterMachines.find(m => m.code === machineCode) || { code: machineCode, unitName: '' };

            const logs = getEffectiveDailyLogs().filter(l => {
                const cost = (l.costDt || 0) + (l.costPm || 0);
                if (cost <= 0) return false;
                const matchBranch = (branch === 'ALL') || (l.branch === branch);
                const matchDate = (!startDate || l.date >= startDate) && (!endDate || l.date <= endDate);
                return matchBranch && matchDate && l.code === machineCode;
            });

            logs.sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));
            const totalCost = logs.reduce((sum, l) => sum + (l.costDt || 0) + (l.costPm || 0), 0);

            activeBreakdownData = {
                title: `Rincian Biaya Mesin: ${machine.code} — ${machine.unitName || ''}`,
                hours: totalCost,
                isCostMode: true,
                isSpkMode: false,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Rincian seluruh pengeluaran biaya perbaikan & sparepart mesin ${machine.code}`;

            showDtBreakdownModal();
        }

        function openPlantSpkBreakdown(branch) {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branchNameMap = { MMM: 'Sidoarjo', MMN: 'Nganjuk', MMS: 'Serang', MMG: 'Malang' };

            const logs = getEffectiveDailyLogs().filter(l =>
                l.branch === branch &&
                (!startDate || l.date >= startDate) &&
                (!endDate || l.date <= endDate)
            );
            logs.sort((a, b) => (b.date > a.date ? 1 : -1));

            activeBreakdownData = {
                title: `Daftar Tiket SPK: [${branch}] ${branchNameMap[branch] || ''}`,
                hours: logs.length,
                isCostMode: false,
                isSpkMode: true,
                allLogs: logs,
                filteredLogs: logs
            };

            const subtitleEl = document.getElementById('dtBreakdownModalSubtitle');
            if (subtitleEl) subtitleEl.textContent = `Daftar seluruh tiket SPK maintenance yang terbit di cabang ${branch}`;

            showDtBreakdownModal();
        }

        let activeCostBreakdownType = 'ALL';

        function setCostBreakdownTypeFilter(type) {
            activeCostBreakdownType = type;
            updateCostBreakdownFilterButtons();
            const searchInput = document.getElementById('dtBreakdownSearchInput');
            filterDtBreakdownTable(searchInput ? searchInput.value : '');
        }

        function updateCostBreakdownFilterButtons() {
            ['ALL', 'DT', 'PM'].forEach(t => {
                const btn = document.getElementById(`btnFilterCostType_${t}`);
                if (!btn) return;
                if (t === activeCostBreakdownType) {
                    btn.className = 'px-2.5 py-1 rounded-md transition text-slate-900 bg-white shadow-2xs font-bold cursor-pointer';
                } else {
                    btn.className = 'px-2.5 py-1 rounded-md transition text-slate-600 hover:text-slate-900 font-semibold cursor-pointer';
                }
            });
        }

        function showDtBreakdownModal() {
            const modal = document.getElementById('dtBreakdownModal');
            if (!modal) return;

            activeCostBreakdownType = 'ALL';
            const titleEl = document.getElementById('dtBreakdownModalTitle');
            const badgeEl = document.getElementById('dtBreakdownModalHoursBadge');
            const searchInput = document.getElementById('dtBreakdownSearchInput');
            const filterGroup = document.getElementById('costBreakdownTypeFilterGroup');

            if (titleEl) titleEl.textContent = activeBreakdownData.title;
            if (badgeEl) {
                if (activeBreakdownData.isCostMode) {
                    badgeEl.textContent = `Total Biaya: ${formatIDR(activeBreakdownData.hours)}`;
                } else if (activeBreakdownData.isPmMode) {
                    badgeEl.textContent = `Total PM: ${activeBreakdownData.hours.toFixed(2)} Jam`;
                } else if (activeBreakdownData.isSpkMode) {
                    badgeEl.textContent = `Total: ${activeBreakdownData.hours} SPK`;
                } else {
                    badgeEl.textContent = `Total DT: ${activeBreakdownData.hours.toFixed(2)} Jam`;
                }
            }

            if (filterGroup) {
                if (activeBreakdownData.isCostMode || activeBreakdownData.isSpkMode) {
                    filterGroup.classList.remove('hidden');
                    filterGroup.classList.add('flex');
                    const allCount = activeBreakdownData.allLogs.length;
                    const dtCount = activeBreakdownData.allLogs.filter(l => !isPmLog(l)).length;
                    const pmCount = activeBreakdownData.allLogs.filter(l => isPmLog(l)).length;
                    const cntAll = document.getElementById('costTypeCount_ALL');
                    const cntDt = document.getElementById('costTypeCount_DT');
                    const cntPm = document.getElementById('costTypeCount_PM');
                    if (cntAll) cntAll.textContent = allCount;
                    if (cntDt) cntDt.textContent = dtCount;
                    if (cntPm) cntPm.textContent = pmCount;
                    updateCostBreakdownFilterButtons();
                } else {
                    filterGroup.classList.add('hidden');
                    filterGroup.classList.remove('flex');
                }
            }

            if (searchInput) searchInput.value = '';

            activeBreakdownData.filteredLogs = activeBreakdownData.allLogs;
            renderDtBreakdownTable();
            modal.classList.remove('hidden');
        }

        function renderDtBreakdownTable() {
            const tbody = document.getElementById('dtBreakdownTableBody');
            const countEl = document.getElementById('dtBreakdownItemCount');
            const summaryText = document.getElementById('dtBreakdownSummaryText');
            const colHeader = document.getElementById('dtBreakdownColHeader');
            if (!tbody) return;

            const isCost = activeBreakdownData.isCostMode;
            const isSpk = activeBreakdownData.isSpkMode;
            const isPmOnly = !!activeBreakdownData.isPmMode;

            if (colHeader) {
                if (isCost) colHeader.textContent = 'Biaya (IDR)';
                else if (isPmOnly) colHeader.textContent = 'Durasi PM (Jam)';
                else if (isSpk) colHeader.textContent = 'Durasi / Jam';
                else colHeader.textContent = 'Downtime (Jam)';
            }

            const logs = activeBreakdownData.filteredLogs;
            if (countEl) countEl.textContent = `1-${Math.min(logs.length, 10)} of ${logs.length} Items`;
            if (summaryText) {
                if (isCost) {
                    let typeNote = 'gabungan';
                    if (activeCostBreakdownType === 'DT') typeNote = 'murni kerusakan (DT)';
                    else if (activeCostBreakdownType === 'PM') typeNote = 'perawatan rutin (PM)';
                    summaryText.textContent = `Menampilkan ${logs.length} tiket SPK biaya ${typeNote}`;
                } else if (isPmOnly) {
                    summaryText.textContent = `Menampilkan ${logs.length} tiket PM / Perawatan Rutin (Request By PLANNER) pada periode aktif`;
                } else if (isSpk) {
                    summaryText.textContent = `Menampilkan ${logs.length} tiket SPK pada periode aktif`;
                } else {
                    summaryText.textContent = `Menampilkan ${logs.length} tiket SPK kerusakan riil pada periode aktif (Murni DT, Tanpa PM)`;
                }
            }

            if (logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-gray-400 italic">Tidak ada tiket yang cocok dengan pencarian / filter tipe.</td></tr>';
                return;
            }

            const totalBasis = activeBreakdownData.hours || 1;
            tbody.innerHTML = logs.map((log, idx) => {
                const dt = log.dtRepair || 0;
                const pm = log.pmRegular || 0;
                const cost = (log.costDt || 0) + (log.costPm || 0);
                const isPm = isPmLog(log);
                const metricVal = isCost ? cost : (isPmOnly || isPm ? pm : dt);
                const pct = totalBasis > 0 ? ((metricVal / totalBasis) * 100).toFixed(1) : '0.0';
                const formattedDate = log.date ? `${log.date.slice(8, 10)}/${log.date.slice(5, 7)}/${log.date.slice(0, 4)}` : '-';

                let colValHtml = `<span class="font-bold text-red-600 whitespace-nowrap">${dt.toFixed(2)} Jam</span>`;
                let typeBadge = '';
                if (isPmOnly) {
                    colValHtml = `<span class="font-bold text-blue-700 whitespace-nowrap">${pm.toFixed(2)} Jam</span>`;
                    typeBadge = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 mt-1">PM • Perawatan</span>`;
                } else if (isCost || isSpk) {
                    if (isPm) {
                        colValHtml = isCost
                            ? `<span class="font-bold text-blue-700 whitespace-nowrap">${formatIDR(cost)}</span>`
                            : `<span class="font-bold text-blue-700 whitespace-nowrap">${(log.pmRegular || 0).toFixed(2)} Jam (PM)</span>`;
                        typeBadge = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 mt-1">PM • Perawatan</span>`;
                    } else {
                        colValHtml = isCost
                            ? `<span class="font-bold text-amber-700 whitespace-nowrap">${formatIDR(cost)}</span>`
                            : `<span class="font-bold text-red-600 whitespace-nowrap">${dt > 0 ? dt.toFixed(2) + ' Jam' : '0.00 Jam (DT)'}</span>`;
                        typeBadge = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200 mt-1">DT • Kerusakan</span>`;
                    }
                }

                return `
                    <tr class="hover:bg-blue-50/50 transition border-b border-gray-100">
                        <td class="py-2.5 pl-4 pr-2 text-center font-bold text-gray-500">${idx + 1}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="font-mono font-bold text-blue-700 block">${log.ticketCode || '-'}</span>
                            ${typeBadge}
                        </td>
                        <td class="py-2.5 px-2 text-center text-gray-600 whitespace-nowrap">${formattedDate}</td>
                        <td class="py-2.5 px-3 font-semibold text-gray-800 whitespace-nowrap">
                            ${log.code}
                            ${log.mergedFromAsset ? `<span class="block text-[10px] font-bold text-indigo-600">Dari: ${log.mergedFromAsset}</span>` : ''}
                        </td>
                        <td class="py-2.5 px-3 text-gray-800 leading-relaxed">${log.problem || '-'}</td>
                        <td class="py-2.5 px-3 text-gray-600 text-[11px] leading-relaxed">${log.sparepart || '-'}</td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">${colValHtml}</td>
                        <td class="py-2.5 pl-2 pr-5 text-right font-bold text-gray-700 whitespace-nowrap">${pct}%</td>
                    </tr>
                `;
            }).join('');
        }

        function filterDtBreakdownTable(keyword) {
            const kw = (keyword || '').toLowerCase().trim();
            let baseLogs = activeBreakdownData.allLogs;

            if ((activeBreakdownData.isCostMode || activeBreakdownData.isSpkMode) && activeCostBreakdownType !== 'ALL') {
                if (activeCostBreakdownType === 'DT') {
                    baseLogs = baseLogs.filter(l => !isPmLog(l));
                } else if (activeCostBreakdownType === 'PM') {
                    baseLogs = baseLogs.filter(l => isPmLog(l));
                }
            }

            if (!kw) {
                activeBreakdownData.filteredLogs = baseLogs;
            } else {
                activeBreakdownData.filteredLogs = baseLogs.filter(l =>
                    (l.ticketCode && l.ticketCode.toLowerCase().includes(kw)) ||
                    (l.problem && l.problem.toLowerCase().includes(kw)) ||
                    (l.sparepart && l.sparepart.toLowerCase().includes(kw)) ||
                    (l.code && l.code.toLowerCase().includes(kw)) ||
                    (l.date && l.date.includes(kw))
                );
            }

            // Update badge total nominal di header modal jika sedang mode cost
            const badgeEl = document.getElementById('dtBreakdownModalHoursBadge');
            if (badgeEl && activeBreakdownData.isCostMode) {
                const sumCost = activeBreakdownData.filteredLogs.reduce((s, l) => s + (l.costDt || 0) + (l.costPm || 0), 0);
                activeBreakdownData.hours = sumCost;
                let prefix = 'Total Biaya';
                if (activeCostBreakdownType === 'DT') prefix = 'Biaya DT (Kerusakan)';
                else if (activeCostBreakdownType === 'PM') prefix = 'Biaya PM (Perawatan)';
                badgeEl.textContent = `${prefix}: ${formatIDR(sumCost)}`;
            }

            renderDtBreakdownTable();
        }

        function closeDtBreakdownModal() {
            const modal = document.getElementById('dtBreakdownModal');
            if (modal) modal.classList.add('hidden');
        }

        function closeDtBreakdownOnBackdrop(e) {
            if (e.target.id === 'dtBreakdownModal') {
                closeDtBreakdownModal();
            }
        }

        function scrollToKpiScorecard() {}
        function toggleKpiScorecardTable() {}
        function updateModularAnalytics(aggregated, totals, startDate, endDate) {
            // ========================================================================
            // 1. ANALITIK DOWNTIME (DT) - TREN HARIAN, KATEGORI, WORST & SPIKES
            // ========================================================================
            const branch = document.getElementById('filterBranch') ? document.getElementById('filterBranch').value : 'ALL';
            const machineCode = document.getElementById('filterMachineCode') ? document.getElementById('filterMachineCode').value : 'ALL';
            const category = document.getElementById('filterCategory') ? document.getElementById('filterCategory').value : 'ALL';
            const bulan = document.getElementById('filterBulan') ? document.getElementById('filterBulan').value : 'ALL';

            const activeLogs = getEffectiveDailyLogs().filter(log => {
                if (isEmptyRequestLog(log)) return false;
                const matchBranch = (branch === 'ALL') || (log.branch === branch);
                const matchDate = (!startDate || log.date >= startDate) && (!endDate || log.date <= endDate);
                const matchCode = (machineCode === 'ALL') || (log.code === machineCode);
                return matchBranch && matchDate && matchCode && matchesCategoryFilter(log, category) && matchesBulanFilter(log, bulan);
            });

            // Rentang hari aktif dan agregasi biaya cabang
            const sDate = new Date(startDate);
            const eDate = new Date(endDate);
            const diffDays = Math.max(1, Math.ceil(Math.abs(eDate - sDate) / (1000 * 60 * 60 * 24)) + 1);

            const branchCostTotals = { MMM: 0, MMG: 0, MMS: 0, MMN: 0 };
            aggregated.forEach(item => {
                if (branchCostTotals[item.branch] !== undefined) branchCostTotals[item.branch] += item.totalCost;
            });

            // Agregasi harian untuk grafik tren garis & lonjakan
            const dailyLabels = [];
            const dailyDtValues = [];
            const dailyPmValues = [];
            const dailySpikeDetails = [];
            const dailyCostValues = [];
            const dailyCostSpikeDetails = [];
            const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

            let cur = new Date(sDate);
            while (cur <= eDate) {
                const yyyy = cur.getFullYear();
                const mm = String(cur.getMonth() + 1).padStart(2, '0');
                const dd = String(cur.getDate()).padStart(2, '0');
                const dateStr = `${yyyy}-${mm}-${dd}`;

                dailyLabels.push(`${dd} ${monthNamesShort[cur.getMonth()]}`);

                const logsOnDate = activeLogs.filter(l => l.date === dateStr);
                const dayDt = logsOnDate.reduce((sum, l) => sum + (isActualDtLog(l) ? Number(l.dtRepair || 0) : 0), 0);
                const dayPm = logsOnDate.reduce((sum, l) => sum + (isPmLog(l) ? (Number(l.pmRegular || 0) + Number(l.pmDaily || 0)) : 0), 0);

                dailyDtValues.push(parseFloat(dayDt.toFixed(2)));
                dailyPmValues.push(parseFloat(dayPm.toFixed(2)));

                // Temukan mesin & masalah pemicu lonjakan downtime tertinggi pada hari tersebut (Murni DT Non-Planner)
                const sortedLogs = [...logsOnDate].filter(l => isActualDtLog(l)).sort((a, b) => (b.dtRepair || 0) - (a.dtRepair || 0));
                const topLog = sortedLogs[0];
                const topCause = (topLog && topLog.dtRepair > 0)
                    ? `${topLog.code}: ${topLog.problem || 'Perbaikan Mesin'}`
                    : 'Operasional Normal / Gangguan Ringan';

                dailySpikeDetails.push({
                    isSpike: dayDt > 35,
                    cause: topCause,
                    hours: dayDt,
                    date: dateStr,
                    topCode: topLog ? topLog.code : ''
                });

                // Agregasi biaya harian (DT + PM)
                const dayCost = logsOnDate.reduce((sum, l) => sum + (l.costDt || 0) + (l.costPm || 0), 0);
                const dayCostDt = logsOnDate.reduce((sum, l) => sum + (l.costDt || 0), 0);
                const dayCostPm = logsOnDate.reduce((sum, l) => sum + (l.costPm || 0), 0);
                dailyCostValues.push(dayCost);

                // Temukan mesin & sparepart pemicu pengeluaran biaya terbesar pada hari tersebut
                const sortedCostLogs = [...logsOnDate].sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));
                const topCostLog = sortedCostLogs[0];
                const topCostVal = topCostLog ? ((topCostLog.costDt || 0) + (topCostLog.costPm || 0)) : 0;
                const topCostCause = (topCostLog && topCostVal > 0)
                    ? `${topCostLog.code}: ${topCostLog.sparepart || topCostLog.problem || 'Perbaikan Mesin'}`
                    : 'Pengeluaran Operasional Standar';

                dailyCostSpikeDetails.push({
                    isSpike: dayCost > 12000000,
                    cause: topCostCause,
                    cost: dayCost,
                    costDt: dayCostDt,
                    costPm: dayCostPm,
                    date: dateStr,
                    topCode: topCostLog ? topCostLog.code : ''
                });

                cur.setDate(cur.getDate() + 1);
            }

            const countDays = Math.max(1, dailyDtValues.length);
            const sumDt = totals.dtRepair;
            const avgDt = sumDt / countDays;
            const maxDt = dailyDtValues.length > 0 ? Math.max(...dailyDtValues) : 0;
            const maxIdx = dailyDtValues.indexOf(maxDt);
            const peakDateLabel = (maxIdx >= 0 && maxDt > 0) ? dailyLabels[maxIdx] : '-';
            const latestDt = dailyDtValues.length > 0 ? dailyDtValues[dailyDtValues.length - 1] : 0;

            // Tandai hari spike jika melampaui 1.25x avg & minimal 10 jam
            dailySpikeDetails.forEach((sp, idx) => {
                if (dailyDtValues[idx] > (avgDt * 1.25) && dailyDtValues[idx] >= 10) {
                    sp.isSpike = true;
                }
            });

            // Dinamiskan Judul dan Subtitle Grafik Mengikuti Periode (Gaya Resmi Dashboard MMM)
            const presetLabels = {
                daily: 'DAILY',
                weekly: 'WEEKLY',
                monthly: 'MONTHLY',
                yearly: 'YEARLY'
            };
            const currentPresetText = presetLabels[currentActivePreset] || 'MONTHLY';
            const sDay = sDate.getDate();
            const sMonth = monthNamesShort[sDate.getMonth()];
            const sYear = sDate.getFullYear();
            const eDay = eDate.getDate();
            const eMonth = monthNamesShort[eDate.getMonth()];
            const eYear = eDate.getFullYear();
            const rangeStr = (sYear === eYear && sMonth === eMonth)
                ? `${sDay} - ${eDay} ${eMonth} ${eYear}`
                : `${sDay} ${sMonth} - ${eDay} ${eMonth} ${eYear}`;

            const dtTitleEl = document.getElementById('dtTrendTitle');
            const dtSubtitleEl = document.getElementById('dtTrendSubtitle');
            if (dtTitleEl) dtTitleEl.textContent = `DOWNTIME TREND HISTORY (${currentPresetText})`;
            if (dtSubtitleEl) dtSubtitleEl.textContent = `Histori kurva jam kerusakan riil & target toleransi KPI (${rangeStr})`;

            const costTitleEl = document.getElementById('costTrendTitle');
            const costSubtitleEl = document.getElementById('costTrendSubtitle');
            if (costTitleEl) costTitleEl.textContent = `COST TREND HISTORY (${currentPresetText})`;
            if (costSubtitleEl) costSubtitleEl.textContent = `Histori kurva pengeluaran biaya perbaikan & toleransi anggaran KPI (${rangeStr})`;

            // Render grafik garis tren DT harian
            if (typeof renderDtTrendLineChart === 'function') {
                renderDtTrendLineChart(dailyLabels, dailyDtValues, dailyPmValues, dailySpikeDetails, {
                    latest: latestDt,
                    avg: avgDt,
                    peak: maxDt,
                    peakDate: peakDateLabel
                });
            }

            // Hitung statistik & render grafik garis tren Biaya Harian (Daily Cost Trend)
            const sumCostHarian = dailyCostValues.reduce((a, b) => a + b, 0);
            const avgCostHarian = sumCostHarian / countDays;
            const maxCostHarian = dailyCostValues.length > 0 ? Math.max(...dailyCostValues) : 0;
            const maxCostIdx = dailyCostValues.indexOf(maxCostHarian);
            const peakCostDateLabel = (maxCostIdx >= 0 && maxCostHarian > 0) ? dailyLabels[maxCostIdx] : '-';
            const latestCostHarian = dailyCostValues.length > 0 ? dailyCostValues[dailyCostValues.length - 1] : 0;

            dailyCostSpikeDetails.forEach((sp, idx) => {
                if (dailyCostValues[idx] > (avgCostHarian * 1.25) && dailyCostValues[idx] >= 8000000) {
                    sp.isSpike = true;
                }
            });

            if (typeof renderDailyCostTrendChart === 'function') {
                renderDailyCostTrendChart(dailyLabels, dailyCostValues, dailyCostSpikeDetails, {
                    latest: latestCostHarian,
                    avg: avgCostHarian,
                    peak: maxCostHarian,
                    peakDate: peakCostDateLabel
                }, 12000000);
            }

            // Render Highlight Lonjakan Biaya (Cost Spike Highlights)
            const costSpikeContainer = document.getElementById('costSpikeHighlightsContainer');
            if (costSpikeContainer) {
                const costSpikes = dailyCostSpikeDetails.filter(s => s && s.isSpike && s.cost > 0);
                if (costSpikes.length === 0) {
                    costSpikeContainer.innerHTML = '<span class="text-[11px] text-gray-400 italic">Pengeluaran harian stabil dalam batas anggaran operasional (≤ Rp 12 Jt/H).</span>';
                } else {
                    costSpikeContainer.innerHTML = costSpikes.map(sp => {
                        const dLabel = `${sp.date.slice(8, 10)} Nov`;
                        const m = masterMachines.find(mac => mac.code === sp.topCode);
                        const branchCode = m ? m.branch : 'MMM';
                        return `
                            <button type="button" onclick="openPlantCostBreakdown('${branchCode}')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 transition text-left cursor-pointer shadow-2xs whitespace-nowrap">
                                <span class="font-bold">📅 ${dLabel}:</span>
                                <span class="font-black text-amber-700">${formatIDR(sp.cost)}</span>
                                <span class="text-gray-300">|</span>
                                <span class="truncate max-w-[180px] sm:max-w-[240px] font-medium text-slate-700">${sp.cause}</span>
                                <span class="text-amber-700 font-bold ml-0.5">→</span>
                            </button>
                        `;
                    }).join('');
                }
            }

            // Render Tabel Kategori Penyebab DT (#dtCategoryTableBody)
            const catTbody = document.getElementById('dtCategoryTableBody');
            if (catTbody) {
                const catTotals = {};
                Object.keys(PROBLEM_CATEGORIES).forEach(k => {
                    catTotals[k] = { ...PROBLEM_CATEGORIES[k], hours: 0, count: 0 };
                });

                activeLogs.forEach(l => {
                    if (!isActualDtLog(l)) return; // Abaikan PM / baris kosong agar data murni DT
                    const cat = classifyProblem(l.problem);
                    if (catTotals[cat.key]) {
                        catTotals[cat.key].hours += Number(l.dtRepair || 0);
                        if (l.dtRepair > 0) catTotals[cat.key].count += 1;
                    }
                });

                const sortedCats = Object.values(catTotals).sort((a, b) => b.hours - a.hours);
                const totalDtActive = Math.max(0.01, sumDt);

                catTbody.innerHTML = sortedCats.map(cat => {
                    const share = ((cat.hours / totalDtActive) * 100).toFixed(1);
                    return `
                        <tr onclick="openCategoryBreakdownModal('${cat.key}')" class="hover:bg-slate-50 cursor-pointer transition">
                            <td class="py-1.5 px-2.5 font-medium text-gray-800">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full inline-block" style="background-color: ${cat.color}"></span>
                                    <span class="truncate max-w-[180px] sm:max-w-[220px]" title="${cat.name}">${cat.name}</span>
                                </div>
                            </td>
                            <td class="py-1.5 px-2 text-right font-bold text-gray-900 whitespace-nowrap">${cat.hours.toFixed(2)} Jam</td>
                            <td class="py-1.5 pr-3 text-right font-semibold text-gray-600 whitespace-nowrap">${share}%</td>
                        </tr>
                    `;
                }).join('');
            }

            const isUtilityMachine = (m) => normalizeJenisSize(m?.jenisSize || m?.category || '') === 'UTILITY';

            const renderWorstDtRows = (tbodyEl, list, emptyMsg) => {
                if (!tbodyEl) return;
                if (list.length === 0) {
                    tbodyEl.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-gray-400 italic">${emptyMsg}</td></tr>`;
                    return;
                }
                tbodyEl.innerHTML = list.map((m, idx) => {
                    const primaryProblem = m.problemSummary ? m.problemSummary.split(';')[0] : 'Kerusakan Mesin';
                    return `
                        <tr onclick="openMachineBreakdownModal('${m.code}')" class="hover:bg-red-50/50 cursor-pointer transition">
                            <td class="py-1.5 px-2 text-center font-bold text-gray-400">${idx + 1}</td>
                            <td class="py-1.5 px-2.5 font-bold text-blue-700 whitespace-nowrap">
                                ${m.code}
                                <span class="text-[10px] font-normal text-gray-500 block truncate max-w-[140px]">${m.unitName || ''}</span>
                            </td>
                            <td class="py-1.5 px-2 text-gray-700 text-[11px]">
                                <span class="line-clamp-1 truncate max-w-[180px] block" title="${primaryProblem}">${primaryProblem}</span>
                            </td>
                            <td class="py-1.5 pr-3 text-right font-bold text-red-600 whitespace-nowrap">${m.dtRepair.toFixed(2)} Jam</td>
                        </tr>
                    `;
                }).join('');
            };

            // Render Top 5 Pareto DT Non-Utility (#dtWorstMachinesTableBody) & Utility (#dtWorstUtilityMachinesTableBody)
            const dtPositive = aggregated.filter(m => m.dtRepair > 0).sort((a, b) => b.dtRepair - a.dtRepair);
            renderWorstDtRows(
                document.getElementById('dtWorstMachinesTableBody'),
                dtPositive.filter(m => !isUtilityMachine(m)).slice(0, 5),
                'Tidak ada gangguan mesin Non-Utility pada filter ini.'
            );
            renderWorstDtRows(
                document.getElementById('dtWorstUtilityMachinesTableBody'),
                dtPositive.filter(m => isUtilityMachine(m)).slice(0, 5),
                'Tidak ada gangguan mesin Utility pada filter ini.'
            );

            // Render Top 3 Frekuensi Masalah Berulang (#dtRecurringFreqTableBody)
            renderRecurringFrequencyTop3(activeLogs);

            // Render Klasifikasi Downtime Mesin Utility (DT > 30 Mnt, DT <= 30 Mnt, No DT)
            renderUtilityDtClassification(aggregated);

            // Render Highlight Lonjakan Downtime (Spike Highlights)
            const spikeContainer = document.getElementById('spikeHighlightsContainer');
            if (spikeContainer) {
                const spikes = dailySpikeDetails.filter(s => s && s.isSpike && s.hours > 0);
                if (spikes.length === 0) {
                    spikeContainer.innerHTML = '<span class="text-[11px] text-gray-400 italic">Seluruh jam kerusakan stabil dalam ambang batas toleransi (≤ 35 Jam/H).</span>';
                } else {
                    spikeContainer.innerHTML = spikes.map(sp => {
                        const dLabel = `${sp.date.slice(8, 10)} Nov`;
                        return `
                            <button type="button" onclick="openMachineBreakdownModal('${sp.topCode}')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-red-800 border border-red-200 transition text-left cursor-pointer shadow-2xs">
                                <span class="font-bold">📅 ${dLabel}:</span>
                                <span class="font-black text-red-600">${sp.hours.toFixed(2)} Jam</span>
                                <span class="text-gray-300">|</span>
                                <span class="truncate max-w-[200px] sm:max-w-[260px] font-medium text-slate-700">${sp.cause}</span>
                                <span class="text-blue-600 font-bold ml-0.5">→</span>
                            </button>
                        `;
                    }).join('');
                }
            }
            // 2. Metrik BIAYA (COST & RASIO)
            const costDtRatio = totals.totalCost > 0 ? (totals.costDt / totals.totalCost * 100) : 0;
            const costPmRatio = totals.totalCost > 0 ? (totals.costPm / totals.totalCost * 100) : 0;

            const costSubtitle = document.getElementById('kpiCostRatioSubtitle');
            if (costSubtitle) costSubtitle.textContent = `Rasio DT: ${costDtRatio.toFixed(1)}% • PM: ${costPmRatio.toFixed(1)}%`;

            // Update Header Panel Badges (Total Biaya & Rasio)
            const costHeaderTotalVal = document.getElementById('costHeaderTotalVal');
            if (costHeaderTotalVal) costHeaderTotalVal.textContent = formatIDR(totals.totalCost);

            const costHeaderDtPct = document.getElementById('costHeaderDtPct');
            const costHeaderPmPct = document.getElementById('costHeaderPmPct');
            if (costHeaderDtPct) costHeaderDtPct.textContent = `DT: ${costDtRatio.toFixed(1)}%`;
            if (costHeaderPmPct) costHeaderPmPct.textContent = `PM: ${costPmRatio.toFixed(1)}%`;

            const costHeadlineEl = document.getElementById('costSummaryHeadline');
            if (costHeadlineEl) costHeadlineEl.textContent = formatIDR(totals.totalCost);

            // Render Tabel Kategori Pengeluaran Biaya (#costCategoryTableBody)
            const costCatTbody = document.getElementById('costCategoryTableBody');
            if (costCatTbody) {
                const catTotals = {};
                Object.keys(PROBLEM_CATEGORIES).forEach(k => {
                    catTotals[k] = { ...PROBLEM_CATEGORIES[k], cost: 0, count: 0 };
                });

                activeLogs.forEach(l => {
                    const cost = (l.costDt || 0) + (l.costPm || 0);
                    if (cost <= 0) return;
                    const cat = classifyProblem(l.problem);
                    if (catTotals[cat.key]) {
                        catTotals[cat.key].cost += cost;
                        catTotals[cat.key].count += 1;
                    }
                });

                const sortedCats = Object.values(catTotals).sort((a, b) => b.cost - a.cost);
                const totalCostActive = Math.max(1, totals.totalCost);

                costCatTbody.innerHTML = sortedCats.map(cat => {
                    const share = ((cat.cost / totalCostActive) * 100).toFixed(1);
                    return `
                        <tr onclick="openCostCategoryBreakdown('${cat.key}')" class="hover:bg-amber-50/60 cursor-pointer transition">
                            <td class="py-1.5 px-2.5 font-medium text-gray-800">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full inline-block shrink-0" style="background-color: ${cat.color}"></span>
                                    <span class="truncate max-w-[180px] sm:max-w-[220px]" title="${cat.name}">${cat.name}</span>
                                </div>
                            </td>
                            <td class="py-1.5 px-2 text-right font-bold text-gray-900 whitespace-nowrap">${formatIDR(cat.cost)}</td>
                            <td class="py-1.5 pr-3 text-right font-semibold text-gray-600 whitespace-nowrap">${share}%</td>
                        </tr>
                    `;
                }).join('');
            }

            const renderTopCostRows = (tbodyEl, list, emptyMsg) => {
                if (!tbodyEl) return;
                if (list.length === 0) {
                    tbodyEl.innerHTML = `<tr><td colspan="4" class="py-3 text-center text-gray-400 italic">${emptyMsg}</td></tr>`;
                    return;
                }
                tbodyEl.innerHTML = list.map((m, idx) => {
                    const mLogs = activeLogs.filter(l => l.code === m.code && ((l.costDt || 0) + (l.costPm || 0)) > 0);
                    mLogs.sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));
                    const topPart = mLogs.length > 0 && mLogs[0].sparepart ? mLogs[0].sparepart : (m.problemSummary ? m.problemSummary.split(';')[0] : 'Perbaikan Komponen');
                    const dtShare = m.totalCost > 0 ? ((m.costDt || 0) / m.totalCost * 100) : 0;
                    let costTypeBadge = '';
                    if (dtShare >= 75) {
                        costTypeBadge = '<span class="text-[9px] font-bold text-amber-700 bg-amber-50 px-1 py-0.2 rounded border border-amber-200 block mt-0.5">DT Dominan</span>';
                    } else if (dtShare <= 25) {
                        costTypeBadge = '<span class="text-[9px] font-bold text-blue-700 bg-blue-50 px-1 py-0.2 rounded border border-blue-200 block mt-0.5">PM Dominan</span>';
                    } else {
                        costTypeBadge = '<span class="text-[9px] font-semibold text-slate-500 bg-slate-50 px-1 py-0.2 rounded border border-slate-200 block mt-0.5">DT & PM</span>';
                    }
                    return `
                        <tr onclick="openMachineCostBreakdown('${m.code}')" class="hover:bg-amber-50/60 cursor-pointer transition">
                            <td class="py-1.5 px-2 text-center font-bold text-gray-400">${idx + 1}</td>
                            <td class="py-1.5 px-2.5 font-bold text-amber-800 whitespace-nowrap">
                                ${m.code}
                                <span class="text-[10px] font-normal text-gray-500 block truncate max-w-[140px]">${m.unitName || ''}</span>
                            </td>
                            <td class="py-1.5 px-2 text-gray-700 text-[11px]">
                                <span class="line-clamp-1 truncate max-w-[180px] block" title="${topPart}">${topPart}</span>
                            </td>
                            <td class="py-1.5 pr-3 text-right whitespace-nowrap">
                                <span class="font-bold text-amber-700">${formatIDR(m.totalCost)}</span>
                                ${costTypeBadge}
                            </td>
                        </tr>
                    `;
                }).join('');
            };

            // Render Top 5 Pareto Cost Non-Utility (#costTopMachinesTableBody) & Utility (#costTopUtilityMachinesTableBody)
            const costPositive = aggregated.filter(m => m.totalCost > 0).sort((a, b) => b.totalCost - a.totalCost);
            renderTopCostRows(
                document.getElementById('costTopMachinesTableBody'),
                costPositive.filter(m => !isUtilityMachine(m)).slice(0, 5),
                'Tidak ada pengeluaran biaya Non-Utility pada filter ini.'
            );
            renderTopCostRows(
                document.getElementById('costTopUtilityMachinesTableBody'),
                costPositive.filter(m => isUtilityMachine(m)).slice(0, 5),
                'Tidak ada pengeluaran biaya Utility pada filter ini.'
            );

            const costDtBarText = document.getElementById('costDtBarText');
            const costPmBarText = document.getElementById('costPmBarText');
            if (costDtBarText) costDtBarText.textContent = `${costDtRatio.toFixed(1)}%`;
            if (costPmBarText) costPmBarText.textContent = `${costPmRatio.toFixed(1)}%`;

            const costDtBarProgress = document.getElementById('costDtBarProgress');
            const costPmBarProgress = document.getElementById('costPmBarProgress');
            if (costDtBarProgress) costDtBarProgress.style.width = `${costDtRatio.toFixed(1)}%`;
            if (costPmBarProgress) costPmBarProgress.style.width = `${costPmRatio.toFixed(1)}%`;

            const costDtNominalText = document.getElementById('costDtNominalText');
            const costPmNominalText = document.getElementById('costPmNominalText');
            if (costDtNominalText) costDtNominalText.textContent = `DT: ${formatIDR(totals.costDt)}`;
            if (costPmNominalText) costPmNominalText.textContent = `PM: ${formatIDR(totals.costPm)}`;

            const costDailyAvg = (totals.totalCost / diffDays);
            const costDailyAvgEl = document.getElementById('costDailyAvgStat');
            if (costDailyAvgEl) costDailyAvgEl.textContent = formatIDR(costDailyAvg);

            const costPerHour = totals.dtRepair > 0 ? (totals.costDt / totals.dtRepair) : 0;
            const costPerHourEl = document.getElementById('costPerHourDtStat');
            if (costPerHourEl) costPerHourEl.textContent = `${formatIDR(costPerHour)}/h`;

            // Mesin biaya tertinggi
            const topCostItem = [...aggregated].sort((a, b) => b.totalCost - a.totalCost)[0];
            const costTopMachineEl = document.getElementById('costTopMachineStat');
            if (costTopMachineEl && topCostItem && topCostItem.totalCost > 0) {
                costTopMachineEl.textContent = `${topCostItem.code}`;
                costTopMachineEl.title = `${topCostItem.name} (${formatIDR(topCostItem.totalCost)})`;
            }

            // Sebaran Biaya Cabang
            const maxBranchCost = Math.max(1, ...Object.values(branchCostTotals));
            ['MMM', 'MMG', 'MMS', 'MMN'].forEach(b => {
                const val = branchCostTotals[b];
                const pct = Math.min(100, (val / maxBranchCost) * 100);
                const bar = document.getElementById(`costBranchBar_${b}`);
                const valEl = document.getElementById(`costBranchVal_${b}`);
                if (bar) bar.style.width = `${pct}%`;
                if (valEl) valEl.textContent = formatIDR(val);
            });

            // ========================================================================
            // 2.1 POPULATE 4 KARTU CABANG: PLANT COST HIGHLIGHTS & DETAILS (ALA GAMBAR 2)
            // ========================================================================
            const plantKeys = ['MMM', 'MMN', 'MMS', 'MMG'];
            const grandTotalCost = totals.totalCost || 1;

            plantKeys.forEach(p => {
                const bLogs = getEffectiveDailyLogs().filter(l =>
                    l.branch === p &&
                    (!startDate || l.date >= startDate) &&
                    (!endDate || l.date <= endDate)
                );
                const dtCost = bLogs.reduce((s, l) => s + (l.costDt || 0), 0);
                const pmCost = bLogs.reduce((s, l) => s + (l.costPm || 0), 0);
                const plantTotal = dtCost + pmCost;
                const sharePct = ((plantTotal / grandTotalCost) * 100).toFixed(1);

                // Mesin biaya tertinggi di cabang ini
                const machMap = {};
                bLogs.forEach(l => {
                    const c = (l.costDt || 0) + (l.costPm || 0);
                    if (c > 0) machMap[l.code] = (machMap[l.code] || 0) + c;
                });
                const sortedMachs = Object.entries(machMap).sort((a, b) => b[1] - a[1]);
                const topMach = sortedMachs[0] || ['-', 0];

                // Sparepart termahal
                const partLogs = bLogs.filter(l => l.sparepart && l.sparepart !== '-' && ((l.costDt || 0) + (l.costPm || 0)) > 0);
                partLogs.sort((a, b) => ((b.costDt || 0) + (b.costPm || 0)) - ((a.costDt || 0) + (a.costPm || 0)));
                const topPart = partLogs[0] ? (partLogs[0].sparepart.split(';')[0] || partLogs[0].sparepart) : 'Pemeliharaan Rutin';

                const shareEl = document.getElementById(`costPlantShare_${p}`);
                const totalEl = document.getElementById(`costPlantTotal_${p}`);
                const dtEl = document.getElementById(`costPlantDt_${p}`);
                const pmEl = document.getElementById(`costPlantPm_${p}`);
                const topMachEl = document.getElementById(`costPlantTopMachine_${p}`);
                const topMachValEl = document.getElementById(`costPlantTopMachineVal_${p}`);
                const topPartEl = document.getElementById(`costPlantTopPart_${p}`);

                if (shareEl) shareEl.textContent = `${sharePct}% Share`;
                if (totalEl) totalEl.textContent = formatIDR(plantTotal);
                if (dtEl) dtEl.textContent = `DT: ${formatIDR(dtCost)}`;
                if (pmEl) pmEl.textContent = `PM: ${formatIDR(pmCost)}`;
                if (topMachEl) topMachEl.textContent = topMach[0] !== '-' ? topMach[0] : 'N/A';
                if (topMachValEl) {
                    const mShare = plantTotal > 0 ? ((topMach[1] / plantTotal) * 100).toFixed(1) : '0';
                    topMachValEl.textContent = topMach[1] > 0 ? `${formatIDR(topMach[1])} (${mShare}%)` : 'Rp 0';
                }
                if (topPartEl) topPartEl.textContent = topPart;
            });

            // 3. Metrik SPK & POSISI TIKET (SESUAI FILTER AKTIF)
            const openTickets = getFilteredWorkflowTickets('OPEN').length;
            const inProgressTickets = getFilteredWorkflowTickets('PROSES').length;
            const waitingCloseTickets = getFilteredWorkflowTickets('OUTSTANDING').length;
            const closedTickets = getFilteredWorkflowTickets('CLOSED').length;
            const totalTickets = openTickets + inProgressTickets + waitingCloseTickets + closedTickets;

            const spkCountOpen = document.getElementById('spkCount_open');
            const spkCountProg = document.getElementById('spkCount_progress');
            const spkCountWait = document.getElementById('spkCount_waiting');
            const spkCountClose = document.getElementById('spkCount_closed');
            if (spkCountOpen) spkCountOpen.textContent = openTickets;
            if (spkCountProg) spkCountProg.textContent = inProgressTickets;
            if (spkCountWait) spkCountWait.textContent = waitingCloseTickets;
            if (spkCountClose) spkCountClose.textContent = closedTickets.toLocaleString('id-ID');

            const completionRate = totalTickets > 0 ? ((closedTickets / totalTickets) * 100).toFixed(1) : '94.4';
            const spkCompletionEl = document.getElementById('spkCompletionPct');
            if (spkCompletionEl) spkCompletionEl.textContent = `${completionRate}% Tuntas`;

            const spkBarClosed = document.getElementById('spkBarClosed');
            if (spkBarClosed) spkBarClosed.style.width = `${completionRate}%`;

            const spkSubtitle = document.getElementById('kpiSpkStatusSubtitle');
            if (spkSubtitle) spkSubtitle.textContent = `Closed: ${completionRate}% • ${inProgressTickets} Assignment • ${waitingCloseTickets} Waiting`;

            // Update panelView_spk header badges
            const spkHeaderTotal = document.getElementById('spkHeaderTotalVal');
            const spkHeaderClosed = document.getElementById('spkHeaderClosedVal');
            const spkHeaderPending = document.getElementById('spkHeaderPendingVal');
            if (spkHeaderTotal) spkHeaderTotal.textContent = `${totalTickets} SPK`;
            if (spkHeaderClosed) spkHeaderClosed.textContent = `${completionRate}% Closed`;
            if (spkHeaderPending) spkHeaderPending.textContent = `${openTickets + inProgressTickets + waitingCloseTickets} Pending`;

            // ========================================================================
            // 3.1 POPULATE 4 KARTU CABANG: PLANT SPK PERFORMANCE & HIGHLIGHTS (ALA GAMBAR 2)
            // ========================================================================
            plantKeys.forEach(p => {
                const bLogs = getEffectiveDailyLogs().filter(l =>
                    l.branch === p &&
                    (!startDate || l.date >= startDate) &&
                    (!endDate || l.date <= endDate)
                );
                const totalSpk = bLogs.length;
                const openCount = p === 'MMM' ? 1 : (p === 'MMN' ? 1 : 0);
                const progCount = p === 'MMM' ? 14 : (p === 'MMN' ? 10 : (p === 'MMS' ? 5 : 3));
                const waitCount = p === 'MMM' ? 9 : (p === 'MMN' ? 12 : (p === 'MMS' ? 8 : 4));
                const pendingTotal = openCount + progCount + waitCount;
                const closedCount = Math.max(0, totalSpk - pendingTotal);
                const closedRate = totalSpk > 0 ? ((closedCount / totalSpk) * 100).toFixed(1) : '94.0';

                // Mesin terbanyak SPK di cabang ini
                const spkMachMap = {};
                bLogs.forEach(l => { spkMachMap[l.code] = (spkMachMap[l.code] || 0) + 1; });
                const topSpkMach = Object.entries(spkMachMap).sort((a, b) => b[1] - a[1])[0] || ['-', 0];

                const rateEl = document.getElementById(`spkPlantRate_${p}`);
                const totalEl = document.getElementById(`spkPlantTotal_${p}`);
                const closedEl = document.getElementById(`spkPlantClosed_${p}`);
                const pendEl = document.getElementById(`spkPlantPending_${p}`);
                const pendDetailEl = document.getElementById(`spkPlantPendingDetail_${p}`);
                const topMachEl = document.getElementById(`spkPlantTopMachine_${p}`);

                if (rateEl) rateEl.textContent = `${closedRate}% Closed`;
                if (totalEl) totalEl.textContent = `${totalSpk} SPK`;
                if (closedEl) closedEl.textContent = `Closed: ${closedCount}`;
                if (pendEl) pendEl.textContent = `Pending: ${pendingTotal}`;
                if (pendDetailEl) pendDetailEl.textContent = `${openCount} Open • ${progCount} Assignment • ${waitCount} Waiting`;
                if (topMachEl) topMachEl.textContent = `${topSpkMach[0]} (${topSpkMach[1]} Tiket)`;
            });

            // Update label aksi pada 4 kartu SPK dan KPI Card 3
            updateSpkWorkflowCardActions();

            // Jika tabel rincian workflow sedang terbuka, render ulang tabelnya
            if (currentWorkflowStatus) {
                renderWorkflowStatusTable();
            }

            // Sinkronisasi grafik harian
            if (typeof renderDailyCostTrendChart === 'function') renderDailyCostTrendChart();
        }

        function renderTop5Table(items) {}
        // 5. VIEW RENDERERS & PAGINATION
        // ============================================================================
        function changePageSize(tableKey, value) {
            const key = tableKey.toLowerCase();
            tablePaginationState[key].pageSize = value === 'all' ? Infinity : parseInt(value, 10);
            tablePaginationState[key].page = 1;
            if (key === 'dt') renderDtHoursTable(currentAggregatedList, currentTotals);
            else if (key === 'cost') renderCostTable(currentAggregatedList, currentTotals);
            else if (key === 'spk') renderSpkTable(currentAggregatedList, currentTotals);
            else if (key === 'workflow') renderWorkflowStatusTable();
            else if (key === 'prj') renderPrjWorkflowTable();
        }

        function goToPage(tableKey, pageNum) {
            const key = tableKey.toLowerCase();
            tablePaginationState[key].page = pageNum;
            if (key === 'dt') renderDtHoursTable(currentAggregatedList, currentTotals);
            else if (key === 'cost') renderCostTable(currentAggregatedList, currentTotals);
            else if (key === 'spk') renderSpkTable(currentAggregatedList, currentTotals);
            else if (key === 'workflow') renderWorkflowStatusTable();
            else if (key === 'prj') renderPrjWorkflowTable();
        }

        function renderPaginationControls(tableKey, totalItems, currentPage, pageSize) {
            const key = tableKey.toLowerCase();
            const infoEl = document.getElementById(`paginationInfo${capitalize(tableKey)}`);
            const controlsEl = document.getElementById(`paginationControls${capitalize(tableKey)}`);
            if (!infoEl || !controlsEl) return;

            if (totalItems === 0) {
                infoEl.innerHTML = `Menampilkan <strong>0</strong> entri`;
                controlsEl.innerHTML = '';
                return;
            }

            const totalPages = pageSize === Infinity ? 1 : Math.ceil(totalItems / pageSize) || 1;
            const startIdx = pageSize === Infinity ? 1 : (currentPage - 1) * pageSize + 1;
            const endIdx = pageSize === Infinity ? totalItems : Math.min(currentPage * pageSize, totalItems);

            infoEl.innerHTML = `Menampilkan <strong>${startIdx}</strong> sampai <strong>${endIdx}</strong> dari <strong>${totalItems}</strong> entri`;

            if (totalPages <= 1) {
                controlsEl.innerHTML = '';
                return;
            }

            let buttonsHtml = '';

            // Previous Button
            const prevDisabled = currentPage === 1;
            buttonsHtml += `<button type="button" onclick="goToPage('${key}', ${currentPage - 1})" ${prevDisabled ? 'disabled' : ''} class="px-2.5 py-1 rounded border text-xs font-medium transition ${prevDisabled ? 'border-gray-200 text-gray-300 cursor-not-allowed bg-gray-50' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100 cursor-pointer shadow-2xs'}">Sebelumnya</button>`;

            // Page numbers with smart ellipsis
            let pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
            } else {
                pages.push(1);
                let start = Math.max(2, currentPage - 1);
                let end = Math.min(totalPages - 1, currentPage + 1);

                if (start > 2) pages.push('...');
                for (let i = start; i <= end; i++) pages.push(i);
                if (end < totalPages - 1) pages.push('...');
                pages.push(totalPages);
            }

            pages.forEach(p => {
                if (p === '...') {
                    buttonsHtml += `<span class="px-1.5 py-1 text-gray-400 text-xs">...</span>`;
                } else if (p === currentPage) {
                    buttonsHtml += `<button type="button" class="px-2.5 py-1 rounded border border-blue-600 bg-blue-600 text-white font-semibold text-xs shadow-2xs">${p}</button>`;
                } else {
                    buttonsHtml += `<button type="button" onclick="goToPage('${key}', ${p})" class="px-2.5 py-1 rounded border border-gray-300 bg-white text-gray-700 hover:bg-gray-100 text-xs font-medium transition cursor-pointer shadow-2xs">${p}</button>`;
                }
            });

            // Next Button
            const nextDisabled = currentPage === totalPages;
            buttonsHtml += `<button type="button" onclick="goToPage('${key}', ${currentPage + 1})" ${nextDisabled ? 'disabled' : ''} class="px-2.5 py-1 rounded border text-xs font-medium transition ${nextDisabled ? 'border-gray-200 text-gray-300 cursor-not-allowed bg-gray-50' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-100 cursor-pointer shadow-2xs'}">Berikutnya</button>`;

            controlsEl.innerHTML = buttonsHtml;
        }

        function renderDtHoursTable(items, totals) {
            const sorted = [...items].sort((a, b) => b.totalHours - a.totalHours || b.dtRepair - a.dtRepair);
            const tbody = document.getElementById('dtHoursTableBody');
            const tfoot = document.getElementById('dtHoursTableFoot');

            if (sorted.length === 0) {
                tbody.innerHTML = renderEmptyRow(8, "Data mesin tidak ditemukan.");
                if (tfoot) tfoot.innerHTML = '';
                renderPaginationControls('dt', 0, 1, 10);
                return;
            }

            const { page, pageSize } = tablePaginationState.dt;
            const totalPages = pageSize === Infinity ? 1 : Math.ceil(sorted.length / pageSize) || 1;
            const activePage = Math.min(Math.max(1, page), totalPages);
            tablePaginationState.dt.page = activePage;

            const pagedItems = pageSize === Infinity
                ? sorted
                : sorted.slice((activePage - 1) * pageSize, activePage * pageSize);

            const baseIdx = pageSize === Infinity ? 0 : (activePage - 1) * pageSize;

            tbody.innerHTML = pagedItems.map((item, idx) => `
                <tr onclick="openMachineModal('${item.code}')" class="hover:bg-blue-50/60 cursor-pointer transition">
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center text-gray-500">${baseIdx + idx + 1}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center">${getBranchBadge(item.branch)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 font-bold text-blue-700 whitespace-nowrap">${item.code}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-gray-800 font-medium">${item.unitName}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200">${getCategoryBadge(item.jenisSize || item.category)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-right font-semibold ${item.dtRepair > 0 ? 'text-red-600' : 'text-gray-400'}">${item.dtRepair.toFixed(2)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-right font-medium ${item.dtPm > 0 ? 'text-blue-700' : 'text-gray-400'}">${item.dtPm.toFixed(2)}</td>
                    <td class="py-2.5 px-3 text-right font-bold bg-slate-50 text-gray-900">${item.totalHours.toFixed(2)}</td>
                </tr>
            `).join('');

            tfoot.innerHTML = `
                <tr>
                    <td colspan="5" class="py-2.5 px-3 border-r border-gray-300 text-right uppercase text-xs">Total Akumulasi Seluruh Unit Terfilter (${sorted.length} Mesin)</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-right text-red-600">${totals.dtRepair.toFixed(2)} Jam</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-right text-blue-700">${totals.dtPm.toFixed(2)} Jam</td>
                    <td class="py-2.5 px-3 text-right bg-slate-200 text-gray-900">${totals.totalHours.toFixed(2)} Jam</td>
                </tr>
            `;

            renderPaginationControls('dt', sorted.length, activePage, pageSize);
        }

        function renderCostTable(items, totals) {
            const sorted = [...items].sort((a, b) => b.totalCost - a.totalCost || b.totalHours - a.totalHours);
            const tbody = document.getElementById('costTableBody');
            const tfoot = document.getElementById('costTableFoot');

            if (sorted.length === 0) {
                tbody.innerHTML = renderEmptyRow(9, "Data cost tidak ditemukan.");
                if (tfoot) tfoot.innerHTML = '';
                renderPaginationControls('cost', 0, 1, 10);
                return;
            }

            const { page, pageSize } = tablePaginationState.cost;
            const totalPages = pageSize === Infinity ? 1 : Math.ceil(sorted.length / pageSize) || 1;
            const activePage = Math.min(Math.max(1, page), totalPages);
            tablePaginationState.cost.page = activePage;

            const pagedItems = pageSize === Infinity
                ? sorted
                : sorted.slice((activePage - 1) * pageSize, activePage * pageSize);

            const baseIdx = pageSize === Infinity ? 0 : (activePage - 1) * pageSize;

            tbody.innerHTML = pagedItems.map((item, idx) => `
                <tr onclick="openMachineModal('${item.code}')" class="hover:bg-blue-50/60 cursor-pointer transition">
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center text-gray-500">${baseIdx + idx + 1}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center">${getBranchBadge(item.branch)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 font-bold text-blue-700 whitespace-nowrap">${item.code}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-gray-800 font-medium">${item.unitName}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200">${getCategoryBadge(item.category)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-right font-semibold ${item.costDt > 0 ? 'text-red-600' : 'text-gray-400'}">${formatIDR(item.costDt)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-right font-medium ${item.costPm > 0 ? 'text-blue-700' : 'text-gray-400'}">${formatIDR(item.costPm)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-right font-bold bg-amber-50/40 text-gray-900">${formatIDR(item.totalCost)}</td>
                    <td class="py-2.5 px-3 text-gray-700 text-xs">
                        <div class="line-clamp-2">${item.problemSummary}</div>
                        ${item.sparepartSummary !== '-' ? `<div class="text-[11px] text-gray-500 mt-0.5 font-medium line-clamp-1">Part: ${item.sparepartSummary}</div>` : ''}
                    </td>
                </tr>
            `).join('');

            tfoot.innerHTML = `
                <tr>
                    <td colspan="5" class="py-2.5 px-3 border-r border-gray-300 text-right uppercase text-xs">Total Biaya Maintenance (IDR)</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-right text-red-600">${formatIDR(totals.costDt)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-right text-blue-700">${formatIDR(totals.costPm)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-right bg-amber-100 text-gray-900">${formatIDR(totals.totalCost)}</td>
                    <td class="py-2.5 px-3 text-xs text-gray-500 italic">Akumulasi seluruh unit mesin terfilter (${sorted.length} Mesin)</td>
                </tr>
            `;

            renderPaginationControls('cost', sorted.length, activePage, pageSize);
        }

        function renderSpkTable(items, totals) {
            const sorted = [...items].sort((a, b) => b.totalSpk - a.totalSpk || b.totalHours - a.totalHours);
            const tbody = document.getElementById('spkTableBody');
            const tfoot = document.getElementById('spkTableFoot');

            if (sorted.length === 0) {
                tbody.innerHTML = renderEmptyRow(8, "Data SPK tidak ditemukan.");
                if (tfoot) tfoot.innerHTML = '';
                renderPaginationControls('spk', 0, 1, 10);
                return;
            }

            const { page, pageSize } = tablePaginationState.spk;
            const totalPages = pageSize === Infinity ? 1 : Math.ceil(sorted.length / pageSize) || 1;
            const activePage = Math.min(Math.max(1, page), totalPages);
            tablePaginationState.spk.page = activePage;

            const pagedItems = pageSize === Infinity
                ? sorted
                : sorted.slice((activePage - 1) * pageSize, activePage * pageSize);

            const baseIdx = pageSize === Infinity ? 0 : (activePage - 1) * pageSize;

            tbody.innerHTML = pagedItems.map((item, idx) => `
                <tr onclick="openMachineModal('${item.code}')" class="hover:bg-blue-50/60 cursor-pointer transition">
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center text-gray-500">${baseIdx + idx + 1}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center">${getBranchBadge(item.branch)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 font-bold text-blue-700 whitespace-nowrap">${item.code}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-gray-800 font-medium">${item.unitName}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200">${getCategoryBadge(item.category)}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center font-semibold ${item.spkDt > 0 ? 'text-red-600' : 'text-gray-400'}">${item.spkDt}</td>
                    <td class="py-2.5 px-3 border-r border-gray-200 text-center font-medium ${item.spkPm > 0 ? 'text-blue-700' : 'text-gray-400'}">${item.spkPm}</td>
                    <td class="py-2.5 px-3 text-center font-bold bg-emerald-50/40 text-gray-900">${item.totalSpk}</td>
                </tr>
            `).join('');

            tfoot.innerHTML = `
                <tr>
                    <td colspan="5" class="py-2.5 px-3 border-r border-gray-300 text-right uppercase text-xs">Total Akumulasi Realisasi SPK</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-center text-red-600">${totals.spkDt}</td>
                    <td class="py-2.5 px-3 border-r border-gray-300 text-center text-blue-700">${totals.spkPm}</td>
                    <td class="py-2.5 px-3 text-center bg-emerald-100 text-gray-900">${totals.totalSpk}</td>
                </tr>
            `;

            renderPaginationControls('spk', sorted.length, activePage, pageSize);
        }
        // ============================================================================
        // 6. CONTROLLER & FILTER ORCHESTRATION
        // ============================================================================
        function applyFilters() {
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '2026-11-01';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '2026-11-30';
            const branchEl = document.getElementById('filterBranch');
            const branch = branchEl ? branchEl.value : 'ALL';
            const catEl = document.getElementById('filterCategory');
            const category = catEl ? catEl.value : 'ALL';
            const bulanEl = document.getElementById('filterBulan');
            const bulan = bulanEl ? bulanEl.value : 'ALL';
            const codeEl = document.getElementById('filterMachineCode');
            const machineCode = codeEl ? codeEl.value : 'ALL';
            const searchEl = document.getElementById('searchInput');
            const keyword = searchEl ? searchEl.value.trim() : '';

            document.querySelectorAll('.period-label').forEach(el => {
                el.textContent = `${formatDateIndo(startDate)} — ${formatDateIndo(endDate)}`;
            });

            const { aggregated, totals } = computeAggregates(startDate, endDate, branch, category, machineCode, keyword, bulan);

            currentAggregatedList = aggregated;
            currentTotals = totals;
            const countEl = document.getElementById('showingCount');
            if (countEl) countEl.textContent = aggregated.length;

            renderKpiCards(totals);
            updateModularAnalytics(aggregated, totals, startDate, endDate);
            updateProjectModule(branch);

            // Highlight cabang aktif pada kartu Machine Status
            const plantCards = ['MMM', 'MMN', 'MMS', 'MMG'];
            plantCards.forEach(p => {
                const card = document.getElementById(`machineStatusCard_${p}`);
                if (!card) return;
                if (branch === 'ALL') {
                    card.classList.remove('ring-2', 'ring-blue-500', 'border-blue-500', 'shadow-md', 'opacity-60');
                    card.classList.add('border-gray-200', 'opacity-100');
                } else if (branch === p) {
                    card.classList.remove('border-gray-200', 'opacity-60');
                    card.classList.add('ring-2', 'ring-blue-500', 'border-blue-500', 'shadow-md', 'opacity-100');
                } else {
                    card.classList.remove('ring-2', 'ring-blue-500', 'border-blue-500', 'shadow-md', 'opacity-100');
                    card.classList.add('border-gray-200', 'opacity-60');
                }
            });
            renderTop5Table(aggregated);
            renderDtHoursTable(aggregated, totals);
            renderCostTable(aggregated, totals);
            renderSpkTable(aggregated, totals);
        }

        function resetFilters() {
            currentActivePreset = 'monthly';
            if (document.getElementById('filterDate')) document.getElementById('filterDate').value = '2026-11-30';
            if (document.getElementById('filterDateDisplay')) document.getElementById('filterDateDisplay').value = '30-11-2026';
            if (document.getElementById('startDate')) document.getElementById('startDate').value = '2026-11-01';
            if (document.getElementById('endDate')) document.getElementById('endDate').value = '2026-11-30';
            if (document.getElementById('filterBranch')) document.getElementById('filterBranch').value = 'ALL';
            if (document.getElementById('filterCategory')) document.getElementById('filterCategory').value = 'ALL';
            const bulanEl = document.getElementById('filterBulan');
            if (bulanEl) {
                const hasNov = [...bulanEl.options].some(o => o.value === 'NOV');
                bulanEl.value = hasNov ? 'NOV' : 'ALL';
            }
            
            document.querySelectorAll('.cat-pill').forEach(btn => {
                btn.classList.remove('bg-[#d92546]', 'text-white', 'font-bold', 'shadow-xs');
                btn.classList.add('text-gray-600', 'font-medium', 'hover:text-gray-900');
            });
            const activeCat = document.getElementById('catPill-ALL');
            if (activeCat) {
                activeCat.classList.remove('text-gray-600', 'font-medium', 'hover:text-gray-900');
                activeCat.classList.add('bg-[#d92546]', 'text-white', 'font-bold', 'shadow-xs');
            }

            updateMachineDropdown();
            if (document.getElementById('filterMachineCode')) document.getElementById('filterMachineCode').value = 'ALL';
            if (document.getElementById('searchInput')) document.getElementById('searchInput').value = '';
            utilityDtState.bucket = 'ALL';
            utilityDtState.scope = 'ALL';
            utilityDtState.search = '';
            utilityDtState.page = 1;
            if (document.getElementById('utilityDtSearchInput')) document.getElementById('utilityDtSearchInput').value = '';
            ['ALL', 'CHILLER', 'MOTAN'].forEach(s => {
                const btn = document.getElementById(`btnUtilityScope_${s}`);
                if (!btn) return;
                btn.className = s === 'ALL'
                    ? 'px-2.5 py-1 rounded-md font-bold bg-white text-cyan-700 shadow-2xs transition cursor-pointer'
                    : 'px-2.5 py-1 rounded-md font-medium text-gray-600 hover:text-gray-900 transition cursor-pointer';
            });

            tablePaginationState.dt = { page: 1, pageSize: 10 };
            tablePaginationState.cost = { page: 1, pageSize: 10 };
            tablePaginationState.spk = { page: 1, pageSize: 10 };
            if (document.getElementById('pageSizeDt')) document.getElementById('pageSizeDt').value = '10';
            if (document.getElementById('pageSizeCost')) document.getElementById('pageSizeCost').value = '10';
            if (document.getElementById('pageSizeSpk')) document.getElementById('pageSizeSpk').value = '10';

            clearActivePreset();
            document.querySelectorAll('.preset-btn[data-preset="monthly"]').forEach(btn => {
                btn.classList.remove('text-gray-600', 'font-medium');
                btn.classList.add('bg-white', 'text-blue-700', 'font-bold', 'shadow-xs', 'border', 'border-gray-200/80');
            });

            applyFilters();
            showToast("Filter direset ke periode November 2026 (01 - 30 Nov 2026).");
        }

        // ============================================================================
        // 7.1 MACHINE STATUS MODAL HANDLERS (RUNNING / BREAKDOWN / NO ORDER)
        // ============================================================================
        let activeMachineStatusModalData = { items: [], status: 'Breakdown', branch: '', category: '' };

        // Konfigurasi jumlah status real-time per cabang & kategori (selaras dengan kartu Machine Status)
        const MACHINE_STATUS_COUNTS = {
            MMM: { Injection: { Breakdown: 4, Running: 21, 'No Order': 27 }, Printing: { Breakdown: 3, Running: 0, 'No Order': 13 } },
            MMN: { Injection: { Breakdown: 1, Running: 11, 'No Order': 53 }, Blowing: { Breakdown: 0, Running: 0, 'No Order': 6 } },
            MMS: { Injection: { Breakdown: 4, Running: 0, 'No Order': 19 }, Printing: { Breakdown: 0, Running: 0, 'No Order': 2 } },
            MMG: { Injection: { Breakdown: 3, Running: 0, 'No Order': 13 } }
        };

        function showBreakdownMachinesModal(branch, category) {
            showMachineStatusModal(branch, category, 'Breakdown');
        }

        function showMachineStatusModal(branch, category, status = 'Breakdown', expectedCount = null) {
            const modal = document.getElementById('breakdownMachinesModal');
            if (!modal) return;

            const headerEl = document.getElementById('breakdownModalHeader');
            const iconEl = document.getElementById('breakdownModalIcon');
            const titleEl = document.getElementById('breakdownModalTitle');
            const subtitleEl = document.getElementById('breakdownModalSubtitle');
            const badgeEl = document.getElementById('breakdownModalCountBadge');
            const col4HeaderEl = document.getElementById('breakdownModalCol4Header');
            const searchEl = document.getElementById('breakdownModalSearch');
            if (searchEl) searchEl.value = '';

            // Hitung agregasi mesin lengkap untuk cabang & kategori ini (tidak terpengaruh filter top bar)
            const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
            const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
            const branchAgg = computeAggregates(startDate, endDate, branch, category, 'ALL', '').aggregated;

            // Urutkan dari downtime tertinggi agar mesin bermasalah konsisten masuk kelompok Breakdown
            branchAgg.sort((a, b) => b.dtRepair - a.dtRepair || a.code.localeCompare(b.code));

            const counts = (MACHINE_STATUS_COUNTS[branch] && MACHINE_STATUS_COUNTS[branch][category]) || { Breakdown: 0, Running: 0, 'No Order': 0 };
            const bdCount = counts.Breakdown || 0;
            const runCount = counts.Running || 0;
            const noCount = counts['No Order'] || 0;

            let selectedItems = [];
            if (status === 'Breakdown') {
                const limit = expectedCount || bdCount || 4;
                selectedItems = branchAgg.slice(0, limit);
            } else if (status === 'Running') {
                const limit = expectedCount || runCount;
                selectedItems = branchAgg.slice(bdCount, bdCount + limit);
            } else { // 'No Order'
                const limit = expectedCount || noCount;
                selectedItems = branchAgg.slice(bdCount + runCount, bdCount + runCount + limit);
                // Jika jumlah master mesin lebih sedikit dari expectedCount, tampilkan sisa mesin yang tersedia
                if (selectedItems.length === 0 && branchAgg.length > 0) {
                    selectedItems = branchAgg.slice(0, limit);
                }
            }

            // Tema warna dinamis sesuai status
            const themes = {
                'Running': {
                    headerBg: 'bg-emerald-50/70',
                    iconBg: 'bg-emerald-100 text-emerald-700',
                    iconText: '✓',
                    badgeClass: 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200',
                    title: `[${branch}] Mesin Running — Divisi ${category}`,
                    subtitle: 'Unit mesin yang sedang aktif beroperasi & produksi normal',
                    col4: 'Status Operasional / Riwayat Terakhir',
                    badgeLabel: `${selectedItems.length} Mesin Aktif`
                },
                'Breakdown': {
                    headerBg: 'bg-red-50/60',
                    iconBg: 'bg-red-100 text-red-600',
                    iconText: '⚠️',
                    badgeClass: 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200',
                    title: `[${branch}] Mesin Breakdown — Divisi ${category}`,
                    subtitle: 'Unit mesin yang sedang dalam penanganan perbaikan teknisi',
                    col4: 'Masalah Utama / Tiket SPK',
                    badgeLabel: `${selectedItems.length} Mesin Breakdown`
                },
                'No Order': {
                    headerBg: 'bg-amber-50/70',
                    iconBg: 'bg-amber-100 text-amber-700',
                    iconText: '⏸',
                    badgeClass: 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700 border border-amber-200',
                    title: `[${branch}] Mesin No Order — Divisi ${category}`,
                    subtitle: 'Unit mesin sedang standby (tanpa jadwal produksi) — ideal untuk jadwal Preventive Maintenance (PM)',
                    col4: 'Catatan Kondisi & Rekomendasi PM',
                    badgeLabel: `${selectedItems.length} Mesin Standby`
                }
            };
            const t = themes[status] || themes['Breakdown'];

            if (headerEl) {
                headerEl.className = `p-4 sm:p-5 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 ${t.headerBg}`;
            }
            if (iconEl) {
                iconEl.className = `w-9 h-9 rounded-xl ${t.iconBg} flex items-center justify-center font-bold text-sm shadow-2xs`;
                iconEl.textContent = t.iconText;
            }
            if (titleEl) titleEl.textContent = t.title;
            if (subtitleEl) subtitleEl.textContent = t.subtitle;
            if (badgeEl) {
                badgeEl.className = t.badgeClass;
                badgeEl.textContent = t.badgeLabel;
            }
            if (col4HeaderEl) col4HeaderEl.textContent = t.col4;

            activeMachineStatusModalData = { items: selectedItems, status, branch, category };
            renderMachineStatusModalRows(selectedItems, status);
            modal.classList.remove('hidden');
        }

        function filterMachineStatusModal(keyword) {
            const kw = (keyword || '').toLowerCase().trim();
            const { items, status } = activeMachineStatusModalData;
            const filtered = !kw ? items : items.filter(m =>
                (m.code && m.code.toLowerCase().includes(kw)) ||
                (m.unitName && m.unitName.toLowerCase().includes(kw)) ||
                (m.problemSummary && m.problemSummary.toLowerCase().includes(kw))
            );
            renderMachineStatusModalRows(filtered, status);
        }

        function renderMachineStatusModalRows(items, status) {
            const tbody = document.getElementById('breakdownModalTableBody');
            if (!tbody) return;

            if (!items || items.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="py-6 text-center text-gray-400 italic">Tidak ada unit mesin yang cocok untuk status ${status}.</td></tr>`;
                return;
            }

            const hoverClass = status === 'Running' ? 'hover:bg-emerald-50/50'
                : (status === 'No Order' ? 'hover:bg-amber-50/50' : 'hover:bg-red-50/40');
            const statusPill = status === 'Running'
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Running</span>'
                : (status === 'No Order'
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">No Order</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-50 text-red-700 border border-red-200">Breakdown</span>');

            tbody.innerHTML = items.map((m, idx) => {
                const hasRealProb = m.problemSummary && m.problemSummary !== 'Tidak ada catatan kerusakan pada periode ini';
                let noteText = '';
                if (status === 'Breakdown') {
                    noteText = hasRealProb ? m.problemSummary.split(';')[0] : 'Pemeriksaan Berkala & Perbaikan Mekanikal';
                } else if (status === 'Running') {
                    noteText = hasRealProb ? `Beroperasi Normal (Riwayat: ${m.problemSummary.split(';')[0]})` : 'Beroperasi Normal • Tanpa Gangguan Periode Ini';
                } else {
                    noteText = m.dtPm > 0 ? 'Standby (PM terjadwal periode ini)' : 'Standby • Direkomendasikan untuk Jadwal PM Rutin';
                }

                const dtColor = m.dtRepair > 0 ? 'text-red-600' : 'text-gray-400';

                return `
                    <tr onclick="closeBreakdownMachinesModal(); openMachineModal('${m.code}')" class="${hoverClass} cursor-pointer transition">
                        <td class="py-2 px-3 text-center font-bold text-gray-500">${idx + 1}</td>
                        <td class="py-2 px-3 font-bold text-blue-700 whitespace-nowrap">${m.code}</td>
                        <td class="py-2 px-3 font-medium text-gray-800 whitespace-nowrap">${m.unitName || 'Unit Mesin'}</td>
                        <td class="py-2 px-3 text-gray-700 text-xs">
                            <span class="line-clamp-1 block" title="${noteText}">${noteText}</span>
                        </td>
                        <td class="py-2 px-3 text-right font-bold ${dtColor} whitespace-nowrap">${m.dtRepair.toFixed(2)} Jam</td>
                        <td class="py-2 pr-4 pl-2 text-center whitespace-nowrap">${statusPill}</td>
                    </tr>
                `;
            }).join('');
        }

        function closeBreakdownMachinesModal() {
            const modal = document.getElementById('breakdownMachinesModal');
            if (modal) modal.classList.add('hidden');
        }

        function closeBreakdownMachinesOnBackdrop(e) {
            if (e.target.id === 'breakdownMachinesModal') {
                closeBreakdownMachinesModal();
            }
        }

        // ============================================================================
        // 7. MODAL HANDLERS
        // ============================================================================
        function openMachineModal(code, filterStatus = null) {
            let machine = currentAggregatedList.find(m => m.code === code);
            if (!machine) {
                const startDate = document.getElementById('startDate') ? document.getElementById('startDate').value : '';
                const endDate = document.getElementById('endDate') ? document.getElementById('endDate').value : '';
                const allAgg = computeAggregates(startDate, endDate, 'ALL', 'ALL', code, '').aggregated;
                machine = allAgg[0];
            }
            if (!machine) return;

            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;

            const statusLabels = {
                OPEN: '<span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 rounded border border-amber-300">Status: 1. OPEN</span>',
                PROSES: '<span class="px-2 py-0.5 text-[10px] font-bold bg-blue-100 text-blue-800 rounded border border-blue-300">Status: 2. ASSIGNMENT</span>',
                OUTSTANDING: '<span class="px-2 py-0.5 text-[10px] font-bold bg-purple-100 text-purple-800 rounded border border-purple-300">Status: 3. WAITING TO CLOSE</span>',
                CLOSED: '<span class="px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 rounded border border-emerald-300">Status: 4. CLOSED</span>'
            };

            const logsToShow = filterStatus
                ? machine.logs.filter(l => (l.ticketStatus || 'CLOSED') === filterStatus)
                : machine.logs;

            const dispDt = filterStatus ? logsToShow.reduce((s, l) => s + Number(l.dtRepair || 0), 0) : machine.dtRepair;
            const dispPm = filterStatus ? logsToShow.reduce((s, l) => s + Number(l.pmRegular || 0) + Number(l.pmDaily || 0), 0) : machine.dtPm;
            const dispCostDt = filterStatus ? logsToShow.reduce((s, l) => s + Number(l.costDt || 0), 0) : machine.costDt;
            const dispCostPm = filterStatus ? logsToShow.reduce((s, l) => s + Number(l.costPm || 0), 0) : machine.costPm;

            const probText = filterStatus
                ? (logsToShow.map(l => l.problem).filter(Boolean).join('; ') || '-')
                : machine.problemSummary;
            const partText = filterStatus
                ? (logsToShow.map(l => l.sparepart).filter(p => p && p !== '-').join('; ') || '-')
                : machine.sparepartSummary;

            document.getElementById('modalCategoryBadge').innerHTML = `${getBranchBadge(machine.branch)} ${getCategoryBadge(machine.category)} ${filterStatus && statusLabels[filterStatus] ? statusLabels[filterStatus] : ''}`;
            document.getElementById('modalPeriodBadge').textContent = `${formatDateIndo(startDate)} — ${formatDateIndo(endDate)}`;
            document.getElementById('modalTitle').textContent = `[${machine.branch}] ${machine.code} — ${machine.unitName}`;

            document.getElementById('modalDtInfo').textContent = `${dispDt.toFixed(2)} Jam • ${formatIDR(dispCostDt)}`;
            document.getElementById('modalPmInfo').textContent = `${dispPm.toFixed(2)} Jam • ${formatIDR(dispCostPm)}`;

            document.getElementById('modalProblemText').textContent = `Problem: ${probText}`;
            document.getElementById('modalSparepartText').textContent = `Sparepart / Catatan: ${partText}`;

            const logsContainer = document.getElementById('modalLogsList');
            if (logsToShow.length === 0) {
                logsContainer.innerHTML = `<div class="p-3 bg-gray-50 border border-gray-200 rounded-lg text-xs text-gray-500 text-center">Tidak ada catatan tiket/log pada status & rentang tanggal terpilih.</div>`;
            } else {
                logsContainer.innerHTML = logsToShow.map(log => `
                    <div class="p-3 bg-white border border-gray-200 rounded-xl shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-gray-800">Tanggal: ${formatDateIndo(log.date)}</span>
                                ${log.ticketCode ? `<span class="px-1.5 py-0.5 text-[10px] font-mono font-semibold bg-slate-100 text-slate-700 rounded border border-slate-200">${log.ticketCode}</span>` : ''}
                                ${getBranchBadge(log.branch)}
                                ${log.mergedFromAsset ? `<span class="px-1.5 py-0.5 text-[10px] font-bold bg-indigo-50 text-indigo-700 rounded border border-indigo-200">Dari: ${log.mergedFromAsset}</span>` : ''}
                            </div>
                            <p class="text-xs text-gray-800 font-medium">${log.problem}</p>
                            ${log.sparepart && log.sparepart !== '-' ? `<p class="text-[11px] text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-100 inline-block">Part/Action: ${log.sparepart}</p>` : ''}
                        </div>
                        <div class="text-left sm:text-right shrink-0">
                            <span class="text-xs font-bold text-red-600 block">DT: ${log.dtRepair.toFixed(2)}j • PM: ${(log.pmRegular + log.pmDaily).toFixed(2)}j</span>
                            <span class="text-[11px] font-semibold text-gray-700">Cost: ${formatIDR(log.costDt + log.costPm)}</span>
                        </div>
                    </div>
                `).join('');
            }

            document.getElementById('machineModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('machineModal').classList.add('hidden');
        }

        function closeModalOnBackdrop(event) {
            if (event.target.id === 'machineModal') {
                closeModal();
            }
        }


// ============================================================================
// 9. APPLICATION LIFECYCLE & EVENT LISTENERS
// ============================================================================
document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;

    // Tutup pop-up secara bertingkat dari lapisan paling atas terlebih dahulu
    const isVisible = (id) => {
        const el = document.getElementById(id);
        return el && !el.classList.contains('hidden');
    };

    if (isVisible('importExcelModal') && typeof closeImportExcelModal === 'function') {
        closeImportExcelModal();
    } else if (isVisible('utilityImpactModal') && typeof closeUtilityImpactModal === 'function') {
        closeUtilityImpactModal();
    } else if (isVisible('plantTicketsListModal') && typeof closePlantTicketsListModal === 'function') {
        closePlantTicketsListModal();
    } else if (isVisible('plantCostBreakdownModal') && typeof closePlantCostBreakdownModal === 'function') {
        closePlantCostBreakdownModal();
    } else if (isVisible('dtBreakdownModal') && typeof closeDtBreakdownModal === 'function') {
        closeDtBreakdownModal();
    } else if (isVisible('breakdownMachinesModal') && typeof closeBreakdownMachinesModal === 'function') {
        closeBreakdownMachinesModal();
    } else if (isVisible('machineModal') && typeof closeModal === 'function') {
        closeModal();
    } else if (isVisible('projectDetailModal') && typeof closeProjectModal === 'function') {
        closeProjectModal();
    } else if (isVisible('datePickerPopup')) {
        const popup = document.getElementById('datePickerPopup');
        if (popup) popup.classList.add('hidden');
    }
});

function initDashboard() {
    const initBulan = document.getElementById('filterBulan')?.value || 'ALL';
    syncDateRangeFromBulan(initBulan);
    syncMergeDropdownUI();
    updateMachineDropdown();
    applyFilters();
    if (typeof initKioskAutoCycle === 'function') {
        initKioskAutoCycle();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboard);
} else {
    initDashboard();
}

window.addEventListener('load', function () {
    if (!currentTotals || currentTotals.dtRepair === 0) {
        initDashboard();
    }
});

function openImportExcelModal() {
    const modal = document.getElementById('importExcelModal');
    const resBox = document.getElementById('importExcelResultBox');
    const fileInput = document.getElementById('importExcelFileInput');
    if (resBox) resBox.classList.add('hidden');
    if (fileInput) fileInput.value = '';
    if (modal) modal.classList.remove('hidden');
}

function closeImportExcelModal() {
    const modal = document.getElementById('importExcelModal');
    if (modal) modal.classList.add('hidden');
}

async function submitImportExcel(event) {
    event.preventDefault();
    const fileInput = document.getElementById('importExcelFileInput');
    const btn = document.getElementById('btnSubmitImportExcel');
    const resBox = document.getElementById('importExcelResultBox');
    if (!fileInput || !fileInput.files || !fileInput.files[0]) return;

    const formData = new FormData();
    formData.append('file', fileInput.files[0]);

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Mengimport...';
    }

    try {
        const resp = await fetch('/maintenance/import', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: formData
        });
        const data = await resp.json();
        if (!resp.ok || data.status !== 'ok') {
            throw new Error(data.message || 'Gagal mengimport file Excel.');
        }

        if (resBox) {
            const st = data.stats || {};
            resBox.className = 'p-3 rounded-xl text-xs border bg-emerald-50 border-emerald-200 text-emerald-900 space-y-1';
            resBox.innerHTML = `
                <div class="font-bold">✓ ${data.message}</div>
                <div>DT: <strong>${Number(st.dt_hours || 0).toFixed(2)} jam</strong> • PM: <strong>${Number(st.pm_hours || 0).toFixed(2)} jam</strong> • Total: <strong>${Number(st.total_hours || 0).toFixed(2)} jam</strong></div>
                <div class="text-[11px] text-emerald-700">Halaman akan dimuat ulang otomatis...</div>
            `;
            resBox.classList.remove('hidden');
        }
        showToast(data.message);
        setTimeout(() => window.location.reload(), 1200);
    } catch (err) {
        if (resBox) {
            resBox.className = 'p-3 rounded-xl text-xs border bg-red-50 border-red-200 text-red-800';
            resBox.textContent = `⚠ ${err.message}`;
            resBox.classList.remove('hidden');
        }
        showToast(err.message, true);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Proses Import';
        }
    }
}
