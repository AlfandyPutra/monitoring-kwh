<?php

namespace App\Services;

use App\Models\EnergyLog;
use App\Models\PowerMeter;
use Carbon\Carbon;
use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Packet\DoubleWord;
use ModbusTcpClient\Packet\ModbusFunction\ReadInputRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadInputRegistersResponse;
use ModbusTcpClient\Packet\ResponseFactory;
use ModbusTcpClient\Packet\Word;
use ModbusTcpClient\Utils\Endian;
use RuntimeException;
use Throwable;

class SelecMfm384ModbusService
{
    /**
     * Register map standar Selec MFM384 (Function Code 0x04 — Read Input Registers, 0-based).
     * Setiap parameter adalah IEEE 754 Float32 (2 register / 4 byte).
     */
    private const START_ADDRESS = 0;       // 0x00 (30001)
    private const QUANTITY = 60;           // 0..59 (0x00..0x3B, mencakup hingga Total kWh di 0x3A / 58)
    private const THD_START_ADDRESS = 124; // 0x7C (THD V1N..V31, I1..I3)
    private const THD_QUANTITY = 18;       // 124..141 (0x7C..0x8D)

    public function __construct(
        private readonly float $connectTimeoutSec = 2.0,
        private readonly float $readTimeoutSec = 2.5,
        private readonly float $writeTimeoutSec = 2.0,
    ) {}

    /**
     * Baca data real-time dari meter Selec MFM384 melalui USR-DR302 (Modbus TCP -> RTU).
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

            $request = new ReadInputRegistersRequest(
                self::START_ADDRESS,
                self::QUANTITY,
                $slaveId
            );
            $binary = $connection->sendAndReceive($request);
            $response = ResponseFactory::parseResponseOrThrow($binary);

            if (! $response instanceof ReadInputRegistersResponse) {
                throw new RuntimeException('Respon Modbus tidak valid saat membaca Input Registers Selec MFM384 (FC 04).');
            }

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            // Baca Harmonic THD-V (124..129) dan THD-I (136..141) secara terpisah agar lebih stabil
            $thdWords = [];
            foreach ([[124, 6], [136, 6]] as [$thdStart, $thdQty]) {
                try {
                    $thdRequest = new ReadInputRegistersRequest($thdStart, $thdQty, $slaveId);
                    $thdBinary = $connection->sendAndReceive($thdRequest);
                    $thdResponse = ResponseFactory::parseResponseOrThrow($thdBinary);
                    if ($thdResponse instanceof ReadInputRegistersResponse) {
                        $thdWords += $thdResponse->withStartAddress($thdStart)->getWords();
                    }
                } catch (Throwable) {
                    // Abaikan jika sebagian blok THD tidak didukung
                }
            }

            $parsed = self::parseInputRegisters(
                $response->withStartAddress(self::START_ADDRESS)->getWords(),
                count($thdWords) > 0 ? $thdWords : null
            );

            $parsed['latency_ms'] = $latencyMs;

            return $parsed;
        } catch (Throwable $e) {
            throw new RuntimeException(
                "Gagal membaca Selec MFM384 {$ipAddress}:{$port} (Slave #{$slaveId}): {$e->getMessage()}",
                (int) $e->getCode(),
                $e
            );
        } finally {
            $connection->close();
        }
    }

    public function readMeter(PowerMeter $meter): array
    {
        return $this->read($meter->ip_address, (int) $meter->port, (int) $meter->slave_id);
    }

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
     * Parse raw Word[] (index 0..59) dan opsional THD Word[] (index 124..141) dari Input Registers Selec MFM384.
     * Otomatis mendeteksi byte/word order CDAB (LSW first) vs ABCD (MSW first) dari register Frekuensi (0x38).
     *
     * @param  array<int, Word>       $words     indexed 0..59
     * @param  array<int, Word>|null  $thdWords  indexed 124..141
     */
    public static function parseInputRegisters(array $words, ?array $thdWords = null): array
    {
        $endian = self::detectEndianness($words);

        $vLnAvg = self::readFloat($words, 6, $endian);   // 0x06: Average V_LN
        $vLlAvg = self::readFloat($words, 14, $endian);  // 0x0E: Average V_LL
        $i1     = self::readFloat($words, 16, $endian);  // 0x10: I1
        $i2     = self::readFloat($words, 18, $endian);  // 0x12: I2
        $i3     = self::readFloat($words, 20, $endian);  // 0x14: I3
        $iAvg   = self::readFloat($words, 22, $endian);  // 0x16: Average Current
        $kwTot  = self::readFloat($words, 42, $endian);  // 0x2A: Total kW
        $kvaTot = self::readFloat($words, 44, $endian);  // 0x2C: Total kVA
        $pfAvg  = self::readFloat($words, 54, $endian);  // 0x36: Average PF
        $freq   = self::readFloat($words, 56, $endian);  // 0x38: Frequency (Hz)
        $kwhTot = self::readFloat($words, 58, $endian);  // 0x3A: Total kWh

        if (is_nan($kwhTot) || is_infinite($kwhTot) || $kwhTot < 0) {
            throw new RuntimeException('Nilai energi kWh Selec MFM384 tidak valid dari register 0x3A (58-59).');
        }

        $voltageAvg = $vLlAvg > 0 ? $vLlAvg : max(0.0, $vLnAvg);
        $currentAvg = $iAvg > 0 ? $iAvg : max(0.0, ($i1 + $i2 + $i3) / 3);
        $powerFactor = min(1.0, max(0.0, abs($pfAvg)));

        // Parse Harmonic THD Voltage (0x7C..0x80) & THD Current (0x88..0x8C)
        $thdV = null;
        $thdI = null;
        $thdV1 = $thdV2 = $thdV3 = null;
        $thdI1 = $thdI2 = $thdI3 = null;

        if ($thdWords !== null && isset($thdWords[124], $thdWords[129])) {
            $thdV1 = round(max(0.0, min(100.0, self::readFloat($thdWords, 124, $endian))), 2);
            $thdV2 = round(max(0.0, min(100.0, self::readFloat($thdWords, 126, $endian))), 2);
            $thdV3 = round(max(0.0, min(100.0, self::readFloat($thdWords, 128, $endian))), 2);
            $thdV = round(($thdV1 + $thdV2 + $thdV3) / 3, 2);
        }

        if ($thdWords !== null && isset($thdWords[136], $thdWords[141])) {
            $thdI1 = round(max(0.0, min(100.0, self::readFloat($thdWords, 136, $endian))), 2);
            $thdI2 = round(max(0.0, min(100.0, self::readFloat($thdWords, 138, $endian))), 2);
            $thdI3 = round(max(0.0, min(100.0, self::readFloat($thdWords, 140, $endian))), 2);
            $thdI = round(($thdI1 + $thdI2 + $thdI3) / 3, 2);
        }

        return [
            'kwh_total'          => round($kwhTot, 2),
            'voltage_avg'        => round($voltageAvg, 1),
            'current_avg'        => round($currentAvg, 2),
            'power_factor'       => round($powerFactor, 2),
            'active_power_kw'    => round($kwTot, 2),
            'apparent_power_kva' => round(max(0.0, $kvaTot), 2),
            'frequency'          => round(max(0.0, $freq), 2),
            'thd_v'              => $thdV,
            'thd_i'              => $thdI,
            'latency_ms'         => 0,
            'details'            => [
                'endian'   => $endian === Endian::BIG_ENDIAN ? 'ABCD' : 'CDAB',
                'v_ln_avg' => round($vLnAvg, 1),
                'v_ll_avg' => round($vLlAvg, 1),
                'i1'       => round($i1, 2),
                'i2'       => round($i2, 2),
                'i3'       => round($i3, 2),
                'thd_v1'   => $thdV1,
                'thd_v2'   => $thdV2,
                'thd_v3'   => $thdV3,
                'thd_i1'   => $thdI1,
                'thd_i2'   => $thdI2,
                'thd_i3'   => $thdI3,
            ],
        ];
    }

    /**
     * @param  array<int, Word>  $words
     */
    private static function detectEndianness(array $words): int
    {
        $freqCdab = self::readFloat($words, 56, Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        if ($freqCdab >= 45.0 && $freqCdab <= 65.0) {
            return Endian::BIG_ENDIAN_LOW_WORD_FIRST;
        }

        $freqAbcd = self::readFloat($words, 56, Endian::BIG_ENDIAN);
        if ($freqAbcd >= 45.0 && $freqAbcd <= 65.0) {
            return Endian::BIG_ENDIAN;
        }

        // Fallback cek tegangan V_LL atau V_LN dalam rentang wajar 50V..600V
        $vCdab = self::readFloat($words, 14, Endian::BIG_ENDIAN_LOW_WORD_FIRST);
        if ($vCdab >= 50.0 && $vCdab <= 600.0) {
            return Endian::BIG_ENDIAN_LOW_WORD_FIRST;
        }

        $vAbcd = self::readFloat($words, 14, Endian::BIG_ENDIAN);
        if ($vAbcd >= 50.0 && $vAbcd <= 600.0) {
            return Endian::BIG_ENDIAN;
        }

        return Endian::BIG_ENDIAN_LOW_WORD_FIRST;
    }

    /**
     * @param  array<int, Word>  $words
     */
    private static function readFloat(array $words, int $startRegister, int $endian): float
    {
        $dword = new DoubleWord($words[$startRegister]->getData() . $words[$startRegister + 1]->getData());
        $val = $dword->getFloat($endian);

        return (is_nan($val) || is_infinite($val)) ? 0.0 : $val;
    }
}
