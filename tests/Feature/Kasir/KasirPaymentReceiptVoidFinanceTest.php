<?php

namespace Tests\Feature\Kasir;

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\PosOrder;
use App\Models\User;
use App\Services\Kasir\PosFinanceAdapter;
use App\Services\Kasir\PosOrderService;
use App\Services\Keuangan\CashFlowPeriodHelper;
use App\Services\Keuangan\CashFlowService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasirPaymentReceiptVoidFinanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $penjual;
    protected User $superAdmin;
    protected Menu $rendang;
    protected Menu $ayamPop;
    protected PosOrderService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->penjual = User::factory()->create([
            'nama_lengkap' => 'Budi Kasir',
            'role' => 'penjual',
            'status_aktif' => 1,
        ]);

        $this->superAdmin = User::factory()->create([
            'nama_lengkap' => 'Owner Super',
            'role' => 'super_admin',
            'status_aktif' => 1,
        ]);

        $kategori = KategoriMenu::create([
            'nama_kategori' => 'Lauk Utama',
            'slug_kategori' => 'lauk-utama',
            'urutan' => 1,
        ]);

        $this->rendang = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu' => 'Rendang Daging',
            'slug_menu' => 'rendang-daging',
            'harga' => 25000,
            'status_stok' => 'tersedia',
        ]);

        $this->ayamPop = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu' => 'Ayam Pop Minang',
            'slug_menu' => 'ayam-pop-minang',
            'harga' => 22000,
            'status_stok' => 'tersedia',
        ]);

        $this->service = new PosOrderService();
    }

    public function test_cash_payment_marks_order_lunas_and_prevents_double_payment_or_edit(): void
    {
        $draft = $this->service->createDraft($this->penjual, [
            'tipe' => PosOrder::TIPE_BUNGKUS,
            'nama_pelanggan' => 'Mas Joko',
            'catatan' => 'Kuah gulai dipisah',
        ]);
        $this->service->syncItems($draft, [
            ['id_menu' => $this->rendang->id_menu, 'qty' => 2], // 50.000
            ['id_menu' => $this->ayamPop->id_menu, 'qty' => 1], // 22.000 => Total 72.000
        ]);

        $response = $this->actingAs($this->penjual)
            ->postJson(route('kasir.orders.pay', $draft->id_pos), [
                'uang_diterima' => 100000,
            ]);

        $response->assertOk()
            ->assertJsonPath('paid_order.status', PosOrder::STATUS_LUNAS)
            ->assertJsonPath('paid_order.total', 72000)
            ->assertJsonPath('paid_order.uang_diterima', 100000)
            ->assertJsonPath('paid_order.kembalian', 28000);

        $draft->refresh();
        $this->assertSame(PosOrder::STATUS_LUNAS, $draft->status);
        $this->assertSame(100000, $draft->uang_diterima);
        $this->assertSame(28000, $draft->kembalian);
        $this->assertNotNull($draft->dibayar_at);

        // Tidak boleh bayar ulang
        $this->actingAs($this->penjual)
            ->postJson(route('kasir.orders.pay', $draft->id_pos), [
                'uang_diterima' => 100000,
            ])
            ->assertStatus(422);

        // Tidak boleh ubah item setelah lunas
        $this->actingAs($this->penjual)
            ->putJson(route('kasir.orders.items', $draft->id_pos), [
                'items' => [['id_menu' => $this->rendang->id_menu, 'qty' => 1]],
            ])
            ->assertStatus(422);
    }

    public function test_cash_payment_rejects_insufficient_cash(): void
    {
        $draft = $this->service->createDraft($this->penjual);
        $this->service->syncItems($draft, [
            ['id_menu' => $this->rendang->id_menu, 'qty' => 2], // 50.000
        ]);

        $this->actingAs($this->penjual)
            ->postJson(route('kasir.orders.pay', $draft->id_pos), [
                'uang_diterima' => 40000,
            ])
            ->assertStatus(422);

        $this->assertSame(PosOrder::STATUS_DRAFT, $draft->fresh()->status);
    }

    public function test_receipt_displays_all_required_fields_and_copy_badge(): void
    {
        $draft = $this->service->createDraft($this->penjual, [
            'tipe' => PosOrder::TIPE_MAKAN_SINI,
            'nama_pelanggan' => 'Ibu Sari',
            'no_meja' => '04',
            'catatan' => 'Sambal ijo banyak',
        ]);
        $this->service->syncItems($draft, [
            ['id_menu' => $this->rendang->id_menu, 'qty' => 2],
        ]);
        $paid = $this->service->payCash($draft, $this->penjual, 60000);

        $resOriginal = $this->actingAs($this->penjual)
            ->get(route('kasir.orders.receipt', ['posOrder' => $paid->id_pos, 'copy' => 0]));

        $resOriginal->assertOk()
            ->assertSee('Rumah Makan Padang Tiga Putri')
            ->assertSee('Sukatani, Bekasi')
            ->assertSee('#' . $paid->nomor_order)
            ->assertSee('Budi Kasir')
            ->assertSee('POS #01')
            ->assertSee('Makan Sini')
            ->assertSee('Meja 04')
            ->assertSee('Ibu Sari')
            ->assertSee('Rendang Daging')
            ->assertSee('Sambal ijo banyak')
            ->assertSee('Rp 50.000')
            ->assertSee('Rp 60.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Terima kasih')
            ->assertDontSee('>SALINAN<', false);

        $resCopy = $this->actingAs($this->penjual)
            ->get(route('kasir.orders.receipt', ['posOrder' => $paid->id_pos, 'copy' => 1]));

        $resCopy->assertOk()->assertSee('SALINAN');
    }

    public function test_only_super_admin_can_void_lunas_order_with_reason(): void
    {
        $draft = $this->service->createDraft($this->penjual);
        $this->service->syncItems($draft, [
            ['id_menu' => $this->rendang->id_menu, 'qty' => 1],
        ]);
        $paid = $this->service->payCash($draft, $this->penjual, 30000);

        // Penjual ditolak void (403)
        $this->actingAs($this->penjual)
            ->postJson(route('kasir.orders.void', $paid->id_pos), [
                'void_alasan' => 'Salah input',
            ])
            ->assertStatus(403);

        // Super Admin tanpa alasan ditolak (422)
        $this->actingAs($this->superAdmin)
            ->postJson(route('kasir.orders.void', $paid->id_pos), [
                'void_alasan' => '   ',
            ])
            ->assertStatus(422);

        // Super Admin dengan alasan berhasil void
        $this->actingAs($this->superAdmin)
            ->postJson(route('kasir.orders.void', $paid->id_pos), [
                'void_alasan' => 'Pembeli batal setelah cetak struk',
            ])
            ->assertOk()
            ->assertJsonPath('voided_order.status', PosOrder::STATUS_VOID)
            ->assertJsonPath('voided_order.void_alasan', 'Pembeli batal setelah cetak struk');

        $this->assertSame(PosOrder::STATUS_VOID, $paid->fresh()->status);
    }

    public function test_finance_adapter_and_cash_flow_service_only_include_lunas_orders(): void
    {
        // 1. Order Lunas (masuk laporan)
        $d1 = $this->service->createDraft($this->penjual);
        $this->service->syncItems($d1, [['id_menu' => $this->rendang->id_menu, 'qty' => 2]]);
        $lunas = $this->service->payCash($d1, $this->penjual, 50000);

        // 2. Order Void (tidak masuk laporan)
        $d2 = $this->service->createDraft($this->penjual);
        $this->service->syncItems($d2, [['id_menu' => $this->ayamPop->id_menu, 'qty' => 1]]);
        $paidThenVoid = $this->service->payCash($d2, $this->penjual, 25000);
        $this->service->voidOrder($paidThenVoid, $this->superAdmin, 'Salah tekan');

        // 3. Order Pending (tidak masuk laporan)
        $d3 = $this->service->createDraft($this->penjual);
        $this->service->syncItems($d3, [['id_menu' => $this->rendang->id_menu, 'qty' => 1]]);
        $this->service->markPending($d3);

        // 4. Order Batal (tidak masuk laporan)
        $d4 = $this->service->createDraft($this->penjual);
        $this->service->cancelOrder($d4, $this->penjual, 'Batal');

        $range = CashFlowPeriodHelper::getPeriodRange('day', Carbon::now(CashFlowPeriodHelper::TIMEZONE));
        $adapter = new PosFinanceAdapter();

        $entries = $adapter->getPaidEntries($range['start'], $range['end']);
        $this->assertCount(1, $entries);
        $this->assertSame('pos-order:' . $lunas->id_pos, $entries[0]['id']);
        $this->assertSame('tunai', $entries[0]['method']);
        $this->assertSame(50000, $entries[0]['amount']);
        $this->assertSame('Kasir POS Order #' . $lunas->nomor_order, $entries[0]['title']);
        $this->assertSame((int) $lunas->id_pos, $entries[0]['ref_id']);

        $summary = $adapter->getPeriodSummary($range['start'], $range['end']);
        $this->assertSame(1, $summary['transaction_count']);
        $this->assertSame(50000, $summary['total_cash_sales']);

        // Pastikan CashFlowService ikut membaca entri POS lunas
        $cashFlowEntries = (new CashFlowService())->getEntries($range['start'], $range['end'], 'in');
        $posEntryIds = $cashFlowEntries->pluck('id')->all();
        $this->assertContains('pos-order:' . $lunas->id_pos, $posEntryIds);
        $this->assertNotContains('pos-order:' . $paidThenVoid->id_pos, $posEntryIds);
    }

    public function test_qris_static_payment_and_super_admin_qris_upload(): void
    {
        Storage::fake('public');

        // 1. Penjual tidak boleh upload QRIS di Master Data (403)
        $fakeImage = UploadedFile::fake()->image('qris-baru.png', 300, 300);
        $this->actingAs($this->penjual)
            ->post(route('master-data.qris.update'), ['qris_image' => $fakeImage])
            ->assertStatus(403);

        // 2. Super Admin berhasil upload gambar QRIS baru
        $this->actingAs($this->superAdmin)
            ->post(route('master-data.qris.update'), ['qris_image' => $fakeImage])
            ->assertRedirect(route('kategori-menu.index'));

        // 3. Kasir bayar menggunakan QRIS statis tanpa input uang diterima
        $draft = $this->service->createDraft($this->penjual);
        $this->service->syncItems($draft, [
            ['id_menu' => $this->rendang->id_menu, 'qty' => 2], // 50.000
        ]);

        $resPay = $this->actingAs($this->penjual)
            ->postJson(route('kasir.orders.pay', $draft->id_pos), [
                'metode_bayar' => 'qris',
            ]);

        $resPay->assertOk()
            ->assertJsonPath('paid_order.status', PosOrder::STATUS_LUNAS)
            ->assertJsonPath('paid_order.metode_bayar', 'qris')
            ->assertJsonPath('paid_order.uang_diterima', 50000)
            ->assertJsonPath('paid_order.kembalian', 0);

        // 4. Struk menampilkan QRIS
        $this->actingAs($this->penjual)
            ->get(route('kasir.orders.receipt', ['posOrder' => $draft->id_pos, 'copy' => 0]))
            ->assertOk()
            ->assertSee('QRIS');

        // 5. Keuangan membaca sebagai method = qris
        $range = CashFlowPeriodHelper::getPeriodRange('day', Carbon::now(CashFlowPeriodHelper::TIMEZONE));
        $entries = (new PosFinanceAdapter())->getPaidEntries($range['start'], $range['end']);
        $this->assertSame('qris', $entries->firstWhere('ref_id', $draft->id_pos)['method']);
    }
}
