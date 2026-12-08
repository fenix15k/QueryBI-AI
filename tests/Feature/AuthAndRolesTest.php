<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_invitado_es_redirigido_al_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $user = User::factory()->create(['email' => 'a@x.test', 'password' => 'Secreta123', 'role' => 'analyst']);

        $this->post('/login', ['email' => 'a@x.test', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'a@x.test', 'password' => 'Secreta123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_usuario_desactivado_no_puede_entrar(): void
    {
        User::factory()->create(['email' => 'b@x.test', 'password' => 'Secreta123', 'is_active' => false]);
        $this->post('/login', ['email' => 'b@x.test', 'password' => 'Secreta123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_analista_no_accede_a_la_administracion(): void
    {
        $analyst = User::factory()->create(['role' => 'analyst']);
        foreach (['/admin/users', '/admin/sources', '/admin/experiments', '/admin/auditoria'] as $url) {
            $this->actingAs($analyst)->get($url)->assertForbidden();
        }
    }

    public function test_administrador_accede_a_la_administracion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['/admin/users', '/admin/sources', '/admin/experiments', '/admin/auditoria', '/reportes', '/dashboard'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_el_registro_publico_siempre_crea_analista(): void
    {
        $this->post('/registro', [
            'name' => 'Nuevo', 'email' => 'nuevo@x.test', 'password' => 'Clave12345', 'password_confirmation' => 'Clave12345',
            'role' => 'admin', // intento de escalada de privilegios
        ])->assertRedirect('/dashboard');

        $this->assertSame('analyst', User::where('email', 'nuevo@x.test')->value('role'));
    }

    public function test_contrasena_debil_es_rechazada(): void
    {
        $this->post('/registro', ['name' => 'N', 'email' => 'n@x.test', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors('password');
    }

    public function test_no_se_puede_degradar_al_ultimo_administrador(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'analyst', 'is_active' => 1,
        ])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_no_se_puede_eliminar_la_propia_cuenta(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_el_token_de_api_solo_se_guarda_como_hash(): void
    {
        $user = User::factory()->create();
        $resp = $this->actingAs($user)->post('/perfil/token');
        $plain = session('new_token');

        $this->assertStringStartsWith('qbi_', $plain);
        $stored = $user->fresh()->api_token_hash;
        $this->assertSame(hash('sha256', $plain), $stored);
        $this->assertNotSame($plain, $stored);
    }

    public function test_las_acciones_quedan_auditadas(): void
    {
        User::factory()->create(['email' => 'c@x.test', 'password' => 'Secreta123']);
        $this->post('/login', ['email' => 'c@x.test', 'password' => 'Secreta123']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);
    }
}
