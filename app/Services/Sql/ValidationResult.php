<?php

namespace App\Services\Sql;

/** Resultado de la validación de una sentencia SQL. */
class ValidationResult
{
    /** Etiquetas de cada comprobación (para mostrar en la interfaz). */
    public const CHECK_LABELS = [
        'single' => 'Sentencia única y bien formada',
        'readonly' => 'Solo lectura (SELECT / WITH)',
        'comments' => 'Sin comentarios SQL',
        'forbidden' => 'Sin palabras reservadas peligrosas',
        'functions' => 'Sin funciones peligrosas',
        'tables' => 'Solo tablas habilitadas',
        'columns' => 'Solo columnas existentes',
    ];

    /** @var array<string,bool> */
    public array $checks;

    /** @var string[] */
    public array $errors = [];

    /** @var string[] */
    public array $warnings = [];

    /** SQL normalizado (sin ';' final y con LIMIT aplicado). */
    public string $sql = '';

    /** @var string[] tablas reales referenciadas */
    public array $tables = [];

    public bool $limitApplied = false;

    public function __construct()
    {
        $this->checks = array_fill_keys(array_keys(self::CHECK_LABELS), true);
    }

    public function fail(string $check, string $message): static
    {
        $this->checks[$check] = false;
        $this->errors[] = $message;

        return $this;
    }

    public function ok(): bool
    {
        return empty($this->errors);
    }

    /** @return array<int, array{key:string,label:string,passed:bool}> */
    public function checkList(): array
    {
        $out = [];
        foreach (self::CHECK_LABELS as $key => $label) {
            $out[] = ['key' => $key, 'label' => $label, 'passed' => $this->checks[$key]];
        }

        return $out;
    }

    public function toArray(): array
    {
        return [
            'ok' => $this->ok(),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'sql' => $this->sql,
            'tables' => $this->tables,
            'checks' => $this->checkList(),
        ];
    }
}
