<?php

namespace Tests\Feature\Kasir;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PosOrder;
use App\Models\User;
use App\Services\Kasir\PosOrderNumberGenerator;
use App\Services\Kasir\PosOrderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class PosCoreLogicTest extends TestCase
{
    use RefreshDatabase;

    protected User $kasir;
    protected User $superAdmin;
    protected User $nonStaff;
    protected Menu $menuRendang;
    protected Menu $menuAyamPop;
    protected Menu $menuHabis;
    protected PosOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // admin = Admin/Pengelola (Kasir staf)
        $this->kasir = User::factory()->create(['role' => 'admin', 'nama_lengkap' => 'Budi']);
        // super_admin = Super Admin (pemilik)
        $this->superAdmin = User::factory()->create(['role' => 'super_admin', 'nama_lengkap' => 'Pemilik']);
        $this->nonStaff = (new User())->forceFill(['id_user' => 999, 'nama_lengkap' => 'Non Staff', 'role' => 'tamu', 'status_aktif' => 1]);

        $kategori = KategoriMenu::create([
            'nama_kategori' => 'Lauk Utama',
            'slug_kategori' => 'lauk-utama',
            'urutan' => 1,
        ]);

        $this->menuRendang = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu' => 'Paket Nasi Rendang',
            'slug_menu' => 'paket-nasi-rendang',
            'harga' => 28000,
            'status_stok' => 'tersedia',
        ]);

        $this->menuAyamPop = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu' => 'Paket Ayam Pop',
            'slug_menu' => 'paket-ayam-pop',
            'harga' => 21000,
            'status_stok' => 'tersedia',
        ]);

        $this->menuHabis = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu' => 'Gulai Kepala Kakap',
            'slug_menu' => 'gulai-kepala-kakap',
            'harga' => 45000,
            'status_stok' => 'habis',
        ]);

        $this->service = new PosOrderService();
    }

    public function test_pos_tables_migration_can_roll_back_and_rerun_cleanly(): void
    {
        $this->assertTrue(Schema::hasTable('tigaputri_md_pos_order'));
        $this->assertTrue(Schema::hasTable('tigaputri_md_pos_order_item'));

        $this->assertTrue(Schema::hasColumns('tigaputri_md_pos_order', [
            'id_pos',
            'nomor_order',
            'kode_terminal',
            'id_kasir',
            'tipe',
            'nama_pelanggan',
            'no_meja',
            'catatan',
            'subtotal',
            'diskon',
            'diskon_alasan',
            'total',
            'status',
            'metode_bayar',
            'uang_diterima',
            'kembalian',
            'dibayar_by',
            'dibayar_at',
            'batal_by',
            'batal_at',
            'batal_alasan',
            'void_by',
            'void_at',
            'void_alasan',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('tigaputri_md_pos_order_item', [
            'id',
            'id_pos',
            'id_menu',
            'nama_snapshot',
            'harga_snapshot',
            'qty',
            'subtotal',
        ]));

        // Pastikan tidak membuat tabel menu baru & memakai ulang tigaputri_md_menu
        $this->assertTrue(Schema::hasTable('tigaputri_md_menu'));

        // Uji rollback 1 langkah & migrasi ulang
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('tigaputri_md_pos_order_item'));
        $this->assertFalse(Schema::hasTable('tigaputri_md_pos_order'));

        $this->artisan('migrate')->assertSuccessful();
        $this->assertTrue(Schema::hasTable('tigaputri_md_pos_order'));
        $this->assertTrue(Schema::hasTable('tigaputri_md_pos_order_item'));
    }

    public function test_order_number_is_unique_and_never_recycled_even_when_cancelled_or_voided(): void
    {
        $order1 = $this->service->createDraft($this->kasir);
        $this->assertSame('TP-0001', $order1->nomor_order);

        $this->service->cancelOrder($order1, $this->kasir, 'Salah pencet');

        $order2 = $this->service->createDraft($this->kasir);
        $this->assertSame('TP-0002', $order2->nomor_order);

        $order2 = $this->service->syncItems($order2, [
            ['id_menu' => $this->menuRendang->id_menu, 'qty' => 1],
        ]);
        $order2 = $this->service->payCash($order2, $this->kasir, 30000);
        $this->service->voidOrder($order2, $this->superAdmin, 'Salah input menu');

        $order3 = $this->service->createDraft($this->kasir);
        $this->assertSame('TP-0003', $order3->nomor_order);
    }

    public function test_order_number_generator_handles_concurrent_collision_with_retry(): void
    {
        // Buat order awal TP-0001
        $this->service->createDraft($this->kasir);

        $generator = new PosOrderNumberGenerator();
        $raceInjected = false;

        // Simulasikan ada request bersamaan yang menyisipkan TP-0002 sesaat sebelum insert kita
        $created = $generator->createWithUniqueNumber(function (string $nomorOrder) use (&$raceInjected): PosOrder {
            if (! $raceInjected && $nomorOrder === 'TP-0002') {
                $raceInjected = true;
                // Sisipkan row TP-0002 secara langsung (simulasi concurrent worker)
                PosOrder::create([
                    'nomor_order' => 'TP-0002',
                    'kode_terminal' => PosOrder::DEFAULT_TERMINAL,
                    'id_kasir' => $this->kasir->id_user,
                    'tipe' => PosOrder::TIPE_BUNGKUS,
                    'nama_pelanggan' => 'Pesaing',
                    'status' => PosOrder::STATUS_DRAFT,
                    'metode_bayar' => PosOrder::METODE_TUNAI,
                ]);
            }

            return PosOrder::create([
                'nomor_order' => $nomorOrder,
                'kode_terminal' => PosOrder::DEFAULT_TERMINAL,
                'id_kasir' => $this->kasir->id_user,
                'tipe' => PosOrder::TIPE_BUNGKUS,
                'nama_pelanggan' => 'Umum',
                'status' => PosOrder::STATUS_DRAFT,
                'metode_bayar' => PosOrder::METODE_TUNAI,
            ]);
        });

        $this->assertTrue($raceInjected);
        $this->assertSame('TP-0003', $created->nomor_order);
        $this->assertSame(2, PosOrder::count());

        // Pastikan nomor berikutnya melanjutkan dari urutan tertinggi yang ada (TP-0004)
        $nextOrder = $this->service->createDraft($this->kasir);
        $this->assertSame('TP-0004', $nextOrder->nomor_order);
    }

    public function test_snapshot_preserves_menu_name_and_price_after_menu_is_updated(): void
    {
        $order = $this->service->createDraft($this->kasir, [
            'nama_pelanggan' => 'Mas Joko',
            'tipe' => PosOrder::TIPE_BUNGKUS,
        ]);

        // 2x Rendang (56.000) + 3x Ayam Pop (63.000) = 119.000
        $order = $this->service->syncItems($order, [
            ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
            ['id_menu' => $this->menuAyamPop->id_menu, 'qty' => 3],
        ]);

        $this->assertSame(119000, $order->subtotal);
        $this->assertSame(119000, $order->total);

        // Bayar 120.000 -> kembalian 1.000
        $paid = $this->service->payCash($order, $this->kasir, 120000);
        $this->assertSame(PosOrder::STATUS_LUNAS, $paid->status);
        $this->assertSame(120000, $paid->uang_diterima);
        $this->assertSame(1000, $paid->kembalian);
        $this->assertNotNull($paid->dibayar_at);
        $this->assertSame($this->kasir->id_user, $paid->dibayar_by);

        // Ubah harga dan nama di modul Menu -> transaksi lama tidak boleh ikut berubah
        $this->menuRendang->update([
            'nama_menu' => 'Rendang Spesial Naik Harga',
            'harga' => 35000,
        ]);

        $paid->refresh();
        $firstItem = $paid->items()->where('id_menu', $this->menuRendang->id_menu)->firstOrFail();
        $this->assertSame('Paket Nasi Rendang', $firstItem->nama_snapshot);
        $this->assertSame(28000, $firstItem->harga_snapshot);
        $this->assertSame(56000, $firstItem->subtotal);
        $this->assertSame(119000, $paid->total);
    }

    public function test_out_of_stock_menu_cannot_be_added_to_order(): void
    {
        $order = $this->service->createDraft($this->kasir);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sedang habis');

        $this->service->syncItems($order, [
            ['id_menu' => $this->menuHabis->id_menu, 'qty' => 1],
        ]);
    }

    public function test_valid_and_illegal_state_transitions(): void
    {
        // 1. draft -> pending -> draft -> lunas -> void
        $order = $this->service->createDraft($this->kasir);
        $order = $this->service->syncItems($order, [
            ['id_menu' => $this->menuRendang->id_menu, 'qty' => 1],
        ]);

        $order = $this->service->markPending($order);
        $this->assertSame(PosOrder::STATUS_PENDING, $order->status);

        $order = $this->service->resumeToDraft($order);
        $this->assertSame(PosOrder::STATUS_DRAFT, $order->status);

        $order = $this->service->payCash($order, $this->kasir, 30000);
        $this->assertSame(PosOrder::STATUS_LUNAS, $order->status);

        $order = $this->service->voidOrder($order, $this->superAdmin, 'Salah input pelanggan');
        $this->assertSame(PosOrder::STATUS_VOID, $order->status);
        $this->assertSame($this->superAdmin->id_user, $order->void_by);
        $this->assertNotNull($order->void_at);

        // 2. pending -> lunas
        $pendingPaid = $this->service->createDraft($this->kasir);
        $pendingPaid = $this->service->syncItems($pendingPaid, [
            ['id_menu' => $this->menuAyamPop->id_menu, 'qty' => 1],
        ]);
        $pendingPaid = $this->service->markPending($pendingPaid);
        $pendingPaid = $this->service->payCash($pendingPaid, $this->kasir, 25000);
        $this->assertSame(PosOrder::STATUS_LUNAS, $pendingPaid->status);

        // 3. pending -> batal
        $pendingCancel = $this->service->createDraft($this->kasir);
        $pendingCancel = $this->service->markPending($pendingCancel);
        $pendingCancel = $this->service->cancelOrder($pendingCancel, $this->kasir, 'Pelanggan batal');
        $this->assertSame(PosOrder::STATUS_BATAL, $pendingCancel->status);

        // 4. Transisi ilegal: batal -> lunas harus ditolak
        $this->expectException(InvalidArgumentException::class);
        $this->service->payCash($pendingCancel, $this->kasir, 50000);
    }

    public function test_illegal_transition_draft_to_void_and_lunas_to_pending_and_double_pay_are_rejected(): void
    {
        $draft = $this->service->createDraft($this->kasir);
        $draft = $this->service->syncItems($draft, [
            ['id_menu' => $this->menuRendang->id_menu, 'qty' => 1],
        ]);

        // draft -> void ilegal
        try {
            $this->service->voidOrder($draft, $this->superAdmin, 'Tes');
            $this->fail('Transisi draft -> void seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
        }

        // Bayar hingga lunas
        $lunas = $this->service->payCash($draft, $this->kasir, 30000);

        // lunas -> lunas (bayar ganda) ditolak
        try {
            $this->service->payCash($lunas, $this->kasir, 30000);
            $this->fail('Pembayaran ganda seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
        }

        // lunas -> pending ditolak
        try {
            $this->service->markPending($lunas);
            $this->fail('Transisi lunas -> pending seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak diizinkan', $e->getMessage());
        }

        // lunas tidak boleh diubah item-nya
        try {
            $this->service->syncItems($lunas, [
                ['id_menu' => $this->menuAyamPop->id_menu, 'qty' => 2],
            ]);
            $this->fail('Order lunas seharusnya tidak bisa diubah item-nya.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
        }
    }

    public function test_role_permissions_kasir_vs_super_admin_vs_non_staff(): void
    {
        // Non-staff tidak boleh membuat draft
        try {
            $this->service->createDraft($this->nonStaff);
            $this->fail('Non-staff seharusnya ditolak.');
        } catch (AuthorizationException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $order = $this->service->createDraft($this->kasir);
        $order = $this->service->syncItems($order, [
            ['id_menu' => $this->menuRendang->id_menu, 'qty' => 2],
        ]);

        // Admin (Kasir staf) tidak boleh mengisi diskon manual
        try {
            $this->service->applyDiscount($order, $this->kasir, 5000, 'Teman', 'nominal');
            $this->fail('Admin seharusnya tidak boleh memberi diskon manual.');
        } catch (AuthorizationException $e) {
            $this->assertStringContainsString('Super Admin', $e->getMessage());
        }

        // Super Admin boleh mengisi diskon manual (wajib alasan)
        $order = $this->service->applyDiscount($order, $this->superAdmin, 6000, 'Promo Pemilik', 'nominal');
        $this->assertSame(6000, $order->diskon);
        $this->assertSame(50000, $order->total);

        // Bayar oleh kasir (admin)
        $order = $this->service->payCash($order, $this->kasir, 50000);
        $this->assertSame(0, $order->kembalian);

        // Admin (Kasir staf) tidak boleh melakukan void transaksi lunas
        try {
            $this->service->voidOrder($order, $this->kasir, 'Coba void sendiri');
            $this->fail('Admin seharusnya tidak boleh melakukan void.');
        } catch (AuthorizationException $e) {
            $this->assertStringContainsString('Super Admin', $e->getMessage());
        }

        // Super Admin bisa void (wajib alasan)
        try {
            $this->service->voidOrder($order, $this->superAdmin, '   ');
            $this->fail('Void tanpa alasan seharusnya ditolak.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Alasan void wajib diisi', $e->getMessage());
        }

        $voided = $this->service->voidOrder($order, $this->superAdmin, 'Salah ketik pesanan');
        $this->assertSame(PosOrder::STATUS_VOID, $voided->status);
    }
}
