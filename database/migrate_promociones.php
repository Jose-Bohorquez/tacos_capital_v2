<?php
// Fase 5 promociones: promotions, promotion_items (componentes de combos) y sale_items.promotion_id.
// Uso (CLI, raíz del dominio): php database/migrate_promociones.php [--down]
// Idempotente. --down borra las tablas y la columna (pierde promociones: haz backup antes). Requiere migrate_ventas.php.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

$tieneCol = fn(string $t, string $c) => (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = '$c'"
)->fetchColumn() > 0;

if (in_array('--down', $argv, true)) {
    if ($tieneCol('sale_items', 'promotion_id')) {
        $fk = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sale_items' AND COLUMN_NAME = 'promotion_id' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchColumn();
        if ($fk) { $db->exec("ALTER TABLE sale_items DROP FOREIGN KEY `$fk`"); }
        $db->exec('ALTER TABLE sale_items DROP COLUMN promotion_id');
    }
    $db->exec('DROP TABLE IF EXISTS promotion_items');
    $db->exec('DROP TABLE IF EXISTS promotions');
    exit("OK: promociones revertido\n");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS promotions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        tipo ENUM('nxm','segunda_pct','cantidad','combo') NOT NULL,
        product_id INT UNSIGNED NULL COMMENT 'NULL = aplica a cualquier producto (no aplica a combos)',
        lleva INT UNSIGNED NULL COMMENT 'nxm: unidades que se llevan',
        paga INT UNSIGNED NULL COMMENT 'nxm: unidades que se pagan',
        cant_min INT UNSIGNED NULL COMMENT 'cantidad: mínimo de unidades',
        pct DECIMAL(5,2) NULL COMMENT 'segunda_pct y cantidad: % de descuento',
        combo_precio DECIMAL(12,2) NULL COMMENT 'combo: precio total del paquete',
        desde DATE NULL,
        hasta DATE NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_activo (activo, desde, hasta),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$db->exec(
    "CREATE TABLE IF NOT EXISTS promotion_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        promotion_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        cantidad INT UNSIGNED NOT NULL DEFAULT 1,
        FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

if (!$tieneCol('sale_items', 'promotion_id')) {
    $db->exec('ALTER TABLE sale_items ADD COLUMN promotion_id INT UNSIGNED NULL, ADD INDEX idx_promo (promotion_id), ADD FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE SET NULL');
}
echo "OK: promociones listas\n";
