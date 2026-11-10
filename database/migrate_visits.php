<?php
// Crea la tabla del contador de visitas. Uso (CLI, desde la raíz del dominio): php database/migrate_visits.php
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
Database::connection()->exec(
    'CREATE TABLE IF NOT EXISTS visits (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        fecha DATE NOT NULL,
        ruta VARCHAR(200) NOT NULL,
        visitante CHAR(16) NOT NULL,
        INDEX idx_fecha (fecha),
        INDEX idx_ruta_fecha (ruta, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
echo "OK: tabla visits lista\n";
