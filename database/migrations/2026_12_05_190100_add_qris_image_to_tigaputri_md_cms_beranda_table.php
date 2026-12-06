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
            $table->string('qris_image', 255)->nullable()->after('foto_warung');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tigaputri_md_cms_beranda', function (Blueprint $table) {
            $table->dropColumn('qris_image');
        });
    }
};
