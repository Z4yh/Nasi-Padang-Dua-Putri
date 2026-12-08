<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tigaputri_md_kategori_pengeluaran', function (Blueprint $table) {
            $table->string('kode_kategori', 100)->nullable()->after('id_kategori_pengeluaran');
            $table->string('kelompok_kas', 30)->default('operasional')->after('nama_kategori_pengeluaran');
            $table->boolean('wajib_catatan')->default(false)->after('kelompok_kas');
            $table->integer('urutan')->default(0)->after('wajib_catatan');
        });

        // Ubah kolom category pada tabel expenses dari ENUM menjadi VARCHAR(100)
        // agar mendukung penambahan kategori pengeluaran baru dari Master Data.
        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->string('category', 100)->change();
            });
        }

        // Pemetaan data lama dari DummyDataSeeder (jika sudah terlanjur ada di database)
        $legacyMappings = [
            'Belanja Bahan Baku & Daging' => [
                'kode_kategori' => 'bahan_pasar',
                'nama_kategori_pengeluaran' => 'Bahan Pasar & Daging',
                'kelompok_kas' => 'pasar_subuh',
                'wajib_catatan' => false,
                'urutan' => 1,
            ],
            'Gas LPG & Operasional Dapur' => [
                'kode_kategori' => 'gas_galon',
                'nama_kategori_pengeluaran' => 'Gas LPG & Galon',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 2,
            ],
            'Gaji & Uang Makan Karyawan' => [
                'kode_kategori' => 'upah_makan',
                'nama_kategori_pengeluaran' => 'Upah / Uang Makan',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 3,
            ],
            'Listrik, Air & Kebersihan' => [
                'kode_kategori' => 'listrik_air',
                'nama_kategori_pengeluaran' => 'Listrik & Air',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 4,
            ],
            'Sayur-Mayur & Bumbu Dapur' => [
                'kode_kategori' => 'lain_lain',
                'nama_kategori_pengeluaran' => 'Lain-lain',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => true,
                'urutan' => 5,
            ],
        ];

        $now = now();
        $existingRows = DB::table('tigaputri_md_kategori_pengeluaran')->get();

        foreach ($existingRows as $row) {
            if (isset($legacyMappings[$row->nama_kategori_pengeluaran])) {
                $mapped = $legacyMappings[$row->nama_kategori_pengeluaran];
                $codeTaken = DB::table('tigaputri_md_kategori_pengeluaran')
                    ->where('kode_kategori', $mapped['kode_kategori'])
                    ->where('id_kategori_pengeluaran', '!=', $row->id_kategori_pengeluaran)
                    ->exists();

                if (! $codeTaken) {
                    DB::table('tigaputri_md_kategori_pengeluaran')
                        ->where('id_kategori_pengeluaran', $row->id_kategori_pengeluaran)
                        ->update([
                            'kode_kategori' => $mapped['kode_kategori'],
                            'nama_kategori_pengeluaran' => $mapped['nama_kategori_pengeluaran'],
                            'kelompok_kas' => $mapped['kelompok_kas'],
                            'wajib_catatan' => $mapped['wajib_catatan'],
                            'urutan' => $mapped['urutan'],
                            'updated_at' => $now,
                        ]);
                    continue;
                }
            }

            if (empty($row->kode_kategori)) {
                $base = Str::slug($row->nama_kategori_pengeluaran, '_') ?: 'kategori_pengeluaran';
                $code = $base;
                $counter = 1;
                while (
                    DB::table('tigaputri_md_kategori_pengeluaran')
                        ->where('kode_kategori', $code)
                        ->where('id_kategori_pengeluaran', '!=', $row->id_kategori_pengeluaran)
                        ->exists()
                ) {
                    $code = "{$base}_{$counter}";
                    $counter++;
                }

                DB::table('tigaputri_md_kategori_pengeluaran')
                    ->where('id_kategori_pengeluaran', $row->id_kategori_pengeluaran)
                    ->update([
                        'kode_kategori' => $code,
                        'urutan' => $row->id_kategori_pengeluaran,
                        'updated_at' => $now,
                    ]);
            }
        }

        // Pastikan 5 kategori bawaan Catat Pengeluaran selalu tersedia secara default
        $defaults = [
            [
                'kode_kategori' => 'bahan_pasar',
                'nama_kategori_pengeluaran' => 'Bahan Pasar & Daging',
                'kelompok_kas' => 'pasar_subuh',
                'wajib_catatan' => false,
                'urutan' => 1,
                'status_aktif' => 1,
            ],
            [
                'kode_kategori' => 'gas_galon',
                'nama_kategori_pengeluaran' => 'Gas LPG & Galon',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 2,
                'status_aktif' => 1,
            ],
            [
                'kode_kategori' => 'upah_makan',
                'nama_kategori_pengeluaran' => 'Upah / Uang Makan',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 3,
                'status_aktif' => 1,
            ],
            [
                'kode_kategori' => 'listrik_air',
                'nama_kategori_pengeluaran' => 'Listrik & Air',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => false,
                'urutan' => 4,
                'status_aktif' => 1,
            ],
            [
                'kode_kategori' => 'lain_lain',
                'nama_kategori_pengeluaran' => 'Lain-lain',
                'kelompok_kas' => 'operasional',
                'wajib_catatan' => true,
                'urutan' => 5,
                'status_aktif' => 1,
            ],
        ];

        foreach ($defaults as $default) {
            $exists = DB::table('tigaputri_md_kategori_pengeluaran')
                ->where('kode_kategori', $default['kode_kategori'])
                ->exists();

            if (! $exists) {
                DB::table('tigaputri_md_kategori_pengeluaran')->insert(array_merge($default, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        Schema::table('tigaputri_md_kategori_pengeluaran', function (Blueprint $table) {
            $table->unique('kode_kategori', 'tigaputri_kat_pengeluaran_kode_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tigaputri_md_kategori_pengeluaran', function (Blueprint $table) {
            $table->dropUnique('tigaputri_kat_pengeluaran_kode_unique');
            $table->dropColumn([
                'kode_kategori',
                'kelompok_kas',
                'wajib_catatan',
                'urutan',
            ]);
        });
    }
};
