<?php

final class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Auth::check()) {
            redirect('/admin/login');
        }
    }

    /** Solo rol admin: finanzas, costos y edición de inventario. */
    public static function admin(): void
    {
        self::handle();
        if (!Auth::esAdmin()) {
            Session::flash('error', 'Sin permiso para esta sección.');
            redirect('/admin');
        }
    }
}
