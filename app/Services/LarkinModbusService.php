<?php

namespace App\Services;

use App\Models\EnergyLog;
use App\Models\PowerMeter;
use Carbon\Carbon;
use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Packet\DoubleWord;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\Word;
use ModbusTcpClient\Utils\Endian;
use RuntimeException;
use Throwable;

class LarkinModbusService
{
    /**
     * Register map untuk Larkin LR-3HD 3Y (Manual Table 15, 0-based protocol address).
     * Function Code: 0x03 (Read Holding Registers)
     */
    private const RUNNING_START_ADDRESS = 35; // 0x0023 (DPT/DCT .. F at 62)
    private const RUNNING_QUANTITY = 28;      // 35..62

    private const ENERGY_START_ADDRESS = 71;  // 0x0047 (EPP Forward Active Energy Primary, IEEE754 Float32)
    private const ENERGY_QUANTITY = 2;        // 71..72

    // Block 3: Harmonic THD Voltage & Current per fase (Manual hal. -47- & -48-, Int16 / 100 = %)
    // Dibaca 1 register per alamat karena meter Larkin menolak pembacaan blok 97 register sekaligus.
    private const HARMONIC_REGISTERS = [
        0x0181, // THD-V A
        0x01A1, // THD-I A
        0x01C1, // THD-V B
        0x01E1, // THD-I B
        0x0201, // THD-V C
        0x0221, // THD-I C
    ];

    public function __construct(
        private readonly float $connectTimeoutSec = 2.0,
        private readonly float $readTimeoutSec = 2.5,
        private readonly float $writeTimeoutSec = 2.0,
    ) {}

    /**
     * Baca data real-time dari meter Larkin LR-3HD 3Y melalui gateway USR-DR302 (Modbus TCP -> RTU).
     *
     * @return array{
     *     kwh_total: float,
     *     voltage_avg: float,
     *     current_avg: float,
     *     power_factor: float,
     *     active_power_kw: float,
     *     frequency: float,
     *     latency_ms: int,
     *     details: array<string, float|int>
     * }
     */
    public function read(string $ipAddress, int $port, int $slaveId): array
    {
        $startedAt = microtime(true);

        $connection = BinaryStreamConnection::getBuilder()
            ->setHost($ipAddress)
            ->setPort($port)
            ->setConnectTimeoutSec($this->connectTimeoutSec)
            ->setReadTimeoutSec($this->readTimeoutSec)
            ->setWriteTimeoutSec($this->writeTimeoutSec)
            ->build();

        try {
            $connection->connect();

            // Block 1: Running parameters (Reg 35..62)
            $runningRequest = new ReadHoldingRegistersRequest(
                self::RUNNING_START_ADDRESS,
                self::RUNNING_QUANTITY,
                $slaveId
            );
            $runningBinary = $connection->sendAndReceive($runningRequest);
            $runningResponse = ResponseFactory::parseResponseOrThrow($runningBinary);

            if (! $runningResponse instanceof ReadHoldingRegistersResponse) {
                throw new RuntimeException('Respon Modbus tidak valid saat membaca parameter running (Reg 35-62).');
            }

            // Block 2: Primary Forward Active Energy EPP (Reg 71..72, IEEE754 Float32)
            $energyRequest = new ReadHoldingRegistersRequest(
                self::ENERGY_START_ADDRESS,
                self::ENERGY_QUANTITY,
                $slaveId
            );
            $energyBinary = $connection->sendAndReceive($energyRequest);
            $energyResponse = ResponseFactory::parseResponseOrThrow($energyBinary);

            if (! $energyResponse instanceof ReadHoldingRegistersResponse) {
                throw new RuntimeException('Respon Modbus tidak valid saat membaca energi EPP (Reg 71-72).');
            }

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            // Block 3 & 4 (Opsional): Harmonic THD Voltage & Current (0x0181..0x0221)
            $harmonicWords = $this->readHarmonicWords($connection, $slaveId);

            $parsed = self::parseRegisterBlocks(
                $runningResponse->withStartAddress(self::RUNNING_START_ADDRESS)->getWords(),
                $energyResponse->withStartAddress(self::ENERGY_START_ADDRESS)->getWords(),
                $harmonicWords
            );

            $parsed['latency_ms'] = $latencyMs;

            return $parsed;
        } catch (Throwable $e) {
            throw new RuntimeException(
                "Gagal membaca Modbus {$ipAddress}:{$port} (Slave #{$slaveId}): {$e->getMessage()}",
                (int) $e->getCode(),
                $e
            );
        } finally {
            $connection->close();
        }
    }

    /**
     * Baca meter berdasarkan model PowerMeter.
     */
    public function readMeter(PowerMeter $meter): array
    {
        return $this->read($meter->ip_address, (int) $meter->port, (int) $meter->slave_id);
    }

    /**
     * Baca data dari meter lalu simpan ke tabel energy_logs dengan perhitungan kwh_usage anti-minus.
     */
    public function fetchAndStore(PowerMeter $meter): EnergyLog
    {
        $reading = $this->readMeter($meter);

        $lastLog = EnergyLog::where('power_meter_id', $meter->id)
            ->orderBy('recorded_at', 'desc')
            ->first();

        $kwhTotal = $reading['kwh_total'];
        $kwhUsage = 0.0;

        if ($lastLog !== null) {
            $diff = round($kwhTotal - (float) $lastLog->kwh_total, 2);
            $kwhUsage = $diff > 0 ? $diff : 0.0;
        }

        return EnergyLog::create([
            'power_meter_id'     => $meter->id,
            'kwh_total'          => $kwhTotal,
            'kwh_usage'          => $kwhUsage,
            'active_power_kw'    => $reading['active_power_kw'],
            'apparent_power_kva' => $reading['apparent_power_kva'],
            'voltage_avg'        => $reading['voltage_avg'],
            'current_avg'        => $reading['current_avg'],
            'power_factor'       => $reading['power_factor'],
            'thd_v'              => $reading['thd_v'],
            'thd_i'              => $reading['thd_i'],
            'recorded_at'        => Carbon::now(),
        ]);
    }

    /**
     * Baca register Harmonic THD V & I (Fase A, B, C) satu per satu secara opsional.
     *
     * @return array<int, Word>|null
     */
    private function readHarmonicWords(BinaryStreamConnection $connection, int $slaveId): ?array
    {
        $words = [];

        foreach (self::HARMONIC_REGISTERS as $address) {
            try {
                $req = new ReadHoldingRegistersRequest($address, 1, $slaveId);
                $res = ResponseFactory::parseResponseOrThrow($connection->sendAndReceive($req));
                if ($res instanceof ReadHoldingRegistersResponse) {
                    $chunk = $res->withStartAddress($address)->getWords();
                    if (isset($chunk[$address])) {
                        $words[$address] = $chunk[$address];
                    }
                }
            } catch (Throwable) {
                return null;
            }
        }

        return count($words) === count(self::HARMONIC_REGISTERS) ? $words : null;
    }

    /**
     * Parse raw Word[] dari register Larkin LR-3HD 3Y sesuai Table 15 manual.
     *
     * @param  array<int, Word>       $runningWords   indexed 35..62
     * @param  array<int, Word>       $energyWords    indexed 71..72
     * @param  array<int, Word>|null  $harmonicWords  indexed 0x0181..0x01E1 & 0x0201..0x0221
     */
    public static function parseRegisterBlocks(array $runningWords, array $energyWords, ?array $harmonicWords = null): array
    {
        // Reg 35: High byte = DPT (voltage decimal scale), Low byte = DCT (current decimal scale)
        $reg35 = $runningWords[35]->getUInt16();
        $dpt = ($reg35 >> 8) & 0xFF;
        $dct = $reg35 & 0xFF;

        // Reg 36: High byte = DPQ (power decimal scale), Low byte = SIGN bitmask
        $reg36 = $runningWords[36]->getUInt16();
        $dpq = ($reg36 >> 8) & 0xFF;
        $sign = $reg36 & 0xFF;

        $voltageScale = (10 ** $dpt) / 10000;
        $currentScale = (10 ** $dct) / 10000;
        $powerScale   = (10 ** $dpq) / 10000;

        // Tegangan Fase (Ua, Ub, Uc) & Tegangan Line-to-Line (Uab, Ubc, Uca)
        $ua  = $runningWords[37]->getUInt16() * $voltageScale;
        $ub  = $runningWords[38]->getUInt16() * $voltageScale;
        $uc  = $runningWords[39]->getUInt16() * $voltageScale;
        $uab = $runningWords[40]->getUInt16() * $voltageScale;
        $ubc = $runningWords[41]->getUInt16() * $voltageScale;
        $uca = $runningWords[42]->getUInt16() * $voltageScale;

        // Prioritaskan rata-rata Line-to-Line (380V 3-phase), fallback ke fase jika 0
        $lineVoltages = array_filter([$uab, $ubc, $uca], static fn (float $v) => $v > 0);
        $phaseVoltages = array_filter([$ua, $ub, $uc], static fn (float $v) => $v > 0);

        if (count($lineVoltages) > 0) {
            $voltageAvg = array_sum($lineVoltages) / count($lineVoltages);
        } elseif (count($phaseVoltages) > 0) {
            $voltageAvg = array_sum($phaseVoltages) / count($phaseVoltages);
        } else {
            $voltageAvg = 0.0;
        }

        // Arus 3-Fase (Ia, Ib, Ic)
        $ia = $runningWords[43]->getUInt16() * $currentScale;
        $ib = $runningWords[44]->getUInt16() * $currentScale;
        $ic = $runningWords[45]->getUInt16() * $currentScale;
        $currentAvg = ($ia + $ib + $ic) / 3;

        // Daya Aktif Total (Ps, Reg 49) — Bit 3 pada SIGN menandakan negatif
        $psRaw = $runningWords[49]->getUInt16();
        $psSign = (($sign & (1 << 3)) !== 0) ? -1 : 1;
        $activePowerW = $psSign * ($psRaw * $powerScale);
        $activePowerKw = $activePowerW / 1000;

        // Daya Semu Total (Ss, Reg 61 / 0x003D): S = Rx / 10000 * 10^DPQ (dalam VA -> / 1000 untuk kVA)
        $ssRaw = $runningWords[61]->getUInt16();
        $apparentPowerVa = $ssRaw * $powerScale;
        $apparentPowerKva = $apparentPowerVa / 1000;

        // Power Factor Total (PFs, Reg 57): PF = Rx / 1000
        $pfsRaw = $runningWords[57]->getInt16();
        $powerFactor = min(1.0, max(0.0, abs($pfsRaw) / 1000));

        // Frekuensi (F, Reg 62): F = Rx / 100
        $frequency = $runningWords[62]->getUInt16() / 100;

        // Energi Aktif Maju Sisi Primer (EPP, Reg 71..72): IEEE754 Float32 Big-Endian, satuan Wh -> konversi ke kWh (/ 1000)
        $eppDword = new DoubleWord($energyWords[71]->getData() . $energyWords[72]->getData());
        $eppWh = $eppDword->getFloat(Endian::BIG_ENDIAN);

        if (is_nan($eppWh) || is_infinite($eppWh) || $eppWh < 0) {
            throw new RuntimeException('Nilai energi (EPP) tidak valid dari register 71-72.');
        }

        $kwhTotal = $eppWh / 1000;

        // Parse Harmonic THD Voltage & Current per Fase (Manual hal. -47- & -48-: Int16 / 100 = %)
        $thdV = $thdI = null;
        $thdV1 = $thdV2 = $thdV3 = null;
        $thdI1 = $thdI2 = $thdI3 = null;

        if (
            $harmonicWords !== null
            && isset(
                $harmonicWords[0x0181],
                $harmonicWords[0x01A1],
                $harmonicWords[0x01C1],
                $harmonicWords[0x01E1],
                $harmonicWords[0x0201],
                $harmonicWords[0x0221]
            )
        ) {
            $thdV1 = round(min(100.0, max(0.0, $harmonicWords[0x0181]->getUInt16() / 100)), 2);
            $thdI1 = round(min(100.0, max(0.0, $harmonicWords[0x01A1]->getUInt16() / 100)), 2);
            $thdV2 = round(min(100.0, max(0.0, $harmonicWords[0x01C1]->getUInt16() / 100)), 2);
            $thdI2 = round(min(100.0, max(0.0, $harmonicWords[0x01E1]->getUInt16() / 100)), 2);
            $thdV3 = round(min(100.0, max(0.0, $harmonicWords[0x0201]->getUInt16() / 100)), 2);
            $thdI3 = round(min(100.0, max(0.0, $harmonicWords[0x0221]->getUInt16() / 100)), 2);

            $thdV = round(($thdV1 + $thdV2 + $thdV3) / 3, 2);
            $thdI = round(($thdI1 + $thdI2 + $thdI3) / 3, 2);
        }

        return [
            'kwh_total'          => round($kwhTotal, 2),
            'voltage_avg'        => round($voltageAvg, 1),
            'current_avg'        => round($currentAvg, 2),
            'power_factor'       => round($powerFactor, 2),
            'active_power_kw'    => round(abs($activePowerKw), 2),
            'apparent_power_kva' => round($apparentPowerKva, 2),
            'frequency'          => round($frequency, 2),
            'thd_v'              => $thdV,
            'thd_i'              => $thdI,
            'latency_ms'         => 0,
            'details'            => [
                'dpt'     => $dpt,
                'dct'     => $dct,
                'dpq'     => $dpq,
                'ua'      => round($ua, 1),
                'ub'      => round($ub, 1),
                'uc'      => round($uc, 1),
                'uab'     => round($uab, 1),
                'ubc'     => round($ubc, 1),
                'uca'     => round($uca, 1),
                'ia'      => round($ia, 2),
                'ib'      => round($ib, 2),
                'ic'      => round($ic, 2),
                'thd_v1'  => $thdV1,
                'thd_v2'  => $thdV2,
                'thd_v3'  => $thdV3,
                'thd_i1'  => $thdI1,
                'thd_i2'  => $thdI2,
                'thd_i3'  => $thdI3,
            ],
        ];
    }
}
