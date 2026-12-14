<?php

namespace Tests\Feature;

use App\Models\Servis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatusHistoryDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_status_page_shows_five_latest_unique_history_entries(): void
    {
        $servis = Servis::create([
            'nama_pelanggan' => 'Pelanggan',
            'plat_nomor' => 'B 1234 ABC',
            'merk_motor' => 'Motor',
            'keluhan' => 'Keluhan',
            'status' => 'menunggu',
            'tanggal_masuk' => '2026-12-01',
        ]);

        DB::table('riwayat_status')->where('servis_id', $servis->id)->update([
            'created_at' => '2026-12-01 08:00:00',
        ]);

        $entries = [
            ['dikerjakan', '2026-12-02 08:00:00'],
            ['selesai', '2026-12-03 08:00:00'],
            ['dikerjakan', '2026-12-04 08:00:00'],
            ['menunggu_sparepart', '2026-12-05 08:00:00'],
            ['diambil', '2026-12-06 08:00:00'],
            ['selesai', '2026-12-07 08:00:00'],
        ];

        foreach ($entries as [$status, $createdAt]) {
            DB::table('riwayat_status')->insert([
                'servis_id' => $servis->id,
                'user_id' => null,
                'dari_status' => null,
                'ke_status' => $status,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $response = $this->get(route('status', $servis->kode_servis))->assertOk();
        $html = $response->getContent();

        preg_match('/<div class="riwayat">.*?<ol>(.*?)<\/ol>/s', $html, $history);
        preg_match_all('/<li><strong>(.*?)<\/strong><span>/', $history[1] ?? '', $labels);
        $this->assertSame([
            'Menunggu antrian',
            'Sedang dikerjakan',
            'Menunggu sparepart',
            'Selesai, siap diambil',
            'Sudah diambil',
        ], $labels[1]);
        $response->assertSee('style="--s: #4a5a68; --i: 4"', false)
            ->assertSee('<p class="status">Sudah diambil</p>', false);
        $this->assertStringNotContainsString('02 Des 2026', $history[1] ?? '');
        $this->assertStringNotContainsString('03 Des 2026', $history[1] ?? '');
        $this->assertStringContainsString('04 Des 2026', $history[1] ?? '');
        $this->assertStringContainsString('07 Des 2026', $history[1] ?? '');
    }
}
