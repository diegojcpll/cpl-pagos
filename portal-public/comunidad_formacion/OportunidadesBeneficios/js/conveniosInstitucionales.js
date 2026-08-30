document.addEventListener("DOMContentLoaded", () => {
    const publicationYear = document.getElementById("publicationYear");
    const categoryFilter = document.getElementById("categoryFilter");
    const conveniosGrid = document.getElementById("conveniosGrid");
    const paginationContainers = document.querySelectorAll(".convenios-pagination");
    const emptyMessage = document.getElementById("emptyConveniosMessage");

    if (!conveniosGrid || !paginationContainers.length) return;

    const cards = Array.from(conveniosGrid.querySelectorAll(".cpl-card-item"));
    const ITEMS_PER_PAGE = 8;
    let currentPage = 1;

    const getFilteredCards = () => {
        const selectedYear = publicationYear.value;
        const selectedCategory = categoryFilter.value;

        return cards
            .filter(card => {
                const matchYear = selectedYear === "all" || card.dataset.year === selectedYear;
                const matchCategory = selectedCategory === "all" || card.dataset.category === selectedCategory;
                return matchYear && matchCategory;
            })
            .sort((a, b) => new Date(b.dataset.date) - new Date(a.dataset.date));
    };

    const renderCards = () => {
        const filtered = getFilteredCards();
        const totalPages = Math.ceil(filtered.length / ITEMS_PER_PAGE) || 1;

        if (currentPage > totalPages) currentPage = 1;

        const start = (currentPage - 1) * ITEMS_PER_PAGE;
        const visible = filtered.slice(start, start + ITEMS_PER_PAGE);

        cards.forEach(card => card.style.display = "none");
        visible.forEach(card => {
            card.style.display = "";
            conveniosGrid.appendChild(card);
        });

        emptyMessage.hidden = filtered.length > 0;
    };

    const renderPagination = () => {
        const filtered = getFilteredCards();
        const totalPages = Math.ceil(filtered.length / ITEMS_PER_PAGE) || 1;

        if (totalPages <= 1) {
            paginationContainers.forEach(container => {
                container.innerHTML = "";
            });
            return;
        }

        const pagesToShow = [];

        if (totalPages <= 7) {
            for (let i = 1; i <= totalPages; i++) {
                pagesToShow.push(i);
            }
        } else {
            pagesToShow.push(1, 2);

            if (currentPage > 4) {
                pagesToShow.push("...");
            }

            const start = Math.max(3, currentPage - 1);
            const end = Math.min(totalPages - 1, currentPage + 1);

            for (let i = start; i <= end; i++) {
                if (!pagesToShow.includes(i)) {
                    pagesToShow.push(i);
                }
            }

            if (currentPage < totalPages - 3) {
                pagesToShow.push("...");
            }

            if (!pagesToShow.includes(totalPages)) {
                pagesToShow.push(totalPages);
            }
        }

        const previousDisabled = currentPage <= 1;
        const nextDisabled = currentPage >= totalPages;
        const pages = [
            `<a href="#" data-page="${currentPage - 1}" class="pagination__btn ${previousDisabled ? "pagination__btn--disabled" : ""}" aria-label="PÃ¡gina anterior"${previousDisabled ? ' tabindex="-1"' : ""}><i class="fas fa-chevron-left"></i></a>`,
            ...pagesToShow.map(page => page === "..."
                ? '<span class="pagination__ellipsis">...</span>'
                : `<a href="#" data-page="${page}" class="pagination__btn ${page === currentPage ? "pagination__btn--active" : ""}" aria-label="PÃ¡gina ${page}"${page === currentPage ? ' aria-current="page"' : ""}>${page}</a>`
            ),
            `<a href="#" data-page="${currentPage + 1}" class="pagination__btn ${nextDisabled ? "pagination__btn--disabled" : ""}" aria-label="PÃ¡gina siguiente"${nextDisabled ? ' tabindex="-1"' : ""}><i class="fas fa-chevron-right"></i></a>`
        ];

        paginationContainers.forEach(container => {
            container.innerHTML = pages.join("");
        });
    };

    const renderAll = () => {
        renderCards();
        renderPagination();
    };

    publicationYear.addEventListener("change", () => { currentPage = 1; renderAll(); });
    categoryFilter.addEventListener("change", () => { currentPage = 1; renderAll(); });

    paginationContainers.forEach(container => {
        container.addEventListener("click", e => {
            const link = e.target.closest(".pagination__btn[data-page]");
            if (link && !link.classList.contains("pagination__btn--disabled")) {
                e.preventDefault();
                currentPage = parseInt(link.dataset.page);
                renderAll();
                window.scrollTo({ top: 0, behavior: "smooth" });
            }
        });
    });

    // ── TOGGLE DE VISTA ──────────────────────────────────────
    const viewToggleBtn = document.getElementById("viewToggleBtn");

    if (viewToggleBtn) {

        const updateToggleIcon = () => {

            const isListView = conveniosGrid.classList.contains("list-view");

            viewToggleBtn.classList.toggle("is-list-view", isListView);

            viewToggleBtn.innerHTML = isListView
                ? '<i class="fas fa-th-large"></i>'
                : '<i class="fas fa-list"></i>';

            viewToggleBtn.title = isListView
                ? "Cambiar a vista cuadrícula"
                : "Cambiar a vista lista";
        };

        // Estado inicial
        updateToggleIcon();

        // Click
        viewToggleBtn.addEventListener("click", () => {

            conveniosGrid.classList.toggle("list-view");

            updateToggleIcon();

        });
    }

    renderAll();
});
