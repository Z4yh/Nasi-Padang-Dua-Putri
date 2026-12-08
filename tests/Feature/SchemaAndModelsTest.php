<?php

namespace Tests\Feature;

use App\Models\CmsBeranda;
use App\Models\CmsMenuFavorit;
use App\Models\EmailOtp;
use App\Models\Expense;
use App\Models\KategoriMenu;
use App\Models\KategoriPengeluaran;
use App\Models\KateringDetail;
use App\Models\KateringOrder;
use App\Models\Menu;
use App\Models\TransaksiKasir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_active_models_and_their_relations(): void
    {
        // 1. User
        $user = User::factory()->create([
            'role' => 'super_admin',
        ]);
        $this->assertDatabaseHas('tigaputri_md_users', [
            'id_user' => $user->id_user,
            'role'    => 'super_admin',
        ]);

        // 2. EmailOtp
        $otp = EmailOtp::create([
            'id_user'          => $user->id_user,
            'kode_otp'         => '123456',
            'waktu_kadaluarsa' => now()->addMinutes(15),
        ]);
        $this->assertEquals($user->id_user, $otp->user->id_user);
        $this->assertTrue($user->emailOtps->contains($otp));

        // 3. KategoriMenu
        $kategori = KategoriMenu::create([
            'nama_kategori' => 'Lauk Minang',
            'slug_kategori' => 'lauk-minang',
            'urutan'        => 1,
        ]);
        $this->assertDatabaseHas('tigaputri_md_kategori_menu', [
            'id_kategori_menu' => $kategori->id_kategori_menu,
        ]);

        // 4. Menu
        $menu = Menu::create([
            'id_kategori_menu' => $kategori->id_kategori_menu,
            'nama_menu'        => 'Gulai Cumi Isi',
            'slug_menu'        => 'gulai-cumi-isi',
            'harga'            => 35000,
            'status_stok'      => 'tersedia',
        ]);
        $this->assertEquals($kategori->id_kategori_menu, $menu->kategori->id_kategori_menu);
        $this->assertTrue($kategori->menu->contains($menu));

        // 5. TransaksiKasir (legacy POS kompatibilitas arus kas)
        $transaksi = TransaksiKasir::create([
            'nomor_transaksi'   => 'TRX-2026-0001',
            'id_user'           => $user->id_user,
            'metode_pembayaran' => 'tunai',
            'subtotal'          => 70000,
            'total_bayar'       => 100000,
            'kembalian'         => 30000,
        ]);
        $this->assertEquals($user->id_user, $transaksi->user->id_user);
        $this->assertTrue($user->transaksiKasir->contains($transaksi));

        // 6. KateringOrder
        $order = KateringOrder::create([
            'nomor_pesanan'    => 'KAT-2026-0001',
            'id_user'          => $user->id_user,
            'nama_pemesan'     => 'Bapak Hendra',
            'no_whatsapp'      => '081234567890',
            'tanggal_kirim'    => now()->addDays(3)->toDateString(),
            'jam_kirim'        => '11:30:00',
            'total_boks_pesan' => 50,
            'total_boks_bonus' => 2,
            'total_tagihan'    => 1500000,
            'nominal_dp'       => 750000,
            'sisa_tagihan'     => 750000,
            'status_pesanan'   => 'diproses',
        ]);
        $this->assertEquals($user->id_user, $order->user->id_user);
        $this->assertTrue($user->kateringOrders->contains($order));

        // 7. KateringDetail
        $kateringDetail = KateringDetail::create([
            'id_katering'  => $order->id_katering,
            'id_menu'      => $menu->id_menu,
            'jumlah_boks'  => 50,
            'harga_satuan' => 30000,
            'subtotal'     => 1500000,
        ]);
        $this->assertEquals($order->id_katering, $kateringDetail->order->id_katering);
        $this->assertEquals($menu->id_menu, $kateringDetail->menu->id_menu);

        // 8. KategoriPengeluaran & Expense
        $katPengeluaran = KategoriPengeluaran::where('kode_kategori', 'bahan_pasar')->firstOrFail();
        $expense = Expense::create([
            'category'    => $katPengeluaran->kode_kategori,
            'amount'      => 250000,
            'note'        => 'Belanja cabai merah dan kelapa parut',
            'fund_source' => 'kas_tunai',
            'occurred_at' => now(),
            'created_by'  => $user->id_user,
        ]);
        $this->assertEquals($user->id_user, $expense->creator->id_user);
        $this->assertEquals($katPengeluaran->kode_kategori, $expense->kategoriMaster->kode_kategori);

        // 9. CmsBeranda
        $cmsBeranda = CmsBeranda::create([
            'hero_title'            => 'Masakan Padang Tiga Putri - Cita Rasa Otentik Minang',
            'jam_buka'              => '08:00 - 22:00 WIB',
            'no_whatsapp_reservasi' => '081234567890',
        ]);
        $this->assertDatabaseHas('tigaputri_md_cms_beranda', [
            'id_cms_beranda' => $cmsBeranda->id_cms_beranda,
        ]);

        // 10. CmsMenuFavorit
        $favorit = CmsMenuFavorit::create([
            'id_menu'       => $menu->id_menu,
            'urutan_tampil' => 1,
        ]);
        $this->assertEquals($menu->id_menu, $favorit->menu->id_menu);
        $this->assertTrue($menu->cmsMenuFavorits->contains($favorit));
    }
}
