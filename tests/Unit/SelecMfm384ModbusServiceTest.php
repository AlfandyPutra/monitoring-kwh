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

            $putFloat = function (int $startReg, float $val) use (&$words, $mode): void {
                $be = pack('G', $val); // Big-Endian ABCD
                $hi = substr($be, 0, 2);
                $lo = substr($be, 2, 2);
                if ($mode === 'CDAB') {
                    $words[$startReg] = new Word($lo);
                    $words[$startReg + 1] = new Word($hi);
                } else {
                    $words[$startReg] = new Word($hi);
                    $words[$startReg + 1] = new Word($lo);
                }
            };

            $putFloat(14, 398.4);     // 0x0E: Average V_LL
            $putFloat(22, 18.25);     // 0x16: Average Current
            $putFloat(42, 11.80);     // 0x2A: Total kW
            $putFloat(54, 0.94);      // 0x36: Average PF
            $putFloat(56, 50.02);     // 0x38: Frequency
            $putFloat(58, 12345.67);  // 0x3A: Total kWh

            $result = SelecMfm384ModbusService::parseInputRegisters($words);

            $this->assertEquals(12345.67, $result['kwh_total'], "Mode {$mode} kWh mismatch");
            $this->assertEquals(398.4, $result['voltage_avg'], "Mode {$mode} V mismatch");
            $this->assertEquals(18.25, $result['current_avg'], "Mode {$mode} I mismatch");
            $this->assertEquals(11.80, $result['active_power_kw'], "Mode {$mode} kW mismatch");
            $this->assertEquals(0.94, $result['power_factor'], "Mode {$mode} PF mismatch");
            $this->assertEquals(50.02, $result['frequency'], "Mode {$mode} Hz mismatch");
            $this->assertEquals($mode, $result['details']['endian']);
        }
    }
}
