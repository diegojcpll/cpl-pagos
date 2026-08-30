<?php

if (!function_exists('renderComponente')) {
    function renderComponente(string $archivo, array $config = []): void
    {
        extract($config, EXTR_SKIP);
        include __DIR__ . '/' . $archivo;
    }
}

if (!function_exists('renderAccesoRapidoCard')) {
    function renderAccesoRapidoCard(array $config = []): void
    {
        renderComponente('acceso-rapido-card.php', $config);
    }
}

if (!function_exists('renderBarraBusqueda')) {
    function renderBarraBusqueda(array $config = []): void
    {
        renderComponente('barra-busqueda.php', $config);
    }
}

if (!function_exists('renderBotonAccionPublico')) {
    function renderBotonAccionPublico(array $config = []): void
    {
        renderComponente('boton-accion-publico.php', $config);
    }
}

if (!function_exists('renderBotonPrincipal')) {
    function renderBotonPrincipal(array $config = []): void
    {
        renderComponente('boton-principal.php', $config);
    }
}

if (!function_exists('renderBotonSecundario')) {
    function renderBotonSecundario(array $config = []): void
    {
        renderComponente('boton-secundario.php', $config);
    }
}

if (!function_exists('renderBotonTerciario')) {
    function renderBotonTerciario(array $config = []): void
    {
        renderComponente('boton-terciario.php', $config);
    }
}

if (!function_exists('renderCalendarioPrincipal')) {
    function renderCalendarioPrincipal(array $config = []): void
    {
        renderComponente('calendario-principal.php', $config);
    }
}

if (!function_exists('renderCardEnlacePublico')) {
    function renderCardEnlacePublico(array $config = []): void
    {
        renderComponente('card-enlace-publico.php', $config);
    }
}

if (!function_exists('renderCardPrincipal')) {
    function renderCardPrincipal(array $config = []): void
    {
        renderComponente('card-principal.php', $config);
    }
}

if (!function_exists('renderCardPrincipal2')) {
    function renderCardPrincipal2(array $config = []): void
    {
        renderComponente('card-principal2.php', $config);
    }
}

if (!function_exists('renderCarruselEspacios')) {
    function renderCarruselEspacios(array $config = []): void
    {
        renderComponente('carrusel_espacios.php', $config);
    }
}

if (!function_exists('renderEncabezadoSeccion')) {
    function renderEncabezadoSeccion(array $config = []): void
    {
        renderComponente('encabezado-seccion.php', $config);
    }
}

if (!function_exists('renderInputPrincipal')) {
    function renderInputPrincipal(array $config = []): void
    {
        renderComponente('input-principal.php', $config);
    }
}

if (!function_exists('renderInputSecundario')) {
    function renderInputSecundario(array $config = []): void
    {
        renderComponente('input-secundario.php', $config);
    }
}

if (!function_exists('renderPageHeaderFiltros')) {
    function renderPageHeaderFiltros(array $config = []): void
    {
        renderComponente('page-header-filtros.php', $config);
    }
}

if (!function_exists('renderPaginacion')) {
    function renderPaginacion(array $config = []): void
    {
        renderComponente('paginacion.php', $config);
    }
}

if (!function_exists('renderPerfilInstitucionalCard')) {
    function renderPerfilInstitucionalCard(array $config = []): void
    {
        renderComponente('perfil-institucional-card.php', $config);
    }
}

if (!function_exists('renderSelectPrincipal')) {
    function renderSelectPrincipal(array $config = []): void
    {
        renderComponente('select-principal.php', $config);
    }
}

if (!function_exists('renderSelectSecundario')) {
    function renderSelectSecundario(array $config = []): void
    {
        renderComponente('select-secundario.php', $config);
    }
}

if (!function_exists('renderSelectTerciario')) {
    function renderSelectTerciario(array $config = []): void
    {
        renderComponente('select-terciario.php', $config);
    }
}