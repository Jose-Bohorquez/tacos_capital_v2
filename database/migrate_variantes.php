<?php
// Fase 7a variantes: products.variante_tipo + tabla product_variants (color/talla/otro, con foto opcional).
// Uso (CLI, raíz del dominio): php database/migrate_variantes.php [--down]
// Idempotente. --down borra las variantes (haz backup antes). Requiere migrate_inventario.php.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

$tieneCol = fn(string $t, string $c) => (int) $db->query(
    "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$t' AND COLUMN_NAME = '$c'"
)->fetchColumn() > 0;

if (in_array('--down', $argv, true)) {
    $db->exec('DROP TABLE IF EXISTS product_variants');
    if ($tieneCol('products', 'variante_tipo')) { $db->exec('ALTER TABLE products DROP COLUMN variante_tipo'); }
    exit("OK: variantes revertido\n");
}

if (!$tieneCol('products', 'variante_tipo')) {
    $db->exec("ALTER TABLE products ADD COLUMN variante_tipo ENUM('color','talla','otro') NULL COMMENT 'NULL = sin variantes'");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS product_variants (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        product_id INT UNSIGNED NOT NULL,
        etiqueta VARCHAR(60) NOT NULL COMMENT 'AZUL, M, 11MM…',
        image_id INT UNSIGNED NULL COMMENT 'foto que se muestra al elegir esta variante',
        stock INT NOT NULL DEFAULT 0,
        orden INT UNSIGNED NOT NULL DEFAULT 0,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_producto_etiqueta (product_id, etiqueta),
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        FOREIGN KEY (image_id) REFERENCES product_images(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
echo "OK: variantes listas\n";
