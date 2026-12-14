<?php

namespace Tests\Unit;

use App\Models\Servis;
use App\Support\FotoMotor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoMotorTest extends TestCase
{
    public function test_uploads_are_saved_as_data_urls_without_disk_storage(): void
    {
        Storage::fake('public');

        $dataUrl = FotoMotor::simpan(UploadedFile::fake()->image('motor.jpg', 20, 20));
        $encoded = substr($dataUrl, strlen('data:image/jpeg;base64,'));

        $this->assertStringStartsWith('data:image/jpeg;base64,', $dataUrl);
        $this->assertNotFalse(base64_decode($encoded, true));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_foto_url_supports_data_urls_and_legacy_file_paths(): void
    {
        $dataUrl = 'data:image/jpeg;base64,' . base64_encode('foto');
        $fotoData = new Servis(['foto' => $dataUrl]);
        $fotoLama = new Servis(['foto' => 'servis/foto-lama.jpg']);

        $this->assertSame($dataUrl, $fotoData->fotoUrl());
        $this->assertSame(url('foto-servis/servis/foto-lama.jpg'), $fotoLama->fotoUrl());
    }

    public function test_deleting_a_data_url_does_not_touch_legacy_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('servis/foto-lama.jpg', 'foto');

        FotoMotor::hapus('data:image/jpeg;base64,' . base64_encode('foto'));
        Storage::disk('public')->assertExists('servis/foto-lama.jpg');

        FotoMotor::hapus('servis/foto-lama.jpg');
        Storage::disk('public')->assertMissing('servis/foto-lama.jpg');
    }
}
