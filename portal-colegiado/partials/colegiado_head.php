<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | CPL</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <!-- <script src="/assets/tw.js"></script> -->

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-red: #ED1925;
            --brand-red-dark: #C91520;
            --brand-red-soft: #FCEBEE;
            --brand-black: #000000;
            --brand-ink: #201E1F;
            --brand-muted: #686868;
            --brand-gold: #FFBE00;
            --brand-bg: #F7F7F8;
            --brand-surface: #FFFFFF;
            --brand-border: #D9D9D9;
            --brand-border-soft: #ECECEC;
            --brand-hover: #FAFAFA;
            --brand-shadow: 0 24px 72px rgba(32, 30, 31, 0.08);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(180deg, #FCFCFC 0%, var(--brand-bg) 100%);
            color: var(--brand-ink);
        }

        .shadow-react {
            box-shadow: var(--brand-shadow);
        }

        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 10px;
        }

        .transition-all-200 {
            transition: all 0.2s ease-in-out;
        }

        .intranet-topbar {
            background-color: var(--brand-ink);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .intranet-topbar__logo {
            background-color: var(--brand-surface);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }

        .intranet-profile-trigger {
            background-color: #2D2B2C;
            border: 2px solid rgba(255, 255, 255, 0.18);
        }

        .intranet-profile-trigger:hover {
            border-color: var(--brand-red);
        }

        .intranet-dropdown {
            border: 1px solid var(--brand-border-soft);
            box-shadow: 0 20px 45px rgba(32, 30, 31, 0.14);
        }

        .intranet-sidebar-shell {
            width: 320px;
            height: calc(100vh - 75px);
            margin-top: 75px;
            padding: 20px 18px 20px 20px;
            position: sticky;
            top: 75px;
            z-index: 40;
        }

        .intranet-sidebar {
            height: 100%;
            display: flex;
            flex-direction: column;
            gap: 18px;
            padding: 22px 14px;
            background-color: var(--brand-surface);
            border: 1px solid var(--brand-border);
            border-radius: 20px;
            box-shadow: 0 18px 40px rgba(32, 30, 31, 0.06);
        }

        .intranet-sidebar__brand {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 0 10px 16px;
            border-bottom: 1px solid var(--brand-border-soft);
        }

        .intranet-sidebar__logo {
            width: 54px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            padding: 8px;
            border-radius: 18px;
            background-color: var(--brand-red-soft);
            border: 1px solid rgba(237, 25, 37, 0.12);
        }

        .intranet-sidebar__eyebrow {
            margin: 0 0 4px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: var(--brand-muted);
        }

        .intranet-sidebar__title {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--brand-ink);
        }

        /* Único contenedor con scroll dentro del sidebar (igual que .admin-sidebar__body
           en el panel admin): si el menú no entra a lo alto, se desplaza solo él,
           dejando el encabezado y "Cerrar sesión" siempre fijos. */
        .intranet-nav-scroll {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 2px;
        }

        .intranet-nav-scroll::-webkit-scrollbar {
            width: 6px;
        }

        .intranet-nav-scroll::-webkit-scrollbar-thumb {
            background: #e2b8bb;
            border-radius: 999px;
        }

        .intranet-nav-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .intranet-nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .intranet-nav__item {
            position: relative;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px 14px;
            border: 1px solid transparent;
            border-radius: 16px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            color: var(--brand-muted);
            transition: all 0.2s ease;
        }

        .intranet-nav__item::before {
            content: '';
            position: absolute;
            left: 0;
            top: 10px;
            bottom: 10px;
            width: 4px;
            border-radius: 999px;
            background-color: transparent;
            transition: background-color 0.2s ease;
        }

        .intranet-nav__item:hover {
            color: var(--brand-ink);
            background-color: var(--brand-hover);
            border-color: var(--brand-border-soft);
            transform: translateX(2px);
        }

        .intranet-nav__item.is-active {
            color: var(--brand-red);
            background-color: var(--brand-red-soft);
            border-color: rgba(237, 25, 37, 0.12);
            font-weight: 700;
        }

        .intranet-nav__item.is-active::before {
            background-color: var(--brand-red);
        }

        .intranet-nav__icon {
            width: 20px;
            display: flex;
            justify-content: center;
            flex-shrink: 0;
            font-size: 17px;
            color: var(--brand-red);
        }

        .intranet-nav__label {
            line-height: 1.35;
        }

        .btn-primario {
            background-color: var(--brand-red);
            color: #FFFFFF;
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 0.2s;
            font-size: 14px;
            display: inline-block;
        }

        .btn-primario:hover {
            opacity: 0.9;
        }

        .btn-secundario {
            background-color: transparent;
            color: var(--brand-ink);
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 14px;
            display: inline-block;
        }

        .btn-secundario:hover {
            background-color: #F9FAFB;
            border-color: var(--brand-red);
            color: var(--brand-red);
        }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.5);
            display: none;
            place-items: center;
            z-index: 2000;
            padding: 20px;
        }

        .modal-content {
            width: 100%;
            max-width: 650px;
            background: #ffffff;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.2);
            max-height: 90vh;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .modal-content::-webkit-scrollbar {
            display: none;
        }


        /* =============================================================================
           PORTAL DEL COLEGIADO — CAPA RESPONSIVA UNIFICADA
           -----------------------------------------------------------------------------
           Este bloque define TODO el comportamiento responsivo del portal, y va
           integrado aquí a propósito: como las 7 páginas incluyen este partial, las
           reglas viajan dentro del HTML de cada una. No hay ningún .css externo que
           subir al servidor ni que se pueda quedar sin cargar.

           Las páginas (.php) no repiten clases de breakpoint: escriben su diseño de
           escritorio y este bloque lo adapta.

           Breakpoints (deben ser EXACTAMENTE complementarios a los de Tailwind):
             >= 1024px     escritorio  -> diseño original, esta hoja casi no interviene
             <= 1023.98px  tablet      -> el menú lateral pasa a deslizable (hamburguesa)
             <= 767.98px   apilado     -> complementa al prefijo md: de Tailwind
             <= 639.98px   móvil       -> una sola columna, botones a ancho completo
             <= 380px      móvil chico -> se reduce el aire

           IMPORTANTE — el decimal .98 no es un capricho:
           Tailwind usa min-width (md: = min-width 768px). Si aquí se escribiera
           max-width: 767px, un ancho de ventana fraccionario (768 CSS px con el
           escalado de Windows al 125%, por ejemplo) cae en el hueco entre 767 y 768:
           no aplica NI la regla de Tailwind NI la de esta hoja, y el bloque queda a
           medio adaptar. Con .98 no queda ningún hueco.

           Índice:
             1. Correcciones estructurales (aplican en todos los tamaños)
             2. Menú lateral deslizable (off-canvas) y botón hamburguesa
             3. Tipografía fluida
             4. Espaciado de contenido, tarjetas y modales
             5. Comportamiento en móvil (grillas, filas, botones, tablas)
             6. Clases utilitarias del portal (.cpl-*)
           ============================================================================= */


        /* =============================================================================
           1. CORRECCIONES ESTRUCTURALES  (todos los tamaños)
           ============================================================================= */

        /* <main> es un flex item: sin min-width:0 una tabla ancha lo estira y el scroll
           horizontal aparece en TODA la página en vez de dentro de la tabla. */
        main.flex-1 {
            min-width: 0;
            max-width: 100%;
        }

        /* Misma razón para los hijos flexibles y de grilla, y para que truncate
           (recorte con puntos suspensivos) funcione dentro de un contenedor flex. */
        main .flex-1,
        main .truncate,
        main [class*="grid-cols-"] > * {
            min-width: 0;
        }

        /* Medios fluidos: nunca desbordan su contenedor. */
        main img,
        main video,
        main iframe {
            max-width: 100%;
            height: auto;
        }

        /* Correos, URLs y nombres largos no rompen las tarjetas. */
        main h1,
        main h2,
        main h3,
        main h4,
        main p {
            overflow-wrap: anywhere;
        }

        /* El scroll interno vive en el propio menú (.intranet-nav-scroll), no aquí:
           tener overflow-y:auto en los dos niveles a la vez producía scroll duplicado. */
        .intranet-sidebar-shell {
            overflow: hidden;
        }

        /* Contenedor para tablas anchas: el scroll queda dentro de la tabla. */
        .tabla-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }


        /* =============================================================================
           2. BARRA SUPERIOR Y MENÚ LATERAL DESLIZABLE (OFF-CANVAS)
           ============================================================================= */

        /* El nombre de la institución se mantiene visible en móvil: en vez de
           ocultarlo, se reduce con clamp() y se le permite repartirse en varias
           líneas. La barra mide 90px, así que caben hasta 4 renglones. */
        .intranet-topbar__titulo {
            min-width: 0;
        }

        @media (max-width: 639.98px) {
            .intranet-topbar__titulo p {
                font-size: clamp(7.5px, 2.3vw, 11px) !important;
                line-height: 1.2 !important;
                letter-spacing: 0.02em !important;
                /* Anula el truncate de Tailwind para que el texto envuelva
                   en lugar de cortarse con puntos suspensivos. */
                white-space: normal !important;
                overflow: visible !important;
                text-overflow: clip !important;
            }

            /* Se recorta el logo para dejarle sitio al texto. */
            .intranet-topbar img {
                height: 40px !important;
            }
        }

        /* Móviles muy angostos: el logo cede un poco más de espacio. */
        @media (max-width: 380px) {
            .intranet-topbar img {
                height: 34px !important;
            }
        }

        /* Botón hamburguesa: oculto en escritorio, visible en tablet/móvil. */
        .intranet-hamburger {
            display: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background-color: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #ffffff;
            font-size: 20px;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background-color 0.2s ease;
        }

        .intranet-hamburger:hover {
            background-color: rgba(255, 255, 255, 0.16);
        }

        /* Fondo oscuro detrás del menú cuando está abierto. */
        .intranet-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background-color: rgba(15, 23, 42, 0.5);
            z-index: 50;
        }

        @media (max-width: 1023.98px) {
            .intranet-hamburger {
                display: inline-flex;
            }

            /* El menú deja de ocupar espacio y se desliza desde la izquierda. */
            .intranet-sidebar-shell {
                position: fixed !important;
                left: 0;
                top: 0;
                margin-top: 90px !important;
                height: calc(100vh - 90px) !important;
                width: 300px;
                max-width: 85vw;
                padding: 16px;
                transform: translateX(-105%);
                transition: transform 0.28s ease;
                z-index: 60;
            }

            .intranet-sidebar-shell.is-open {
                transform: translateX(0);
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
            }

            .intranet-backdrop.is-open {
                display: block;
            }
        }


        /* =============================================================================
           3. TIPOGRAFÍA FLUIDA
           -----------------------------------------------------------------------------
           Las páginas declaran su tamaño de escritorio (text-[34px], text-[22px]...).
           Por debajo de 1024px ese tamaño se sustituye por un clamp() que escala solo.
           Lleva !important porque compite con las clases utilitarias de Tailwind.
           ============================================================================= */

        @media (max-width: 1023.98px) {
            main h1 {
                font-size: clamp(20px, 4.4vw, 30px) !important;
                line-height: 1.2 !important;
            }

            main h2 {
                font-size: clamp(17px, 3vw, 22px) !important;
            }

            main h3 {
                font-size: clamp(16px, 2.6vw, 20px) !important;
            }

            main h4 {
                font-size: clamp(15px, 2.2vw, 18px) !important;
            }

            /* Los títulos de modal parten de un tamaño menor que los de página. */
            .modal-content h2 {
                font-size: clamp(17px, 3.2vw, 24px) !important;
            }
        }


        /* =============================================================================
           4. ESPACIADO DE CONTENIDO, TARJETAS Y MODALES
           -----------------------------------------------------------------------------
           Todas las tarjetas del portal comparten la clase .shadow-react, así que su
           padding se normaliza desde aquí en lugar de página por página.
           ============================================================================= */

        @media (max-width: 1023.98px) {
            main.flex-1 {
                padding: 20px !important;
            }

            main .shadow-react {
                padding: 22px !important;
            }

            .modal-overlay .modal-content {
                padding: 24px !important;
            }
        }

        @media (max-width: 639.98px) {
            main.flex-1 {
                padding: 14px !important;
            }

            main .shadow-react {
                padding: 16px !important;
                border-radius: 20px !important;
            }

            .modal-overlay {
                padding: 10px;
            }

            .modal-overlay .modal-content {
                padding: 18px !important;
                border-radius: 18px;
                max-height: 92vh;
            }

            .btn-primario,
            .btn-secundario {
                padding: 11px 18px;
                font-size: 13px;
            }
        }

        @media (max-width: 380px) {
            main.flex-1 {
                padding: 10px !important;
            }
        }


        /* =============================================================================
           5. COMPORTAMIENTO EN MÓVIL
           ============================================================================= */

        @media (max-width: 639.98px) {

            /* Cualquier grilla del contenido pasa a una sola columna. */
            main [class*="grid-cols-"] {
                grid-template-columns: 1fr !important;
            }

            /* Las filas "título a la izquierda / acciones a la derecha" se envuelven
               en vez de comprimirse hasta romperse. */
            main .flex.justify-between {
                flex-wrap: wrap;
            }

            /* Un botón de acción suelto en esas filas ocupa el ancho completo. */
            main .flex.justify-between > .btn-primario,
            main .flex.justify-between > .btn-secundario {
                width: 100%;
            }

            /* Lo mismo para los botones apilados en una columna. */
            main .flex-col > .btn-primario,
            main .flex-col > .btn-secundario {
                width: 100%;
            }

            /* Pie de modal: botones apilados y la acción principal arriba. */
            .modal-content .flex.justify-end {
                flex-direction: column-reverse;
                align-items: stretch;
            }

            .modal-content .flex.justify-end > * {
                width: 100%;
            }

            /* Una tabla dentro de un modal nunca ocupa más de media pantalla. */
            .modal-content .overflow-auto,
            .modal-content .overflow-y-auto {
                max-height: 50vh !important;
            }
        }


        /* =============================================================================
           6. CLASES UTILITARIAS DEL PORTAL
           -----------------------------------------------------------------------------
           Para los pocos casos que ninguna regla genérica resuelve bien. Se aplican con
           UNA clase en el HTML y su comportamiento responsivo vive aquí.
           ============================================================================= */

        /* .cpl-acciones — grupo de botones (o botón suelto) que se apila y ocupa el
           ancho completo en móvil. */
        .cpl-acciones {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex-shrink: 0;
        }

        @media (max-width: 639.98px) {
            .cpl-acciones {
                flex-direction: column;
                width: 100%;
            }

            .cpl-acciones > * {
                width: 100%;
            }
        }

        /* .cpl-divisor — columna separada por líneas verticales en escritorio que pasa
           a líneas horizontales al apilarse (si no, quedan dos bordes sueltos). */
        .cpl-divisor {
            border-left: 1px solid #E2E8F0;
            border-right: 1px solid #E2E8F0;
            padding: 0 20px;
        }

        @media (max-width: 1023.98px) {
            .cpl-divisor {
                border-left: 0;
                border-right: 0;
                border-top: 1px solid #E2E8F0;
                border-bottom: 1px solid #E2E8F0;
                padding: 16px 0;
            }
        }

        /* .cpl-banda — banda ancha de color (sin .shadow-react) cuyo respiro interno
           también se reduce en móvil. */
        .cpl-banda {
            padding: 24px 40px;
        }

        @media (max-width: 639.98px) {
            .cpl-banda {
                padding: 18px;
            }
        }

        /* .cpl-lateral — bloque alineado a la derecha en escritorio que, al apilarse,
           se alinea a la izquierda y se separa con una línea superior. */
        @media (max-width: 767.98px) {
            main .cpl-lateral {
                width: 100%;
                text-align: left;
                border-top: 1px solid rgba(255, 255, 255, 0.25);
                padding-top: 14px;
            }
        }

        /* .cpl-datos-linea — pares "etiqueta: valor" separados por "|" en una sola
           línea en escritorio. En móvil se apilan uno debajo del otro y el separador
           desaparece (si no, el "|" queda suelto a mitad de un renglón). */
        .cpl-datos-linea {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: 0 8px;
        }

        .cpl-datos-sep {
            opacity: 0.5;
        }

        @media (max-width: 639.98px) {
            main .cpl-datos-linea {
                flex-direction: column;
                gap: 2px;
                font-size: 14px;
                line-height: 1.45;
            }

            .cpl-datos-sep {
                display: none;
            }
        }

        /* .cpl-panel-alto — panel de alto fijo en escritorio que se libera en móvil. */
        @media (max-width: 639.98px) {
            .cpl-panel-alto {
                height: auto !important;
                max-height: 65vh;
            }
        }

        /* .cpl-ilustracion — círculo decorativo que escala con la pantalla, junto con
           su icono y sus insignias flotantes (posicionadas en % para no descuadrarse). */
        .cpl-ilustracion {
            width: clamp(150px, 38vw, 240px);
            height: clamp(150px, 38vw, 240px);
        }

        .cpl-ilustracion > i {
            font-size: clamp(48px, 13vw, 80px);
        }

        .cpl-ilustracion__badge {
            position: absolute;
        }

        .cpl-ilustracion__badge--sup {
            top: 12%;
            right: 12%;
        }

        .cpl-ilustracion__badge--inf {
            bottom: 17%;
            left: 8%;
        }

        /* En móvil la ilustración se muestra antes que el texto. */
        @media (max-width: 767.98px) {
            .cpl-ilustracion-wrap {
                order: -1;
            }
        }

        /* .cpl-whatsapp — burbuja flotante: más pequeña y más pegada al borde en
           móvil para que no tape los botones de la página. */
        .cpl-whatsapp {
            bottom: 32px;
            right: 32px;
            width: 56px;
            height: 56px;
        }

        @media (max-width: 639.98px) {
            .cpl-whatsapp {
                bottom: 16px;
                right: 16px;
                width: 48px;
                height: 48px;
            }
        }
    </style>
</head>
