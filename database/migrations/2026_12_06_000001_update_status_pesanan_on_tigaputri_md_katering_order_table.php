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
        Schema::table('tigaputri_md_katering_order', function (Blueprint $table) {
            $table->string('status_pesanan', 30)->default('menunggu_dp')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tigaputri_md_katering_order')
            ->where('status_pesanan', 'diarsipkan')
            ->update(['status_pesanan' => 'selesai']);

        Schema::table('tigaputri_md_katering_order', function (Blueprint $table) {
            $table->enum('status_pesanan', ['menunggu_dp', 'diproses', 'siap_kirim', 'selesai', 'dibatalkan'])
                ->default('menunggu_dp')
                ->change();
        });
    }
};
