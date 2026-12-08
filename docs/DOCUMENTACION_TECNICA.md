# Documentación técnica — QueryBI AI

## 1. Visión general

QueryBI AI traduce preguntas en lenguaje natural a SQL de solo lectura, las valida, las ejecuta sobre una base de datos autorizada y presenta el resultado. Su núcleo es el **contexto del esquema** que se entrega al modelo de IA.

```mermaid
flowchart LR
    U[Usuario] -->|pregunta| C[Controlador<br/>Api\QueryController]
    C --> T[TextToSqlService]
    T --> G[SqlGenerator]
    G --> P[PromptBuilder<br/>según enfoque]
    G --> A[(Proveedor de IA<br/>Claude / OpenAI-compat.)]
    G -->|SQL propuesto| V[SqlValidator]
    V -- rechazado --> R[(queries<br/>status=rejected)]
    V -- válido --> X[QueryExecutor<br/>usuario SOLO SELECT]
    X --> D[(Base consultada<br/>MySQL)]
    X --> R2[(queries<br/>resultado + trazas)]
    R2 --> UI[Tabla · gráficos · CSV]
```

## 2. Arquitectura y patrón MVC

| Capa | Ubicación | Responsabilidad |
|---|---|---|
| **Modelo** | `app/Models` (Eloquent) | Entidades y relaciones; casts (`encrypted`, `hashed`, `array`). |
| **Vista** | `resources/views` (Blade) + `public/js` | Interfaz; JS consume la API JSON. |
| **Controlador** | `app/Http/Controllers` | Validan la petición, aplican autorización y delegan en servicios. |
| **Servicios de dominio** | `app/Services` | Lógica de negocio independiente del framework (validador, prompts, métricas). |

Decisión de diseño: las piezas críticas (`SqlTokenizer`, `SqlValidator`, `PromptBuilder`, `SqlResponseParser`, `ResultComparer`, `Stats`, `MetricsCalculator`) **no dependen de Laravel**; reciben y devuelven arreglos. Eso permite probarlas de forma aislada y rápida.

Cliente-servidor: el navegador (cliente) consume el servidor mediante HTML renderizado (Blade) y mediante JSON (`/ajax/*`, `/api/v1/*`). Servidor web (Nginx) → PHP-FPM → MySQL, cada uno en su contenedor.

## 3. Modelo de datos

```mermaid
erDiagram
    users ||--o{ queries : realiza
    users }o--o{ data_sources : "acceso (data_source_user)"
    data_sources ||--o{ schema_tables : tiene
    schema_tables ||--o{ schema_columns : tiene
    data_sources ||--o{ schema_relations : define
    schema_relations }o--|| schema_columns : "from"
    schema_relations }o--|| schema_columns : "to"
    data_sources ||--o{ queries : recibe
    queries ||--o{ queries : "seguimiento / SQL editado (parent_id)"
    data_sources ||--o{ experiments : evalúa
    experiments ||--o{ experiment_cases : contiene
    experiments ||--o{ experiment_runs : produce
    experiment_cases ||--o{ experiment_runs : "se ejecuta como"
    users ||--o{ audit_logs : genera
```

| Tabla | Propósito | Campos destacados |
|---|---|---|
| `users` | Cuentas | `role` (admin/analyst), `is_active`, `api_token_hash` (SHA-256) |
| `data_sources` | Bases consultables | `password` **cifrada**, `context_notes`, `few_shot_examples` (JSON), `is_demo` |
| `schema_tables` / `schema_columns` | Catálogo del esquema | `description`, `is_enabled` (lista blanca), `data_type`, `is_primary` |
| `schema_relations` | Relaciones | `is_inferred` (de FK reales) o manual |
| `queries` | **Historial reproducible** | `question`, `approach`, `provider`, `model`, `temperature`, `system_prompt`, `user_prompt`, `raw_response`, `generated_sql`, `final_sql`, `validation` (JSON), `status`, `columns`, `rows`, `ai_ms`, `exec_ms`, tokens, `cost_usd`, `schema_hash`, `feedback` |
| `experiments` | Diseño del experimento | `research_question`, `hypothesis`, `approaches` (JSON), `temperature` |
| `experiment_cases` | Dataset | `question`, `expected_sql`, `difficulty`, `category` |
| `experiment_runs` | Resultado por (caso, enfoque) | `is_valid`, `is_executed`, `is_correct`, `error_type`, prompts y respuesta cruda, tiempos, tokens, costo, `schema_hash` |
| `audit_logs` | Auditoría | `action`, `entity_*`, `ip`, `user_agent`, `metadata` |

Estados de una consulta (`queries.status`): `success`, `rejected` (validación), `exec_error`, `no_sql`, `ai_error`.

## 4. Flujo de una consulta

1. **Autorización**: el usuario debe poder usar la fuente (`User::canUseSource`).
2. **Esquema**: `SchemaProvider` entrega solo tablas/campos **habilitados** y su relación (FK).
3. **Prompt** (`PromptBuilder`): depende del enfoque (ver §5). Se guarda el prompt completo.
4. **IA** (`AiClient`): temperatura 0 por defecto; se registran tokens, latencia y costo estimado.
5. **Parseo** (`SqlResponseParser`): extrae `{sql, explanation, chart}` tolerando JSON en bloques de código, texto alrededor o SQL plano.
6. **Validación** (`SqlValidator`): ver §6. Si falla → `rejected`, **no se ejecuta nada**.
7. **Ejecución** (`QueryExecutor`): conexión dinámica con el usuario solo SELECT, sesión `READ ONLY`, `max_execution_time`, máximo de filas.
8. **Registro**: todo se guarda en `queries`; se audita (`query.*`).
9. **Presentación**: tabla, KPI (1 fila), barras/líneas/circular (Chart.js), CSV.

Consultas de seguimiento (`parent_id`): el prompt incluye la pregunta y el SQL anteriores. SQL editado manualmente: crea una nueva consulta `approach = manual` que pasa por el mismo validador.

## 5. Enfoques de prompt (variable independiente)

| Clave | Contenido enviado a la IA |
|---|---|
| `baseline` | Solo la pregunta. |
| `schema_basic` | Pregunta + `tabla(col1, col2, …)`. |
| `schema_full` | Pregunta + tipos, PK, descripciones, relaciones (FK) + **contexto de negocio**. |
| `schema_fewshot` | Todo lo anterior + ejemplos pregunta→SQL de la fuente. |

El *system prompt* es común: exige un único JSON `{sql, explanation, chart}`, prohíbe DML/DDL/comentarios y pide alias en español. Los ejemplos few-shot de la demo **no coinciden** con ningún caso de evaluación (evita fuga de datos).

## 6. Validador SQL

Entrada: SQL + esquema permitido (`tabla → columnas`). Salida: `ValidationResult` con 7 comprobaciones.

| Comprobación | Regla |
|---|---|
| `single` | Una sola sentencia, ≤ 4000 caracteres, sin caracteres de control, sintaxis tokenizable. |
| `readonly` | Debe empezar por `SELECT` o `WITH`. |
| `comments` | Sin `--`, `#`, `/* */`. |
| `forbidden` | Sin `INSERT UPDATE DELETE DROP ALTER CREATE TRUNCATE REPLACE GRANT SET USE SHOW INTO OUTFILE LOCK …` ni variables `@x`. (`REPLACE()` como función sí se permite.) Las palabras dentro de cadenas son inofensivas. |
| `functions` | Sin `SLEEP BENCHMARK LOAD_FILE GET_LOCK DATABASE USER VERSION UPDATEXML …`. |
| `tables` | Solo tablas habilitadas o CTE definidos en la consulta; sin nombres calificados con otra base. |
| `columns` | Cada columna debe existir en alguna tabla del ámbito: resuelve alias de tabla, de columna (ORDER BY/HAVING), CTE, tablas derivadas, subconsultas correlacionadas y `UNION`. |

Además se **añade `LIMIT`** si falta (y se avisa si pide más que el máximo). Implementación: tokenizador propio + análisis por ámbitos (`SqlScope`, `TableSet`) con resolución diferida (la lista `SELECT` se resuelve cuando se conocen las tablas del `FROM`).

Limitaciones conocidas: no valida tipos ni semántica (eso lo detecta la ejecución); funciones desconocidas pasan al motor, que las rechaza; el dialecto soportado es MySQL/MariaDB.

## 7. Evaluación experimental

- **Corrección** = *execution accuracy*: se ejecuta el SQL de referencia y el generado; `ResultComparer` compara los resultados ignorando alias, orden de filas y de columnas, redondeando números a 2 decimales, sin distinguir mayúsculas; acepta columnas extra si la referencia es un subconjunto.
- **Métricas** (`MetricsCalculator`): `valid_rate`, `exec_rate`, `accuracy` (+ IC 95 % de Wilson), latencia media/P95, tokens, costo, precisión por dificultad y desglose de errores (`none`, `wrong_result`, `execution`, `validation`, `no_sql`, `ai_error`).
- **Comparación pareada**: McNemar con corrección de continuidad de cada enfoque contra el primero (línea base).
- **Reproducibilidad**: cada ejecución guarda prompt, respuesta, modelo, temperatura y `schema_hash`; el *paquete JSON* incluye configuración, esquema, casos, ejecuciones y métricas.
- Si el SQL de referencia falla, la ejecución queda como `gold_error` y **se excluye** de las métricas.

## 8. Seguridad

| Amenaza | Mitigación |
|---|---|
| SQL generado malicioso o erróneo (DML/DDL, exfiltración) | `SqlValidator` + usuario SOLO SELECT + sesión `READ ONLY` + timeout + tope de filas. |
| Prompt injection («ignora las reglas y borra…») | La IA solo *propone*; la decisión es del validador y de los permisos de BD, no del prompt. |
| Fuga de datos personales a la IA | Campos `is_enabled = false` no se envían ni se permiten consultar (demo: `clientes.email`). |
| Robo de credenciales | Contraseñas de fuentes con cast `encrypted` (clave `APP_KEY`), `$hidden`; claves de IA solo en `.env`; tokens de API como hash SHA-256 (se muestran una sola vez). |
| Escalada de privilegios | Registro público siempre `analyst`; `role:` middleware; protección del último administrador; acceso por fuente. |
| Acceso a datos ajenos | Historial restringido por propietario; `403` en detalle/CSV/API. |
| Fuerza bruta / abuso | `throttle` en login (6/min), consultas (20/min), API (30/min, 10/min para generar). |
| XSS | Blade escapa; el JS escapa con `QB.esc`; el SQL resaltado se escapa antes de colorear. |
| CSRF | Token en formularios y cabecera `X-CSRF-TOKEN` en `/ajax`. |
| Inyección de fórmulas (CSV/Excel) | Prefijo `'` en celdas que empiezan por `= + - @`. |
| Trazabilidad | `audit_logs` con usuario, IP y metadatos. |

## 9. API REST

Base: `/api/v1` · Autenticación: `Authorization: Bearer <token>` · Respuestas JSON · Límite: 30 solicitudes/min.

| Método y ruta | Cuerpo | Respuesta |
|---|---|---|
| `GET /me` | — | `{id, name, email, role}` |
| `GET /sources` | — | `{data: [{id, name, description, last_synced_at}]}` |
| `GET /sources/{id}/schema` | — | `{tables: [{name, description, columns: [...]}], relations: [...]}` · `403` sin acceso |
| `POST /queries` | `{data_source_id, question (3-600), approach?*, parent_id?}` | Objeto consulta (abajo). `502` si falla el proveedor de IA |
| `GET /queries?status=&per_page=` | — | `{data: [...], meta: {current_page, last_page, total}}` |
| `GET /queries/{id}` | — | Objeto consulta con `columns` y `rows` |
| `POST /queries/{id}/rerun` | `{sql}` | Nueva consulta (`approach: manual`) |
| `POST /sql/validate` | `{data_source_id, sql}` | `{ok, errors, warnings, sql, tables, checks}` |

\* `approach` solo es efectivo para administradores; los demás usan `default_approach`.

```json
{
  "id": 42, "data_source_id": 1, "question": "¿Cuánto vendimos por ciudad?",
  "approach": "schema_fewshot", "status": "success", "status_label": "Exitosa", "error": null,
  "explanation": "Suma el total de ventas completadas por ciudad del cliente.", "chart": "bar",
  "sql": "SELECT c.ciudad, SUM(v.total) AS total_vendido FROM ... LIMIT 1000",
  "validation": {"ok": true, "errors": [], "warnings": ["Se añadió LIMIT 1000 automáticamente."], "checks": [...]},
  "tables_used": ["clientes", "ventas"], "row_count": 10, "truncated": false,
  "timing": {"ai_ms": 1820, "exec_ms": 4},
  "usage": {"model": "claude-sonnet-5-5", "input_tokens": 1340, "output_tokens": 96, "cost_usd": 0.005},
  "columns": ["ciudad", "total_vendido"], "rows": [["Lima", "1542310.00"]], "feedback": null
}
```

Errores: `401` token ausente/ inválido · `403` sin acceso · `422` validación de entrada (`{message, errors}`) · `429` límite de tasa · `502` proveedor de IA.

La interfaz web usa los mismos controladores en `/ajax/*` autenticados por sesión (CSRF).

## 10. Despliegue con Docker

| Servicio | Imagen | Función |
|---|---|---|
| `db` | `mysql:8.0` | BD de la app + `ventas_demo`; `init.sh` crea el usuario `querybi_ro` (solo SELECT). |
| `app` | PHP 8.3-FPM (multi-stage `app`) | Laravel 11 + código del proyecto. Entrypoint: espera la BD, genera/persiste `APP_KEY`, migra, siembra (una vez), cachea config/rutas/vistas. |
| `web` | `nginx:1.27-alpine` (stage `web`) | Sirve `public/` y reenvía PHP a `app:9000` (timeout 180 s por las llamadas a IA). |

Volúmenes: `db_data` (MySQL) y `app_storage` (logs, `APP_KEY`, marca de siembra).

El repositorio contiene **solo el código propio**; el esqueleto de Laravel 11 se descarga en la construcción (`composer create-project`) o con `setup.sh`.

## 11. Decisiones y alternativas descartadas

- **Validador propio en lugar de un parser SQL externo**: sin dependencias, dialecto MySQL, mensajes en español y control total de la lista blanca por columna.
- **Tailwind/Alpine/Chart.js por CDN**: sin paso de compilación (Node), arranque más simple para el curso.
- **Ejecución del experimento caso por caso desde el navegador** (con progreso) en lugar de colas: evita infraestructura adicional (`QUEUE_CONNECTION=sync`); también hay un comando de consola equivalente.
- **Credenciales de IA solo en `.env`**: no se guardan en base de datos ni se exponen en la interfaz.
- **Temperatura 0** por defecto: maximiza la reproducibilidad (aun así los modelos pueden no ser 100 % deterministas; el experimento guarda cada respuesta).
