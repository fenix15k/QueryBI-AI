<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Registro público
    |--------------------------------------------------------------------------
    | Si es false, solo un administrador puede crear usuarios.
    */
    'allow_registration' => env('QUERYBI_ALLOW_REGISTRATION', true),

    /*
    |--------------------------------------------------------------------------
    | Cuentas iniciales (seeder). Cámbielas tras el primer acceso.
    |--------------------------------------------------------------------------
    */
    'seed' => [
        'admin_email' => env('ADMIN_EMAIL', 'admin@querybi.test'),
        'admin_password' => env('ADMIN_PASSWORD', 'Admin12345!'),
        'analyst_email' => env('ANALYST_EMAIL', 'analista@querybi.test'),
        'analyst_password' => env('ANALYST_PASSWORD', 'Analista12345!'),
        'install_demo' => (bool) env('INSTALL_DEMO', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Proveedor de IA
    |--------------------------------------------------------------------------
    | Drivers: "anthropic" (API de Claude) y "openai" (cualquier API compatible con
    | /chat/completions: OpenAI, Gemini, Groq, OpenRouter, Ollama...).
    | Las credenciales viven SOLO en el .env, nunca en el código ni en la base de datos.
    */
    'ai' => [
        'driver' => env('AI_DRIVER', 'anthropic'),
        'temperature' => (float) env('AI_TEMPERATURE', 0),
        'max_tokens' => (int) env('AI_MAX_TOKENS', 1200),
        'timeout' => (int) env('AI_TIMEOUT', 60),

        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
            'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),
            'version' => env('ANTHROPIC_VERSION', '2023-06-01'),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            // Algunos modelos de razonamiento rechazan "temperature"; ponga false para omitirla.
            'send_temperature' => (bool) env('OPENAI_SEND_TEMPERATURE', true),
        ],

        // Precio estimado en USD por millón de tokens (solo para reportes de costo; ajústelo a su proveedor).
        'price_input_per_mtok' => (float) env('AI_PRICE_INPUT_PER_MTOK', 3.0),
        'price_output_per_mtok' => (float) env('AI_PRICE_OUTPUT_PER_MTOK', 15.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ejecución de consultas
    |--------------------------------------------------------------------------
    */
    'sql' => [
        'max_rows' => (int) env('QUERYBI_MAX_ROWS', 1000),
        'store_rows' => (int) env('QUERYBI_STORE_ROWS', 500),
        'max_length' => (int) env('QUERYBI_MAX_SQL_LENGTH', 4000),
        'timeout_seconds' => (int) env('QUERYBI_SQL_TIMEOUT', 10),
        'max_question_length' => 600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Enfoques de generación (variable independiente del experimento)
    |--------------------------------------------------------------------------
    */
    'approaches' => [
        'baseline' => [
            'label' => 'Línea base (sin esquema)',
            'description' => 'Solo la pregunta del usuario. El modelo debe adivinar los nombres de tablas y columnas.',
        ],
        'schema_basic' => [
            'label' => 'Esquema básico',
            'description' => 'Pregunta + nombres de tablas y columnas.',
        ],
        'schema_full' => [
            'label' => 'Esquema completo',
            'description' => 'Pregunta + tipos, claves, relaciones, descripciones y reglas de negocio.',
        ],
        'schema_fewshot' => [
            'label' => 'Esquema completo + ejemplos (few-shot)',
            'description' => 'Esquema completo + pares pregunta→SQL de ejemplo definidos por la fuente.',
        ],
    ],
    'default_approach' => 'schema_fewshot',

    /*
    |--------------------------------------------------------------------------
    | Base de datos de demostración (ventas_demo)
    |--------------------------------------------------------------------------
    | "admin" crea las tablas y carga los datos; "readonly" es el usuario SOLO LECTURA con el
    | que la aplicación consulta (principio de mínimo privilegio).
    */
    'demo' => [
        'host' => env('DEMO_DB_HOST', env('DB_HOST', '127.0.0.1')),
        'port' => env('DEMO_DB_PORT', env('DB_PORT', 3306)),
        'database' => env('DEMO_DB_DATABASE', 'ventas_demo'),
        'admin_username' => env('DEMO_DB_ADMIN_USERNAME', env('DB_USERNAME', 'root')),
        'admin_password' => env('DEMO_DB_ADMIN_PASSWORD', env('DB_PASSWORD', '')),
        'readonly_username' => env('DEMO_DB_RO_USERNAME', 'querybi_ro'),
        'readonly_password' => env('DEMO_DB_RO_PASSWORD', 'querybi_ro_secret'),
    ],
];
