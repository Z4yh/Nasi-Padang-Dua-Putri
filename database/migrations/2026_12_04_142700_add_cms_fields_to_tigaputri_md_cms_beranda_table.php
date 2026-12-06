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
        Schema::table('tigaputri_md_cms_beranda', function (Blueprint $table) {
            $table->string('hero_subtitle', 200)->nullable()->after('hero_title');
            $table->boolean('gofood_aktif')->default(true)->after('foto_warung');
            $table->string('gofood_url', 255)->nullable()->after('gofood_aktif');
            $table->boolean('grabfood_aktif')->default(true)->after('gofood_url');
            $table->string('grabfood_url', 255)->nullable()->after('grabfood_aktif');
            $table->boolean('shopeefood_aktif')->default(false)->after('grabfood_url');
            $table->string('shopeefood_url', 255)->nullable()->after('shopeefood_aktif');
            $table->string('google_maps_url', 255)->nullable()->after('no_whatsapp_reservasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tigaputri_md_cms_beranda', function (Blueprint $table) {
            $table->dropColumn([
                'hero_subtitle',
                'gofood_aktif',
                'gofood_url',
                'grabfood_aktif',
                'grabfood_url',
                'shopeefood_aktif',
                'shopeefood_url',
                'google_maps_url',
            ]);
        });
    }
};
