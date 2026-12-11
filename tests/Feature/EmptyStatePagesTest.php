<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmptyStatePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_katering_pages_render_with_empty_database(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);

        foreach (['semua', 'terdekat', 'selesai', 'arsip'] as $tab) {
            $this->actingAs($kasir)
                ->get(route('katering.index', ['tab' => $tab]))
                ->assertStatus(200);
        }

        $this->actingAs($kasir)
            ->get(route('katering.index'))
            ->assertStatus(200)
            ->assertSee('Belum ada pesanan katering pada tab ini.')
            ->assertDontSee('#ORD-081');
    }

    public function test_admin_pages_render_with_empty_database(): void
    {
        $kasir = User::factory()->create(['role' => 'kasir']);
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($kasir)->get(route('kasir.index'))->assertStatus(200);
        $this->actingAs($kasir)->get(route('menu.index'))->assertStatus(200);

        $this->actingAs($pemilik)->get(route('riwayat.index'))->assertStatus(200);
        $this->actingAs($pemilik)->get(route('keuangan.index'))->assertStatus(200);

        $this->actingAs($superAdmin)->get(route('kelola-akun.index'))->assertStatus(200);
        $this->actingAs($superAdmin)->get(route('cms.index'))->assertStatus(200);
    }
}
