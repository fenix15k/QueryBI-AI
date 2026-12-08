<?php

namespace Tests\Unit;

use App\Services\Sql\PromptBuilder;
use PHPUnit\Framework\TestCase;

class PromptBuilderTest extends TestCase
{
    private function schema(): array
    {
        return [
            'tables' => [
                ['name' => 'clientes', 'description' => 'Clientes', 'columns' => [
                    ['name' => 'id_cliente', 'type' => 'int', 'primary' => true, 'nullable' => false, 'description' => null],
                    ['name' => 'ciudad', 'type' => 'varchar(60)', 'primary' => false, 'nullable' => false, 'description' => 'Ciudad del cliente'],
                ]],
            ],
            'relations' => [['from_table' => 'ventas', 'from_column' => 'id_cliente', 'to_table' => 'clientes', 'to_column' => 'id_cliente']],
        ];
    }

    public function test_baseline_no_incluye_esquema(): void
    {
        $p = (new PromptBuilder())->build('baseline', '¿Cuántos registros hay?', $this->schema(), 'Regla X', [['question' => 'a', 'sql' => 'b']]);
        $this->assertStringNotContainsString('clientes', $p['user']);
        $this->assertStringNotContainsString('Regla X', $p['user']);
        $this->assertStringContainsString('¿Cuántos registros hay?', $p['user']);
    }

    public function test_basico_solo_nombres(): void
    {
        $p = (new PromptBuilder())->build('schema_basic', 'q', $this->schema(), 'Regla X');
        $this->assertStringContainsString('clientes(id_cliente, ciudad)', $p['user']);
        $this->assertStringNotContainsString('varchar', $p['user']);
        $this->assertStringNotContainsString('Regla X', $p['user']);
    }

    public function test_completo_incluye_tipos_relaciones_y_contexto(): void
    {
        $p = (new PromptBuilder())->build('schema_full', 'q', $this->schema(), 'Regla X');
        $this->assertStringContainsString('ciudad varchar(60) — Ciudad del cliente', $p['user']);
        $this->assertStringContainsString('[PK]', $p['user']);
        $this->assertStringContainsString('ventas.id_cliente → clientes.id_cliente', $p['user']);
        $this->assertStringContainsString('Regla X', $p['user']);
        $this->assertStringNotContainsString('## Ejemplos', $p['user']);
    }

    public function test_fewshot_incluye_ejemplos(): void
    {
        $p = (new PromptBuilder())->build('schema_fewshot', 'q', $this->schema(), null, [['question' => 'Ej1', 'sql' => 'SELECT 1']]);
        $this->assertStringContainsString('## Ejemplos', $p['user']);
        $this->assertStringContainsString('Ej1', $p['user']);
        $this->assertStringContainsString('SELECT 1', $p['user']);
    }

    public function test_seguimiento(): void
    {
        $p = (new PromptBuilder())->build('schema_full', 'ahora por mes', $this->schema(), null, [], ['question' => 'ventas por ciudad', 'sql' => 'SELECT 1']);
        $this->assertStringContainsString('Consulta anterior', $p['user']);
        $this->assertStringContainsString('ventas por ciudad', $p['user']);
    }

    public function test_enfoque_invalido(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PromptBuilder())->build('magia', 'q');
    }
}
