<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\Experiment;
use App\Models\ExperimentCase;
use App\Models\ExperimentRun;
use App\Models\Query;
use App\Models\SchemaColumn;
use App\Models\SchemaTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Operaciones que completan el CRUD (borrar consultas, editar experimentos, editar perfil)
 * y validaciones centralizadas en Form Requests.
 */
class CrudCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function source(string $name = 'Demo'): DataSource
    {
        return DataSource::create(['name' => $name, 'host' => 'localhost', 'port' => 3306, 'database' => 'x', 'username' => 'u', 'password' => 'p', 'is_active' => true]);
    }

    private function query(User $user, DataSource $s, array $extra = []): Query
    {
        return Query::create($extra + ['user_id' => $user->id, 'data_source_id' => $s->id, 'question' => 'cuantos clientes hay', 'approach' => 'schema_full', 'status' => 'success']);
    }

    private function experiment(DataSource $s, array $extra = []): Experiment
    {
        return Experiment::create($extra + [
            'name' => 'Exp de prueba', 'research_question' => '¿Mejora el esquema la precisión?', 'data_source_id' => $s->id,
            'approaches' => ['baseline', 'schema_full'], 'temperature' => 0,
        ]);
    }

    // ── Historial: eliminar consultas ────────────────────────────────────────

    public function test_el_autor_elimina_su_consulta_del_historial(): void
    {
        $user = User::factory()->create(['role' => 'analyst']);
        $q = $this->query($user, $this->source());

        $this->actingAs($user)->delete("/historial/{$q->id}")->assertRedirect('/historial');
        $this->assertDatabaseMissing('queries', ['id' => $q->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'query.deleted', 'entity_id' => $q->id]);
    }

    public function test_un_analista_no_puede_eliminar_la_consulta_de_otro(): void
    {
        $owner = User::factory()->create(['role' => 'analyst']);
        $other = User::factory()->create(['role' => 'analyst']);
        $q = $this->query($owner, $this->source());

        $this->actingAs($other)->delete("/historial/{$q->id}")->assertForbidden();
        $this->assertDatabaseHas('queries', ['id' => $q->id]);
    }

    public function test_el_administrador_puede_eliminar_cualquier_consulta(): void
    {
        $q = $this->query(User::factory()->create(['role' => 'analyst']), $this->source());

        $this->actingAs($this->admin())->delete("/historial/{$q->id}")->assertRedirect('/historial');
        $this->assertDatabaseMissing('queries', ['id' => $q->id]);
    }

    public function test_al_eliminar_una_consulta_su_seguimiento_conserva_el_registro(): void
    {
        $user = User::factory()->create(['role' => 'analyst']);
        $s = $this->source();
        $parent = $this->query($user, $s);
        $child = $this->query($user, $s, ['parent_id' => $parent->id, 'question' => 'y por ciudad']);

        $this->actingAs($user)->delete("/historial/{$parent->id}");
        $this->assertNull($child->fresh()->parent_id);
    }

    public function test_valoracion_invalida_se_rechaza(): void
    {
        $user = User::factory()->create(['role' => 'analyst']);
        $q = $this->query($user, $this->source());

        $this->actingAs($user)->postJson("/historial/{$q->id}/valoracion", ['feedback' => 'quizas'])
            ->assertStatus(422)->assertJsonValidationErrors('feedback');
        $this->actingAs($user)->postJson("/historial/{$q->id}/valoracion", ['feedback' => 'correct'])->assertOk();
    }

    // ── Perfil ───────────────────────────────────────────────────────────────

    public function test_el_usuario_actualiza_su_nombre_y_correo(): void
    {
        $user = User::factory()->create(['role' => 'analyst']);

        $this->actingAs($user)->put('/perfil', ['name' => 'María Pérez-Ñ', 'email' => 'maria@x.test'])->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('María Pérez-Ñ', $user->name);
        $this->assertSame('maria@x.test', $user->email);
    }

    public function test_el_perfil_rechaza_correo_repetido_y_nombres_con_numeros_o_html(): void
    {
        $other = User::factory()->create(['email' => 'ocupado@x.test']);
        $user = User::factory()->create(['role' => 'analyst']);

        $this->actingAs($user)->put('/perfil', ['name' => 'Ana', 'email' => 'ocupado@x.test'])->assertSessionHasErrors('email');
        $this->actingAs($user)->put('/perfil', ['name' => 'Ana 123', 'email' => 'ana@x.test'])->assertSessionHasErrors('name');
        $this->actingAs($user)->put('/perfil', ['name' => '<script>x</script>', 'email' => 'ana@x.test'])->assertSessionHasErrors('name');
    }

    public function test_el_perfil_no_permite_auto_asignarse_el_rol_de_administrador(): void
    {
        $user = User::factory()->create(['role' => 'analyst']);

        $this->actingAs($user)->put('/perfil', ['name' => 'Ana', 'email' => $user->email, 'role' => 'admin', 'is_active' => 0]);
        $this->assertSame('analyst', $user->fresh()->role);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_cambio_de_clave_exige_una_distinta_y_no_mas_de_72_caracteres(): void
    {
        $user = User::factory()->create(['password' => 'Original123']);

        $this->actingAs($user)->put('/perfil/password', ['current_password' => 'Original123', 'password' => 'Original123', 'password_confirmation' => 'Original123'])
            ->assertSessionHasErrors('password');

        $largo = 'A1'.str_repeat('a', 80);
        $this->actingAs($user)->put('/perfil/password', ['current_password' => 'Original123', 'password' => $largo, 'password_confirmation' => $largo])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)->put('/perfil/password', ['current_password' => 'Original123', 'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Nueva12345', $user->fresh()->password));
    }

    public function test_el_registro_publico_rechaza_nombres_invalidos_y_claves_largas(): void
    {
        $this->post('/registro', ['name' => 'R2D2', 'email' => 'r@x.test', 'password' => 'Clave12345', 'password_confirmation' => 'Clave12345'])
            ->assertSessionHasErrors('name');

        $largo = 'A1'.str_repeat('b', 80);
        $this->post('/registro', ['name' => 'Rosa', 'email' => 'r@x.test', 'password' => $largo, 'password_confirmation' => $largo])
            ->assertSessionHasErrors('password');
    }

    public function test_el_inicio_de_sesion_rechaza_un_correo_mal_formado(): void
    {
        $this->post('/login', ['email' => 'no-es-un-correo', 'password' => 'lo-que-sea'])->assertSessionHasErrors('email');
    }

    // ── Experimentos: crear, editar, eliminar ───────────────────────────────

    public function test_admin_crea_edita_y_elimina_un_experimento(): void
    {
        $admin = $this->admin();
        $s = $this->source();

        $this->actingAs($admin)->post('/admin/experiments', [
            'name' => 'Efecto del esquema', 'research_question' => '¿Mejora el contexto la precisión?', 'data_source_id' => $s->id,
            'approaches' => ['schema_full', 'baseline'], 'temperature' => 0,
        ])->assertRedirect();

        $e = Experiment::where('name', 'Efecto del esquema')->firstOrFail();
        $this->assertSame(['baseline', 'schema_full'], $e->approaches); // orden canónico: la línea base primero

        $this->actingAs($admin)->get("/admin/experiments/{$e->id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/experiments/{$e->id}", [
            'name' => 'Efecto del esquema v2', 'research_question' => '¿Mejora el contexto la precisión del SQL?', 'data_source_id' => $s->id,
            'approaches' => ['baseline', 'schema_full', 'schema_fewshot'], 'temperature' => 0.2,
        ])->assertRedirect("/admin/experiments/{$e->id}");
        $this->assertSame('Efecto del esquema v2', $e->fresh()->name);
        $this->assertCount(3, $e->fresh()->approaches);

        $this->actingAs($admin)->delete("/admin/experiments/{$e->id}")->assertRedirect('/admin/experiments');
        $this->assertDatabaseMissing('experiments', ['id' => $e->id]);
    }

    public function test_experimento_con_un_solo_enfoque_o_nombre_repetido_falla(): void
    {
        $admin = $this->admin();
        $s = $this->source();
        $this->experiment($s, ['name' => 'Repetido']);

        $base = ['research_question' => '¿Mejora el contexto la precisión?', 'data_source_id' => $s->id, 'temperature' => 0];

        $this->actingAs($admin)->post('/admin/experiments', $base + ['name' => 'Nuevo', 'approaches' => ['baseline']])
            ->assertSessionHasErrors('approaches');
        $this->actingAs($admin)->post('/admin/experiments', $base + ['name' => 'Repetido', 'approaches' => ['baseline', 'schema_full']])
            ->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/admin/experiments', $base + ['name' => 'Temp', 'approaches' => ['baseline', 'schema_full'], 'temperature' => 3])
            ->assertSessionHasErrors('temperature');
    }

    public function test_con_ejecuciones_no_se_pueden_cambiar_enfoques_pero_si_el_texto(): void
    {
        $admin = $this->admin();
        $s = $this->source();
        $e = $this->experiment($s);
        $c = ExperimentCase::create(['experiment_id' => $e->id, 'question' => '¿Cuántos clientes hay?', 'expected_sql' => 'SELECT COUNT(*) FROM clientes']);
        ExperimentRun::create(['experiment_id' => $e->id, 'experiment_case_id' => $c->id, 'approach' => 'baseline']);

        $payload = ['name' => $e->name, 'research_question' => $e->research_question, 'data_source_id' => $s->id, 'approaches' => ['baseline', 'schema_full'], 'temperature' => 0];

        $this->actingAs($admin)->put("/admin/experiments/{$e->id}", array_merge($payload, ['approaches' => ['baseline', 'schema_basic']]))
            ->assertSessionHasErrors('approaches');
        $this->assertSame(['baseline', 'schema_full'], $e->fresh()->approaches);

        $this->actingAs($admin)->put("/admin/experiments/{$e->id}", array_merge($payload, ['hypothesis' => 'El esquema mejora la precisión.']))
            ->assertSessionHasNoErrors();
        $this->assertSame('El esquema mejora la precisión.', $e->fresh()->hypothesis);
    }

    public function test_un_analista_no_puede_editar_experimentos(): void
    {
        $e = $this->experiment($this->source());

        $this->actingAs(User::factory()->create(['role' => 'analyst']))->get("/admin/experiments/{$e->id}/edit")->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'analyst']))->put("/admin/experiments/{$e->id}", ['name' => 'Hack'])->assertForbidden();
    }

    // ── Fuentes: relaciones y contexto ──────────────────────────────────────

    public function test_una_relacion_con_campos_de_otra_fuente_se_rechaza(): void
    {
        $a = $this->source('Fuente A');
        $b = $this->source('Fuente B');
        $ta = SchemaTable::create(['data_source_id' => $a->id, 'name' => 'ventas']);
        $tb = SchemaTable::create(['data_source_id' => $b->id, 'name' => 'otras']);
        $ca = SchemaColumn::create(['schema_table_id' => $ta->id, 'name' => 'id', 'data_type' => 'int']);
        $ca2 = SchemaColumn::create(['schema_table_id' => $ta->id, 'name' => 'cliente_id', 'data_type' => 'int']);
        $cb = SchemaColumn::create(['schema_table_id' => $tb->id, 'name' => 'id', 'data_type' => 'int']);
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/sources/{$a->id}/relations", ['from_column_id' => $ca2->id, 'to_column_id' => $cb->id])
            ->assertSessionHasErrors('to_column_id');
        $this->actingAs($admin)->post("/admin/sources/{$a->id}/relations", ['from_column_id' => $ca->id, 'to_column_id' => $ca->id])
            ->assertSessionHasErrors('from_column_id');
        $this->assertDatabaseCount('schema_relations', 0);

        $this->actingAs($admin)->post("/admin/sources/{$a->id}/relations", ['from_column_id' => $ca2->id, 'to_column_id' => $ca->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('schema_relations', 1);
    }

    public function test_un_ejemplo_few_shot_a_medias_se_rechaza(): void
    {
        $s = $this->source();

        $this->actingAs($this->admin())->put("/admin/sources/{$s->id}/context", [
            'context_notes' => 'Ventas en soles.', 'examples' => [['question' => '¿Cuántos clientes hay?', 'sql' => '']],
        ])->assertSessionHasErrors('examples.0');
        $this->assertEmpty($s->fresh()->few_shot_examples);
    }
}
