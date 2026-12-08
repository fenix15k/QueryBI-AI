<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ai\AiManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeAiManager;
use Tests\TestCase;

/** Comprobación de la integración con la IA (sin llamar a ningún proveedor real). */
class AiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_prueba_la_ia_correctamente(): void
    {
        $this->app->instance(AiManager::class, new FakeAiManager('OK'));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/admin/ai/test')
            ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('provider', 'fake')->assertJsonPath('model', 'fake-model');

        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.tested', 'user_id' => $admin->id]);
    }

    public function test_si_la_ia_falla_se_informa_sin_romper(): void
    {
        $this->app->instance(AiManager::class, new FakeAiManager(null, 'Falta ANTHROPIC_API_KEY en el archivo .env.'));
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/admin/ai/test')
            ->assertStatus(502)->assertJsonPath('ok', false)->assertJsonPath('error', 'Falta ANTHROPIC_API_KEY en el archivo .env.');
    }

    public function test_el_analista_no_puede_probar_la_ia(): void
    {
        $this->app->instance(AiManager::class, new FakeAiManager('OK'));
        $this->actingAs(User::factory()->create(['role' => 'analyst']))->postJson('/admin/ai/test')->assertForbidden();
    }

    public function test_driver_no_soportado_devuelve_error_controlado(): void
    {
        $r = (new AiManager())->ping('inventado');

        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('no soportado', $r['error']);
    }
}
