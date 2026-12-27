<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman utama mengarahkan tamu ke login dan pengguna terautentikasi ke dashboard.
     */
    public function test_halaman_utama_mengarahkan_ke_login_untuk_tamu(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_pengguna_terautentikasi_diarahkan_ke_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect('/dashboard');
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
