<?php
// Fase 4 servicios: service_types (catálogo), services (prestados) y service_supplies (insumos usados).
// Uso (CLI, raíz del dominio): php database/migrate_servicios.php [--down]
// Idempotente. --down borra las tablas (pierde servicios: haz backup antes). Requiere migrate_inventario.php.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';
$db = Database::connection();

if (in_array('--down', $argv, true)) {
    $db->exec('DROP TABLE IF EXISTS service_supplies');
    $db->exec('DROP TABLE IF EXISTS services');
    $db->exec('DROP TABLE IF EXISTS service_types');
    exit("OK: servicios revertido\n");
}

$db->exec(
    "CREATE TABLE IF NOT EXISTS service_types (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        descripcion VARCHAR(255) NULL,
        precio DECIMAL(12,2) NULL COMMENT 'precio establecido (sugerido al registrar)',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$db->exec(
    "CREATE TABLE IF NOT EXISTS services (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        service_type_id INT UNSIGNED NULL,
        nombre VARCHAR(120) NOT NULL COMMENT 'copia del nombre al prestarlo',
        descripcion TEXT NULL,
        fecha DATE NOT NULL,
        canal ENUM('web','fisico','redes') NOT NULL,
        medio_pago ENUM('efectivo','transferencia','nequi','daviplata','tarjeta','addi','otro') NOT NULL,
        cliente_nombre VARCHAR(120) NULL,
        cliente_contacto VARCHAR(120) NULL,
        observaciones TEXT NULL,
        precio DECIMAL(12,2) NOT NULL COMMENT 'precio establecido al prestarlo',
        descuento DECIMAL(12,2) NOT NULL DEFAULT 0,
        motivo_descuento VARCHAR(255) NULL,
        autorizado_por INT UNSIGNED NULL,
        valor_recibido DECIMAL(12,2) NOT NULL COMMENT 'precio - descuento',
        costo_insumos DECIMAL(12,2) NOT NULL DEFAULT 0,
        lineas_sin_costo INT UNSIGNED NOT NULL DEFAULT 0,
        estado ENUM('activa','anulada') NOT NULL DEFAULT 'activa',
        reemplaza_id INT UNSIGNED NULL,
        motivo_anulacion VARCHAR(255) NULL,
        anulada_at DATETIME NULL,
        anulada_por INT UNSIGNED NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        INDEX idx_fecha (fecha),
        INDEX idx_tipo_fecha (service_type_id, fecha),
        INDEX idx_estado_fecha (estado, fecha),
        FOREIGN KEY (service_type_id) REFERENCES service_types(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

$db->exec(
    "CREATE TABLE IF NOT EXISTS service_supplies (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        service_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        cantidad INT UNSIGNED NOT NULL,
        costo_unitario DECIMAL(12,2) NULL,
        INDEX idx_producto (product_id),
        FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

// Tipos iniciales: los servicios que ya anuncia el sitio. Sin precio (el admin lo define).
if ((int) $db->query('SELECT COUNT(*) FROM service_types')->fetchColumn() === 0) {
    $ins = $db->prepare('INSERT INTO service_types (nombre, created_at) VALUES (:n, NOW())');
    foreach (['Reparación de taco', 'Cambio de virola', 'Cambio de suela', 'Personalización de taco'] as $n) { $ins->execute(['n' => $n]); }
}
echo "OK: tablas de servicios listas\n";
