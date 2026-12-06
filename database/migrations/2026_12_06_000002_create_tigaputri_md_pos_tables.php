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
        Schema::create('tigaputri_md_pos_order', function (Blueprint $table) {
            $table->id('id_pos');
            $table->string('nomor_order', 30)->unique();
            $table->string('kode_terminal', 30)->default('POS #01');
            $table->unsignedBigInteger('id_kasir');
            $table->string('tipe', 20)->default('bungkus');
            $table->string('nama_pelanggan', 50)->default('Umum');
            $table->string('no_meja', 10)->nullable();
            $table->string('catatan', 200)->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('diskon')->default(0);
            $table->string('diskon_alasan', 200)->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->string('metode_bayar', 30)->default('tunai');
            $table->unsignedBigInteger('uang_diterima')->nullable();
            $table->unsignedBigInteger('kembalian')->nullable();
            $table->unsignedBigInteger('dibayar_by')->nullable();
            $table->timestamp('dibayar_at')->nullable()->index();
            $table->unsignedBigInteger('batal_by')->nullable();
            $table->timestamp('batal_at')->nullable();
            $table->string('batal_alasan', 255)->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->string('void_alasan', 255)->nullable();
            $table->timestamps();

            $table->foreign('id_kasir')
                ->references('id_user')
                ->on('tigaputri_md_users')
                ->onDelete('restrict');

            $table->foreign('dibayar_by')
                ->references('id_user')
                ->on('tigaputri_md_users')
                ->onDelete('set null');

            $table->foreign('batal_by')
                ->references('id_user')
                ->on('tigaputri_md_users')
                ->onDelete('set null');

            $table->foreign('void_by')
                ->references('id_user')
                ->on('tigaputri_md_users')
                ->onDelete('set null');
        });

        Schema::create('tigaputri_md_pos_order_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pos');
            $table->unsignedBigInteger('id_menu');
            $table->string('nama_snapshot', 100);
            $table->unsignedBigInteger('harga_snapshot');
            $table->unsignedInteger('qty');
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();

            $table->foreign('id_pos')
                ->references('id_pos')
                ->on('tigaputri_md_pos_order')
                ->onDelete('cascade');

            $table->foreign('id_menu')
                ->references('id_menu')
                ->on('tigaputri_md_menu')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tigaputri_md_pos_order_item');
        Schema::dropIfExists('tigaputri_md_pos_order');
    }
};
