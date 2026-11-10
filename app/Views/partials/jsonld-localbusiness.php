<?php
/**
 * JSON-LD Store (Tacos Capital). Sin variables requeridas (usa Env APP_URL y WHATSAPP_NUMERO).
 * Va una sola vez por página (idealmente en el layout, reemplazando el bloque Store actual).
 * No incluye horario, coordenadas ni valoraciones: no verificados.
 */
$ldNegocio = [
    '@context' => 'https://schema.org',
    '@type' => 'Store',
    'name' => 'Tacos Capital',
    'url' => abs_url('/'),
    'logo' => abs_url('/assets/img/logo.jpg'),
    'image' => abs_url('/assets/img/og-image.jpg'),
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Cra. 71g #5-19 local 102',
        'addressLocality' => 'Bogotá',
        'addressCountry' => 'CO',
    ],
];
$ldTel = preg_replace('/\D+/', '', (string) Env::get('WHATSAPP_NUMERO', ''));
if ($ldTel !== '') {
    $ldNegocio['telephone'] = '+' . $ldTel;
}
echo ld_json($ldNegocio), "\n";
