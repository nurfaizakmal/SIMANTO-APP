<?php

namespace Tests\Feature;

use App\Models\Servis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServisPengelolaanTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_all_service_details(): void
    {
        $admin = $this->userWithRole('admin');
        $servis = Servis::create([
            'nama_pelanggan' => 'Pelanggan Lama',
            'no_hp' => '0811111111',
            'plat_nomor' => 'B 1234 ABC',
            'merk_motor' => 'Motor Lama',
            'keluhan' => 'Keluhan lama',
            'status' => 'menunggu',
            'tanggal_masuk' => '2026-11-20',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.servis.edit', $servis))
            ->assertOk()
            ->assertDontSee('readonly');

        $this->actingAs($admin)
            ->put(route('admin.servis.update', $servis), [
                'nama_pelanggan' => 'Pelanggan Baru',
                'no_hp' => '0822222222',
                'plat_nomor' => 'B 9876 XYZ',
                'merk_motor' => 'Motor Baru',
                'keluhan' => 'Keluhan baru',
                'status' => 'dikerjakan',
                'catatan' => 'Catatan baru',
                'biaya' => 150000,
                'tanggal_masuk' => '2026-11-26',
            ])
            ->assertRedirect(route('admin.servis.index'));

        $servis->refresh();

        $this->assertSame('Pelanggan Baru', $servis->nama_pelanggan);
        $this->assertSame('0822222222', $servis->no_hp);
        $this->assertSame('B 9876 XYZ', $servis->plat_nomor);
        $this->assertSame('Motor Baru', $servis->merk_motor);
        $this->assertSame('Keluhan baru', $servis->keluhan);
        $this->assertSame('dikerjakan', $servis->status);
        $this->assertSame('Catatan baru', $servis->catatan);
        $this->assertSame(150000, $servis->biaya);
        $this->assertSame('2026-11-26', $servis->tanggal_masuk->toDateString());
    }

    public function test_owner_does_not_see_motor_masuk_button(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)
            ->get(route('admin.servis.index'))
            ->assertOk()
            ->assertDontSee(route('admin.servis.create'));

        $this->actingAs($owner)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.servis.create'));
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }
}
