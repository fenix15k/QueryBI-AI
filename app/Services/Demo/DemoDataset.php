<?php

namespace App\Services\Demo;

/**
 * Base de datos de ejemplo "ventas_demo" (tienda de tecnología TecnoAndes, Perú).
 *
 * Es DETERMINISTA: con la misma semilla genera siempre los mismos datos, de modo que el
 * experimento sea reproducible en cualquier máquina. No depende del framework.
 */
class DemoDataset
{
    public const SEED = 2025;

    public const CATEGORIES = ['Laptops', 'Periféricos', 'Almacenamiento', 'Redes', 'Impresión', 'Accesorios'];

    /** [nombre, id_categoria (1..6), precio, costo, vendible, activo] */
    private const PRODUCTS = [
        ['Laptop Lenovo IdeaPad 3', 1, 2499, 1900, 1, 1],
        ['Laptop HP Pavilion 15', 1, 3199, 2500, 1, 1],
        ['Laptop Dell Inspiron 14', 1, 2899, 2250, 1, 1],
        ['Laptop ASUS Vivobook 15', 1, 2699, 2100, 1, 1],
        ['Laptop Acer Aspire 5', 1, 2399, 1850, 1, 0],
        ['MacBook Air M2', 1, 5299, 4400, 1, 1],
        ['Mouse Logitech M185', 2, 45, 28, 1, 1],
        ['Mouse Gamer Redragon', 2, 89, 55, 1, 1],
        ['Teclado Logitech K380', 2, 159, 105, 1, 1],
        ['Teclado Mecánico Redragon', 2, 219, 145, 1, 1],
        ['Monitor LG 24 pulgadas', 2, 549, 420, 1, 1],
        ['Monitor Samsung 27 pulgadas', 2, 799, 620, 1, 1],
        ['Webcam Logitech C920', 2, 289, 200, 1, 1],
        ['Audífonos HyperX Cloud', 2, 329, 230, 1, 1],
        ['Disco SSD 480GB Kingston', 3, 169, 115, 1, 1],
        ['Disco SSD 1TB WD', 3, 329, 240, 1, 1],
        ['Disco Duro Externo 1TB', 3, 279, 200, 1, 1],
        ['Memoria USB 64GB', 3, 35, 20, 1, 1],
        ['Tarjeta microSD 128GB', 3, 59, 38, 1, 1],
        ['Memoria RAM DDR4 8GB', 3, 129, 90, 1, 1],
        ['Memoria RAM DDR4 16GB', 3, 229, 165, 1, 0],
        ['Router TP-Link AX1800', 4, 249, 175, 1, 1],
        ['Switch 8 puertos', 4, 89, 58, 1, 1],
        ['Access Point Ubiquiti', 4, 389, 290, 1, 1],
        ['Cable UTP Cat6 caja 305m', 4, 459, 340, 1, 1],
        ['Repetidor WiFi', 4, 79, 50, 0, 1],
        ['Tarjeta de red USB', 4, 49, 30, 0, 1],
        ['Impresora Epson L3250', 5, 899, 700, 1, 1],
        ['Impresora HP LaserJet', 5, 1199, 950, 1, 1],
        ['Tinta Epson 664 negro', 5, 39, 24, 1, 1],
        ['Tinta Epson 664 color', 5, 39, 24, 1, 1],
        ['Tóner HP 105A', 5, 289, 210, 1, 0],
        ['Papel Bond A4 500 hojas', 5, 24, 16, 1, 1],
        ['Mochila para laptop', 6, 99, 60, 1, 1],
        ['Cargador universal para laptop', 6, 119, 75, 1, 1],
        ['Hub USB-C 7 en 1', 6, 149, 95, 1, 1],
        ['Regleta protectora', 6, 59, 36, 1, 1],
        ['Soporte para laptop', 6, 69, 42, 1, 1],
        ['Limpiador de pantallas', 6, 19, 9, 0, 1],
        ['Cable HDMI 2m', 6, 29, 15, 1, 0],
    ];

    private const NOMBRES = ['Carlos', 'María', 'José', 'Luis', 'Ana', 'Jorge', 'Rosa', 'Miguel', 'Carmen', 'Juan', 'Elena', 'Pedro',
        'Lucía', 'Diego', 'Sofía', 'Andrés', 'Patricia', 'Fernando', 'Gabriela', 'Ricardo', 'Valeria', 'Héctor', 'Mónica', 'Raúl',
        'Daniela', 'Óscar', 'Silvia', 'Manuel', 'Teresa', 'Eduardo'];

    private const APELLIDOS = ['Quispe', 'Flores', 'Rodríguez', 'Sánchez', 'García', 'Mamani', 'Huamán', 'Torres', 'Ramírez', 'Vargas',
        'Rojas', 'Castillo', 'Díaz', 'Chávez', 'Mendoza', 'Gutiérrez', 'Condori', 'Salazar', 'Paredes', 'Cárdenas', 'Espinoza',
        'Ríos', 'Valdivia', 'Palomino', 'Soto', 'Ccori', 'Medina', 'Cáceres'];

    private const EMPRESAS = ['Inversiones', 'Corporación', 'Servicios', 'Distribuidora', 'Constructora', 'Comercial', 'Grupo', 'Industrias'];
    private const EMPRESAS_SUFIJO = ['Andina', 'del Pacífico', 'Los Andes', 'Norte', 'Sur', 'Inca', 'Titan', 'Quantum', 'Delta', 'Horizonte',
        'Cumbre', 'Amazonas', 'Costa Verde', 'Nova', 'Sierra Azul'];

    private const CIUDADES = [
        'Lima' => 35, 'Arequipa' => 12, 'Trujillo' => 10, 'Cusco' => 9, 'Piura' => 8,
        'Chiclayo' => 7, 'Huaraz' => 5, 'Huancayo' => 5, 'Iquitos' => 5, 'Tacna' => 4,
    ];

    private const SUCURSALES = ['Lima Centro', 'Lima Norte', 'Arequipa', 'Trujillo', 'Cusco'];

    private const VENDEDORES = ['Alejandro Paz', 'Brenda Núñez', 'Cristian Ayala', 'Diana Cabrera', 'Erick Montoya', 'Fabiola Reyes', 'Gonzalo Lara', 'Hilda Benites'];

    private const PAGOS = ['Efectivo' => 25, 'Tarjeta' => 35, 'Transferencia' => 25, 'Yape' => 15];

    public const N_CLIENTES = 120;
    public const N_VENTAS = 1500;
    public const N_SIN_COMPRAS = 8;

    /** @return string[] sentencias DDL (MySQL / MariaDB) */
    public static function ddl(): array
    {
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        return [
            'SET FOREIGN_KEY_CHECKS=0',
            'DROP TABLE IF EXISTS detalle_ventas',
            'DROP TABLE IF EXISTS ventas',
            'DROP TABLE IF EXISTS productos',
            'DROP TABLE IF EXISTS categorias',
            'DROP TABLE IF EXISTS vendedores',
            'DROP TABLE IF EXISTS clientes',
            'SET FOREIGN_KEY_CHECKS=1',
            "CREATE TABLE categorias (
                id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(60) NOT NULL
            ) $opts",
            "CREATE TABLE productos (
                id_producto INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                id_categoria INT UNSIGNED NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                costo DECIMAL(10,2) NOT NULL,
                stock INT NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
            ) $opts",
            "CREATE TABLE clientes (
                id_cliente INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                email VARCHAR(150) NOT NULL,
                ciudad VARCHAR(60) NOT NULL,
                segmento VARCHAR(20) NOT NULL,
                fecha_registro DATE NOT NULL
            ) $opts",
            "CREATE TABLE vendedores (
                id_vendedor INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                sucursal VARCHAR(60) NOT NULL
            ) $opts",
            "CREATE TABLE ventas (
                id_venta INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_cliente INT UNSIGNED NOT NULL,
                id_vendedor INT UNSIGNED NOT NULL,
                fecha_venta DATE NOT NULL,
                total DECIMAL(12,2) NOT NULL,
                metodo_pago VARCHAR(20) NOT NULL,
                estado VARCHAR(20) NOT NULL,
                CONSTRAINT fk_ventas_cliente FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente),
                CONSTRAINT fk_ventas_vendedor FOREIGN KEY (id_vendedor) REFERENCES vendedores(id_vendedor)
            ) $opts",
            "CREATE TABLE detalle_ventas (
                id_detalle INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_venta INT UNSIGNED NOT NULL,
                id_producto INT UNSIGNED NOT NULL,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(12,2) NOT NULL,
                CONSTRAINT fk_detalle_venta FOREIGN KEY (id_venta) REFERENCES ventas(id_venta),
                CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
            ) $opts",
        ];
    }

    /** Descripciones de negocio por tabla/columna (se cargan como contexto del esquema). */
    public static function descriptions(): array
    {
        return [
            'categorias' => ['_' => 'Categorías de productos de la tienda.', 'nombre' => 'Nombre de la categoría'],
            'productos' => [
                '_' => 'Catálogo de productos de tecnología.',
                'precio_unitario' => 'Precio de venta de lista en soles (PEN)',
                'costo' => 'Costo de adquisición en soles; ganancia = precio - costo',
                'stock' => 'Unidades disponibles en almacén',
                'activo' => '1 = producto activo, 0 = descontinuado',
            ],
            'clientes' => [
                '_' => 'Clientes registrados (personas y empresas).',
                'ciudad' => 'Ciudad del cliente (Lima, Arequipa, Cusco...)',
                'segmento' => "Valores: 'Minorista', 'Mayorista', 'Corporativo'",
                'fecha_registro' => 'Fecha en que el cliente se registró',
            ],
            'vendedores' => ['_' => 'Vendedores de la tienda.', 'sucursal' => 'Sucursal a la que pertenece el vendedor'],
            'ventas' => [
                '_' => 'Cabecera de ventas. Una fila por venta.',
                'total' => 'Monto total de la venta en soles (PEN)',
                'metodo_pago' => "Valores: 'Efectivo', 'Tarjeta', 'Transferencia', 'Yape'",
                'estado' => "Valores: 'Completada', 'Anulada', 'Pendiente'. Una venta cuenta como realizada solo si está 'Completada'",
                'fecha_venta' => 'Fecha de la venta (datos de octubre 2024 a diciembre 2025)',
            ],
            'detalle_ventas' => [
                '_' => 'Líneas de cada venta (productos vendidos).',
                'cantidad' => 'Unidades vendidas del producto',
                'precio_unitario' => 'Precio al que se vendió la unidad',
                'subtotal' => 'cantidad * precio_unitario',
            ],
        ];
    }

    public static function businessContext(): string
    {
        return "Base de datos de TecnoAndes, tienda peruana de tecnología. Moneda: soles (PEN).\n"
            ."Regla de negocio: una venta cuenta como realizada solo si ventas.estado = 'Completada'; "
            ."las ventas 'Anulada' o 'Pendiente' no se consideran en montos ni conteos de ventas, salvo que el usuario las pida expresamente.\n"
            ."Los datos de ventas van de octubre de 2024 a diciembre de 2025.";
    }

    /**
     * Genera todas las filas. Orden de claves = orden de inserción (respeta FKs).
     *
     * @return array<string, array<int, array<string,mixed>>>
     */
    public static function rows(): array
    {
        mt_srand(self::SEED);

        $categorias = [];
        foreach (self::CATEGORIES as $i => $name) {
            $categorias[] = ['id_categoria' => $i + 1, 'nombre' => $name];
        }

        $productos = [];
        $sellable = [];
        foreach (self::PRODUCTS as $i => [$name, $cat, $price, $cost, $sells, $active]) {
            $id = $i + 1;
            $productos[] = [
                'id_producto' => $id, 'nombre' => $name, 'id_categoria' => $cat,
                'precio_unitario' => number_format($price, 2, '.', ''), 'costo' => number_format($cost, 2, '.', ''),
                'stock' => $cat === 1 ? mt_rand(3, 25) : mt_rand(8, 140), 'activo' => $active,
            ];
            if ($sells) {
                // Popularidad: accesorios y periféricos se venden más que laptops
                $weight = match ($cat) {
                    1 => 3, 2 => 8, 3 => 8, 4 => 5, 5 => 6, default => 9,
                };
                $sellable[] = ['id' => $id, 'cat' => $cat, 'price' => $price, 'weight' => $weight];
            }
        }
        // Dos productos con poco stock para consultas de inventario
        $productos[16]['stock'] = 12;
        $productos[34]['stock'] = 9;

        $vendedores = [];
        foreach (self::VENDEDORES as $i => $name) {
            $vendedores[] = ['id_vendedor' => $i + 1, 'nombre' => $name, 'sucursal' => self::SUCURSALES[$i % count(self::SUCURSALES)]];
        }

        $ciudades = self::expandWeights(self::CIUDADES);
        $clientes = [];
        for ($i = 1; $i <= self::N_CLIENTES; $i++) {
            $r = mt_rand(1, 100);
            $segmento = $r <= 60 ? 'Minorista' : ($r <= 85 ? 'Mayorista' : 'Corporativo');
            if ($segmento === 'Corporativo') {
                $nombre = self::EMPRESAS[mt_rand(0, count(self::EMPRESAS) - 1)].' '.self::EMPRESAS_SUFIJO[mt_rand(0, count(self::EMPRESAS_SUFIJO) - 1)].' S.A.C.';
            } else {
                $nombre = self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)].' '
                    .self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)].' '
                    .self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
            }
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '.', iconv('UTF-8', 'ASCII//TRANSLIT', $nombre)));
            $clientes[] = [
                'id_cliente' => $i,
                'nombre' => $nombre,
                'email' => trim($slug, '.').$i.'@correo.pe',
                'ciudad' => $ciudades[mt_rand(0, count($ciudades) - 1)],
                'segmento' => $segmento,
                'fecha_registro' => self::randomDate('2023-01-01', '2025-10-31'),
            ];
        }

        // Clientes que nunca compran: los últimos N_SIN_COMPRAS ids "barajados" de forma determinista
        $ids = range(1, self::N_CLIENTES);
        $noBuy = [];
        while (count($noBuy) < self::N_SIN_COMPRAS) {
            $pick = mt_rand(1, self::N_CLIENTES);
            $noBuy[$pick] = true;
        }
        $buyers = array_values(array_filter($ids, fn ($id) => ! isset($noBuy[$id])));
        $registro = [];
        foreach ($clientes as $c) {
            $registro[$c['id_cliente']] = $c['fecha_registro'];
        }
        // Peso tipo Zipf: algunos clientes compran mucho más
        $buyerWeight = [];
        foreach ($buyers as $rank => $id) {
            $buyerWeight[$id] = 1.0 / pow(($rank % 40) + 1, 0.55);
        }

        $pagos = self::expandWeights(self::PAGOS);
        $ventas = [];
        $detalle = [];
        $idDetalle = 1;
        $totalWeight = array_sum(array_column($sellable, 'weight'));

        for ($v = 1; $v <= self::N_VENTAS; $v++) {
            // 28% de las ventas en nov-dic 2025 (campaña de fin de año)
            $fecha = mt_rand(1, 100) <= 28
                ? self::randomDate('2025-11-01', '2025-12-31')
                : self::randomDate('2024-10-01', '2025-12-31');

            // Cliente elegible: ya registrado en esa fecha
            $eligible = array_filter($buyers, fn ($id) => $registro[$id] <= $fecha);
            if (empty($eligible)) {
                $eligible = $buyers;
                $fecha = max($fecha, '2025-01-01');
            }
            $idCliente = self::weightedPick($eligible, $buyerWeight);

            $r = mt_rand(1, 100);
            $estado = $r <= 90 ? 'Completada' : ($r <= 95 ? 'Anulada' : 'Pendiente');

            $nItems = mt_rand(1, 4);
            $chosen = [];
            $total = 0;
            for ($k = 0; $k < $nItems; $k++) {
                $p = self::pickProduct($sellable, $totalWeight);
                if (isset($chosen[$p['id']])) {
                    continue;
                }
                $chosen[$p['id']] = true;
                $qty = $p['cat'] === 1 ? mt_rand(1, 2) : mt_rand(1, 5);
                $sub = $qty * $p['price'];
                $total += $sub;
                $detalle[] = [
                    'id_detalle' => $idDetalle++, 'id_venta' => $v, 'id_producto' => $p['id'], 'cantidad' => $qty,
                    'precio_unitario' => number_format($p['price'], 2, '.', ''), 'subtotal' => number_format($sub, 2, '.', ''),
                ];
            }

            $ventas[] = [
                'id_venta' => $v, 'id_cliente' => $idCliente, 'id_vendedor' => mt_rand(1, count($vendedores)),
                'fecha_venta' => $fecha, 'total' => number_format($total, 2, '.', ''),
                'metodo_pago' => $pagos[mt_rand(0, count($pagos) - 1)], 'estado' => $estado,
            ];
        }

        return [
            'categorias' => $categorias, 'vendedores' => $vendedores, 'productos' => $productos,
            'clientes' => $clientes, 'ventas' => $ventas, 'detalle_ventas' => $detalle,
        ];
    }

    private static function expandWeights(array $map): array
    {
        $out = [];
        foreach ($map as $k => $w) {
            for ($i = 0; $i < $w; $i++) {
                $out[] = $k;
            }
        }

        return $out;
    }

    private static function randomDate(string $from, string $to): string
    {
        $a = strtotime($from);
        $b = strtotime($to);
        $days = intdiv($b - $a, 86400);

        return date('Y-m-d', $a + mt_rand(0, $days) * 86400);
    }

    private static function weightedPick(array $ids, array $weights): int
    {
        $sum = 0.0;
        foreach ($ids as $id) {
            $sum += $weights[$id];
        }
        $r = (mt_rand() / mt_getrandmax()) * $sum;
        foreach ($ids as $id) {
            $r -= $weights[$id];
            if ($r <= 0) {
                return $id;
            }
        }

        return (int) end($ids);
    }

    private static function pickProduct(array $sellable, int $totalWeight): array
    {
        $r = mt_rand(1, $totalWeight);
        foreach ($sellable as $p) {
            $r -= $p['weight'];
            if ($r <= 0) {
                return $p;
            }
        }

        return end($sellable);
    }
}
