<?php

namespace Tests\Feature;

use App\Models\CmsBeranda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
        ]);
    }

    public function test_halaman_cms_hanya_dapat_diakses_oleh_super_admin(): void
    {
        $this->get(route('cms.index'))->assertRedirect(route('login'));

        $penjual = User::factory()->create(['role' => 'penjual']);
        $this->actingAs($penjual)->get(route('cms.index'))->assertStatus(403);

        $pelanggan = User::factory()->create(['role' => 'pelanggan']);
        $this->actingAs($pelanggan)->get(route('cms.index'))->assertStatus(403);

        $response = $this->actingAs($this->superAdmin)->get(route('cms.index'));
        $response->assertStatus(200);
        $response->assertSee('Kontrol Tampilan Beranda Tamu');
        $response->assertSee('max-w-7xl');
        $response->assertSee('lg:grid-cols-2');
        $response->assertSee('ShopeeFood');
        $response->assertSee('name="shopeefood_url"', false);
        $response->assertSee('name="shopeefood_aktif"', false);
        $response->assertSee('placeholder="https://shopee.co.id/..."', false);
    }

    public function test_super_admin_dapat_menyimpan_url_dan_status_aktif_shopeefood(): void
    {
        $shopeeUrl = 'https://shopee.co.id/universal-link/now-food/shop/12345';

        $response = $this->actingAs($this->superAdmin)->put(route('cms.update'), [
            'hero_title' => 'Citarasa Minang Autentik & Legendaris',
            'hero_subtitle' => 'Narasi singkat beranda.',
            'gofood_aktif' => '1',
            'gofood_url' => 'https://gofood.co.id/tiga-putri',
            'grabfood_aktif' => '1',
            'grabfood_url' => 'https://food.grab.com/tiga-putri',
            'shopeefood_aktif' => '1',
            'shopeefood_url' => $shopeeUrl,
            'jam_buka' => '08.00 - 22.00 WIB',
            'no_whatsapp_reservasi' => '0812-8923-4411',
            'google_maps_url' => 'https://maps.google.com',
        ]);

        $response->assertRedirect(route('cms.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tigaputri_md_cms_beranda', [
            'gofood_aktif' => true,
            'gofood_url' => 'https://gofood.co.id/tiga-putri',
            'grabfood_aktif' => true,
            'grabfood_url' => 'https://food.grab.com/tiga-putri',
            'shopeefood_aktif' => true,
            'shopeefood_url' => $shopeeUrl,
        ]);

        // Nilai tersimpan ikut terisi saat halaman dibuka kembali
        $cmsPage = $this->actingAs($this->superAdmin)->get(route('cms.index'));
        $cmsPage->assertStatus(200);
        $cmsPage->assertSee('value="' . $shopeeUrl . '"', false);
        $cmsPage->assertSee('shopeefoodAktif: true', false);
    }

    public function test_url_shopeefood_bersifat_opsional(): void
    {
        $response = $this->actingAs($this->superAdmin)->put(route('cms.update'), [
            'hero_title' => 'Citarasa Minang Autentik & Legendaris',
            'gofood_aktif' => '1',
            'gofood_url' => 'https://gofood.co.id',
            'grabfood_aktif' => '1',
            'grabfood_url' => 'https://food.grab.com',
            'shopeefood_aktif' => '0',
            'shopeefood_url' => '',
            'jam_buka' => '08.00 - 22.00 WIB',
            'no_whatsapp_reservasi' => '0812-8923-4411',
        ]);

        $response->assertRedirect(route('cms.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tigaputri_md_cms_beranda', [
            'shopeefood_aktif' => false,
            'shopeefood_url' => null,
        ]);
    }

    public function test_validasi_menolak_url_shopeefood_tidak_valid_dan_terlalu_panjang(): void
    {
        // Format URL tidak valid
        $invalidResponse = $this->actingAs($this->superAdmin)
            ->from(route('cms.index'))
            ->put(route('cms.update'), [
                'hero_title' => 'Citarasa Minang Autentik',
                'gofood_aktif' => '1',
                'gofood_url' => 'https://gofood.co.id',
                'grabfood_aktif' => '1',
                'grabfood_url' => 'https://food.grab.com',
                'shopeefood_aktif' => '1',
                'shopeefood_url' => 'bukan-url-valid',
                'jam_buka' => '08.00 - 22.00 WIB',
                'no_whatsapp_reservasi' => '0812-8923-4411',
            ]);

        $invalidResponse->assertRedirect(route('cms.index'));
        $invalidResponse->assertSessionHasErrors(['shopeefood_url']);
        $this->assertStringContainsString(
            'Format URL ShopeeFood tidak valid',
            session('errors')->first('shopeefood_url')
        );

        // Old value tetap terisi pada halaman setelah validasi gagal
        $reopened = $this->actingAs($this->superAdmin)->get(route('cms.index'));
        $reopened->assertSee('value="bukan-url-valid"', false);
        $reopened->assertSee('shopeefoodAktif: true', false);

        // Panjang URL melebihi 255 karakter
        $tooLongUrl = 'https://shopee.co.id/' . str_repeat('a', 240);
        $tooLongResponse = $this->actingAs($this->superAdmin)
            ->from(route('cms.index'))
            ->put(route('cms.update'), [
                'hero_title' => 'Citarasa Minang Autentik',
                'gofood_aktif' => '1',
                'gofood_url' => 'https://gofood.co.id',
                'grabfood_aktif' => '1',
                'grabfood_url' => 'https://food.grab.com',
                'shopeefood_aktif' => '1',
                'shopeefood_url' => $tooLongUrl,
                'jam_buka' => '08.00 - 22.00 WIB',
                'no_whatsapp_reservasi' => '0812-8923-4411',
            ]);

        $tooLongResponse->assertRedirect(route('cms.index'));
        $tooLongResponse->assertSessionHasErrors(['shopeefood_url']);
        $this->assertStringContainsString(
            'maksimal 255 karakter',
            session('errors')->first('shopeefood_url')
        );
    }

    public function test_toggle_shopeefood_memengaruhi_tampil_tidaknya_tombol_di_beranda_publik_dan_admin(): void
    {
        $shopeeUrl = 'https://shopee.co.id/universal-link/now-food/shop/777';

        $beranda = CmsBeranda::create([
            'hero_title' => 'Citarasa Minang Autentik',
            'gofood_aktif' => true,
            'gofood_url' => 'https://gofood.co.id/tiga-putri',
            'grabfood_aktif' => true,
            'grabfood_url' => 'https://food.grab.com/tiga-putri',
            'shopeefood_aktif' => false,
            'shopeefood_url' => $shopeeUrl,
            'jam_buka' => '08.00 - 22.00 WIB',
            'no_whatsapp_reservasi' => '0812-8923-4411',
        ]);

        // 1. Saat nonaktif: tombol ShopeeFood tidak tampil & grid 2 kolom di beranda publik + admin
        $publicInactive = $this->get(route('beranda'));
        $publicInactive->assertStatus(200);
        $publicInactive->assertSee('https://gofood.co.id/tiga-putri');
        $publicInactive->assertSee('https://food.grab.com/tiga-putri');
        $publicInactive->assertDontSee($shopeeUrl);
        $publicInactive->assertDontSee('Shopee-Food-Logo.png');
        $publicInactive->assertDontSee('ShopeeFood');
        $publicInactive->assertSee('grid-cols-1 sm:grid-cols-2');

        $adminInactive = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $adminInactive->assertStatus(200);
        $adminInactive->assertDontSee($shopeeUrl);
        $adminInactive->assertDontSee('Shopee-Food-Logo.png');
        $adminInactive->assertDontSee('ShopeeFood');
        $adminInactive->assertSee('grid-cols-1 sm:grid-cols-2');

        // 2. Aktifkan via endpoint CMS update
        $this->actingAs($this->superAdmin)->put(route('cms.update'), [
            'hero_title' => $beranda->hero_title,
            'gofood_aktif' => '1',
            'gofood_url' => $beranda->gofood_url,
            'grabfood_aktif' => '1',
            'grabfood_url' => $beranda->grabfood_url,
            'shopeefood_aktif' => '1',
            'shopeefood_url' => $shopeeUrl,
            'jam_buka' => $beranda->jam_buka,
            'no_whatsapp_reservasi' => $beranda->no_whatsapp_reservasi,
        ])->assertRedirect(route('cms.index'));

        // 3. Saat aktif: tombol ShopeeFood tampil dengan logo & URL CMS, grid menyesuaikan menjadi 3 kolom
        $publicActive = $this->get(route('beranda'));
        $publicActive->assertStatus(200);
        $publicActive->assertSee($shopeeUrl);
        $publicActive->assertSee('images/logo/Shopee-Food-Logo.png');
        $publicActive->assertSee('Logo ShopeeFood');
        $publicActive->assertSee('ShopeeFood');
        $publicActive->assertSee('grid-cols-1 sm:grid-cols-3');

        $adminActive = $this->actingAs($this->superAdmin)->get(route('dashboard'));
        $adminActive->assertStatus(200);
        $adminActive->assertSee($shopeeUrl);
        $adminActive->assertSee('images/logo/Shopee-Food-Logo.png');
        $adminActive->assertSee('Logo ShopeeFood');
        $adminActive->assertSee('ShopeeFood');
        $adminActive->assertSee('grid-cols-1 sm:grid-cols-3');
    }
}
