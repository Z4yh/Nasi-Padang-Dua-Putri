<?php

namespace Tests\Feature\Kasir;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PosOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirPageAndDraftTest extends TestCase
{
    use RefreshDatabase;

    protected User $kasir;
    protected User $kasirLain;
    protected User $superAdmin;
    protected User $nonStaff;
    protected Menu $menuRendang;
    protected Menu $menuAyamPop;
    protected Menu $menuHabis;

    protected function setUp(): void
    {
        parent::setUp();

        // admin = Admin / Pengelola (Kasir staf)
        $this->kasir = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Budi']);
        $this->kasirLain = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Siti']);
        // super_admin = Super Admin (Pemilik)
        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'nama_lengkap' => 'Pemilik']);
        $this->nonStaff = (new User())->forceFill(['id_user' => 999, 'nama_lengkap' => 'Non Staff', 'role' => 'tamu', 'status_aktif' => 1]);

        $katNasi = KategoriMenu::create([
            'nama_kategori' => 'Paket Nasi',
            'slug_kategori' => 'paket-nasi',
            'urutan' => 1,
        ]);

        $katLauk = KategoriMenu::create([
            'nama_kategori' => 'Daging & Ayam',
            'slug_kategori' => 'daging-dan-ayam',
            'urutan' => 2,
        ]);

        $this->menuRendang = Menu::create([
            'id_kategori_menu' => $katNasi->id_kategori_menu,
            'nama_menu' => 'Paket Nasi Rendang',
            'slug_menu' => 'paket-nasi-rendang',
            'harga' => 28000,
            'status_stok' => 'tersedia',
        ]);

        $this->menuAyamPop = Menu::create([
            'id_kategori_menu' => $katLauk->id_kategori_menu,
            'nama_menu' => 'Ayam Pop Minang',
            'slug_menu' => 'ayam-pop-minang',
            'harga' => 22000,
            'status_stok' => 'tersedia',
        ]);

        $this->menuHabis = Menu::create([
            'id_kategori_menu' => $katLauk->id_kategori_menu,
            'nama_menu' => 'Kepala Kakap Merah',
            'slug_menu' => 'kepala-kakap-merah',
            'harga' => 45000,
            'status_stok' => 'habis',
        ]);
    }

    public function test_kasir_page_access_control(): void
    {
        $this->get('/kasir')->assertRedirect(route('login'));

        $forbidden = $this->actingAs($this->nonStaff)->get('/kasir');
        $forbidden->assertStatus(403);
        $this->assertStringContainsString('Tidak punya akses', $forbidden->getContent());

        $this->actingAs($this->kasir)->get('/kasir')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/kasir')->assertStatus(200);
    }

    public function test_kasir_page_renders_required_sections_and_disabled_pay_button(): void
    {
        $response = $this->actingAs($this->kasir)->get('/kasir');

        $response->assertStatus(200);
        $response->assertSee('Kasir: Budi');
        $response->assertSee('POS #01');
        $response->assertSee('Tagihan Pending');
        $response->assertSee('Bungkus / Takeaway');
        $response->assertSee('Makan Sini');
        $response->assertSee('Paket Nasi');
        $response->assertSee('daging-dan-ayam');
        $response->assertSee('Katalog Lauk Sentuh');
        $response->assertSee('Paket Nasi Rendang');
        $response->assertSee('Ayam Pop Minang');
        $response->assertSee('Kepala Kakap Merah');
        $response->assertSee('Habis');
        $response->assertSee('Tagihan Berjalan (Bill)');
        $response->assertSee('Kosongkan');
        $response->assertSee('PROSES BAYAR &amp; CETAK STRUK', false);
        $response->assertSee('aria-disabled="true"', false);
        $response->assertSee('Simpan Tagihan (Pending)');
        $response->assertSee('Batal / Hapus Pesanan');
    }

    public function test_draft_order_persists_across_reload_and_updates_bill_accurately(): void
    {
        // 1. Buka /kasir -> draft TP-0001 dibuat otomatis
        $this->actingAs($this->kasir)->get('/kasir')->assertStatus(200);

        $draft = PosOrder::where('id_kasir', $this->kasir->id_user)
            ->where('status', PosOrder::STATUS_DRAFT)
            ->firstOrFail();

        $this->assertSame('TP-0001', $draft->nomor_order);

        // 2. Ubah tipe, nama pelanggan, no meja, dan catatan
        $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.update', $draft), [
                'tipe' => 'makan_sini',
                'nama_pelanggan' => 'Mas Joko',
                'no_meja' => 'M-02',
                'catatan' => 'Kuah gulai dipisah',
            ])
            ->assertStatus(200)
            ->assertJsonPath('order.tipe', 'makan_sini')
            ->assertJsonPath('order.nama_pelanggan', 'Mas Joko')
            ->assertJsonPath('order.no_meja', 'M-02')
            ->assertJsonPath('order.catatan', 'Kuah gulai dipisah');

        // 3. Tambah item ke Bill: 2x 28.000 + 1x 22.000 = 78.000
        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $draft), [
                'items' => [
                    ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
                    ['id_menu' => $this->menuAyamPop->id_menu, 'qty' => 1],
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('order.subtotal', 78000)
            ->assertJsonPath('order.total', 78000)
            ->assertJsonPath('order.menu_count', 2)
            ->assertJsonPath('order.total_qty', 3);

        // 4. Reload /kasir -> state draft tetap sama dan tidak hilang
        $reloadState = $this->actingAs($this->kasir)
            ->getJson(route('kasir.state'))
            ->assertStatus(200);

        $reloadState->assertJsonPath('active_order.nomor_order', 'TP-0001')
            ->assertJsonPath('active_order.nama_pelanggan', 'Mas Joko')
            ->assertJsonPath('active_order.no_meja', 'M-02')
            ->assertJsonPath('active_order.catatan', 'Kuah gulai dipisah')
            ->assertJsonPath('active_order.total', 78000)
            ->assertJsonPath('active_order.total_qty', 3);
    }

    public function test_out_of_stock_menu_cannot_be_added_to_bill(): void
    {
        $this->actingAs($this->kasir)->get('/kasir');
        $draft = PosOrder::firstOrFail();

        $res = $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $draft), [
                'items' => [
                    ['id_menu' => $this->menuHabis->id_menu, 'qty' => 1],
                ],
            ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('sedang habis', $res->json('message'));
        $this->assertSame(0, $draft->fresh()->items()->count());
    }

    public function test_clear_items_empties_bill_without_deleting_draft(): void
    {
        $this->actingAs($this->kasir)->get('/kasir');
        $draft = PosOrder::firstOrFail();

        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $draft), [
                'items' => [
                    ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
                ],
            ])
            ->assertStatus(200);

        $this->actingAs($this->kasir)
            ->deleteJson(route('kasir.orders.clear', $draft))
            ->assertStatus(200)
            ->assertJsonPath('order.subtotal', 0)
            ->assertJsonPath('order.total', 0)
            ->assertJsonPath('order.menu_count', 0);

        $this->assertDatabaseHas('tigaputri_md_pos_order', [
            'id_pos' => $draft->id_pos,
            'status' => PosOrder::STATUS_DRAFT,
            'total' => 0,
        ]);
    }

    public function test_save_pending_and_resume_pending_bill(): void
    {
        $this->actingAs($this->kasir)->get('/kasir');
        $firstDraft = PosOrder::firstOrFail();

        // Tidak boleh pending jika masih kosong
        $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.pending', $firstDraft))
            ->assertStatus(422);

        // Isi item & simpan pending
        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $firstDraft), [
                'items' => [
                    ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
                ],
            ])
            ->assertStatus(200);

        $pendingRes = $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.pending', $firstDraft))
            ->assertStatus(200)
            ->assertJsonPath('state.pending_count', 1)
            ->assertJsonPath('state.active_order.nomor_order', 'TP-0002')
            ->assertJsonPath('state.active_order.menu_count', 0);

        $secondDraftId = $pendingRes->json('state.active_order.id_pos');

        // Isi item juga di draft kedua agar saat resume draft pertama, draft kedua ikut diamankan ke pending
        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $secondDraftId), [
                'items' => [
                    ['id_menu' => $this->menuAyamPop->id_menu, 'qty' => 1],
                ],
            ])
            ->assertStatus(200);

        // Resume draft pertama
        $resumeRes = $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.resume', $firstDraft))
            ->assertStatus(200)
            ->assertJsonPath('state.active_order.id_pos', $firstDraft->id_pos)
            ->assertJsonPath('state.active_order.status', PosOrder::STATUS_DRAFT)
            ->assertJsonPath('state.active_order.total', 56000)
            ->assertJsonPath('state.pending_count', 1);

        // Draft kedua otomatis diamankan sebagai pending
        $this->assertDatabaseHas('tigaputri_md_pos_order', [
            'id_pos' => $secondDraftId,
            'status' => PosOrder::STATUS_PENDING,
        ]);
    }

    public function test_cancel_order_keeps_record_as_batal_and_opens_new_draft(): void
    {
        $this->actingAs($this->kasir)->get('/kasir');
        $draft = PosOrder::firstOrFail();

        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $draft), [
                'items' => [
                    ['id_menu' => $this->menuRendang->id_menu, 'qty' => 1],
                ],
            ]);

        $cancelRes = $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.cancel', $draft), [
                'alasan' => 'Pembeli batal beli',
            ])
            ->assertStatus(200)
            ->assertJsonPath('state.active_order.nomor_order', 'TP-0002');

        $this->assertNotSame($draft->id_pos, $cancelRes->json('state.active_order.id_pos'));

        $this->assertDatabaseHas('tigaputri_md_pos_order', [
            'id_pos' => $draft->id_pos,
            'status' => PosOrder::STATUS_BATAL,
            'batal_alasan' => 'Pembeli batal beli',
            'batal_by' => $this->kasir->id_user,
        ]);
    }

    public function test_discount_and_ownership_role_protections(): void
    {
        $this->actingAs($this->kasir)->get('/kasir');
        $draft = PosOrder::firstOrFail();

        $this->actingAs($this->kasir)
            ->putJson(route('kasir.orders.items', $draft), [
                'items' => [
                    ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
                ],
            ]);

        // Admin tidak boleh memberi diskon
        $this->actingAs($this->kasir)
            ->patchJson(route('kasir.orders.discount', $draft), [
                'mode' => 'nominal',
                'value' => 6000,
                'reason' => 'Coba diskon',
            ])
            ->assertStatus(403);

        // Admin lain tidak boleh mengakses/mengubah order milik Budi
        $this->actingAs($this->kasirLain)
            ->patchJson(route('kasir.orders.update', $draft), [
                'nama_pelanggan' => 'Bajak Order',
            ])
            ->assertStatus(403);

        // Super Admin boleh memberi diskon pada order tersebut
        $this->actingAs($this->superAdmin)
            ->patchJson(route('kasir.orders.discount', $draft), [
                'mode' => 'nominal',
                'value' => 6000,
                'reason' => 'Promo pemilik',
            ])
            ->assertStatus(200)
            ->assertJsonPath('order.diskon', 6000)
            ->assertJsonPath('order.total', 50000);
    }
}
