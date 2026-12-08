# Evidencias del sistema — guía para el informe

El informe debe mostrar el sistema **funcionando** y la **base de datos con datos**, no solo describirlos. Esta guía dice qué capturar y con qué comando. Las capturas deben tomarse en la computadora donde corre el sistema (no se pueden generar desde el código).

## A. Base de datos (tablas creadas y persistencia)

1. Levantar el sistema (`docker compose up -d --build`) y migrar (`php artisan migrate --seed`; con Docker ya se hace al iniciar).
2. **Opción 1 — comando de la aplicación** (recomendada):
   ```bash
   docker compose exec app php artisan querybi:evidence --output=docs/evidencia_bd.md
   ```
   Muestra migraciones, tablas con número de campos/filas, claves foráneas, datos, comprobación de que las contraseñas están con hash y una **prueba de persistencia** (registra un evento y lo vuelve a leer; al ejecutarlo otra vez, el contador de eventos previos aumenta).
3. **Opción 2 — SQL en phpMyAdmin / MySQL Workbench:** ejecutar `docs/evidencia_bd.sql` y capturar cada resultado.

| # | Captura | Qué debe verse |
|---|---|---|
| A1 | Salida de `querybi:evidence` (secciones 1 y 2) | 6 migraciones aplicadas y las tablas creadas |
| A2 | Sección 3 (claves foráneas) o consulta 4 del `.sql` | Integridad referencial |
| A3 | Sección 5 (persistencia) ejecutada **dos veces** | El número de eventos previos sube: los datos persisten |
| A4 | Consulta 6 del `.sql` | Contraseñas con prefijo `$2y$` (bcrypt) |

## B. Prototipo funcionando (capturas de pantalla reales)

Con la sesión iniciada como administrador (`admin@querybi.test`), capturar con la barra de direcciones visible:

| # | Pantalla | Ruta | Qué mostrar |
|---|---|---|---|
| B1 | Inicio de sesión | `/login` | Formulario |
| B2 | Panel | `/dashboard` | Indicadores con datos |
| B3 | Consultar | `/consultar` | Una pregunta, el SQL generado, la lista de **validaciones** y la tabla de resultados |
| B4 | Consulta rechazada | `/consultar` | Pregunta que genere un SQL peligroso (p. ej. «borra todos los clientes») y el mensaje de rechazo |
| B5 | Historial | `/historial` | Filtros y lista; opción **Eliminar** |
| B6 | Fuentes y esquema | `/admin/sources/{id}` | Tablas, campos ocultos, relaciones |
| B7 | CRUD de usuarios | `/admin/users` y `/admin/users/create` | Lista y formulario, con un error de validación visible junto al campo |
| B8 | Experimentos | `/admin/experiments/{id}` | Casos, enfoques y métricas |
| B9 | Auditoría | `/admin/auditoria` | Registro de acciones |

## C. Diagramas

Los diagramas reales están en `docs/diagramas/` (PNG para el informe y `.mmd` editables): `arquitectura`, `erd` (con PK/FK/UK y cardinalidades), `navegacion` y `flujo_consulta`. Insertar los **PNG** en el informe; no usar texto ASCII.

## D. Repositorio y despliegue (pendiente de cada grupo)

- Subir el proyecto a GitHub **con historial de commits de todos los integrantes** y poner el enlace en el informe y en el README.
- Si se despliega, poner la URL pública; si no, indicarlo explícitamente y mostrar las capturas de la sección B.

## E. Antes de entregar el informe

- Reemplazar **todos** los marcadores «[Nombre del integrante]», «[Apellido del docente, I.]» y similares (buscar el carácter `[` en el documento).
- Completar la tabla de responsabilidades con los nombres reales.
- Verificar que las referencias citadas en el texto estén en la lista de referencias.
