<?php
// Fase 3 ventas: tablas sales y sale_items.
// Uso (CLI, raíz del dominio): php database/migrate_ventas.php [--down]
// Idempotente. --down borra las tablas (pierde ventas: haz backup antes). Requiere migrate_inventario.php.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

if (in_array('--down', $argv, true)) {
    $db->exec('DROP TABLE IF EXISTS sale_items');
    $db->exec('DROP TABLE IF EXISTS sales');
    exit("OK: ventas revertido\n");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS sales (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fecha DATE NOT NULL,
        canal ENUM('web','fisico','redes') NOT NULL,
        medio_pago ENUM('efectivo','transferencia','nequi','daviplata','tarjeta','addi','otro') NOT NULL,
        cliente_nombre VARCHAR(120) NULL,
        cliente_contacto VARCHAR(120) NULL,
        observaciones TEXT NULL,
        bruto DECIMAL(14,2) NOT NULL COMMENT 'suma precio catálogo x cantidad',
        descuento_global DECIMAL(14,2) NOT NULL DEFAULT 0,
        motivo_descuento VARCHAR(255) NULL,
        autorizado_por INT UNSIGNED NULL,
        total DECIMAL(14,2) NOT NULL COMMENT 'precio final pagado por el cliente',
        costo_total DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'solo líneas con costo conocido',
        lineas_sin_costo INT UNSIGNED NOT NULL DEFAULT 0,
        estado ENUM('activa','anulada') NOT NULL DEFAULT 'activa',
        reemplaza_id INT UNSIGNED NULL,
        motivo_anulacion VARCHAR(255) NULL,
        anulada_at DATETIME NULL,
        anulada_por INT UNSIGNED NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_fecha (fecha),
        INDEX idx_canal_fecha (canal, fecha),
        INDEX idx_estado_fecha (estado, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$db->exec(
    "CREATE TABLE IF NOT EXISTS sale_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        sale_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        cantidad INT UNSIGNED NOT NULL,
        precio_original DECIMAL(12,2) NOT NULL COMMENT 'precio de catálogo al momento de vender',
        descuento DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'descuento total de la línea',
        subtotal DECIMAL(14,2) NOT NULL COMMENT 'tras descuento de línea, antes del descuento global',
        costo_unitario DECIMAL(12,2) NULL COMMENT 'costo al momento de vender (NULL = desconocido)',
        INDEX idx_producto (product_id),
        FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "OK: tablas de ventas listas\n";
