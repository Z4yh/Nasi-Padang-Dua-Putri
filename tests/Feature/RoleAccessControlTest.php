<?php

namespace Tests\Feature;

use App\Models\KateringOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected User $kasir;
    protected User $pemilik;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kasir = User::factory()->create([
            'role' => User::ROLE_KASIR,
            'status_aktif' => 1,
        ]);

        $this->pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status_aktif' => 1,
        ]);

        $this->superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'status_aktif' => 1,
        ]);

        KateringOrder::forceCreate([
            'nomor_pesanan' => '#ORD-TEST-01',
            'id_user' => $this->superAdmin->id_user,
            'nama_pemesan' => 'Pemesan Tes',
            'no_whatsapp' => '081234567890',
            'tanggal_kirim' => now()->toDateString(),
            'jam_kirim' => '12:00:00',
            'total_boks_pesan' => 20,
            'total_boks_bonus' => 1,
            'total_tagihan' => 500000,
            'nominal_dp' => 250000,
            'sisa_tagihan' => 250000,
            'status_pesanan' => 'diproses',
        ]);
    }

    public function test_kasir_can_only_access_beranda_menu_kasir_and_katering(): void
    {
        // Halaman yang BOLEH diakses kasir: Beranda, Menu, Kasir, dan Katering
        $dashboardResponse = $this->actingAs($this->kasir)->get('/dashboard');
        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertDontSee(route('riwayat.index'));
        $dashboardResponse->assertDontSee(route('keuangan.index'));
        $dashboardResponse->assertDontSee(route('cms.index'));
        $dashboardResponse->assertDontSee(route('kelola-akun.index'));

        $this->actingAs($this->kasir)->get('/kasir')->assertStatus(200);
        $this->actingAs($this->kasir)->get('/katering')->assertStatus(200);

        $menuResponse = $this->actingAs($this->kasir)->get('/menu');
        $menuResponse->assertStatus(200);
        $menuResponse->assertSee('Data Master Katalog Menu');

        // Halaman yang DILARANG (403) untuk kasir
        $this->actingAs($this->kasir)->get('/riwayat')->assertStatus(403);
        $this->actingAs($this->kasir)->get('/keuangan')->assertStatus(403);
        $this->actingAs($this->kasir)->getJson('/api/finance/summary')->assertStatus(403);
        $this->actingAs($this->kasir)->get('/kategori-menu')->assertStatus(403);
        $this->actingAs($this->kasir)->get('/cms')->assertStatus(403);
        $this->actingAs($this->kasir)->get('/kelola-akun')->assertStatus(403);
    }

    public function test_pemilik_can_access_operational_and_finance_pages_and_is_blocked_from_super_admin_routes(): void
    {
        // Halaman yang BOLEH diakses pemilik
        $this->actingAs($this->pemilik)->get('/dashboard')->assertStatus(200);
        $this->actingAs($this->pemilik)->get('/kasir')->assertStatus(200);
        $this->actingAs($this->pemilik)->get('/katering')->assertStatus(200);
        $this->actingAs($this->pemilik)->get('/riwayat')->assertStatus(200);
        $this->actingAs($this->pemilik)->get('/keuangan')->assertStatus(200);
        $this->actingAs($this->pemilik)->get('/kategori-menu')->assertStatus(200);

        $menuResponse = $this->actingAs($this->pemilik)->get('/menu');
        $menuResponse->assertStatus(200);
        $menuResponse->assertSee('Data Master Katalog Menu');

        // Halaman yang DILARANG (403) untuk pemilik
        $this->actingAs($this->pemilik)->get('/cms')->assertStatus(403);
        $this->actingAs($this->pemilik)->get('/kelola-akun')->assertStatus(403);

        Storage::fake('public');
        $this->actingAs($this->pemilik)->post('/master-data/qris', [
            'qris_image' => UploadedFile::fake()->image('qris.png', 200, 200),
        ])->assertStatus(403);
    }

    public function test_super_admin_can_access_all_pages(): void
    {
        $this->actingAs($this->superAdmin)->get('/kasir')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/katering')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/riwayat')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/keuangan')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/menu')->assertStatus(200)->assertSee('Data Master Katalog Menu');
        $this->actingAs($this->superAdmin)->get('/cms')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/kelola-akun')->assertStatus(200);

        // Super Admin dapat menambah akun baru dengan role kasir maupun pemilik
        $this->actingAs($this->superAdmin)->post(route('kelola-akun.store'), [
            'nama_lengkap' => 'Staf Kasir Baru',
            'username' => 'kasir_baru',
            'email' => 'kasir_baru@tigaputri.com',
            'role' => 'kasir',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('kelola-akun.index'));

        $this->assertDatabaseHas('tigaputri_md_users', [
            'username' => 'kasir_baru',
            'role' => 'kasir',
            'status_aktif' => 1,
        ]);
    }

    public function test_public_and_auth_guest_routes_remain_accessible(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/menu')->assertStatus(200)->assertDontSee('Data Master Katalog Menu');
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }
}
