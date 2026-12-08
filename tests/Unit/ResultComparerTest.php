<?php

namespace Tests\Unit;

use App\Services\Experiments\ResultComparer;
use App\Services\Experiments\Stats;
use PHPUnit\Framework\TestCase;

class ResultComparerTest extends TestCase
{
    public function test_ignora_orden_de_filas_y_columnas(): void
    {
        $c = new ResultComparer();
        $this->assertTrue($c->equivalent([['Lima', 10], ['Cusco', 5]], [[5, 'Cusco'], [10, 'Lima']]));
    }

    public function test_numeros_como_texto_y_redondeo(): void
    {
        $c = new ResultComparer();
        $this->assertTrue($c->equivalent([['1370']], [[1370]]));
        $this->assertTrue($c->equivalent([['676.175000']], [[676.18]]));
        $this->assertFalse($c->equivalent([['676.175000']], [[700]]));
    }

    public function test_mayusculas_y_espacios(): void
    {
        $this->assertTrue((new ResultComparer())->equivalent([['Lima']], [['  lima ']]));
    }

    public function test_distinto_numero_de_filas(): void
    {
        $this->assertFalse((new ResultComparer())->equivalent([[1], [2]], [[1]]));
    }

    public function test_columnas_extra_se_aceptan(): void
    {
        $this->assertTrue((new ResultComparer())->equivalent([['Ana'], ['Luis']], [[1, 'Ana'], [2, 'Luis']]));
    }

    public function test_columnas_faltantes_no_se_aceptan(): void
    {
        $this->assertFalse((new ResultComparer())->equivalent([['Ana', 3]], [['Ana']]));
    }

    public function test_misma_firma_pero_filas_distintas(): void
    {
        // Columnas con los mismos valores pero emparejados distinto
        $this->assertFalse((new ResultComparer())->equivalent([['a', 1], ['b', 2]], [['a', 2], ['b', 1]]));
    }

    public function test_nulos(): void
    {
        $c = new ResultComparer();
        $this->assertTrue($c->equivalent([[null]], [[null]]));
        $this->assertFalse($c->equivalent([[null]], [[0]]));
        $this->assertTrue($c->equivalent([], []));
    }

    public function test_wilson(): void
    {
        [$lo, $hi] = Stats::wilson(30, 40);
        $this->assertEqualsWithDelta(0.5972, $lo, 0.005);
        $this->assertEqualsWithDelta(0.858, $hi, 0.005);
        $this->assertSame([0.0, 0.0], Stats::wilson(0, 0));
    }

    public function test_mcnemar(): void
    {
        $r = Stats::mcnemar(2, 12);
        $this->assertEqualsWithDelta(5.786, $r['chi2'], 0.01);
        $this->assertEqualsWithDelta(0.0162, $r['p'], 0.002);
        $this->assertSame(1.0, Stats::mcnemar(0, 0)['p']);
        $this->assertEqualsWithDelta(1.0, Stats::mcnemar(5, 5)['p'], 0.001);
    }

    public function test_percentil(): void
    {
        $this->assertEqualsWithDelta(2.5, Stats::percentile([1, 2, 3, 4], 50), 0.0001);
    }
}
