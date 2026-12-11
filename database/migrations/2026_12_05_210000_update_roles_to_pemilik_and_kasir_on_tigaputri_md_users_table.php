<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('tigaputri_md_users')) {
            // Ubah kolom role dari ENUM lama menjadi VARCHAR(30) agar fleksibel lintas SQLite & MySQL
            Schema::table('tigaputri_md_users', function (Blueprint $table) {
                $table->string('role', 30)->default('kasir')->change();
            });

            // Konversi data role lama ('admin' / 'penjual') menjadi 'pemilik'
            DB::table('tigaputri_md_users')
                ->whereIn('role', ['admin', 'penjual'])
                ->update(['role' => 'pemilik']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tigaputri_md_users')) {
            DB::table('tigaputri_md_users')
                ->whereIn('role', ['pemilik', 'kasir'])
                ->update(['role' => 'admin']);

            Schema::table('tigaputri_md_users', function (Blueprint $table) {
                $table->enum('role', ['super_admin', 'admin'])->default('admin')->change();
            });
        }
    }
};
