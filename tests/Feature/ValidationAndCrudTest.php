<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Validaciones (Form Requests) y CRUD de usuarios y fuentes de datos. */
class ValidationAndCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function source(): DataSource
    {
        return DataSource::create(['name' => 'Demo', 'host' => 'localhost', 'port' => 3306, 'database' => 'x', 'username' => 'u', 'password' => 'p', 'is_active' => true]);
    }

    public function test_pregunta_demasiado_corta_se_rechaza_con_422(): void
    {
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'ab'])
            ->assertStatus(422)->assertJsonValidationErrors('question');
    }

    public function test_enfoque_inexistente_se_rechaza(): void
    {
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'cuantos clientes hay', 'approach' => 'magico'])
            ->assertStatus(422)->assertJsonValidationErrors('approach');
    }

    public function test_validar_sql_exige_fuente_y_sql(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/ajax/sql/validate', [])
            ->assertStatus(422)->assertJsonValidationErrors(['data_source_id', 'sql']);
    }

    public function test_admin_crea_usuario_y_asigna_fuentes(): void
    {
        $s = $this->source();

        $this->actingAs($this->admin())->post('/admin/users', [
            'name' => 'Ana', 'email' => 'ana@x.test', 'password' => 'Clave12345', 'role' => 'analyst', 'is_active' => 1, 'sources' => [$s->id],
        ])->assertRedirect('/admin/users');

        $ana = User::where('email', 'ana@x.test')->firstOrFail();
        $this->assertSame('analyst', $ana->role);
        $this->assertTrue($ana->dataSources()->whereKey($s->id)->exists());
        $this->assertTrue(Hash::check('Clave12345', $ana->password));
    }

    public function test_usuario_con_clave_debil_o_correo_repetido_falla(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@x.test', 'password' => '1234', 'role' => 'analyst'])
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', ['name' => 'Y', 'email' => $admin->email, 'password' => 'Clave12345', 'role' => 'analyst'])
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)->post('/admin/users', ['name' => 'Z', 'email' => 'z@x.test', 'password' => 'Clave12345', 'role' => 'superadmin'])
            ->assertSessionHasErrors('role');
    }

    public function test_editar_usuario_sin_clave_conserva_la_actual(): void
    {
        $user = User::factory()->create(['role' => 'analyst', 'password' => 'Original123']);

        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", [
            'name' => 'Nombre nuevo', 'email' => $user->email, 'password' => '', 'role' => 'analyst', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $user->refresh();
        $this->assertSame('Nombre nuevo', $user->name);
        $this->assertTrue(Hash::check('Original123', $user->password));
    }

    public function test_analista_no_puede_crear_usuarios(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'analyst']))
            ->post('/admin/users', ['name' => 'X', 'email' => 'x@x.test', 'password' => 'Clave12345', 'role' => 'admin'])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@x.test']);
    }

    public function test_crud_de_fuentes_de_datos(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/sources', [
            'name' => 'Ventas 2026', 'host' => 'db', 'port' => 3306, 'database' => 'ventas', 'username' => 'ro', 'password' => 'secreta', 'is_active' => 1,
        ])->assertRedirect();

        $s = DataSource::where('name', 'Ventas 2026')->firstOrFail();
        $this->assertSame('mysql', $s->driver);

        // Editar con la contraseña en blanco no la borra
        $this->actingAs($admin)->put("/admin/sources/{$s->id}", [
            'name' => 'Ventas 2026', 'host' => 'db', 'port' => 3307, 'database' => 'ventas', 'username' => 'ro', 'password' => '', 'is_active' => 1,
        ])->assertRedirect();
        $s->refresh();
        $this->assertSame(3307, (int) $s->port);
        $this->assertSame('secreta', $s->password);

        $this->actingAs($admin)->delete("/admin/sources/{$s->id}")->assertRedirect('/admin/sources');
        $this->assertDatabaseMissing('data_sources', ['id' => $s->id]);
    }

    public function test_fuente_con_servidor_o_base_invalidos_falla(): void
    {
        $this->actingAs($this->admin())->post('/admin/sources', [
            'name' => 'Mala', 'host' => 'host; DROP', 'port' => 99999, 'database' => 'db name', 'username' => 'u',
        ])->assertSessionHasErrors(['host', 'port', 'database']);
        $this->assertDatabaseMissing('data_sources', ['name' => 'Mala']);
    }
}
