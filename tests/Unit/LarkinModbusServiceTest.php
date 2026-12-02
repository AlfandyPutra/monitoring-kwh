<?php

namespace Tests\Unit;

use App\Services\LarkinModbusService;
use ModbusTcpClient\Packet\Word;
use ModbusTcpClient\Utils\Types;
use PHPUnit\Framework\TestCase;

class LarkinModbusServiceTest extends TestCase
{
    public function test_parse_larkin_lr3hd3y_registers_correctly(): void
    {
        // Siapkan 28 register running (Reg 35..62) sesuai Manual Table 15
        $runningWords = [];
        for ($addr = 35; $addr <= 62; $addr++) {
            $runningWords[$addr] = new Word(Types::toRegister(0));
        }

        // Reg 35: High byte = DPT (3 -> scale 0.1), Low byte = DCT (1 -> scale 0.001)
        // Contoh manual Table 12: Ia = 0x1380 (4992) -> 4.992 A (DCT=1)
        $runningWords[35] = new Word(Types::toRegister((3 << 8) | 1));

        // Reg 36: High byte = DPQ (5 -> scale 10 W), Low byte = SIGN (0 -> semua positif)
        $runningWords[36] = new Word(Types::toRegister((5 << 8) | 0));

        // Tegangan line-to-line (Reg 40..42): 380.0V, 381.0V, 382.0V (raw * 0.1)
        $runningWords[40] = new Word(Types::toRegister(3800));
        $runningWords[41] = new Word(Types::toRegister(3810));
        $runningWords[42] = new Word(Types::toRegister(3820));

        // Arus 3 fase (Reg 43..45) sesuai contoh manual Table 12: 4.992A, 5.008A, 4.976A
        $runningWords[43] = new Word(Types::toRegister(0x1380)); // 4992
        $runningWords[44] = new Word(Types::toRegister(0x1390)); // 5008
        $runningWords[45] = new Word(Types::toRegister(0x1370)); // 4976

        // Total Active Power Ps (Reg 49): 1250 * 10W = 12.50 kW
        $runningWords[49] = new Word(Types::toRegister(1250));

        // Total Apparent Power Ss (Reg 61): 1316 * 10VA = 13.16 kVA
        $runningWords[61] = new Word(Types::toRegister(1316));

        // Total Power Factor PFs (Reg 57): 950 / 1000 = 0.95
        $runningWords[57] = new Word(Types::toRegister(950));

        // Frekuensi F (Reg 62): 5000 / 100 = 50.00 Hz
        $runningWords[62] = new Word(Types::toRegister(5000));

        // Reg 71..72: EPP Forward Active Energy Primary (IEEE754 Float32 Big-Endian, satuan Wh) = 12345670 Wh -> 12345.67 kWh
        $floatBytes = pack('G', 12345670.0);
        $energyWords = [
            71 => new Word(substr($floatBytes, 0, 2)),
            72 => new Word(substr($floatBytes, 2, 2)),
        ];

        $result = LarkinModbusService::parseRegisterBlocks($runningWords, $energyWords);

        $this->assertEquals(12345.67, $result['kwh_total']);
        $this->assertEquals(381.0, $result['voltage_avg']);
        $this->assertEquals(4.99, $result['current_avg']);
        $this->assertEquals(12.50, $result['active_power_kw']);
        $this->assertEquals(13.16, $result['apparent_power_kva']);
        $this->assertEquals(0.95, $result['power_factor']);
        $this->assertEquals(50.00, $result['frequency']);
        $this->assertEquals(4.99, $result['details']['ia']);
        $this->assertEquals(5.01, $result['details']['ib']);
        $this->assertEquals(4.98, $result['details']['ic']);
    }
}
