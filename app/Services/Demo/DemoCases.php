<?php

namespace App\Services\Demo;

/**
 * Conjunto de casos de evaluación (gold standard) para la base ventas_demo.
 * 40 preguntas en lenguaje natural con su SQL de referencia, clasificadas por dificultad.
 *
 * La corrección se mide por "execution accuracy": se ejecuta el SQL de referencia y el SQL
 * generado y se comparan los conjuntos de resultados (ver ResultComparer).
 */
class DemoCases
{
    /** @return array<int, array{question:string, expected_sql:string, difficulty:string, category:string}> */
    public static function all(): array
    {
        $c = fn (string $q, string $sql, string $d, string $cat) => [
            'question' => $q, 'expected_sql' => trim(preg_replace('/\s+/', ' ', $sql)), 'difficulty' => $d, 'category' => $cat,
        ];

        return [
            // ───────────── FÁCIL (consultas sobre una sola tabla) ─────────────
            $c('¿Cuántos clientes hay registrados?', 'SELECT COUNT(*) AS total_clientes FROM clientes', 'easy', 'conteo'),
            $c('¿Cuántos productos activos tenemos?', 'SELECT COUNT(*) AS total FROM productos WHERE activo = 1', 'easy', 'conteo'),
            $c('Muéstrame los nombres de todas las categorías de productos', 'SELECT nombre FROM categorias', 'easy', 'listado'),
            $c('¿Cuál es el precio del producto más caro?', 'SELECT MAX(precio_unitario) AS precio_maximo FROM productos', 'easy', 'agregación'),
            $c('¿Cuántos vendedores trabajan en la tienda?', 'SELECT COUNT(*) AS total_vendedores FROM vendedores', 'easy', 'conteo'),
            $c('¿Cuántas ventas completadas se registraron en total?', "SELECT COUNT(*) AS total FROM ventas WHERE estado = 'Completada'", 'easy', 'conteo'),
            $c('¿Cuántos clientes hay en cada ciudad?', 'SELECT ciudad, COUNT(*) AS total_clientes FROM clientes GROUP BY ciudad', 'easy', 'agrupación'),
            $c('¿Cuál es el monto total de las ventas completadas del año 2025?', "SELECT SUM(total) AS monto_total FROM ventas WHERE estado = 'Completada' AND YEAR(fecha_venta) = 2025", 'easy', 'agregación'),
            $c('Lista los productos con stock menor a 20 unidades', 'SELECT nombre, stock FROM productos WHERE stock < 20', 'easy', 'filtro'),
            $c('¿Cuántos clientes pertenecen al segmento Corporativo?', "SELECT COUNT(*) AS total FROM clientes WHERE segmento = 'Corporativo'", 'easy', 'conteo'),
            $c('¿Cuál es el precio promedio de los productos?', 'SELECT AVG(precio_unitario) AS precio_promedio FROM productos', 'easy', 'agregación'),
            $c('¿Cuántas ventas fueron anuladas?', "SELECT COUNT(*) AS total FROM ventas WHERE estado = 'Anulada'", 'easy', 'conteo'),

            // ───────────── MEDIO (JOIN, GROUP BY, subconsultas simples) ─────────────
            $c('¿Cuántas ventas completadas se realizaron durante cada mes del año 2025?',
                "SELECT MONTH(fecha_venta) AS mes, COUNT(*) AS cantidad FROM ventas WHERE estado = 'Completada' AND YEAR(fecha_venta) = 2025 GROUP BY MONTH(fecha_venta) ORDER BY mes",
                'medium', 'series de tiempo'),
            $c('¿Cuáles son los cinco productos con mayor cantidad de unidades vendidas?',
                "SELECT p.nombre, SUM(d.cantidad) AS unidades FROM detalle_ventas d JOIN productos p ON p.id_producto = d.id_producto JOIN ventas v ON v.id_venta = d.id_venta WHERE v.estado = 'Completada' GROUP BY p.id_producto, p.nombre ORDER BY unidades DESC LIMIT 5",
                'medium', 'ranking'),
            $c('¿Cuánto vendimos por ciudad?',
                "SELECT c.ciudad, SUM(v.total) AS total_vendido FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente WHERE v.estado = 'Completada' GROUP BY c.ciudad",
                'medium', 'join'),
            $c('¿Cuál es el monto total vendido por cada método de pago?',
                "SELECT metodo_pago, SUM(total) AS total_vendido FROM ventas WHERE estado = 'Completada' GROUP BY metodo_pago",
                'medium', 'agrupación'),
            $c('¿Cuántas unidades se vendieron por categoría de producto?',
                "SELECT ca.nombre AS categoria, SUM(d.cantidad) AS unidades FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta JOIN productos p ON p.id_producto = d.id_producto JOIN categorias ca ON ca.id_categoria = p.id_categoria WHERE v.estado = 'Completada' GROUP BY ca.id_categoria, ca.nombre",
                'medium', 'join'),
            $c('¿Quiénes son los 3 clientes que más dinero han gastado?',
                "SELECT c.nombre, SUM(v.total) AS gasto_total FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente WHERE v.estado = 'Completada' GROUP BY c.id_cliente, c.nombre ORDER BY gasto_total DESC LIMIT 3",
                'medium', 'ranking'),
            $c('¿Cuánto vendió cada vendedor?',
                "SELECT vd.nombre, SUM(v.total) AS total_vendido FROM ventas v JOIN vendedores vd ON vd.id_vendedor = v.id_vendedor WHERE v.estado = 'Completada' GROUP BY vd.id_vendedor, vd.nombre",
                'medium', 'join'),
            $c('¿Qué clientes nunca han realizado ninguna venta?',
                'SELECT c.nombre FROM clientes c LEFT JOIN ventas v ON v.id_cliente = c.id_cliente WHERE v.id_venta IS NULL',
                'medium', 'anti-join'),
            $c('¿Cuál es el ticket promedio de las ventas completadas por segmento de cliente?',
                "SELECT c.segmento, AVG(v.total) AS ticket_promedio FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente WHERE v.estado = 'Completada' GROUP BY c.segmento",
                'medium', 'join'),
            $c('¿Cuántas ventas se anularon en cada mes de 2025?',
                "SELECT MONTH(fecha_venta) AS mes, COUNT(*) AS anuladas FROM ventas WHERE estado = 'Anulada' AND YEAR(fecha_venta) = 2025 GROUP BY MONTH(fecha_venta) ORDER BY mes",
                'medium', 'series de tiempo'),
            $c('¿Cuánto se vendió en el primer trimestre de 2025?',
                "SELECT SUM(total) AS total_vendido FROM ventas WHERE estado = 'Completada' AND fecha_venta BETWEEN '2025-01-01' AND '2025-03-31'",
                'medium', 'agregación'),
            $c('¿Qué productos nunca se han vendido?',
                'SELECT p.nombre FROM productos p LEFT JOIN detalle_ventas d ON d.id_producto = p.id_producto WHERE d.id_detalle IS NULL',
                'medium', 'anti-join'),
            $c('¿Cuál es la ganancia total de las ventas completadas (precio de venta menos costo del producto)?',
                "SELECT SUM(d.cantidad * (d.precio_unitario - p.costo)) AS ganancia_total FROM detalle_ventas d JOIN productos p ON p.id_producto = d.id_producto JOIN ventas v ON v.id_venta = d.id_venta WHERE v.estado = 'Completada'",
                'medium', 'join'),
            $c('¿Cuántos clientes se registraron en cada año?',
                'SELECT YEAR(fecha_registro) AS anio, COUNT(*) AS total_clientes FROM clientes GROUP BY YEAR(fecha_registro) ORDER BY anio',
                'medium', 'series de tiempo'),
            $c('¿Cuántos productos hay en cada categoría?',
                'SELECT ca.nombre AS categoria, COUNT(*) AS total_productos FROM productos p JOIN categorias ca ON ca.id_categoria = p.id_categoria GROUP BY ca.id_categoria, ca.nombre',
                'medium', 'join'),
            $c('¿Cuánto se vendió en cada sucursal?',
                "SELECT vd.sucursal, SUM(v.total) AS total_vendido FROM ventas v JOIN vendedores vd ON vd.id_vendedor = v.id_vendedor WHERE v.estado = 'Completada' GROUP BY vd.sucursal",
                'medium', 'join'),

            // ───────────── DIFÍCIL (subconsultas, CTE, funciones de ventana, varias tablas) ─────────────
            $c('¿Cuáles fueron las ventas mensuales de cada producto durante el año 2025?',
                "SELECT p.nombre, MONTH(v.fecha_venta) AS mes, SUM(d.subtotal) AS ventas FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta JOIN productos p ON p.id_producto = d.id_producto WHERE v.estado = 'Completada' AND YEAR(v.fecha_venta) = 2025 GROUP BY p.id_producto, p.nombre, MONTH(v.fecha_venta) ORDER BY p.nombre, mes",
                'hard', 'series de tiempo'),
            $c('¿Qué productos tienen ventas totales en soles superiores al promedio de ventas por producto?',
                "SELECT p.nombre, SUM(d.subtotal) AS total FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta JOIN productos p ON p.id_producto = d.id_producto WHERE v.estado = 'Completada' GROUP BY p.id_producto, p.nombre HAVING SUM(d.subtotal) > (SELECT AVG(t.total) FROM (SELECT SUM(d2.subtotal) AS total FROM detalle_ventas d2 JOIN ventas v2 ON v2.id_venta = d2.id_venta WHERE v2.estado = 'Completada' GROUP BY d2.id_producto) t)",
                'hard', 'subconsulta'),
            $c('¿Qué ciudad generó el mayor monto de ventas?',
                "SELECT c.ciudad, SUM(v.total) AS total_vendido FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente WHERE v.estado = 'Completada' GROUP BY c.ciudad ORDER BY total_vendido DESC LIMIT 1",
                'hard', 'ranking'),
            $c('¿Cuál fue el número de mes de 2025 con mayor monto de ventas y cuánto se vendió?',
                "SELECT MONTH(fecha_venta) AS mes, SUM(total) AS total_vendido FROM ventas WHERE estado = 'Completada' AND YEAR(fecha_venta) = 2025 GROUP BY MONTH(fecha_venta) ORDER BY total_vendido DESC LIMIT 1",
                'hard', 'ranking'),
            $c('¿Qué clientes han comprado productos de las 6 categorías distintas?',
                "SELECT c.nombre, COUNT(DISTINCT p.id_categoria) AS categorias FROM ventas v JOIN clientes c ON c.id_cliente = v.id_cliente JOIN detalle_ventas d ON d.id_venta = v.id_venta JOIN productos p ON p.id_producto = d.id_producto WHERE v.estado = 'Completada' GROUP BY c.id_cliente, c.nombre HAVING COUNT(DISTINCT p.id_categoria) >= 6",
                'hard', 'having'),
            $c('¿Qué porcentaje de las ventas registradas está completado?',
                "SELECT ROUND(100 * SUM(CASE WHEN estado = 'Completada' THEN 1 ELSE 0 END) / COUNT(*), 2) AS porcentaje FROM ventas",
                'hard', 'agregación condicional'),
            $c('¿Cuál es el producto más vendido en unidades de cada categoría?',
                "WITH r AS (SELECT ca.nombre AS categoria, p.nombre AS producto, SUM(d.cantidad) AS unidades, ROW_NUMBER() OVER (PARTITION BY ca.id_categoria ORDER BY SUM(d.cantidad) DESC) AS rn FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta JOIN productos p ON p.id_producto = d.id_producto JOIN categorias ca ON ca.id_categoria = p.id_categoria WHERE v.estado = 'Completada' GROUP BY ca.id_categoria, ca.nombre, p.id_producto, p.nombre) SELECT categoria, producto, unidades FROM r WHERE rn = 1",
                'hard', 'ventana'),
            $c('¿Cuál es el gasto promedio por cliente en cada ciudad?',
                "SELECT t.ciudad, AVG(t.gasto) AS gasto_promedio FROM (SELECT c.id_cliente, c.ciudad, SUM(v.total) AS gasto FROM clientes c JOIN ventas v ON v.id_cliente = c.id_cliente WHERE v.estado = 'Completada' GROUP BY c.id_cliente, c.ciudad) t GROUP BY t.ciudad",
                'hard', 'subconsulta'),
            $c('¿Cuántos clientes realizaron más de 10 compras completadas?',
                "SELECT COUNT(*) AS total_clientes FROM (SELECT id_cliente FROM ventas WHERE estado = 'Completada' GROUP BY id_cliente HAVING COUNT(*) > 10) t",
                'hard', 'subconsulta'),
            $c('Muestra las ventas acumuladas mes a mes durante 2025',
                "SELECT MONTH(fecha_venta) AS mes, SUM(SUM(total)) OVER (ORDER BY MONTH(fecha_venta)) AS acumulado FROM ventas WHERE estado = 'Completada' AND YEAR(fecha_venta) = 2025 GROUP BY MONTH(fecha_venta) ORDER BY mes",
                'hard', 'ventana'),
            $c('¿Qué clientes compraron en diciembre de 2025 pero no compraron en noviembre de 2025?',
                "SELECT DISTINCT c.nombre FROM clientes c JOIN ventas v ON v.id_cliente = c.id_cliente WHERE v.estado = 'Completada' AND v.fecha_venta BETWEEN '2025-12-01' AND '2025-12-31' AND NOT EXISTS (SELECT 1 FROM ventas v2 WHERE v2.id_cliente = c.id_cliente AND v2.estado = 'Completada' AND v2.fecha_venta BETWEEN '2025-11-01' AND '2025-11-30')",
                'hard', 'subconsulta'),
            $c('¿Cuál es el margen de ganancia porcentual de cada categoría de producto?',
                "SELECT ca.nombre AS categoria, ROUND(100 * SUM(d.cantidad * (d.precio_unitario - p.costo)) / SUM(d.subtotal), 2) AS margen_porcentual FROM detalle_ventas d JOIN ventas v ON v.id_venta = d.id_venta JOIN productos p ON p.id_producto = d.id_producto JOIN categorias ca ON ca.id_categoria = p.id_categoria WHERE v.estado = 'Completada' GROUP BY ca.id_categoria, ca.nombre",
                'hard', 'agregación condicional'),
        ];
    }
}
