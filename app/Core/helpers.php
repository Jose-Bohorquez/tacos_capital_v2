<?php

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (!Session::get('_csrf_token')) {
        Session::set('_csrf_token', bin2hex(random_bytes(32)));
    }

    return Session::get('_csrf_token');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = $_POST['_csrf'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function whatsapp_link(string $mensaje = ''): string
{
    $numero = Env::get('WHATSAPP_NUMERO', '573188763377');
    $texto = $mensaje !== '' ? $mensaje : 'Hola, estoy interesado en sus productos de tacos de billar.';
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($texto);
}

function old(string $key, string $default = ''): string
{
    return e($_SESSION['_old'][$key] ?? $default);
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

function app_log(string $message): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    error_log($line, 3, __DIR__ . '/../../storage/logs/app.log');
}

/** URL absoluta del sitio (APP_URL sin barra final) + ruta. */
function abs_url(string $path = ''): string
{
    return rtrim((string) Env::get('APP_URL', 'https://tacoscapital.online'), '/') . $path;
}

/** Recorta a $max caracteres en límite de palabra, sin ellipsis (para <title>/meta description). */
function seo_trunc(string $texto, int $max): string
{
    $texto = trim(preg_replace('/\s+/u', ' ', strip_tags($texto)));
    if (mb_strlen($texto) <= $max) {
        return $texto;
    }
    $corte = mb_substr($texto, 0, $max + 1);
    $pos = mb_strrpos($corte, ' ');
    $corte = $pos !== false && $pos > $max / 2 ? mb_substr($corte, 0, $pos) : mb_substr($corte, 0, $max);
    return rtrim($corte, " ,;:.-–—");
}

/** Devuelve <script type="application/ld+json"> con JSON seguro (escapa < > & ' " para no romper el HTML). */
function ld_json(array $datos): string
{
    $json = json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    );
    return '<script type="application/ld+json">' . $json . '</script>';
}

/** URL de asset local con ?v=<mtime>: el CDN/navegador (caché de 1 mes) recarga el archivo cuando cambia. */
function asset(string $path): string
{
    $file = __DIR__ . '/../../public_html' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}
