<?php
// Fase 1 inventario: columnas en products/admins + tabla stock_movements + stock inicial 1.
// Uso (CLI, raíz del dominio): php database/migrate_inventario.php [--down]
// Idempotente. --down quita lo añadido (pierde movimientos: haz backup antes).
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

$tiene = fn(string $t, string $c) => (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = '$c'"
)->fetchColumn() > 0;

if (in_array('--down', $argv, true)) {
    $db->exec('DROP TABLE IF EXISTS stock_movements');
    foreach (['stock', 'stock_minimo', 'costo', 'publicado'] as $c) {
        if ($tiene('products', $c)) { $db->exec("ALTER TABLE products DROP COLUMN $c"); }
    }
    if ($tiene('admins', 'rol')) { $db->exec('ALTER TABLE admins DROP COLUMN rol'); }
    exit("OK: inventario revertido\n");
}

$add = [
    ['products', 'stock', 'INT NOT NULL DEFAULT 0'],
    ['products', 'stock_minimo', 'INT NOT NULL DEFAULT 0'],
    ['products', 'costo', 'DECIMAL(12,2) NULL'],
    ['products', 'publicado', 'TINYINT(1) NOT NULL DEFAULT 1'],
    ['admins', 'rol', "ENUM('admin','vendedor') NOT NULL DEFAULT 'admin'"],
];
foreach ($add as [$t, $c, $def]) {
    if (!$tiene($t, $c)) { $db->exec("ALTER TABLE $t ADD COLUMN $c $def"); }
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS stock_movements (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        product_id INT UNSIGNED NOT NULL,
        tipo ENUM('inicial','compra','venta','servicio','devolucion','ajuste','anulacion') NOT NULL,
        cantidad INT NOT NULL COMMENT 'con signo: + entra, - sale',
        stock_resultante INT NOT NULL,
        costo_unitario DECIMAL(12,2) NULL,
        motivo VARCHAR(255) NULL,
        ref_tipo VARCHAR(20) NULL,
        ref_id INT UNSIGNED NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_prod_fecha (product_id, created_at),
        INDEX idx_ref (ref_tipo, ref_id),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

// Stock inicial 1 para productos sin ningún movimiento (se corrige luego desde el admin).
$n = $db->exec(
    "INSERT INTO stock_movements (product_id, tipo, cantidad, stock_resultante, motivo, created_at)
     SELECT p.id, 'inicial', 1, 1, 'Stock inicial provisional', NOW() FROM products p
     WHERE NOT EXISTS (SELECT 1 FROM stock_movements m WHERE m.product_id = p.id)"
);
$db->exec('UPDATE products p SET stock = COALESCE((SELECT SUM(cantidad) FROM stock_movements m WHERE m.product_id = p.id), 0)');
echo "OK: inventario listo ($n productos con stock inicial 1)\n";
