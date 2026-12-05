<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonfirmasiLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_memuat_popup_konfirmasi_logout_dan_loading_ringkas(): void
    {
        foreach (['master_admin' => '/masteradmin', 'admin' => '/admin/dashboard'] as $role => $url) {
            $peran = Role::firstOrCreate(['nama_role' => $role], ['deskripsi' => $role]);
            $pengguna = User::factory()->create(['role' => $role, 'role_id' => $peran->id]);

            $this->actingAs($pengguna)->get($url)
                ->assertOk()
                ->assertSee('id="dialog-konfirmasi-logout"', false)
                ->assertSee('Yakin keluar dari akun?')
                ->assertSee('id="nav-network-status"', false)
                ->assertSee('window.pengukurJaringan = ', false)
                ->assertDontSee('nav-loading-subtitle', false);
        }
    }
}
