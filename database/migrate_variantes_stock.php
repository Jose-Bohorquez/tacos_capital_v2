<?php
// Fase 7b variantes: variant_id (nullable) en stock_movements, sale_items, purchase_items y service_supplies.
// Uso (CLI, raíz del dominio): php database/migrate_variantes_stock.php [--down]
// Idempotente. Requiere migrate_variantes.php. FK RESTRICT: una variante con historial no se puede borrar.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

$tablas = ['stock_movements', 'sale_items', 'purchase_items', 'service_supplies'];
$tieneCol = fn(string $t, string $c) => (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = '$c'"
)->fetchColumn() > 0;

if (in_array('--down', $argv, true)) {
    foreach ($tablas as $t) {
        if (!$tieneCol($t, 'variant_id')) { continue; }
        $fk = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = 'variant_id' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchColumn();
        if ($fk) { $db->exec("ALTER TABLE $t DROP FOREIGN KEY `$fk`"); }
        $db->exec("ALTER TABLE $t DROP COLUMN variant_id");
    }
    exit("OK: variantes_stock revertido\n");
}

foreach ($tablas as $t) {
    if (!$tieneCol($t, 'variant_id')) {
        $db->exec("ALTER TABLE $t ADD COLUMN variant_id INT UNSIGNED NULL, ADD INDEX idx_variant (variant_id), ADD FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE RESTRICT");
    }
}
echo "OK: variant_id listo en " . implode(', ', $tablas) . "\n";
