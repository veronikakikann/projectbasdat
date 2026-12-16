<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelurahan') || ! Schema::hasColumn('pekerjaan', 'id_kelurahan')) {
            return;
        }

        Artisan::call('wilayah:isi-pekerjaan');
    }

    public function down(): void
    {
        // Data hasil pengisian dibiarkan.
    }
};
