-- ============================================================================
--  QueryBI AI — Evidencia de base de datos (MySQL 8 / MariaDB)
--  Ejecútelo en phpMyAdmin, MySQL Workbench o:  mysql -uroot -p < docs/evidencia_bd.sql
--  Cada bloque devuelve una tabla: tome una captura de pantalla de cada resultado.
--  (Alternativa: php artisan querybi:evidence)
-- ============================================================================
USE querybi;

-- 1) Migraciones aplicadas
SELECT id, migration, batch FROM migrations ORDER BY id;

-- 2) Tablas creadas con su número exacto de filas
SELECT 'users'              AS tabla, COUNT(*) AS filas FROM users
UNION ALL SELECT 'data_sources',      COUNT(*) FROM data_sources
UNION ALL SELECT 'data_source_user',  COUNT(*) FROM data_source_user
UNION ALL SELECT 'schema_tables',     COUNT(*) FROM schema_tables
UNION ALL SELECT 'schema_columns',    COUNT(*) FROM schema_columns
UNION ALL SELECT 'schema_relations',  COUNT(*) FROM schema_relations
UNION ALL SELECT 'queries',           COUNT(*) FROM queries
UNION ALL SELECT 'experiments',       COUNT(*) FROM experiments
UNION ALL SELECT 'experiment_cases',  COUNT(*) FROM experiment_cases
UNION ALL SELECT 'experiment_runs',   COUNT(*) FROM experiment_runs
UNION ALL SELECT 'audit_logs',        COUNT(*) FROM audit_logs;

-- 3) Estructura (motor, intercalación)
SELECT table_name AS tabla, engine AS motor, table_collation AS intercalacion
FROM information_schema.tables
WHERE table_schema = 'querybi' AND table_type = 'BASE TABLE'
ORDER BY table_name;

-- 4) Claves foráneas (integridad referencial)
SELECT k.table_name AS tabla, k.column_name AS campo,
       k.referenced_table_name AS referencia, k.referenced_column_name AS campo_ref,
       r.delete_rule AS al_borrar
FROM information_schema.key_column_usage k
JOIN information_schema.referential_constraints r
  ON r.constraint_schema = k.constraint_schema AND r.constraint_name = k.constraint_name
WHERE k.table_schema = 'querybi' AND k.referenced_table_name IS NOT NULL
ORDER BY k.table_name, k.column_name;

-- 5) Estructura de las tablas principales
DESCRIBE users;
DESCRIBE data_sources;
DESCRIBE queries;

-- 6) Usuarios: las contraseñas están con hash bcrypt ($2y$...), nunca en texto plano
SELECT id, name, email, role, is_active,
       LEFT(password, 4)        AS prefijo_hash,
       CHAR_LENGTH(password)    AS largo_hash
FROM users ORDER BY id;

-- 7) Fuentes de datos registradas (la contraseña de cada fuente se guarda CIFRADA y no se muestra)
SELECT id, name, host, port, `database`, username, is_active, is_demo, last_synced_at FROM data_sources;

-- 8) Persistencia: historial de consultas por estado
SELECT status AS estado, COUNT(*) AS consultas FROM queries GROUP BY status;

-- 9) Últimas acciones auditadas
SELECT id, user_id, action AS accion, entity_type, created_at FROM audit_logs ORDER BY id DESC LIMIT 15;
