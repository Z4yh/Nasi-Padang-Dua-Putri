<?php

namespace Database\Seeders;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\SettingKatering;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // 1. Akun Super Admin (dari .env)
        $this->buatAkun(
            env('SEED_SUPERADMIN_EMAIL'),
            env('SEED_SUPERADMIN_PASSWORD'),
            'Super Administrator',
            'superadmin',
            User::ROLE_SUPER_ADMIN
        );

        // 2. Akun Pemilik (dari .env, fallback ke SEED_ADMIN_* jika belum diganti)
        $this->buatAkun(
            env('SEED_PEMILIK_EMAIL', env('SEED_ADMIN_EMAIL')),
            env('SEED_PEMILIK_PASSWORD', env('SEED_ADMIN_PASSWORD')),
            'Pemilik Rumah Makan',
            'pemilik',
            User::ROLE_PEMILIK
        );

        // 3. Akun Kasir (dari .env)
        $this->buatAkun(
            env('SEED_KASIR_EMAIL', 'kasir@tigaputri.com'),
            env('SEED_KASIR_PASSWORD', 'password'),
            'Kasir Operasional',
            'kasir',
            User::ROLE_KASIR
        );

        // 3. Default Pengaturan Katering
        SettingKatering::updateOrCreate(
            ['id_setting_katering' => 1],
            [
                'min_order_bonus'  => 20,
                'jumlah_bonus_box' => 1,
                'min_dp_persen'    => 50,
            ]
        );

        // 4. Master Kategori & Menu Awal
        $lauk = KategoriMenu::updateOrCreate(
            ['slug_kategori' => 'lauk-pauk-utama'],
            ['nama_kategori' => 'Lauk Pauk Utama', 'urutan' => 1]
        );
        $sayur = KategoriMenu::updateOrCreate(
            ['slug_kategori' => 'sayuran-dan-kuah'],
            ['nama_kategori' => 'Sayuran & Kuah', 'urutan' => 2]
        );
        $minum = KategoriMenu::updateOrCreate(
            ['slug_kategori' => 'minuman-dan-es'],
            ['nama_kategori' => 'Minuman & Es', 'urutan' => 3]
        );

        $menus = [
            ['rendang-daging-sapi-spesial', $lauk, 'Rendang Daging Sapi Spesial', 25000, 'Daging sapi pilihan dimasak empuk dengan racikan bumbu rempah kelapa khas Minang asli.'],
            ['ayam-pop-khas-tiga-putri', $lauk, 'Ayam Pop Khas Tiga Putri', 20000, 'Ayam kampung gurih dan lembut dengan sajian sambal tomat khas ayam pop.'],
            ['gulai-tunjang-kikil', $lauk, 'Gulai Tunjang Kikil', 28000, 'Kikil tunjang lembut dengan kuah gulai kental kuning beraroma sedap.'],
            ['gulai-daun-singkong', $sayur, 'Gulai Daun Singkong', 6000, 'Daun singkong muda berpadu kuah santan gurih.'],
            ['es-teh-manis-padang', $minum, 'Es Teh Manis Padang', 5000, 'Teh wangi pekat khas seduhan rumah makan Padang dingin menyegarkan.'],
        ];

        foreach ($menus as [$slug, $kategori, $nama, $harga, $deskripsi]) {
            Menu::updateOrCreate(
                ['slug_menu' => $slug],
                [
                    'id_kategori_menu' => $kategori->id_kategori_menu,
                    'nama_menu'        => $nama,
                    'harga'            => $harga,
                    'deskripsi'        => $deskripsi,
                    'status_stok'      => 'tersedia',
                ]
            );
        }

        // 5. Data dummy hanya untuk lokal/testing, tidak di production
        if (! app()->environment('production')) {
            $this->call(DummyDataSeeder::class);
        }
    }

    private function buatAkun(?string $email, ?string $password, string $nama, string $username, string $role): void
    {
        if (! $email || ! $password) {
            $this->command?->warn("Akun {$role} dilewati: email/password belum diisi di .env");
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'nama_lengkap' => $nama,
                'username'     => $username,
                'password'     => Hash::make($password),
                'role'         => $role,
                'status_aktif' => 1,
            ]
        );
    }
}