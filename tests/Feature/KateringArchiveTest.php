<?php

namespace Tests\Feature;

use App\Models\KateringOrder;
use App\Models\User;
use App\Services\Keuangan\CashFlowPeriodHelper;
use App\Services\Keuangan\CashFlowService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KateringArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $kasirAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $this->kasirAdmin = User::factory()->create(['role' => 'admin']);
    }

    protected function createOrder(array $overrides = []): KateringOrder
    {
        static $counter = 100;
        $counter++;

        $now = Carbon::now(CashFlowPeriodHelper::TIMEZONE);

        return KateringOrder::forceCreate(array_merge([
            'nomor_pesanan' => "#ORD-{$counter}",
            'id_user' => $this->admin->id_user,
            'nama_pemesan' => "Pemesan {$counter}",
            'no_whatsapp' => '081234567890',
            'tanggal_kirim' => $now->toDateString(),
            'jam_kirim' => '12:00:00',
            'total_boks_pesan' => 40,
            'total_boks_bonus' => 1,
            'total_tagihan' => 1000000,
            'nominal_dp' => 1000000,
            'sisa_tagihan' => 0,
            'status_pesanan' => 'selesai',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides));
    }

    public function test_completed_and_paid_order_can_be_archived_and_restored(): void
    {
        $order = $this->createOrder([
            'nomor_pesanan' => '#ORD-ARSIP-01',
            'nama_pemesan' => 'Ibu Kartini',
            'status_pesanan' => 'selesai',
            'total_tagihan' => 1200000,
            'nominal_dp' => 1200000,
            'sisa_tagihan' => 0,
        ]);

        // 1. Sebelum diarsipkan, tampil di daftar utama (Semua & Selesai), tidak di Arsip
        $this->actingAs($this->admin)
            ->get(route('katering.index'))
            ->assertStatus(200)
            ->assertSee('Ibu Kartini')
            ->assertSee('Arsipkan');

        $this->actingAs($this->admin)
            ->get(route('katering.index', ['tab' => 'arsip']))
            ->assertStatus(200)
            ->assertDontSee('Ibu Kartini');

        // 2. Arsipkan via PATCH /katering/{id}/archive oleh role admin
        $archiveResponse = $this->actingAs($this->kasirAdmin)
            ->from(route('katering.index'))
            ->patch(route('katering.archive', $order));

        $archiveResponse->assertRedirect(route('katering.index'));
        $archiveResponse->assertSessionHas('success');

        $this->assertDatabaseHas('tigaputri_md_katering_order', [
            'id_katering' => $order->id_katering,
            'status_pesanan' => 'diarsipkan',
        ]);

        // 3. Setelah diarsipkan, tersembunyi dari tab utama (Semua, Terdekat, Selesai) & muncul di tab Arsip dengan tombol Kembalikan
        foreach (['semua', 'terdekat', 'selesai'] as $mainTab) {
            $this->actingAs($this->admin)
                ->get(route('katering.index', ['tab' => $mainTab]))
                ->assertStatus(200)
                ->assertDontSee('Ibu Kartini');
        }

        $this->actingAs($this->admin)
            ->get(route('katering.index', ['tab' => 'arsip']))
            ->assertStatus(200)
            ->assertSee('Ibu Kartini')
            ->assertSee('DIARSIPKAN')
            ->assertSee('Kembalikan');

        // 4. Kembalikan via PATCH /katering/{id}/restore
        $restoreResponse = $this->actingAs($this->admin)
            ->from(route('katering.index', ['tab' => 'arsip']))
            ->patch(route('katering.restore', $order));

        $restoreResponse->assertRedirect(route('katering.index', ['tab' => 'arsip']));
        $restoreResponse->assertSessionHas('success');

        $this->assertDatabaseHas('tigaputri_md_katering_order', [
            'id_katering' => $order->id_katering,
            'status_pesanan' => 'selesai',
        ]);

        // 5. Kembali muncul di tab Semua & Selesai, hilang dari tab Arsip
        $this->actingAs($this->admin)
            ->get(route('katering.index', ['tab' => 'selesai']))
            ->assertStatus(200)
            ->assertSee('Ibu Kartini');

        $this->actingAs($this->admin)
            ->get(route('katering.index', ['tab' => 'arsip']))
            ->assertStatus(200)
            ->assertDontSee('Ibu Kartini');
    }

    public function test_archive_is_restricted_to_completed_and_paid_orders(): void
    {
        // A. Status belum selesai (diproses)
        $processingOrder = $this->createOrder([
            'nomor_pesanan' => '#ORD-ERR-01',
            'status_pesanan' => 'diproses',
            'nominal_dp' => 1000000,
            'sisa_tagihan' => 0,
        ]);

        $this->actingAs($this->admin)
            ->from(route('katering.index'))
            ->patch(route('katering.archive', $processingOrder))
            ->assertRedirect(route('katering.index'))
            ->assertSessionHas('error', 'Pesanan #ORD-ERR-01 tidak dapat diarsipkan karena belum berstatus Selesai.');

        $this->assertDatabaseHas('tigaputri_md_katering_order', [
            'id_katering' => $processingOrder->id_katering,
            'status_pesanan' => 'diproses',
        ]);

        // B. Status sudah selesai tetapi masih ada sisa tagihan (belum lunas)
        $unpaidOrder = $this->createOrder([
            'nomor_pesanan' => '#ORD-ERR-02',
            'status_pesanan' => 'selesai',
            'total_tagihan' => 1000000,
            'nominal_dp' => 400000,
            'sisa_tagihan' => 600000,
        ]);

        $this->actingAs($this->admin)
            ->from(route('katering.index'))
            ->patch(route('katering.archive', $unpaidOrder))
            ->assertRedirect(route('katering.index'))
            ->assertSessionHas('error', 'Pesanan #ORD-ERR-02 belum lunas (sisa tagihan Rp 600.000) sehingga tidak dapat diarsipkan.');

        $this->assertDatabaseHas('tigaputri_md_katering_order', [
            'id_katering' => $unpaidOrder->id_katering,
            'status_pesanan' => 'selesai',
        ]);

        // C. Status dibatalkan tidak bisa diarsipkan
        $cancelledOrder = $this->createOrder([
            'nomor_pesanan' => '#ORD-ERR-03',
            'status_pesanan' => 'dibatalkan',
            'nominal_dp' => 0,
            'sisa_tagihan' => 0,
        ]);

        $this->actingAs($this->admin)
            ->from(route('katering.index'))
            ->patch(route('katering.archive', $cancelledOrder))
            ->assertRedirect(route('katering.index'))
            ->assertSessionHas('error', 'Pesanan #ORD-ERR-03 tidak dapat diarsipkan karena belum berstatus Selesai.');

        // D. Restore pesanan yang tidak diarsipkan ditolak dengan pesan jelas
        $this->actingAs($this->admin)
            ->from(route('katering.index'))
            ->patch(route('katering.restore', $unpaidOrder))
            ->assertRedirect(route('katering.index'))
            ->assertSessionHas('error', 'Pesanan #ORD-ERR-02 tidak berada di dalam arsip.');
    }

    public function test_archived_order_is_still_counted_in_finance_reports(): void
    {
        $now = Carbon::now(CashFlowPeriodHelper::TIMEZONE);

        // Kasus 1: Pesanan lunas lewat markCompleted (nominal_dp == total_tagihan, sisa_tagihan == 0)
        $orderWithFullDp = $this->createOrder([
            'nomor_pesanan' => '#ORD-FIN-01',
            'nama_pemesan' => 'PT Maju Terus',
            'total_tagihan' => 1500000,
            'nominal_dp' => 1500000,
            'sisa_tagihan' => 0,
            'status_pesanan' => 'selesai',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Kasus 2: Pesanan dibuat kemarin dengan DP 0 & dilunasi hari ini saat selesai (tanpa DP awal)
        $orderSettledToday = $this->createOrder([
            'nomor_pesanan' => '#ORD-FIN-02',
            'nama_pemesan' => 'CV Berkah Jaya',
            'total_tagihan' => 800000,
            'nominal_dp' => 0,
            'sisa_tagihan' => 0,
            'status_pesanan' => 'selesai',
            'created_at' => $now->copy()->subDays(2),
            'updated_at' => $now,
        ]);

        $cashFlowService = new CashFlowService();
        $summaryBefore = $cashFlowService->getFinanceSummary('day', $now);

        $this->assertSame(2300000, $summaryBefore['total_in']);
        $this->assertSame(2300000, $summaryBefore['in_breakdown']['catering']);
        $this->assertSame(2, $summaryBefore['sources']['catering']['order_count']);

        // Arsipkan kedua pesanan
        $this->actingAs($this->admin)->patch(route('katering.archive', $orderWithFullDp));
        $this->actingAs($this->admin)->patch(route('katering.archive', $orderSettledToday));

        // Pastikan laporan keuangan tetap menghitung kedua pesanan diarsipkan secara identik
        $summaryAfter = $cashFlowService->getFinanceSummary('day', $now);
        $this->assertSame(2300000, $summaryAfter['total_in']);
        $this->assertSame(2300000, $summaryAfter['in_breakdown']['catering']);
        $this->assertSame(2, $summaryAfter['sources']['catering']['order_count']);

        $lunasItems = collect($summaryAfter['sources']['catering']['items'])->where('status', 'lunas');
        $this->assertCount(2, $lunasItems);

        // Cek juga via endpoint API Finance
        $apiResponse = $this->actingAs($this->admin)
            ->getJson('/api/finance/summary?period=day&date=' . $now->format('Y-m-d'));
        $apiResponse->assertStatus(200)
            ->assertJsonPath('total_in', 2300000)
            ->assertJsonPath('in_breakdown.catering', 2300000);
    }

    public function test_non_staff_or_guest_cannot_archive_or_restore_order(): void
    {
        $order = $this->createOrder(['status_pesanan' => 'selesai']);
        $nonStaff = (new User())->forceFill(['id_user' => 999, 'nama_lengkap' => 'Non Staff', 'role' => 'tamu', 'status_aktif' => 1]);

        $this->patch(route('katering.archive', $order))
            ->assertRedirect(route('login'));

        $this->actingAs($nonStaff)
            ->patch(route('katering.archive', $order))
            ->assertStatus(403);

        $this->actingAs($nonStaff)
            ->patch(route('katering.restore', $order))
            ->assertStatus(403);
    }
}
