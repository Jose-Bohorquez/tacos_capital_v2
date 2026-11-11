<?php
// Crea miniaturas WebP (480px) para filas con url_thumb == url. Uso (CLI, raíz del dominio):
//   php database/make_thumbs.php            (dry-run)   |   php database/make_thumbs.php --apply
// Idempotente: no toca la imagen principal ni borra nada; solo crea <nombre>_thumb.webp y actualiza url_thumb.
if (php_sapi_name() !== 'cli') { die('Solo CLI'); }
require __DIR__ . '/../app/Core/Env.php';
Env::load(__DIR__ . '/../.env');
require __DIR__ . '/../app/Core/Database.php';

$apply = in_array('--apply', $argv, true);
$ancho = 480;
$public = realpath(__DIR__ . '/../public_html') . '/';
$db = Database::connection();
$filas = $db->query('SELECT id, url FROM product_images WHERE url_thumb = url ORDER BY id')->fetchAll();
$antes = $despues = $ok = $err = 0;

foreach ($filas as $f) {
    $origen = $public . $f['url'];
    $rel = preg_replace('/(-opt)?\.webp$/i', '', $f['url']) . '_thumb.webp';
    $destino = $public . $rel;
    try {
        if (!is_file($origen)) { throw new RuntimeException('no existe ' . $f['url']); }
        $im = new Imagick($origen);
        $im->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
        if ($im->getImageWidth() > $ancho) { $im->thumbnailImage($ancho, 0); }
        $im->setImageFormat('webp');
        $im->setImageCompressionQuality(75);
        $im->stripImage();
        $blob = $im->getImagesBlob();
        if ($blob === '' ) { throw new RuntimeException('thumb vacío'); }
        $antes += filesize($origen); $despues += strlen($blob);
        if ($apply) {
            file_put_contents($destino, $blob);
            if (!is_file($destino) || filesize($destino) === 0) { throw new RuntimeException('no se escribió ' . $rel); }
            $db->prepare('UPDATE product_images SET url_thumb = :t WHERE id = :id')->execute(['t' => $rel, 'id' => $f['id']]);
        }
        $ok++;
    } catch (Throwable $e) {
        $err++; echo "[#{$f['id']}] ERROR: " . $e->getMessage() . "\n";
    }
}
printf("%s | filas: %d ok: %d errores: %d | principal %.1fMB -> miniaturas %.1fMB\n", $apply ? 'APPLY' : 'DRY-RUN', count($filas), $ok, $err, $antes / 1048576, $despues / 1048576);
