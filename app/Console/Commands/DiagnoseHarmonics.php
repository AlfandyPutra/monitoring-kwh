<?php

namespace App\Console\Commands;

use App\Models\PowerMeter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use ModbusTcpClient\Network\BinaryStreamConnection;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadHoldingRegistersResponse;
use ModbusTcpClient\Packet\ModbusFunction\ReadInputRegistersRequest;
use ModbusTcpClient\Packet\ModbusFunction\ReadInputRegistersResponse;
use ModbusTcpClient\Packet\ResponseFactory;
use Throwable;

#[Signature('app:diagnose-harmonics')]
#[Description('Diagnosa register Harmonic (THD V & I) pada Power Meter Larkin & Selec MFM384')]
class DiagnoseHarmonics extends Command
{
    public function handle(): int
    {
        $meters = PowerMeter::where('is_active', true)->get();

        foreach ($meters as $meter) {
            $this->info("=== {$meter->panel_code} ({$meter->meter_type_label}) — {$meter->ip_address}:{$meter->port} Slave #{$meter->slave_id} ===");

            $connection = BinaryStreamConnection::getBuilder()
                ->setHost($meter->ip_address)
                ->setPort((int) $meter->port)
                ->setConnectTimeoutSec(2.0)
                ->setReadTimeoutSec(2.5)
                ->setWriteTimeoutSec(2.0)
                ->build();

            try {
                $connection->connect();

                if ($meter->meter_type === PowerMeter::TYPE_SELEC_MFM384) {
                    foreach ([124 => 'THD-V1N (0x7C)', 130 => 'THD-V12 (0x82)', 136 => 'THD-I1 (0x88)'] as $addr => $label) {
                        try {
                            $req = new ReadInputRegistersRequest($addr, 2, (int) $meter->slave_id);
                            $res = ResponseFactory::parseResponseOrThrow($connection->sendAndReceive($req));
                            if ($res instanceof ReadInputRegistersResponse) {
                                $words = $res->withStartAddress($addr)->getWords();
                                $hex = bin2hex($words[$addr]->getData() . $words[$addr + 1]->getData());
                                $this->line("  [OK] {$label} Reg {$addr}: raw hex = 0x{$hex}");
                            }
                        } catch (Throwable $e) {
                            $this->warn("  [ERR] {$label} Reg {$addr}: {$e->getMessage()}");
                        }
                    }
                } else {
                    foreach ([
                        0x0181 => 'THD-V A (0x0181)',
                        0x01A1 => 'THD-I A (0x01A1)',
                        0x01C1 => 'THD-V B (0x01C1)',
                        0x01E1 => 'THD-I B (0x01E1)',
                        0x0201 => 'THD-V C (0x0201)',
                        0x0221 => 'THD-I C (0x0221)',
                    ] as $addr => $label) {
                        try {
                            $req = new ReadHoldingRegistersRequest($addr, 1, (int) $meter->slave_id);
                            $res = ResponseFactory::parseResponseOrThrow($connection->sendAndReceive($req));
                            if ($res instanceof ReadHoldingRegistersResponse) {
                                $words = $res->withStartAddress($addr)->getWords();
                                $val = $words[$addr]->getUInt16() / 100;
                                $this->line("  [OK] {$label}: {$val}% (raw={$words[$addr]->getUInt16()})");
                            }
                        } catch (Throwable $e) {
                            $this->warn("  [ERR] {$label}: {$e->getMessage()}");
                        }
                    }
                }
            } catch (Throwable $e) {
                $this->error("  Gagal koneksi: {$e->getMessage()}");
            } finally {
                $connection->close();
            }
        }

        return self::SUCCESS;
    }
}
