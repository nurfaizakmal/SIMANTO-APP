<?php

namespace Tests\Feature;

use App\Models\Servis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServisRiwayatLoncatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_skipped_statuses_are_recorded_in_the_history(): void
    {
        $servis = Servis::create([
            'nama_pelanggan' => 'Pelanggan',
            'plat_nomor' => 'B 1234 ABC',
            'merk_motor' => 'Motor',
            'keluhan' => 'Keluhan',
            'status' => 'menunggu',
            'tanggal_masuk' => '2026-12-01',
        ]);

        $servis->update(['status' => 'selesai']);

        $riwayat = $servis->riwayat()->get()
            ->map(fn ($r) => [$r->dari_status, $r->ke_status])
            ->all();

        $this->assertSame([
            [null, 'menunggu'],
            ['menunggu', 'dikerjakan'],
            ['dikerjakan', 'menunggu_sparepart'],
            ['menunggu_sparepart', 'selesai'],
        ], $riwayat);
    }
}
