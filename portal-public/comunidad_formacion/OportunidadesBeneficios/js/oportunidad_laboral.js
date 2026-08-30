document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.querySelector(".opl-search input");
    const ubicacionFilter = document.querySelector("#ubicacionFilter");
    const tipoFilter = document.querySelector("#tipoFilter");

    function normalize(text) {
        return (text || "")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();
    }

    function getCards() {
        return document.querySelectorAll(".opl-list .card-principal, .opl-list .cpl-card-principal, .opl-list .opl-card-js");
    }

    function applyFilters() {
        const search = normalize(searchInput ? searchInput.value : "");
        const ubicacion = normalize(ubicacionFilter ? ubicacionFilter.value : "");
        const tipo = normalize(tipoFilter ? tipoFilter.value : "");

        getCards().forEach((card) => {
            const text = normalize(card.textContent);

            const matchSearch = search === "" || text.includes(search);
            const matchUbicacion = ubicacion === "" || text.includes(ubicacion);
            const matchTipo = tipo === "" || text.includes(tipo);

            card.style.display = matchSearch && matchUbicacion && matchTipo ? "" : "none";
        });
    }

    window.applyFilters = applyFilters;

    if (searchInput) {
        searchInput.addEventListener("input", applyFilters);
        searchInput.addEventListener("keyup", applyFilters);
    }

    if (ubicacionFilter) {
        ubicacionFilter.addEventListener("change", applyFilters);
    }

    if (tipoFilter) {
        tipoFilter.addEventListener("change", applyFilters);
    }

    // Modal de contacto
    const modalContacto = document.getElementById("modalContactoColegio");
    const btnCerrarContacto = document.getElementById("btnCerrarContacto");
    const btnAbrirTop = document.getElementById("btnAbrirContactoTop");
    const btnAbrirCta = document.getElementById("btnAbrirContactoCta");

    function abrirModalContacto(e) {
        if (e) e.preventDefault();
        if (modalContacto) {
            modalContacto.classList.add("is-open");
            modalContacto.setAttribute("aria-hidden", "false");
            document.body.style.overflow = "hidden";
        }
    }

    function cerrarModalContacto() {
        if (modalContacto) {
            modalContacto.classList.remove("is-open");
            modalContacto.setAttribute("aria-hidden", "true");
            document.body.style.overflow = "";
        }
    }

    if (btnAbrirTop) btnAbrirTop.addEventListener("click", abrirModalContacto);
    if (btnAbrirCta) btnAbrirCta.addEventListener("click", abrirModalContacto);
    if (btnCerrarContacto) btnCerrarContacto.addEventListener("click", cerrarModalContacto);

    if (modalContacto) {
        modalContacto.addEventListener("click", function (e) {
            if (e.target === modalContacto) {
                cerrarModalContacto();
            }
        });

        document.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && modalContacto.classList.contains("is-open")) {
                cerrarModalContacto();
            }
        });
    }
});
