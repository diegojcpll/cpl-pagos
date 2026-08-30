/**
 * Pronunciamientos Oficiales - JavaScript
 * Corregido para:
 * - pronunciamContainer / notasContainer / videosContainer
 * - data-pdf-url o data-open-pdf
 * - data-nota-title o data-pdf-title
 * - clases pdf-modal--active y video-modal--active
 */

document.addEventListener('DOMContentLoaded', function () {

    // ====================== VIEW TOGGLE ======================
    const viewToggleBtn = document.getElementById('viewToggleBtn');
    const contentContainer =
        document.getElementById('pronunciamContainer') ||
        document.getElementById('notasContainer') ||
        document.getElementById('videosContainer');

    const listView = document.getElementById('listView');
    const gridView = document.getElementById('gridView');

    const ICON_GRID = '<i class="fas fa-th-large"></i>';
    const ICON_LIST = '<i class="fas fa-list"></i>';

    if (viewToggleBtn && contentContainer && listView && gridView) {
        let currentView = localStorage.getItem('pronunciamientoView') || 'list';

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
            localStorage.setItem('pronunciamientoView', view);

            contentContainer.style.animation = 'none';
            contentContainer.offsetHeight;
            contentContainer.style.animation = '';
        }

        applyView(currentView);

        viewToggleBtn.addEventListener('click', function () {
            applyView(currentView === 'list' ? 'grid' : 'list');
        });
    }



    // ====================== NAVBAR MOBILE TOGGLE ======================
    const navToggle = document.getElementById('navbarToggle');
    const navMenu = document.getElementById('navbarMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('navbar__menu--open');
        });

        const navItems = navMenu.querySelectorAll('.navbar__item');

        navItems.forEach(function (item) {
            const link = item.querySelector('.navbar__link');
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
    const yearSelect = document.getElementById('yearFilter');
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

            if (this.value) {
                url.searchParams.set('filtro', this.value);
            } else {
                url.searchParams.delete('filtro');
            }

            url.searchParams.set('pagina', '1');
            window.location.href = url.toString();
        });
    }
});