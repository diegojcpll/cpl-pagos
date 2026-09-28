<?php

declare(strict_types=1);

namespace PortalIntranet\Controllers;

use PortalIntranet\Support\View;

/** Pantalla de selección de módulo que se ve al entrar al admin (ruta "/"). */
class HomeController
{
    public function index(): void
    {
        requireLogin('/login_admin.php');

        $pageTitle = 'Inicio administrativo';
        $currentSection = 'inicio_admin';
        $currentSubsection = '';

        $usuario = currentUser();
        $nombreUsuario = trim((string) ($usuario['nombres'] ?? ''));

        if ($nombreUsuario === '') {
            $nombreUsuario = trim((string) ($usuario['username'] ?? 'Administrador'));
        }

        View::render(VIEWS_PATH . '/inicio.php', get_defined_vars());
    }
}
