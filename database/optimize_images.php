<?php

/**
 * Optimiza a WebP las imágenes de product_images (no-WebP, o WebP > 300KB).
 * Por defecto es DRY-RUN; solo escribe con --apply.
 *
 * Uso: php optimize_images.php [--apply] [--limit=N] [--max-width=1600] [--quality=80]
 *
 * Los originales NO se borran: se mueven a <raíz dominio>/storage/originales_imagenes/<product_id>/
 * (fuera de public_html). Idempotente: los archivos generados terminan en "-opt.webp" y se omiten.
 * Nota: product_images no tiene columnas width/height, por eso solo se informan en el log.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit('Este script solo se ejecuta desde la línea de comandos.');
}

const UMBRAL_WEBP = 300 * 1024;
const ANCHO_THUMB = 500;

$opt = ['apply' => false, 'limit' => 0, 'max-width' => 1600, 'quality' => 80];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--apply') {
        $opt['apply'] = true;
    } elseif ($a === '--dry-run') {
        $opt['apply'] = false;
    } elseif (preg_match('/^--(limit|max-width|quality)=(\d+)$/', $a, $m)) {
        $opt[$m[1]] = (int) $m[2];
    } else {
        exit("Argumento desconocido: {$a}\nUso: php optimize_images.php [--apply] [--limit=N] [--max-width=1600] [--quality=80]\n");
    }
}
if ($opt['max-width'] < 100 || $opt['quality'] < 1 || $opt['quality'] > 100) {
    exit("Valores fuera de rango (max-width >= 100, quality 1-100).\n");
}

$raiz = dirname(__DIR__);
$public = $raiz . '/public_html/';
$destOriginales = $raiz . '/storage/originales_imagenes/';

require __DIR__ . '/../app/Core/helpers.php';

// OPTIMIZE_DSN: solo para pruebas locales (sqlite); en el servidor se usa .env + MySQL.
if (getenv('OPTIMIZE_DSN')) {
    $db = new PDO((string) getenv('OPTIMIZE_DSN'), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} else {
    require __DIR__ . '/../app/Core/Env.php';
    Env::load(__DIR__ . '/../.env');
    require __DIR__ . '/../app/Core/Database.php';
    $db = Database::connection();
}

if (!class_exists('Imagick') && !function_exists('imagewebp')) {
    exit("Se necesita Imagick o GD con soporte WebP.\n");
}

/** Genera un WebP en $destino desde $origen con ancho máx. $ancho. Devuelve [w,h] o null. */
function convertir(string $origen, string $destino, int $ancho, int $calidad): ?array
{
    if (class_exists('Imagick')) {
        try {
            $im = new Imagick();
            $im->readImage($origen . '[0]');
            $im->autoOrient();
            if ($im->getImageWidth() > $ancho) {
                $im->thumbnailImage($ancho, 0);
            }
            $im->stripImage();
            $im->setImageFormat('webp');
            $im->setImageCompressionQuality($calidad);
            $im->writeImage($destino);
            $im->clear();
        } catch (Throwable $e) {
            return null;
        }
    } else {
        $info = @getimagesize($origen);
        if ($info === false) {
            return null;
        }
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($origen),
            IMAGETYPE_PNG => @imagecreatefrompng($origen),
            IMAGETYPE_GIF => @imagecreatefromgif($origen),
            IMAGETYPE_WEBP => @imagecreatefromwebp($origen),
            default => false,
        };
        if ($img === false) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($origen);
            $rot = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
            if ($rot !== 0 && ($r = imagerotate($img, $rot, 0)) !== false) {
                $img = $r;
            }
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $ratio = min(1, $ancho / $w);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $lienzo = imagecreatetruecolor($nw, $nh);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagecopyresampled($lienzo, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $ok = imagewebp($lienzo, $destino, $calidad);
        if (!$ok) {
            @unlink($destino);
            return null;
        }
    }
    clearstatcache(true, $destino);
    $dim = is_file($destino) && filesize($destino) > 0 ? @getimagesize($destino) : false;
    if ($dim === false) {
        @unlink($destino);
        return null;
    }
    return [$dim[0], $dim[1]];
}

function nuevoNombre(string $url, string $sufijo = ''): string
{
    return preg_replace('/\.[A-Za-z0-9]+$/', '', $url) . $sufijo . '-opt.webp';
}

function necesitaTrabajo(string $url, string $public): bool
{
    if (str_ends_with($url, '-opt.webp')) {
        return false;
    }
    if (!str_ends_with(strtolower($url), '.webp')) {
        return true;
    }
    return is_file($public . $url) && filesize($public . $url) > UMBRAL_WEBP;
}

$filas = $db->query('SELECT id, product_id, url, url_thumb FROM product_images ORDER BY id')->fetchAll();

$modo = $opt['apply'] ? 'APPLY' : 'DRY-RUN';
echo "Modo {$modo} | max-width={$opt['max-width']} quality={$opt['quality']} | motor=" . (class_exists('Imagick') ? 'Imagick' : 'GD') . "\n";

$n = $ok = $fallos = $omitidas = 0;
$antes = $despues = 0;

foreach ($filas as $f) {
    if (!necesitaTrabajo($f['url'], $public) && !necesitaTrabajo($f['url_thumb'], $public)) {
        continue;
    }
    if ($opt['limit'] > 0 && $n >= $opt['limit']) {
        break;
    }
    $n++;
    $id = (int) $f['id'];
    $pid = (int) $f['product_id'];
    $origen = $public . $f['url'];

    if (!is_file($origen)) {
        echo "[#{$id}] OMITIDA: no existe {$f['url']}\n";
        app_log("optimize_images: #{$id} omitida, no existe {$f['url']}");
        $omitidas++;
        continue;
    }

    try {
        $urlNueva = nuevoNombre($f['url']);
        $mismoThumb = $f['url_thumb'] === $f['url'];
        $thumbNueva = $mismoThumb ? $urlNueva : nuevoNombre($f['url_thumb'], '_thumb');
        // Si thumb distinto reutiliza el mismo origen (mejor calidad que re-comprimir la miniatura vieja).
        $tam0 = filesize($origen) + (!$mismoThumb && is_file($public . $f['url_thumb']) ? filesize($public . $f['url_thumb']) : 0);

        $tmpDir = $opt['apply'] ? '' : sys_get_temp_dir() . '/';
        $dMain = $opt['apply'] ? $public . $urlNueva : $tmpDir . 'opt_' . $id . '_m.webp';
        $dThumb = $opt['apply'] ? $public . $thumbNueva : $tmpDir . 'opt_' . $id . '_t.webp';

        $dim = convertir($origen, $dMain, $opt['max-width'], $opt['quality']);
        if ($dim === null) {
            throw new RuntimeException('falló la conversión principal');
        }
        $tam1 = filesize($dMain);
        if (!$mismoThumb) {
            if (convertir($origen, $dThumb, ANCHO_THUMB, $opt['quality']) === null) {
                throw new RuntimeException('falló la miniatura');
            }
            $tam1 += filesize($dThumb);
        }

        // Si no ahorra nada, no vale la pena cambiar (y evita reprocesar WebP ya buenas).
        if ($tam1 >= $tam0) {
            echo "[#{$id}] SIN AHORRO: " . round($tam0 / 1024) . "KB -> " . round($tam1 / 1024) . "KB, se deja igual\n";
            if ($opt['apply']) {
                @unlink($dMain);
                if (!$mismoThumb) {
                    @unlink($dThumb);
                }
            } else {
                @unlink($dMain);
                @unlink($dThumb);
            }
            $omitidas++;
            continue;
        }

        $linea = sprintf('[#%d p%d] %s %dKB -> %dKB (%dx%d)', $id, $pid, $f['url'], round($tam0 / 1024), round($tam1 / 1024), $dim[0], $dim[1]);

        if (!$opt['apply']) {
            @unlink($dMain);
            @unlink($dThumb);
            echo $linea . "\n";
            $antes += $tam0;
            $despues += $tam1;
            $ok++;
            continue;
        }

        $db->prepare('UPDATE product_images SET url = :u, url_thumb = :t WHERE id = :id')
            ->execute(['u' => $urlNueva, 't' => $thumbNueva, 'id' => $id]);

        // Mueve originales (no borra). Si otra fila aún referencia el archivo, se deja.
        $carpeta = $destOriginales . $pid . '/';
        if (!is_dir($carpeta) && !mkdir($carpeta, 0755, true) && !is_dir($carpeta)) {
            throw new RuntimeException('no se pudo crear ' . $carpeta . ' (BD ya actualizada, originales siguen en su sitio)');
        }
        foreach (array_unique([$f['url'], $f['url_thumb']]) as $viejo) {
            $ref = $db->prepare('SELECT COUNT(*) FROM product_images WHERE url = :v1 OR url_thumb = :v2');
            $ref->execute(['v1' => $viejo, 'v2' => $viejo]);
            if ((int) $ref->fetchColumn() > 0 || !is_file($public . $viejo)) {
                continue;
            }
            $dest = $carpeta . $id . '_' . basename($viejo);
            if (!rename($public . $viejo, $dest)) {
                app_log("optimize_images: #{$id} no se pudo mover {$viejo}");
            }
        }

        echo $linea . " OK\n";
        app_log("optimize_images: #{$id} {$f['url']} -> {$urlNueva} {$tam0}B -> {$tam1}B {$dim[0]}x{$dim[1]}");
        $antes += $tam0;
        $despues += $tam1;
        $ok++;
    } catch (Throwable $e) {
        echo "[#{$id}] ERROR: {$e->getMessage()}\n";
        app_log("optimize_images: #{$id} ERROR {$e->getMessage()}");
        $fallos++;
    }
}

printf(
    "\nProcesadas: %d | ok: %d | sin ahorro/omitidas: %d | errores: %d\nAntes: %.1fMB -> Después: %.1fMB | Ahorro: %.1fMB%s\n",
    $n, $ok, $omitidas, $fallos, $antes / 1048576, $despues / 1048576, ($antes - $despues) / 1048576,
    $opt['apply'] ? '' : "\n(dry-run: nada se escribió; usa --apply para aplicar)"
);
