<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servis', function (Blueprint $table) {
            $table->longText('foto')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('servis')->whereRaw('LENGTH(foto) > 255')->exists()) {
            throw new RuntimeException('Kolom foto tidak bisa dipersempit tanpa berisiko memotong Data URL foto.');
        }

        Schema::table('servis', function (Blueprint $table) {
            $table->string('foto')->nullable()->change();
        });
    }
};
