<?php

namespace Tests\Feature\MasterData;

use App\Models\Expense;
use App\Models\KategoriPengeluaran;
use App\Models\User;
use App\Services\Keuangan\CashFlowPeriodHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KategoriPengeluaranMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'status_aktif' => 1,
        ]);
    }

    public function test_master_data_page_displays_default_expense_categories(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('kategori-menu.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Master Kategori Catat Pengeluaran');
        $response->assertSee('Bahan Pasar & Daging');
        $response->assertSee('Gas LPG & Galon');
        $response->assertSee('Upah / Uang Makan');
        $response->assertSee('Listrik & Air');
        $response->assertSee('Lain-lain');
    }

    public function test_can_create_new_expense_category_and_use_it_in_catat_pengeluaran(): void
    {
        $storeRes = $this->actingAs($this->superAdmin)->post(route('kategori-pengeluaran.store'), [
            'nama_kategori_pengeluaran' => 'Sayur & Bumbu Subuh',
            'kelompok_kas' => 'pasar_subuh',
            'wajib_catatan' => '1',
            'urutan' => 6,
            'status_aktif' => 1,
        ]);

        $storeRes->assertRedirect(route('kategori-menu.index'));

        $kategori = KategoriPengeluaran::where('nama_kategori_pengeluaran', 'Sayur & Bumbu Subuh')->first();
        $this->assertNotNull($kategori);
        $this->assertSame('pasar_subuh', $kategori->kelompok_kas);
        $this->assertTrue($kategori->wajib_catatan);

        // Muncul pada halaman Keuangan -> Catat Pengeluaran
        $keuanganPage = $this->actingAs($this->superAdmin)->get(route('keuangan.index'));
        $keuanganPage->assertStatus(200);
        $keuanganPage->assertSee('Sayur & Bumbu Subuh', false);

        // Karena wajib_catatan = true, tanpa catatan harus ditolak 422
        $this->actingAs($this->superAdmin)->postJson('/api/finance/expenses', [
            'category' => $kategori->kode_kategori,
            'amount' => 175000,
            'fund_source' => 'kas_tunai',
        ])->assertStatus(422)->assertJsonValidationErrors(['note']);

        // Dengan catatan berhasil tercatat dan masuk ke kelompok pasar_subuh
        $today = now(CashFlowPeriodHelper::TIMEZONE)->format('Y-m-d');
        $this->actingAs($this->superAdmin)->postJson('/api/finance/expenses', [
            'category' => $kategori->kode_kategori,
            'amount' => 175000,
            'note' => 'Cabai merah keriting & bawang merah',
            'fund_source' => 'kas_tunai',
        ])->assertStatus(201);

        $summary = $this->actingAs($this->superAdmin)
            ->getJson("/api/finance/summary?period=day&date={$today}")
            ->assertStatus(200);

        $this->assertSame(175000, $summary->json('out_breakdown.pasar_subuh'));

        $entries = $this->actingAs($this->superAdmin)
            ->getJson("/api/finance/entries?period=day&date={$today}&type=out")
            ->assertStatus(200);

        $this->assertStringContainsString('Sayur & Bumbu Subuh', $entries->json('items.0.subtitle'));
    }

    public function test_updating_category_preserves_kode_and_updates_historical_expense_labels(): void
    {
        $gas = KategoriPengeluaran::where('kode_kategori', 'gas_galon')->firstOrFail();
        $today = now(CashFlowPeriodHelper::TIMEZONE)->format('Y-m-d');

        Expense::create([
            'category' => 'gas_galon',
            'amount' => 120000,
            'note' => null,
            'fund_source' => 'kas_tunai',
            'occurred_at' => now(CashFlowPeriodHelper::TIMEZONE),
            'created_by' => $this->superAdmin->id_user,
        ]);

        $this->actingAs($this->superAdmin)->put(route('kategori-pengeluaran.update', $gas), [
            'nama_kategori_pengeluaran' => 'Gas LPG, Galon & Es Batu',
            'kelompok_kas' => 'operasional',
            'wajib_catatan' => '0',
            'urutan' => 2,
            'status_aktif' => 1,
        ])->assertRedirect(route('kategori-menu.index'));

        $gas->refresh();
        $this->assertSame('gas_galon', $gas->kode_kategori);
        $this->assertSame('Gas LPG, Galon & Es Batu', $gas->nama_kategori_pengeluaran);

        $entries = $this->actingAs($this->superAdmin)
            ->getJson("/api/finance/entries?period=day&date={$today}&type=out")
            ->assertStatus(200);

        $this->assertSame('Gas LPG, Galon & Es Batu', $entries->json('items.0.title'));
    }

    public function test_toggle_status_hides_inactive_category_and_prevents_new_expenses(): void
    {
        $kategori = KategoriPengeluaran::create([
            'nama_kategori_pengeluaran' => 'Sewa Tenda Darurat',
            'kelompok_kas' => 'operasional',
            'status_aktif' => 1,
        ]);

        // Nonaktifkan
        $this->actingAs($this->superAdmin)
            ->patch(route('kategori-pengeluaran.toggle-status', $kategori))
            ->assertRedirect(route('kategori-menu.index'));

        $kategori->refresh();
        $this->assertSame(0, $kategori->status_aktif);

        // Tidak lagi tampil sebagai opsi aktif di halaman Keuangan
        $this->actingAs($this->superAdmin)
            ->get(route('keuangan.index'))
            ->assertDontSee('Sewa Tenda Darurat', false);

        // Ditolak untuk input pengeluaran baru
        $this->actingAs($this->superAdmin)->postJson('/api/finance/expenses', [
            'category' => $kategori->kode_kategori,
            'amount' => 90000,
            'fund_source' => 'kas_tunai',
        ])->assertStatus(422)->assertJsonValidationErrors(['category']);
    }

    public function test_cannot_delete_category_used_by_expenses_but_can_delete_unused_category(): void
    {
        $used = KategoriPengeluaran::create([
            'nama_kategori_pengeluaran' => 'Kemasan Kotak Katering',
            'kelompok_kas' => 'operasional',
            'status_aktif' => 1,
        ]);

        Expense::create([
            'category' => $used->kode_kategori,
            'amount' => 80000,
            'note' => 'Kotak nasi 100 pcs',
            'fund_source' => 'kas_tunai',
            'occurred_at' => now(),
            'created_by' => $this->superAdmin->id_user,
        ]);

        // Gagal dihapus karena sudah terpakai
        $this->actingAs($this->superAdmin)
            ->delete(route('kategori-pengeluaran.destroy', $used))
            ->assertRedirect(route('kategori-menu.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tigaputri_md_kategori_pengeluaran', [
            'id_kategori_pengeluaran' => $used->id_kategori_pengeluaran,
        ]);

        // Kategori belum pernah dipakai -> berhasil dihapus
        $unused = KategoriPengeluaran::create([
            'nama_kategori_pengeluaran' => 'Kategori Percobaan Hapus',
            'kelompok_kas' => 'operasional',
            'status_aktif' => 1,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('kategori-pengeluaran.destroy', $unused))
            ->assertRedirect(route('kategori-menu.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tigaputri_md_kategori_pengeluaran', [
            'id_kategori_pengeluaran' => $unused->id_kategori_pengeluaran,
        ]);
    }
}
