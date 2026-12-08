# CRUD y validaciones — QueryBI AI

Resumen de qué operaciones tiene cada entidad, quién puede hacerlas y qué se valida. Las reglas viven en `app/Http/Requests/` (Form Requests) y los mensajes están en español (`lang/es/validation.php`).

## 1. Matriz CRUD

| Entidad | Crear | Leer | Actualizar | Eliminar | Quién |
|---|---|---|---|---|---|
| **Usuarios** | `POST /admin/users` | `GET /admin/users` (con búsqueda y paginación) | `PUT /admin/users/{id}` | `DELETE /admin/users/{id}` | Administrador |
| **Mi perfil** (propio) | Registro `POST /registro` | `GET /perfil` | `PUT /perfil` (nombre y correo) · `PUT /perfil/password` · token de API | — | Cada usuario |
| **Fuentes de datos** | `POST /admin/sources` | `GET /admin/sources`, `/{id}` | `PUT /admin/sources/{id}` · contexto · accesos | `DELETE /admin/sources/{id}` | Administrador |
| **Esquema** (tablas, campos, relaciones) | Sincronizar · `POST …/relations` | Vista de la fuente | `PATCH /admin/schema/tables/{id}` · `…/columns/{id}` | `DELETE /admin/relations/{id}` | Administrador |
| **Consultas / historial** | `POST /ajax/queries` · `/api/v1/queries` | `GET /historial`, `/historial/{id}` | Valoración 👍/👎 · volver a ejecutar SQL editado | `DELETE /historial/{id}` | Autor (o administrador) |
| **Experimentos** | `POST /admin/experiments` | `GET /admin/experiments`, `/{id}` | `PUT /admin/experiments/{id}` | `DELETE /admin/experiments/{id}` | Administrador |
| **Casos de evaluación** | `POST …/cases` · importar CSV/JSON | Dentro del experimento | `PUT /admin/cases/{id}` | `DELETE /admin/cases/{id}` | Administrador |
| **Auditoría** | Automática | `GET /admin/auditoria` | — (inmutable) | — | Administrador |

## 2. Validaciones por formulario

| Formulario (Form Request) | Reglas principales |
|---|---|
| `RegisterRequest` / `UserRequest` | Nombre 2–120 caracteres, solo letras (con tildes), espacios, punto, apóstrofo y guion · correo válido (RFC), único, máx. 190 · contraseña 8–72 caracteres con letras y números · rol dentro de la lista permitida · el registro público **nunca** acepta rol. |
| `LoginRequest` | Correo con formato válido · contraseña obligatoria. |
| `UpdateProfileRequest` | Nombre y correo con las mismas reglas; el correo único ignora al propio usuario; **no** acepta rol ni estado. |
| `UpdatePasswordRequest` | Contraseña actual obligatoria y correcta · nueva 8–72, con letras y números, confirmada y **distinta** de la actual. |
| `DataSourceRequest` | Nombre único 3–120 · servidor solo `A-Z a-z 0-9 . - _` · puerto 1–65535 · base y usuario con caracteres permitidos · contraseña opcional al editar (vacío = conservar). |
| `SourceContextRequest` | Notas ≤ 4000 · hasta 10 ejemplos · cada ejemplo necesita **pregunta y SQL** (o ninguno). |
| `RelationRequest` | Dos campos distintos que existan **y pertenezcan a la misma fuente**. |
| `SchemaItemRequest` | Descripción ≤ 500 · estado habilitado/oculto booleano. |
| `ExperimentRequest` | Nombre único 3–160 · pregunta ≥ 10 caracteres · fuente existente · **≥ 2 enfoques distintos** de la lista · temperatura 0–1. Si ya hay ejecuciones, no se puede cambiar fuente, enfoques ni temperatura. |
| `ExperimentCaseRequest` | Pregunta 5–600 · SQL de referencia ≤ 4000 y **validado contra el esquema** (`SqlValidator`) · dificultad de la lista. |
| `AskQueryRequest` | Fuente existente (el permiso de acceso se comprueba en el controlador) · pregunta de 3 a N caracteres (`querybi.sql.max_question_length`) · enfoque de la lista. |
| `RerunQueryRequest` / `ValidateSqlRequest` | SQL obligatorio con longitud máxima; **se vuelve a validar en el servidor** (una sola sentencia, solo `SELECT`, solo tablas habilitadas). |
| `FeedbackRequest` | Valoración `correct` o `incorrect` · comentario ≤ 500. |

Además de las reglas del servidor, los formularios llevan validación en el navegador (`required`, `minlength`, `maxlength`, `pattern`, `type=email`) y el error aparece **junto al campo** (`<x-field-error>`). La validación del navegador es solo una ayuda: el servidor siempre revalida.

## 3. Reglas de integridad (no son de formato)

- No se puede eliminar ni desactivar al **único administrador activo**, ni auto-eliminarse.
- Al borrar una consulta, sus consultas de seguimiento se conservan (`parent_id` queda nulo).
- Al borrar una fuente se borran en cascada su esquema, su historial y sus experimentos (el formulario avisa).
- Editar un caso de evaluación descarta sus ejecuciones previas (ya no serían comparables).
- Toda operación de alta, edición y baja queda en la **auditoría**.

## 4. Pruebas automáticas

`tests/Feature/ValidationAndCrudTest.php` y `tests/Feature/CrudCompletoTest.php` cubren los casos anteriores (permisos 403, datos inválidos 422, conservación de contraseña al editar, borrado por autor/administrador, bloqueo de cambios en experimentos con ejecuciones, relaciones entre fuentes distintas, etc.). Ejecutar con `php artisan test`.
