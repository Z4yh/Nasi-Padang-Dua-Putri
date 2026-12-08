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

    protected User $admin;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'status_aktif' => 1,
        ]);

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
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

    public function test_admin_can_access_operational_pages_and_is_blocked_from_super_admin_routes(): void
    {
        // Halaman yang BOLEH diakses admin
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($this->admin)->get('/kasir')->assertStatus(200);
        $this->actingAs($this->admin)->get('/katering')->assertStatus(200);
        $this->actingAs($this->admin)->get('/riwayat')->assertStatus(200);
        $this->actingAs($this->admin)->get('/keuangan')->assertStatus(200);
        $this->actingAs($this->admin)->get('/kategori-menu')->assertStatus(200);

        $menuResponse = $this->actingAs($this->admin)->get('/menu');
        $menuResponse->assertStatus(200);
        $menuResponse->assertSee('Data Master Katalog Menu');

        // Halaman yang DILARANG (403) untuk admin
        $this->actingAs($this->admin)->get('/cms')->assertStatus(403);
        $this->actingAs($this->admin)->get('/kelola-akun')->assertStatus(403);

        Storage::fake('public');
        $this->actingAs($this->admin)->post('/master-data/qris', [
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
    }

    public function test_public_and_auth_guest_routes_remain_accessible(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get('/menu')->assertStatus(200)->assertDontSee('Data Master Katalog Menu');
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);
    }
}
