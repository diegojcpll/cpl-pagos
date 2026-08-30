/**
 * Notas de Prensa - JavaScript
 * Handles: View toggle (grid/list), Filter logic
 */

document.addEventListener('DOMContentLoaded', function () {

    // ====================== VIEW TOGGLE ======================
    const viewToggleBtn  = document.getElementById('viewToggleBtn');
    const notasContainer = document.getElementById('notasContainer');
    const listView       = document.getElementById('listView');
    const gridView       = document.getElementById('gridView');

    // Icons for toggle
    const ICON_GRID = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;"></span>';
    const ICON_LIST = '<i class="fas fa-list"></i>';

    // Current state: 'list' or 'grid'
    let currentView = localStorage.getItem('notaView') || 'list';

    function applyView(view) {
        if (view === 'grid') {
            listView.classList.add('hidden');
            gridView.classList.remove('hidden');
            viewToggleBtn.innerHTML = ICON_LIST;
            viewToggleBtn.title = 'Cambiar a vista lista';
        } else {
            listView.classList.remove('hidden');
            gridView.classList.add('hidden');
            viewToggleBtn.innerHTML = ICON_GRID;
            viewToggleBtn.title = 'Cambiar a vista cuadrícula';
        }
        currentView = view;
        localStorage.setItem('notaView', view);

        // Re-trigger animation
        notasContainer.style.animation = 'none';
        notasContainer.offsetHeight; // force reflow
        notasContainer.style.animation = '';
    }

    // Initialize
    applyView(currentView);

    viewToggleBtn.addEventListener('click', function () {
        applyView(currentView === 'list' ? 'grid' : 'list');
    });

    // ====================== NAVBAR MOBILE TOGGLE ======================
    const navToggle = document.getElementById('navbarToggle');
    const navMenu   = document.getElementById('navbarMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('navbar__menu--open');
        });

        // Toggle dropdowns on mobile
        const navItems = navMenu.querySelectorAll('.navbar__item');
        navItems.forEach(function (item) {
            const link     = item.querySelector('.navbar__link');
            const dropdown = item.querySelector('.navbar__dropdown');
            if (dropdown && link) {
                link.addEventListener('click', function (e) {
                    if (window.innerWidth <= 992) {
                        e.preventDefault();
                        item.classList.toggle('navbar__item--open');
                    }
                });
            }
        });
    }

    // ====================== FILTER LOGIC ======================
    const yearSelect     = document.getElementById('yearFilter');
    const categorySelect = document.getElementById('categoryFilter');

    if (yearSelect) {
        yearSelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('anio', this.value);
            url.searchParams.set('pagina', '1');
            window.location.href = url.toString();
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('filtro', this.value);
            url.searchParams.set('pagina', '1');
            window.location.href = url.toString();
        });
    }

});