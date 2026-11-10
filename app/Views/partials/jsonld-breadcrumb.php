<?php
/**
 * JSON-LD BreadcrumbList.
 * Requiere: $breadcrumbs = [['nombre' => string, 'url' => string absoluta], ...] (en orden, home primero).
 */
if (!empty($breadcrumbs)) {
    $ldItems = [];
    foreach (array_values($breadcrumbs) as $i => $b) {
        $ldItems[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $b['nombre'], 'item' => $b['url']];
    }
    echo ld_json(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $ldItems]), "\n";
}
