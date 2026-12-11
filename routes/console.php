<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('dw:refresh', function () {
    foreach (['DW1_Lowongan', 'DW2_Upah', 'DW3_Rating'] as $dw) {
        DB::connection('dw')->unprepared(file_get_contents(database_path("dw/$dw/03_etl.sql")));
        $this->info("$dw selesai");
    }
})->purpose('Menjalankan ulang ETL data warehouse');