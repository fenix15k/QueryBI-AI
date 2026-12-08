<?php

namespace Tests\Feature;

use App\Models\DataSource;
use App\Models\Query;
use App\Models\SchemaColumn;
use App\Models\SchemaTable;
use App\Models\User;
use App\Services\Ai\AiManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeAiManager;
use Tests\TestCase;

/**
 * Pruebas del flujo pregunta → IA → validación. Usan una IA simulada y NO necesitan la base consultada:
 * cuando la validación rechaza el SQL, nunca se llega a ejecutar.
 */
class QueryApiTest extends TestCase
{
    use RefreshDatabase;

    private function source(): DataSource
    {
        $s = DataSource::create(['name' => 'Demo', 'host' => 'localhost', 'port' => 3306, 'database' => 'x', 'username' => 'u', 'password' => 'p', 'is_active' => true]);
        $t = SchemaTable::create(['data_source_id' => $s->id, 'name' => 'clientes']);
        foreach (['id_cliente', 'nombre', 'ciudad'] as $i => $c) {
            SchemaColumn::create(['schema_table_id' => $t->id, 'name' => $c, 'data_type' => 'varchar(50)', 'position' => $i]);
        }
        SchemaColumn::create(['schema_table_id' => $t->id, 'name' => 'email', 'data_type' => 'varchar(50)', 'is_enabled' => false, 'position' => 9]);

        return $s;
    }

    private function fakeAi(?string $text = null, ?string $error = null): void
    {
        $this->app->instance(AiManager::class, new FakeAiManager($text, $error));
    }

    public function test_analista_sin_acceso_a_la_fuente_recibe_403(): void
    {
        $this->fakeAi('{"sql":"SELECT 1"}');
        $user = User::factory()->create();
        $s = $this->source();

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'cuantos clientes'])->assertForbidden();
    }

    public function test_la_ia_propone_sql_peligroso_y_el_validador_lo_rechaza(): void
    {
        $this->fakeAi('{"sql":"DROP TABLE clientes","explanation":"x","chart":"table"}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $r = $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'borra los clientes por favor']);

        $r->assertOk()->assertJsonPath('status', 'rejected');
        $this->assertSame('rejected', Query::first()->status);
        $this->assertNull(Query::first()->rows);
        $this->assertDatabaseHas('audit_logs', ['action' => 'query.rejected']);
    }

    public function test_columna_oculta_es_rechazada_por_el_validador(): void
    {
        $this->fakeAi('{"sql":"SELECT email FROM clientes","explanation":"x"}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'dame los correos'])
            ->assertJsonPath('status', 'rejected');
    }

    public function test_respuesta_sin_sql(): void
    {
        $this->fakeAi('{"sql":"","explanation":"No hay datos de empleados."}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'sueldo de los empleados'])
            ->assertJsonPath('status', 'no_sql');
    }

    public function test_error_del_proveedor_de_ia_responde_502_y_queda_registrado(): void
    {
        $this->fakeAi(null, 'Falta la API key');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'cuantos clientes hay'])
            ->assertStatus(502)->assertJsonPath('status', 'ai_error');
    }

    public function test_se_guarda_todo_lo_necesario_para_reproducir(): void
    {
        $this->fakeAi('{"sql":"DELETE FROM clientes"}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'cuantos clientes hay']);
        $q = Query::first()->makeVisible(['system_prompt', 'user_prompt', 'raw_response']);

        $this->assertSame('fake-model', $q->model);
        $this->assertNotEmpty($q->system_prompt);
        $this->assertStringContainsString('Tabla clientes', (string) $q->user_prompt); // el enfoque por defecto incluye el esquema
        $this->assertStringNotContainsString('email', (string) $q->user_prompt, 'La columna oculta no debe enviarse a la IA');
        $this->assertNotEmpty($q->schema_hash);
        $this->assertSame(120, $q->input_tokens);
    }

    public function test_el_analista_no_puede_forzar_el_enfoque(): void
    {
        $this->fakeAi('{"sql":"DELETE FROM clientes"}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'cuantos clientes', 'approach' => 'baseline']);
        $this->assertSame(config('querybi.default_approach'), Query::first()->approach);
    }

    public function test_validacion_de_pregunta(): void
    {
        $this->fakeAi('{"sql":"SELECT 1"}');
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/queries', ['data_source_id' => $s->id, 'question' => 'a'])->assertStatus(422);
        $this->actingAs($user)->postJson('/ajax/queries', ['question' => 'cuantos clientes'])->assertStatus(422);
    }

    public function test_endpoint_de_validacion_sql(): void
    {
        $user = User::factory()->create();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->actingAs($user)->postJson('/ajax/sql/validate', ['data_source_id' => $s->id, 'sql' => 'SELECT nombre FROM clientes'])
            ->assertOk()->assertJsonPath('ok', true);
        $this->actingAs($user)->postJson('/ajax/sql/validate', ['data_source_id' => $s->id, 'sql' => 'SELECT * FROM empleados'])
            ->assertOk()->assertJsonPath('ok', false);
    }

    public function test_un_usuario_no_ve_las_consultas_de_otro(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $s = $this->source();
        $q = Query::create(['user_id' => $a->id, 'data_source_id' => $s->id, 'question' => 'x', 'approach' => 'schema_full', 'status' => 'success']);

        $this->actingAs($b)->get("/historial/{$q->id}")->assertForbidden();
        $this->actingAs($b)->getJson("/ajax/sources/{$s->id}/schema")->assertForbidden();
        $this->actingAs($a)->get("/historial/{$q->id}")->assertOk();
    }

    public function test_la_api_rest_exige_token(): void
    {
        $this->getJson('/api/v1/sources')->assertUnauthorized();
        $this->getJson('/api/v1/sources', ['Authorization' => 'Bearer invalido'])->assertUnauthorized();

        $user = User::factory()->create();
        $plain = 'qbi_'.str_repeat('a', 40);
        $user->forceFill(['api_token_hash' => hash('sha256', $plain)])->save();
        $s = $this->source();
        $user->dataSources()->attach($s);

        $this->getJson('/api/v1/sources', ['Authorization' => "Bearer $plain"])->assertOk()->assertJsonPath('data.0.name', 'Demo');
        $this->getJson("/api/v1/sources/{$s->id}/schema", ['Authorization' => "Bearer $plain"])->assertOk()->assertJsonPath('tables.0.name', 'clientes');
    }

    public function test_las_credenciales_de_la_fuente_nunca_se_serializan(): void
    {
        $s = $this->source();
        $this->assertArrayNotHasKey('password', $s->toArray());
        $this->assertNotSame('p', $s->getRawOriginal('password'), 'La contraseña debe guardarse cifrada');
    }
}
