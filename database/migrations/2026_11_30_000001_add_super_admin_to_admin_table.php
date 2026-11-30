<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            if (! Schema::hasColumn('admin', 'peran')) {
                $table->enum('peran', ['super_admin', 'admin'])->default('admin');
            }
            if (! Schema::hasColumn('admin', 'status_verifikasi')) {
                $table->enum('status_verifikasi', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
            }
        });

        // Admin yang sudah ada sebelum fitur ini dianggap sudah terverifikasi.
        DB::table('admin')->update(['status_verifikasi' => 'terverifikasi']);

        // Super admin awal.
        if (! DB::table('admin')->where('email', 'superadmin01@gmail.com')->exists()) {
            DB::table('admin')->insert([
                'nama' => 'Super Admin',
                'email' => 'superadmin01@gmail.com',
                'password' => Hash::make('adminsuper'),
                'tanggal_bergabung' => now()->toDateString(),
                'peran' => 'super_admin',
                'status_verifikasi' => 'terverifikasi',
            ]);
        }
    }

    public function down(): void
    {
        DB::table('admin')->where('email', 'superadmin01@gmail.com')->delete();

        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn(['peran', 'status_verifikasi']);
        });
    }
};
