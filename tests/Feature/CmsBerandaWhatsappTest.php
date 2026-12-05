<?php

namespace Tests\Feature;

use App\Models\CmsBeranda;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsBerandaWhatsappTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_or_update_cms(): void
    {
        $this->get(route('cms.index'))
            ->assertRedirect(route('login'));

        $this->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '81299887766',
        ])->assertRedirect(route('login'));
    }

    public function test_penjual_and_pelanggan_cannot_access_or_update_cms(): void
    {
        $penjual = User::factory()->create(['role' => 'penjual']);
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($penjual)->get(route('cms.index'))->assertForbidden();
        $this->actingAs($penjual)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '81299887766',
        ])->assertForbidden();

        $this->actingAs($pelanggan)->get(route('cms.index'))->assertForbidden();
        $this->actingAs($pelanggan)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '81299887766',
        ])->assertForbidden();
    }

    public function test_cms_displays_stored_number_without_62_or_0_prefix_and_updates_only_whatsapp_column(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $cms = CmsBeranda::create([
            'hero_title' => 'Judul Khusus Beranda',
            'foto_warung' => 'images/beranda/custom.jpg',
            'jam_buka' => '09.00 - 21.00 WIB',
            'no_whatsapp_reservasi' => '6282110154339',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('cms.index'))
            ->assertOk()
            ->assertSee('Nomor WhatsApp Reservasi')
            ->assertSee('+62')
            ->assertSee('value="82110154339"', false)
            ->assertSee('https://wa.me/6282110154339?text=', false);

        // Jika di database tersimpan awalan 0, input juga tetap tampil tanpa 0
        $cms->update(['no_whatsapp_reservasi' => '082110154339']);

        $this->actingAs($superAdmin)
            ->get(route('cms.index'))
            ->assertOk()
            ->assertSee('value="82110154339"', false);

        $response = $this->actingAs($superAdmin)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '812-9876-5432',
        ]);

        $response->assertRedirect(route('cms.index'));
        $response->assertSessionHas('success');

        $cms->refresh();
        $this->assertSame('6281298765432', $cms->no_whatsapp_reservasi);
        $this->assertSame('Judul Khusus Beranda', $cms->hero_title);
        $this->assertSame('images/beranda/custom.jpg', $cms->foto_warung);
        $this->assertSame('09.00 - 21.00 WIB', $cms->jam_buka);
    }

    public function test_various_indonesian_whatsapp_formats_are_cleaned_and_stored_with_62_prefix(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $inputs = [
            '081234567890' => '6281234567890',
            '6281234567891' => '6281234567891',
            '+62 812-3456-7892' => '6281234567892',
            '81234567893' => '6281234567893',
        ];

        foreach ($inputs as $input => $expectedStored) {
            $this->actingAs($superAdmin)
                ->put(route('cms.update'), ['no_whatsapp_reservasi' => $input])
                ->assertRedirect(route('cms.index'))
                ->assertSessionHasNoErrors();

            $this->assertSame($expectedStored, CmsBeranda::getActiveWhatsappNumber());
        }
    }

    public function test_whatsapp_validation_rules_and_indonesian_error_messages(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        // Kosong / hanya simbol
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => ''])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp reservasi wajib diisi.',
            ]);

        // Mengandung huruf / karakter tidak valid
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '812abc5678'])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp hanya boleh berisi angka.',
            ]);

        // Bukan diawali angka 8 (misal 7123456789 atau 02112345678)
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '7123456789'])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp harus diawali angka 8 setelah +62.',
            ]);

        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '02112345678'])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp harus diawali angka 8 setelah +62.',
            ]);

        // Kurang dari 9 digit setelah 62
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '81234567'])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp setelah +62 harus terdiri dari 9 sampai 12 digit.',
            ]);

        // Lebih dari 12 digit setelah 62
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '8123456789012'])
            ->assertSessionHasErrors([
                'no_whatsapp_reservasi' => 'Nomor WhatsApp setelah +62 harus terdiri dari 9 sampai 12 digit.',
            ]);

        // Batas bawah 9 digit dan batas atas 12 digit setelah 62 valid
        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '812345678'])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('62812345678', CmsBeranda::getActiveWhatsappNumber());

        $this->actingAs($superAdmin)
            ->put(route('cms.update'), ['no_whatsapp_reservasi' => '812345678901'])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('62812345678901', CmsBeranda::getActiveWhatsappNumber());
    }

    public function test_updated_whatsapp_number_appears_immediately_on_public_home_and_admin_dashboard(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $penjual = User::factory()->create(['role' => 'penjual']);

        $this->actingAs($superAdmin)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '0857-1122-3344',
        ])->assertRedirect(route('cms.index'));

        $expectedPrefix = 'https://wa.me/6285711223344?text=';

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee($expectedPrefix, false);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($expectedPrefix, false);

        $this->actingAs($penjual)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($expectedPrefix, false);

        // Pastikan tidak di-cache: ubah lagi dan langsung cek halaman
        $this->actingAs($superAdmin)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '81199887766',
        ])->assertRedirect(route('cms.index'));

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('https://wa.me/6281199887766?text=', false)
            ->assertDontSee($expectedPrefix, false);
    }

    public function test_rerunning_database_seeder_does_not_overwrite_updated_whatsapp_number(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('role', 'super_admin')->firstOrFail();

        $this->actingAs($superAdmin)->put(route('cms.update'), [
            'no_whatsapp_reservasi' => '819-7766-5544',
        ])->assertRedirect(route('cms.index'));

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('6281977665544', CmsBeranda::getActiveWhatsappNumber());
        $this->assertSame(1, CmsBeranda::count());
    }
}
