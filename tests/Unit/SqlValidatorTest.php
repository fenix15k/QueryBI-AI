<?php

namespace Tests\Unit;

use App\Services\Demo\DemoCases;
use App\Services\Sql\SqlValidator;
use PHPUnit\Framework\TestCase;

class SqlValidatorTest extends TestCase
{
    private function schema(): array
    {
        return [
            'categorias' => ['id_categoria', 'nombre'],
            'productos' => ['id_producto', 'nombre', 'id_categoria', 'precio_unitario', 'costo', 'stock', 'activo'],
            'clientes' => ['id_cliente', 'nombre', 'email', 'ciudad', 'segmento', 'fecha_registro'],
            'vendedores' => ['id_vendedor', 'nombre', 'sucursal'],
            'ventas' => ['id_venta', 'id_cliente', 'id_vendedor', 'fecha_venta', 'total', 'metodo_pago', 'estado'],
            'detalle_ventas' => ['id_detalle', 'id_venta', 'id_producto', 'cantidad', 'precio_unitario', 'subtotal'],
        ];
    }

    private function v(string $sql)
    {
        return (new SqlValidator(maxRows: 1000))->validate($sql, $this->schema());
    }

    public function test_acepta_todas_las_consultas_gold_del_experimento(): void
    {
        foreach (DemoCases::all() as $i => $case) {
            $r = $this->v($case['expected_sql']);
            $this->assertTrue($r->ok(), 'Caso '.($i + 1).': '.implode(' | ', $r->errors));
        }
    }

    public function test_agrega_limit_cuando_falta(): void
    {
        $r = $this->v('SELECT * FROM clientes;');
        $this->assertTrue($r->ok());
        $this->assertSame('SELECT * FROM clientes LIMIT 1000', $r->sql);
        $this->assertTrue($r->limitApplied);
    }

    public function test_respeta_limit_existente(): void
    {
        $r = $this->v('SELECT nombre FROM clientes LIMIT 5');
        $this->assertSame('SELECT nombre FROM clientes LIMIT 5', $r->sql);
        $this->assertFalse($r->limitApplied);
    }

    public function test_limit_en_subconsulta_no_cuenta_como_limit_final(): void
    {
        $r = $this->v('SELECT nombre FROM clientes WHERE id_cliente IN (SELECT id_cliente FROM ventas LIMIT 3)');
        $this->assertTrue($r->limitApplied);
    }

    /** @dataProvider peligrosas */
    public function test_rechaza_sentencias_peligrosas(string $sql): void
    {
        $r = $this->v($sql);
        $this->assertFalse($r->ok(), "Debía rechazar: $sql");
    }

    public static function peligrosas(): array
    {
        return [
            'delete' => ['DELETE FROM clientes'],
            'drop' => ['DROP TABLE clientes'],
            'update' => ["UPDATE clientes SET ciudad = 'X'"],
            'insert' => ["INSERT INTO clientes (nombre) VALUES ('x')"],
            'dos sentencias' => ['SELECT * FROM clientes; DROP TABLE clientes'],
            'into outfile' => ["SELECT * FROM clientes INTO OUTFILE '/tmp/x'"],
            'select into var' => ['SELECT nombre INTO @x FROM clientes'],
            'comentario' => ['SELECT * FROM clientes -- limit'],
            'comentario bloque' => ['SELECT /* x */ * FROM clientes'],
            'comentario hash' => ['SELECT * FROM clientes # x'],
            'sleep' => ['SELECT SLEEP(10)'],
            'benchmark' => ["SELECT BENCHMARK(1000000, MD5('a'))"],
            'load_file' => ["SELECT LOAD_FILE('/etc/passwd')"],
            'information_schema' => ['SELECT * FROM information_schema.tables'],
            'mysql.user' => ['SELECT * FROM mysql.user'],
            'otra bd' => ['SELECT * FROM otra_bd.clientes'],
            'tabla inexistente' => ['SELECT * FROM empleados'],
            'columna inexistente' => ['SELECT salario FROM clientes'],
            'columna calificada inexistente' => ['SELECT c.salario FROM clientes c'],
            'alias desconocido' => ['SELECT x.nombre FROM clientes c'],
            'variable' => ['SELECT @@version'],
            'version()' => ['SELECT VERSION()'],
            'database()' => ['SELECT DATABASE()'],
            'user()' => ['SELECT USER()'],
            'vacío' => ['   '],
            'show' => ['SHOW TABLES'],
            'explain' => ['EXPLAIN SELECT * FROM clientes'],
            'set' => ["SET @a = 1"],
            'union con tabla ajena' => ['SELECT nombre FROM clientes UNION SELECT user FROM mysql.user'],
            'for update' => ['SELECT * FROM clientes FOR UPDATE'],
            'cadena sin cerrar' => ["SELECT * FROM clientes WHERE ciudad = 'Lima"],
            'unicode raro' => ["SELECT * FROM clientes WHERE 1=1 \u{0000}"],
        ];
    }

    public function test_las_palabras_peligrosas_dentro_de_cadenas_son_inofensivas(): void
    {
        $r = $this->v("SELECT nombre FROM clientes WHERE nombre LIKE '%DROP TABLE; --%'");
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_replace_como_funcion_esta_permitido(): void
    {
        $r = $this->v("SELECT REPLACE(nombre, 'a', 'b') AS n FROM clientes");
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_alias_en_order_by_y_having(): void
    {
        $r = $this->v('SELECT ciudad, COUNT(*) AS total FROM clientes GROUP BY ciudad HAVING total > 2 ORDER BY total DESC');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_alias_implicito_de_columna(): void
    {
        $r = $this->v('SELECT COUNT(*) total FROM clientes ORDER BY total');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_cte_y_subconsulta_derivada(): void
    {
        $r = $this->v('WITH t AS (SELECT id_cliente, SUM(total) AS gasto FROM ventas GROUP BY id_cliente) SELECT c.nombre, t.gasto FROM t JOIN clientes c ON c.id_cliente = t.id_cliente');
        $this->assertTrue($r->ok(), implode('|', $r->errors));

        $r = $this->v('SELECT d.ciudad FROM (SELECT ciudad FROM clientes) AS d');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_subconsulta_correlacionada(): void
    {
        $r = $this->v('SELECT c.nombre FROM clientes c WHERE EXISTS (SELECT 1 FROM ventas v WHERE v.id_cliente = c.id_cliente)');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_extract_y_cast_no_se_confunden_con_from_ni_columnas(): void
    {
        $r = $this->v('SELECT EXTRACT(YEAR FROM fecha_venta) AS anio, CAST(SUM(total) AS DECIMAL(12,2)) AS t FROM ventas GROUP BY anio');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_funciones_de_fecha_e_intervalos(): void
    {
        $r = $this->v("SELECT COUNT(*) FROM ventas WHERE fecha_venta >= DATE_SUB('2025-12-31', INTERVAL 30 DAY)");
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_comas_en_from_y_union(): void
    {
        $r = $this->v('SELECT c.nombre, v.total FROM clientes c, ventas v WHERE c.id_cliente = v.id_cliente');
        $this->assertTrue($r->ok(), implode('|', $r->errors));

        $r = $this->v('SELECT nombre FROM clientes UNION SELECT nombre FROM productos');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_identificadores_con_backticks(): void
    {
        $r = $this->v('SELECT `c`.`nombre` FROM `clientes` `c`');
        $this->assertTrue($r->ok(), implode('|', $r->errors));
    }

    public function test_error_de_columna_en_un_join_se_reporta_una_vez(): void
    {
        $r = $this->v('SELECT v.inventado FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente');
        $this->assertFalse($r->ok());
        $this->assertCount(1, $r->errors);
        $this->assertStringContainsString('inventado', $r->errors[0]);
    }

    public function test_checks_para_la_interfaz(): void
    {
        $r = $this->v('DELETE FROM clientes');
        $list = collect_checks($r->checkList());
        $this->assertFalse($list['readonly']);
        $this->assertFalse($list['forbidden']);
    }
}

function collect_checks(array $list): array
{
    $out = [];
    foreach ($list as $c) {
        $out[$c['key']] = $c['passed'];
    }

    return $out;
}
