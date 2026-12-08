<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Hapus tabel-tabel lama yang sudah tidak digunakan oleh fitur aktif
        Schema::dropIfExists('tigaputri_md_pengeluaran');
        Schema::dropIfExists('tigaputri_md_tutup_kasir');
        Schema::dropIfExists('tigaputri_md_setting_katering');
        Schema::dropIfExists('tigaputri_md_detail_transaksi_kasir');
        Schema::dropIfExists('password_reset_tokens');

        // 2. Hapus kolom yang tidak terpakai pada tabel aktif
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'attachment_url')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('attachment_url');
            });
        }

        if (Schema::hasTable('tigaputri_md_cms_menu_favorit') && Schema::hasColumn('tigaputri_md_cms_menu_favorit', 'badge_khusus')) {
            Schema::table('tigaputri_md_cms_menu_favorit', function (Blueprint $table) {
                $table->dropColumn('badge_khusus');
            });
        }

        // 3. Ubah kolom role pada tigaputri_md_users menjadi string dengan default 'penjual'
        // (aplikasi hanya memakai 'super_admin' & 'penjual' serta 'guest' tanpa login)
        if (Schema::hasTable('tigaputri_md_users') && Schema::hasColumn('tigaputri_md_users', 'role')) {
            Schema::table('tigaputri_md_users', function (Blueprint $table) {
                $table->string('role', 30)->default('penjual')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'attachment_url')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->text('attachment_url')->nullable()->after('occurred_at');
            });
        }

        if (Schema::hasTable('tigaputri_md_cms_menu_favorit') && ! Schema::hasColumn('tigaputri_md_cms_menu_favorit', 'badge_khusus')) {
            Schema::table('tigaputri_md_cms_menu_favorit', function (Blueprint $table) {
                $table->string('badge_khusus', 50)->nullable()->after('id_menu');
            });
        }
    }
};
