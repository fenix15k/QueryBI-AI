<?php

namespace Tests\Unit;

use App\Services\Sql\SqlResponseParser;
use PHPUnit\Framework\TestCase;

class SqlResponseParserTest extends TestCase
{
    public function test_json_puro(): void
    {
        $r = (new SqlResponseParser())->parse('{"sql":"SELECT 1","explanation":"Uno","chart":"kpi"}');
        $this->assertSame('SELECT 1', $r['sql']);
        $this->assertSame('kpi', $r['chart']);
        $this->assertTrue($r['parsed']);
    }

    public function test_json_en_bloque_de_codigo(): void
    {
        $r = (new SqlResponseParser())->parse("Claro:\n```json\n{\"sql\": \"SELECT a FROM t\", \"explanation\": \"x\", \"chart\": \"bar\"}\n```");
        $this->assertSame('SELECT a FROM t', $r['sql']);
        $this->assertSame('bar', $r['chart']);
    }

    public function test_json_con_texto_alrededor_y_llaves_en_cadenas(): void
    {
        $r = (new SqlResponseParser())->parse('Aquí va: {"sql": "SELECT \'{x}\' AS a", "explanation": "ok"} gracias');
        $this->assertSame("SELECT '{x}' AS a", $r['sql']);
        $this->assertSame('table', $r['chart']);
    }

    public function test_bloque_sql(): void
    {
        $r = (new SqlResponseParser())->parse("```sql\nSELECT * FROM clientes;\n```");
        $this->assertSame('SELECT * FROM clientes;', $r['sql']);
    }

    public function test_sql_plano(): void
    {
        $r = (new SqlResponseParser())->parse('SELECT COUNT(*) FROM ventas');
        $this->assertSame('SELECT COUNT(*) FROM ventas', $r['sql']);
    }

    public function test_sin_sql(): void
    {
        $r = (new SqlResponseParser())->parse('{"sql": "", "explanation": "No hay datos de empleados."}');
        $this->assertSame('', $r['sql']);
        $this->assertSame('No hay datos de empleados.', $r['explanation']);
    }

    public function test_texto_libre_no_parseable(): void
    {
        $r = (new SqlResponseParser())->parse('No sé cómo responder.');
        $this->assertFalse($r['parsed']);
        $this->assertSame('', $r['sql']);
    }

    public function test_grafico_invalido_se_normaliza(): void
    {
        $r = (new SqlResponseParser())->parse('{"sql":"SELECT 1","chart":"radar"}');
        $this->assertSame('table', $r['chart']);
    }
}
