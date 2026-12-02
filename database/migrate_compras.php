<?php
// Fase 2 compras: tablas purchases y purchase_items.
// Uso (CLI, raíz del dominio): php database/migrate_compras.php [--down]
// Idempotente. --down borra las tablas (pierde compras: haz backup antes). Requiere migrate_inventario.php.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

if (in_array('--down', $argv, true)) {
    $db->exec('DROP TABLE IF EXISTS purchase_items');
    $db->exec('DROP TABLE IF EXISTS purchases');
    exit("OK: compras revertido\n");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS purchases (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fecha DATE NOT NULL,
        proveedor VARCHAR(120) NULL,
        observaciones TEXT NULL,
        total DECIMAL(14,2) NOT NULL DEFAULT 0,
        estado ENUM('activa','anulada') NOT NULL DEFAULT 'activa',
        reemplaza_id INT UNSIGNED NULL COMMENT 'compra original que esta corrige',
        motivo_anulacion VARCHAR(255) NULL,
        anulada_at DATETIME NULL,
        anulada_por INT UNSIGNED NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_fecha (fecha),
        INDEX idx_proveedor (proveedor),
        INDEX idx_estado_fecha (estado, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$db->exec(
    "CREATE TABLE IF NOT EXISTS purchase_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        purchase_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        cantidad INT UNSIGNED NOT NULL,
        costo_unitario DECIMAL(12,2) NOT NULL,
        precio_venta DECIMAL(12,2) NULL,
        subtotal DECIMAL(14,2) NOT NULL,
        INDEX idx_producto (product_id),
        FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "OK: tablas de compras listas\n";
