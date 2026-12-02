<?php

namespace Tests\Unit;

use App\Services\SelecMfm384ModbusService;
use ModbusTcpClient\Packet\Word;
use ModbusTcpClient\Utils\Types;
use PHPUnit\Framework\TestCase;

class SelecMfm384ModbusServiceTest extends TestCase
{
    public function test_parse_selec_mfm384_cdab_and_abcd_auto_detection(): void
    {
        foreach (['CDAB', 'ABCD'] as $mode) {
            $words = [];
            for ($i = 0; $i < 60; $i++) {
                $words[$i] = new Word(Types::toRegister(0));
            }

            $putFloat = function (int $startReg, float $val, array &$target) use ($mode): void {
                $be = pack('G', $val); // Big-Endian ABCD
                $hi = substr($be, 0, 2);
                $lo = substr($be, 2, 2);
                if ($mode === 'CDAB') {
                    $target[$startReg] = new Word($lo);
                    $target[$startReg + 1] = new Word($hi);
                } else {
                    $target[$startReg] = new Word($hi);
                    $target[$startReg + 1] = new Word($lo);
                }
            };

            $putFloat(14, 398.4, $words);     // 0x0E: Average V_LL
            $putFloat(22, 18.25, $words);     // 0x16: Average Current
            $putFloat(42, 11.80, $words);     // 0x2A: Total kW
            $putFloat(44, 12.55, $words);     // 0x2C: Total kVA
            $putFloat(54, 0.94, $words);      // 0x36: Average PF
            $putFloat(56, 50.02, $words);     // 0x38: Frequency
            $putFloat(58, 12345.67, $words);  // 0x3A: Total kWh

            // Siapkan THD words (124..141)
            $thdWords = [];
            for ($i = 124; $i <= 141; $i++) {
                $thdWords[$i] = new Word(Types::toRegister(0));
            }
            $putFloat(124, 2.1, $thdWords); // THD V1N
            $putFloat(126, 2.4, $thdWords); // THD V2N
            $putFloat(128, 2.7, $thdWords); // THD V3N -> avg 2.40%
            $putFloat(136, 4.2, $thdWords); // THD I1
            $putFloat(138, 4.5, $thdWords); // THD I2
            $putFloat(140, 4.8, $thdWords); // THD I3 -> avg 4.50%

            $result = SelecMfm384ModbusService::parseInputRegisters($words, $thdWords);

            $this->assertEquals(12345.67, $result['kwh_total'], "Mode {$mode} kWh mismatch");
            $this->assertEquals(398.4, $result['voltage_avg'], "Mode {$mode} V mismatch");
            $this->assertEquals(18.25, $result['current_avg'], "Mode {$mode} I mismatch");
            $this->assertEquals(11.80, $result['active_power_kw'], "Mode {$mode} kW mismatch");
            $this->assertEquals(12.55, $result['apparent_power_kva'], "Mode {$mode} kVA mismatch");
            $this->assertEquals(0.94, $result['power_factor'], "Mode {$mode} PF mismatch");
            $this->assertEquals(50.02, $result['frequency'], "Mode {$mode} Hz mismatch");
            $this->assertEquals(2.40, $result['thd_v'], "Mode {$mode} THD-V mismatch");
            $this->assertEquals(4.50, $result['thd_i'], "Mode {$mode} THD-I mismatch");
            $this->assertEquals($mode, $result['details']['endian']);
        }
    }
}
