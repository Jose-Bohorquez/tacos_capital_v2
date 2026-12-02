<?php

final class AdminDashboardController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::handle();

        $productModel = new Product();
        $productos = $productModel->all();
        $sinImagenes = count(array_filter($productos, fn($p) => empty($p['imagenes'])));

        $this->render('admin/dashboard', [
            'titulo' => 'Panel de administración',
            'totalProductos' => count($productos),
            'totalDestacados' => count($productModel->destacados(999)),
            'sinImagenes' => $sinImagenes,
            'visitas' => Visit::resumen(),
            // Finanzas del mes e inventario: solo admin (el vendedor no ve costos ni utilidades).
            'finanzas' => Auth::esAdmin() ? (new Report())->resumen(date('Y-m-01'), date('Y-m-d')) : null,
            'inventario' => Auth::esAdmin() ? (new Inventory())->resumen() : null,
        ], layout: 'layouts/admin');
    }
}
