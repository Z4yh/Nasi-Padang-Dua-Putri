<?php

namespace Tests\Feature;

use App\Models\CmsBeranda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsBerandaContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_update_foto_hero_title_and_jam_buka(): void
    {
        Storage::fake('public');

        $penjual = User::factory()->create(['role' => 'penjual']);
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        // Guest diarahkan ke login
        $this->put(route('cms.hero-title.update'), ['hero_title' => 'Judul Baru'])
            ->assertRedirect(route('login'));
        $this->put(route('cms.jam-buka.update'), ['jam_buka' => '09.00 - 21.00'])
            ->assertRedirect(route('login'));
        $this->put(route('cms.foto-warung.update'), [
            'foto_warung' => UploadedFile::fake()->image('warung.jpg'),
        ])->assertRedirect(route('login'));

        // Penjual & pelanggan ditolak 403
        foreach ([$penjual, $pelanggan] as $user) {
            $this->actingAs($user)
                ->put(route('cms.hero-title.update'), ['hero_title' => 'Judul Baru'])
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('cms.jam-buka.update'), ['jam_buka' => '09.00 - 21.00'])
                ->assertForbidden();

            $this->actingAs($user)
                ->put(route('cms.foto-warung.update'), [
                    'foto_warung' => UploadedFile::fake()->image('warung.jpg'),
                ])
                ->assertForbidden();
        }
    }

    public function test_cms_page_displays_all_four_setting_cards_and_edit_modals(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        CmsBeranda::create([
            'hero_title' => 'Citarasa Minang Spesial',
            'foto_warung' => null,
            'jam_buka' => '08.30 - 21.30 WIB',
            'no_whatsapp_reservasi' => '6281234567890',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('cms.index'))
            ->assertOk()
            ->assertSee('Nomor WhatsApp Reservasi')
            ->assertSee('Foto Warung')
            ->assertSee('Judul Utama Beranda')
            ->assertSee('Jam Buka')
            ->assertSee('Citarasa Minang Spesial')
            ->assertSee('08.30 - 21.30 WIB')
            ->assertSee('+6281234567890')
            ->assertSee('Edit Nomor WhatsApp Reservasi')
            ->assertSee('Edit Foto Warung')
            ->assertSee('Edit Judul Utama Beranda')
            ->assertSee('Edit Jam Buka');
    }

    public function test_foto_warung_validation_and_old_uploaded_file_deletion(): void
    {
        Storage::fake('public');

        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $cms = CmsBeranda::create([
            'hero_title' => 'Judul Tetap',
            'foto_warung' => 'images/beranda/warung.jpg',
            'jam_buka' => '09.00 - 21.00',
            'no_whatsapp_reservasi' => '6281111222233',
        ]);

        // Gagal: bukan gambar / format tidak diizinkan
        $this->actingAs($superAdmin)
            ->put(route('cms.foto-warung.update'), [
                'foto_warung' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto_warung');

        // Gagal: melebihi 2 MB (2048 KB)
        $this->actingAs($superAdmin)
            ->put(route('cms.foto-warung.update'), [
                'foto_warung' => UploadedFile::fake()->image('besar.jpg')->size(2500),
            ])
            ->assertSessionHasErrors('foto_warung');

        // Upload pertama: mengganti nilai bawaan proyek (tidak boleh menghapus aset non-upload)
        $firstFile = UploadedFile::fake()->image('warung-1.webp', 800, 600)->size(500);
        $this->actingAs($superAdmin)
            ->put(route('cms.foto-warung.update'), ['foto_warung' => $firstFile])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $cms->refresh();
        $firstPath = $cms->foto_warung;
        $this->assertNotNull($firstPath);
        $this->assertStringStartsWith('beranda/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        // Kolom lain tidak tertimpa
        $this->assertSame('Judul Tetap', $cms->hero_title);
        $this->assertSame('09.00 - 21.00', $cms->jam_buka);
        $this->assertSame('6281111222233', $cms->no_whatsapp_reservasi);

        // Upload kedua: file upload lama harus terhapus
        $secondFile = UploadedFile::fake()->image('warung-2.jpg', 800, 600)->size(600);
        $this->actingAs($superAdmin)
            ->put(route('cms.foto-warung.update'), ['foto_warung' => $secondFile])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $cms->refresh();
        $secondPath = $cms->foto_warung;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Cek foto tampil di beranda publik dan dashboard
        $expectedUrl = Storage::disk('public')->url($secondPath);
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee($expectedUrl, false);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($expectedUrl, false);
    }

    public function test_hero_title_validation_update_and_home_rendering(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $cms = CmsBeranda::create([
            'hero_title' => 'Judul Awal',
            'foto_warung' => 'beranda/awal.jpg',
            'jam_buka' => '08.00 - 22.00',
            'no_whatsapp_reservasi' => '6281234567890',
        ]);

        // Wajib diisi
        $this->actingAs($superAdmin)
            ->put(route('cms.hero-title.update'), ['hero_title' => ''])
            ->assertSessionHasErrors('hero_title');

        // Maksimal 150 karakter
        $this->actingAs($superAdmin)
            ->put(route('cms.hero-title.update'), ['hero_title' => str_repeat('A', 151)])
            ->assertSessionHasErrors('hero_title');

        // Simpan valid tanpa menimpa kolom lain
        $newTitle = 'Kelezatan Asli Ranah Minang Sejak 2009';
        $this->actingAs($superAdmin)
            ->put(route('cms.hero-title.update'), ['hero_title' => $newTitle])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $cms->refresh();
        $this->assertSame($newTitle, $cms->hero_title);
        $this->assertSame('beranda/awal.jpg', $cms->foto_warung);
        $this->assertSame('08.00 - 22.00', $cms->jam_buka);
        $this->assertSame('6281234567890', $cms->no_whatsapp_reservasi);

        $this->get(route('beranda'))->assertOk()->assertSee($newTitle);
        $this->actingAs($superAdmin)->get(route('dashboard'))->assertOk()->assertSee($newTitle);
    }

    public function test_jam_buka_validation_update_and_home_rendering(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $cms = CmsBeranda::create([
            'hero_title' => 'Judul Tetap',
            'foto_warung' => 'beranda/awal.jpg',
            'jam_buka' => '08.00 - 22.00',
            'no_whatsapp_reservasi' => '6281234567890',
        ]);

        // Wajib diisi
        $this->actingAs($superAdmin)
            ->put(route('cms.jam-buka.update'), ['jam_buka' => ''])
            ->assertSessionHasErrors('jam_buka');

        // Maksimal 100 karakter
        $this->actingAs($superAdmin)
            ->put(route('cms.jam-buka.update'), ['jam_buka' => str_repeat('9', 101)])
            ->assertSessionHasErrors('jam_buka');

        // Simpan valid tanpa menimpa kolom lain
        $newHours = '09.30 - 21.30 WIB';
        $this->actingAs($superAdmin)
            ->put(route('cms.jam-buka.update'), ['jam_buka' => $newHours])
            ->assertRedirect(route('cms.index'))
            ->assertSessionHasNoErrors();

        $cms->refresh();
        $this->assertSame($newHours, $cms->jam_buka);
        $this->assertSame('Judul Tetap', $cms->hero_title);
        $this->assertSame('beranda/awal.jpg', $cms->foto_warung);
        $this->assertSame('6281234567890', $cms->no_whatsapp_reservasi);

        $this->get(route('beranda'))->assertOk()->assertSee($newHours);
        $this->actingAs($superAdmin)->get(route('dashboard'))->assertOk()->assertSee($newHours);
    }

    public function test_beranda_uses_fallbacks_when_cms_table_is_empty(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->assertSame(0, CmsBeranda::count());

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Citarasa Minang Autentik &amp; Legendaris', false)
            ->assertSee('08.00 - 22.00')
            ->assertSee('WIB (Tanpa Libur)')
            ->assertSee('https://wa.me/6281234567890?text=', false);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Citarasa Minang Autentik &amp; Legendaris', false)
            ->assertSee('08.00 - 22.00')
            ->assertSee('https://wa.me/6281234567890?text=', false);
    }

    public function test_validation_failure_reopens_the_matching_modal_with_old_input(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->from(route('cms.index'))
            ->followingRedirects()
            ->put(route('cms.hero-title.update'), ['hero_title' => str_repeat('X', 151)])
            ->assertOk()
            ->assertSee("activeModal: 'hero_title'", false)
            ->assertSee('Judul utama beranda maksimal 150 karakter.')
            ->assertSee(str_repeat('X', 151));
    }
}
