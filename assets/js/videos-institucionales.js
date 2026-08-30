/**
 * Videos Institucionales - JavaScript
 * Handles: View toggle (grid/list), Video modal, Filter logic
 */

document.addEventListener('DOMContentLoaded', function () {

    // ====================== VIEW TOGGLE ======================
    const viewToggleBtn = document.getElementById('viewToggleBtn');
    const videosContainer = document.getElementById('videosContainer');
    const listView = document.getElementById('listView');
    const gridView = document.getElementById('gridView');

    // Icons for toggle
    const ICON_GRID = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;"></span>';
    const ICON_LIST = '<i class="fas fa-list"></i>';

    // Current state: 'list' or 'grid'
    let currentView = localStorage.getItem('videoView') || 'list';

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
        localStorage.setItem('videoView', view);

        // Re-trigger animation
        videosContainer.style.animation = 'none';
        videosContainer.offsetHeight; // force reflow
        videosContainer.style.animation = '';
    }

    // Initialize
    applyView(currentView);

    viewToggleBtn.addEventListener('click', function () {
        applyView(currentView === 'list' ? 'grid' : 'list');
    });

    // ====================== VIDEO MODAL ======================
    const modal = document.getElementById('videoModal');
    const modalVideo = document.getElementById('modalVideo');
    const modalTitle = document.getElementById('modalTitle');
    const modalClose = document.getElementById('modalClose');

    // Open modal
    function openVideoModal(videoSrc, title) {
        modalTitle.textContent = title;
        modal.classList.add('video-modal--active');
        document.body.style.overflow = 'hidden';

        // Check if it's a YouTube or Drive URL
        const isYouTube = videoSrc.includes('youtube.com') || videoSrc.includes('youtu.be');
        const isDrive = videoSrc.includes('drive.google.com');

        if (isYouTube || isDrive) {
            // Transform YouTube watch URL to embed URL if needed
            let embedSrc = videoSrc;
            if (isYouTube) {
                const ytMatch = videoSrc.match(/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
                if (ytMatch && ytMatch[1]) {
                    embedSrc = `https://www.youtube.com/embed/${ytMatch[1]}?autoplay=1`;
                }
            } else if (isDrive && videoSrc.includes('/view')) {
                embedSrc = videoSrc.replace('/view', '/preview');
            }

            modalVideo.style.display = 'none';
            modalVideo.pause();
            
            // Remove old iframe if exists
            let oldIframe = modal.querySelector('iframe');
            if (oldIframe) oldIframe.remove();

            const iframe = document.createElement('iframe');
            iframe.src = embedSrc;
            iframe.className = 'video-modal__iframe';
            iframe.style.width = '100%';
            iframe.style.aspectRatio = '16 / 9';
            iframe.style.border = 'none';
            iframe.style.borderRadius = '8px';
            iframe.allow = 'autoplay; fullscreen';
            
            // Insert iframe before the title
            modalTitle.parentNode.insertBefore(iframe, modalTitle);
        } else {
            // Remove any existing iframe
            let oldIframe = modal.querySelector('iframe');
            if (oldIframe) oldIframe.remove();

            modalVideo.style.display = 'block';
            modalVideo.src = videoSrc;
            modalVideo.play();
        }
    }

    // Close modal
    function closeVideoModal() {
        modal.classList.remove('video-modal--active');
        document.body.style.overflow = '';
        modalVideo.pause();
        modalVideo.src = '';
        
        let iframe = modal.querySelector('iframe');
        if (iframe) iframe.remove();
    }

    modalClose.addEventListener('click', closeVideoModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeVideoModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeVideoModal();
        }
    });

    // Delegate click on play buttons
    document.addEventListener('click', function (e) {
        const playBtn = e.target.closest('[data-play-video]');
        if (playBtn) {
            e.preventDefault();
            const videoSrc = playBtn.getAttribute('data-play-video');
            const title = playBtn.getAttribute('data-video-title') || 'Video';
            openVideoModal(videoSrc, title);
        }
    });

    // ====================== NAVBAR MOBILE TOGGLE ======================
    const navToggle = document.getElementById('navbarToggle');
    const navMenu = document.getElementById('navbarMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('navbar__menu--open');
        });

        // Toggle dropdowns on mobile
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
            // In a real app this would trigger an AJAX call or form submit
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
