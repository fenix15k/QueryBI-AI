# QueryBI AI

**Plataforma web de consulta y análisis de datos empresariales mediante lenguaje natural** — Aplicaciones Distribuidas I, Grupo 04.

El usuario escribe una pregunta («¿cuánto vendimos por ciudad?»); una IA la traduce a SQL usando el **contexto del esquema** de la base de datos; un **validador** comprueba la consulta *antes* de ejecutarla; la base responde en **solo lectura** y el resultado se muestra como tabla, indicador o gráfico. Todo queda registrado para auditar y **reproducir** el experimento.

> **Pregunta de investigación:** ¿en qué medida mejora la precisión de las consultas SQL generadas por un LLM cuando recibe el contexto del esquema (y descripciones de negocio y ejemplos) frente a recibir solo la pregunta?
> El módulo **Experimentos** de la aplicación responde esa pregunta con 40 casos, 4 enfoques y estadística pareada. Ver [`docs/INVESTIGACION.md`](docs/INVESTIGACION.md).

---

## 1. Cumplimiento del enunciado

### A. Orientaciones generales

| Requisito | Cómo se cumple |
|---|---|
| Aplicación web cliente-servidor con patrón **MVC** | Laravel: `Models` (Eloquent), `Controllers`, `resources/views` (Blade). Servicios de dominio en `app/Services`. |
| **PHP/Laravel, MySQL, Eloquent, API REST/JSON, autenticación y control de acceso** | Laravel 11 · MySQL 8 · 10 modelos Eloquent · API REST `/api/v1` (token Bearer) y `/ajax` (sesión) · login + roles `admin`/`analyst` (middleware `role:`) + acceso por fuente de datos. |
| **IA como funcionalidad central** | La generación de SQL desde lenguaje natural *es* el producto (`SqlGenerator`, `PromptBuilder`). Sin IA, la aplicación no tiene función. |
| **Pregunta de investigación, métricas, dataset y procedimiento de evaluación** | [`docs/INVESTIGACION.md`](docs/INVESTIGACION.md): pregunta, hipótesis, 5 métricas, dataset de 40 casos ([`docs/CASOS_DE_EVALUACION.md`](docs/CASOS_DE_EVALUACION.md)), procedimiento y amenazas a la validez. |
| **Comparar ≥ 2 enfoques o línea base vs. IA** | 4 enfoques: *línea base (sin esquema)* → *esquema básico* → *esquema completo* → *esquema + few-shot*, con prueba de McNemar contra la línea base. |
| **Registrar los datos para reproducir y evaluar** | Tabla `queries` y `experiment_runs`: prompt completo, respuesta cruda, modelo, temperatura, huella (hash) del esquema, SQL, validación, tiempos, tokens y costo. Exportación CSV y **paquete de reproducibilidad JSON**. |
| **Entregables:** aplicación, documentación técnica, resultados experimentales e investigación | Este repositorio + [`docs/`](docs). Los resultados se generan con `php artisan querybi:experiment-report`. |

### B. Arquitectura tecnológica

| Capa | Implementación |
|---|---|
| Frontend | HTML5 + CSS3 + JavaScript, **Tailwind CSS**, **Alpine.js**, **Chart.js** (sin paso de compilación). |
| Backend | PHP 8.3 + Laravel 11 (MVC). |
| Base de datos | MySQL 8 + Eloquent. Dos conceptos distintos: la BD **propia** de la app (`querybi`) y la BD **consultada** (`ventas_demo` u otras registradas). |
| Integración | API REST/JSON; clientes de IA: **Anthropic (Claude)** y cualquier API compatible con OpenAI (OpenAI, Gemini, Groq, OpenRouter, Ollama). |
| Seguridad | Autenticación, autorización por roles y por fuente, validación de entradas, contraseñas hasheadas, credenciales de fuentes **cifradas**, claves de IA solo en `.env`, validador SQL, usuario de BD **solo SELECT**, limitación de tasa, auditoría. |
| Despliegue | **Docker**: `docker-compose.yml` (MySQL + PHP-FPM + Nginx). |
| Control de versiones | Git/GitHub (`.gitignore` excluye `.env` y `vendor`). |

---

## 2. Inicio rápido con Docker (recomendado)

Requisitos: Docker y Docker Compose.

```bash
cp .env.example .env
#  1) Cambie las contraseñas (DB_PASSWORD, DB_ROOT_PASSWORD, DEMO_DB_RO_PASSWORD)
#  2) Ponga su clave de IA:  ANTHROPIC_API_KEY=...   (o use AI_DRIVER=openai, ver .env.example)
docker compose up -d --build
```

La primera vez tarda unos minutos (descarga Laravel, migra y carga la base de ejemplo). Siga el progreso con `docker compose logs -f app`.
Abra **http://localhost:8080**.

| Cuenta | Correo | Contraseña inicial |
|---|---|---|
| Administrador | `admin@querybi.test` | `Admin12345!` |
| Analista | `analista@querybi.test` | `Analista12345!` |

> Cambie ambas contraseñas tras el primer acceso (Perfil → Cambiar contraseña) o defínalas en `.env` **antes** del primer arranque.

Comandos útiles:

```bash
docker compose exec app php artisan test                          # pruebas de Laravel
docker compose exec app php artisan querybi:ai-check              # prueba REAL de la clave/modelo de IA (1 llamada mínima)
docker compose exec app php artisan querybi:experiment 1          # ejecutar el experimento desde consola
docker compose exec app php artisan querybi:experiment-report 1   # tablas de resultados en Markdown
docker compose exec app php artisan querybi:install-demo          # reinstalar la base de ejemplo
docker compose exec app php artisan querybi:evidence              # evidencia de la BD: tablas, FK, datos y prueba de persistencia
docker compose down -v                                            # borrar todo (incluidos los datos)
```

### Sin Docker

Requisitos: PHP ≥ 8.2 (`pdo_mysql`, `mbstring`, `zip`), Composer, MySQL 8 o MariaDB 10.6+.

```bash
./setup.sh                       # crea el proyecto Laravel y superpone este código
# Cree las bases y el usuario de solo lectura:
mysql -uroot -p <<'SQL'
CREATE DATABASE querybi CHARACTER SET utf8mb4;
CREATE DATABASE ventas_demo CHARACTER SET utf8mb4;
CREATE USER 'querybi'@'%' IDENTIFIED BY 'cambie_esta_clave';
GRANT ALL ON querybi.* TO 'querybi'@'%';
GRANT ALL ON ventas_demo.* TO 'querybi'@'%';
CREATE USER 'querybi_ro'@'%' IDENTIFIED BY 'cambie_esta_clave_ro';
GRANT SELECT ON ventas_demo.* TO 'querybi_ro'@'%';
SQL
# Edite .env: DB_HOST=127.0.0.1, DB_USERNAME/DB_PASSWORD, DEMO_DB_RO_PASSWORD, ANTHROPIC_API_KEY
php artisan migrate --seed
php artisan serve                # http://127.0.0.1:8000
```

---

## 3. Uso

1. **Consultar**: elija la fuente, escriba la pregunta y pulse *Consultar*. Verá el SQL (resaltado), la **lista de validaciones**, el resultado y podrá cambiar entre tabla / barras / líneas / circular, descargar CSV, **editar el SQL y volver a ejecutarlo** (con la misma validación), valorar 👍/👎 o hacer una **pregunta de seguimiento**.
2. **Historial**: filtros por estado, fuente, fecha, enfoque y usuario; detalle con los datos de reproducibilidad (prompt enviado, respuesta cruda); **eliminar** consultas propias (el administrador, cualquiera).
3. **Reportes**: volumen, tasa de éxito, tiempos, tokens, costo, calidad percibida, tablas más consultadas y errores frecuentes; exportación CSV e impresión.
4. **Administración** (rol admin):
   - **Fuentes y esquema**: botón **Probar IA** (verifica la integración con el proveedor), registrar bases MySQL, probar conexión, *sincronizar esquema* (lee tablas, campos y claves foráneas), describir tablas/campos, **ocultar** campos sensibles, agregar relaciones manuales, definir reglas de negocio y ejemplos few-shot, asignar usuarios.
   - **Usuarios y roles** (alta, edición, baja), **Experimentos** (crear, **editar**, eliminar; con ejecuciones registradas no se cambian fuente, enfoques ni temperatura) y **Auditoría**.
5. **Mi perfil**: editar nombre y correo, cambiar contraseña, generar/revocar token de API.

El detalle de qué operaciones tiene cada entidad y qué se valida en cada formulario está en [`docs/CRUD_Y_VALIDACIONES.md`](docs/CRUD_Y_VALIDACIONES.md).

### Ejecutar el experimento

1. *Experimentos* → abra «Efecto del contexto del esquema…» (se crea al instalar la demo).
2. Pulse **▶ Ejecutar experimento** (160 llamadas a la IA: 40 casos × 4 enfoques; consume créditos del proveedor).
3. Revise tablas, gráficos y la comparación de McNemar; exporte el **CSV** y el **paquete de reproducibilidad JSON**.
4. `php artisan querybi:experiment-report 1 --output=resultados.md` genera las tablas listas para el informe.

---

## 4. API REST (resumen)

Autenticación: `Authorization: Bearer <token>` (Perfil → *Generar token*).

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/v1/me` | Usuario del token |
| GET | `/api/v1/sources` | Fuentes accesibles |
| GET | `/api/v1/sources/{id}/schema` | Esquema habilitado de la fuente |
| POST | `/api/v1/queries` | `{data_source_id, question, parent_id?}` → ejecuta el flujo completo |
| GET | `/api/v1/queries` · `/api/v1/queries/{id}` | Historial / detalle con filas |
| POST | `/api/v1/queries/{id}/rerun` | `{sql}` → ejecuta SQL editado (validado) |
| POST | `/api/v1/sql/validate` | `{data_source_id, sql}` → resultado de la validación sin ejecutar |

```bash
curl -X POST http://localhost:8080/api/v1/queries \
  -H "Authorization: Bearer qbi_xxx" -H "Content-Type: application/json" \
  -d '{"data_source_id": 1, "question": "¿Cuántos clientes hay por ciudad?"}'
```

Especificación completa en [`docs/DOCUMENTACION_TECNICA.md`](docs/DOCUMENTACION_TECNICA.md#api-rest).

---

## 5. Seguridad: defensa en profundidad

1. **Validador SQL** (`SqlValidator`, 100 % propio, con tokenizador): una sola sentencia, solo `SELECT`/`WITH`, sin comentarios/variables, sin `INSERT/UPDATE/DELETE/DDL/INTO OUTFILE`, sin funciones peligrosas (`SLEEP`, `LOAD_FILE`…), solo **tablas y columnas habilitadas** (resuelve alias, CTE, subconsultas correlacionadas), `LIMIT` automático.
2. **Usuario de base de datos solo SELECT** (`querybi_ro`): aunque el validador fallara, la base rechaza escrituras.
3. **Sesión de solo lectura**, tiempo máximo de ejecución y máximo de filas.
4. **Esquema como lista blanca**: los campos ocultos (p. ej. `clientes.email`) no se envían a la IA y el validador los rechaza.
5. Credenciales de fuentes **cifradas** (`encrypted` cast) y nunca serializadas; claves de IA solo en `.env`; tokens de API guardados como hash SHA-256.
6. Roles + acceso por fuente + propiedad del historial; registro público siempre crea *analista*; no se puede dejar el sistema sin administrador.
7. CSRF, validación de entradas, limitación de tasa (login, consultas, API), protección contra inyección de fórmulas en CSV y auditoría de acciones.

---

## 6. Pruebas y qué se verificó

```bash
docker compose exec app php artisan test
```

* **Pruebas unitarias (75)** — validador SQL (incluye ~30 ataques), parser de respuestas de IA, constructor de prompts, comparador de resultados, estadística (Wilson/McNemar), métricas.
* **Pruebas de funcionalidad (Laravel)** — login, roles, acceso por fuente, registro, tokens, API, flujo con IA simulada, cifrado de credenciales, **validaciones (Form Requests), CRUD completo** (usuarios, fuentes, perfil, historial, experimentos y casos) y **prueba de integración con la IA** (éxito, error controlado y permisos).
* Los 40 SQL de referencia **validan y se ejecutan** sobre la base de ejemplo.

> **Nota de honestidad técnica:** los resultados *reales* del experimento dependen del modelo de IA y de su clave; este repositorio **no incluye cifras inventadas**. Las tablas de resultados deben generarse ejecutando el experimento (sección 3) y pegarse en el informe.

---

## 7. Estructura

```
app/
  Http/Controllers/        MVC: controladores web y API (Api/)
  Http/Requests/           Form Requests (validación centralizada, mensajes en español)
  Http/Middleware/         EnsureRole, ApiTokenAuth
  Models/                  Eloquent: User, DataSource, Schema*, Query, Experiment*, AuditLog
  Services/
    Ai/                    AnthropicClient, OpenAiClient, AiManager
    Sql/                   PromptBuilder, SqlValidator (+Tokenizer), SqlGenerator, QueryExecutor,
                           SchemaIntrospector, TextToSqlService, SqlResponseParser
    Experiments/           ExperimentRunner, ResultComparer, MetricsCalculator, Stats
    Demo/                  DemoDataset (datos deterministas), DemoCases (40 casos), DemoDatabase
  Console/Commands/        querybi:install-demo | ai-check | experiment | experiment-report | evidence
config/querybi.php         Configuración de IA, límites, enfoques
database/migrations        Esquema de la aplicación
resources/views            Vistas Blade (Tailwind + Alpine + Chart.js)
public/js, public/css      Renderizado de resultados, pantalla de consulta, estilos
routes/                    web.php (interfaz, /ajax) · api.php (/api/v1)
tests/                     Unit/ y Feature/
docker/, Dockerfile, docker-compose.yml
docs/                      Documentación técnica, investigación, casos, CRUD y validaciones, evidencias
  diagramas/               Arquitectura, ERD, navegación y flujo (PNG + código Mermaid editable)
  evidencia_bd.sql         Consultas para capturar la evidencia de la base de datos
```

## 8. Diagramas y evidencias

Diagramas (fuente `.mmd` en [`docs/diagramas/`](docs/diagramas), editables en <https://mermaid.live>):

**Arquitectura**

![Arquitectura](docs/diagramas/arquitectura.png)

**Modelo entidad-relación** (PK, FK y UK marcadas)

![ERD](docs/diagramas/erd.png)

**Mapa de navegación** · **Flujo de una consulta**: [`navegacion.png`](docs/diagramas/navegacion.png) · [`flujo_consulta.png`](docs/diagramas/flujo_consulta.png)

Evidencias para el informe (capturas del sistema y de la base de datos): ver [`docs/EVIDENCIAS.md`](docs/EVIDENCIAS.md).

## 9. Solución de problemas

| Síntoma | Causa / solución |
|---|---|
| «Falta ANTHROPIC_API_KEY…» | Defina la clave en `.env` y reinicie: `docker compose up -d`. |
| No sé si la IA está bien configurada | Ejecute `php artisan querybi:ai-check` o use **Admin → Fuentes → Probar IA**. |
| Error 401/404 del proveedor de IA | Revise `ANTHROPIC_MODEL` / `OPENAI_MODEL`: use un modelo disponible en su cuenta. |
| «No se pudo conectar» al probar una fuente | El servidor debe ser alcanzable **desde el contenedor** (use `db`, no `localhost`). |
| Consultas lentas | La IA tarda 2–15 s por consulta; el experimento completo, varios minutos. |
| Las sesiones se cierran al reiniciar | No cambie `APP_KEY`; con Docker se conserva en el volumen `app_storage`. |
