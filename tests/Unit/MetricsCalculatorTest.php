<?php

namespace Tests\Unit;

use App\Services\Experiments\MetricsCalculator;
use PHPUnit\Framework\TestCase;

class MetricsCalculatorTest extends TestCase
{
    private function mk(int $case, string $approach, bool $valid, bool $exec, bool $correct, string $err = 'none'): array
    {
        return [
            'experiment_case_id' => $case, 'approach' => $approach, 'is_valid' => $valid, 'is_executed' => $exec,
            'is_correct' => $correct, 'error_type' => $err, 'ai_ms' => 1000, 'exec_ms' => 10,
            'input_tokens' => 100, 'output_tokens' => 20, 'cost_usd' => 0.001,
        ];
    }

    public function test_metricas_y_comparacion_pareada(): void
    {
        $runs = [];
        // baseline: acierta 2 de 10; esquema: acierta 9 de 10 (incluye los 2 anteriores)
        for ($i = 1; $i <= 10; $i++) {
            $runs[] = $this->mk($i, 'baseline', $i <= 4, $i <= 3, $i <= 2, $i <= 2 ? 'none' : ($i <= 3 ? 'wrong_result' : 'validation'));
            $runs[] = $this->mk($i, 'schema_full', true, true, $i <= 9, $i <= 9 ? 'none' : 'wrong_result');
        }
        $diff = array_fill(1, 5, 'easy') + array_fill(6, 5, 'hard');

        $m = (new MetricsCalculator())->compute($runs, $diff, ['baseline', 'schema_full'], 10);

        $base = $m['summary'][0];
        $full = $m['summary'][1];
        $this->assertSame(10, $base['n']);
        $this->assertEqualsWithDelta(0.2, $base['accuracy'], 1e-9);
        $this->assertEqualsWithDelta(0.4, $base['valid_rate'], 1e-9);
        $this->assertEqualsWithDelta(0.9, $full['accuracy'], 1e-9);
        $this->assertSame(1, $base['errors']['wrong_result']);
        $this->assertSame(7, $base['errors']['validation']);
        $this->assertEqualsWithDelta(120, $full['avg_tokens'], 1e-9);
        $this->assertEqualsWithDelta(0.4, $base['by_difficulty']['easy']['accuracy'], 1e-9);

        $cmp = $m['comparisons'][0];
        $this->assertSame(2, $cmp['both_correct']);
        $this->assertSame(0, $cmp['only_base']);
        $this->assertSame(7, $cmp['only_other']);
        $this->assertEqualsWithDelta(0.7, $cmp['delta_accuracy'], 1e-9);
        $this->assertTrue($cmp['significant']);
        $this->assertLessThan(0.05, $cmp['p_value']);
        $this->assertSame(10, $m['completed_cases']);
    }

    public function test_sin_datos(): void
    {
        $m = (new MetricsCalculator())->compute([], [], ['baseline', 'schema_full'], 5);
        $this->assertSame(0, $m['summary'][0]['n']);
        $this->assertSame(0, $m['completed_cases']);
        $this->assertSame(1.0, $m['comparisons'][0]['p_value']);
    }
}
