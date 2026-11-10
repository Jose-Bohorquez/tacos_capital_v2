<?php

final class ContactController extends Controller
{
    public function index(): void
    {
        $this->render('contacto/index', [
            'titulo' => 'Contacto y ubicación en Bogotá',
            'descripcion' => 'Escríbenos por WhatsApp o visita Tacos Capital en la Cra. 71g #5-19 local 102, Bogotá. Te ayudamos a elegir tu taco de billar, virolas y suelas.',
            'canonical' => abs_url('/contacto'),
        ]);
    }
}
