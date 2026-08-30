<?php
$name = $name ?? 'fecha';
$id = $id ?? $name;
$label = $label ?? null;
$required = $required ?? false;
$displayValue = $displayValue ?? '--/--/----';
$inputValue = $inputValue ?? '';
$borderColor = $borderColor ?? '#D1D5DB';
$focusBorderColor = $focusBorderColor ?? '#C90000';

$instanceId = 'datepicker_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $id) . '_' . uniqid();
$customInputId = $instanceId . '_custom';
$calendarId = $instanceId . '_calendar';
$dateDisplayId = $instanceId . '_display';
$monthYearId = $instanceId . '_month_year';
$monthYearToggleId = $instanceId . '_month_year_toggle';
$monthYearPanelId = $instanceId . '_month_year_panel';
$monthSelectId = $instanceId . '_month_select';
$yearSelectId = $instanceId . '_year_select';
$applyMonthYearId = $instanceId . '_apply_month_year';
$datesGridId = $instanceId . '_dates';
$prevMonthId = $instanceId . '_prev';
$nextMonthId = $instanceId . '_next';
?>

<style>
    .<?= htmlspecialchars($instanceId, ENT_QUOTES, 'UTF-8'); ?> .calendario-principal__field {
        border-color: <?= htmlspecialchars((string) $borderColor, ENT_QUOTES, 'UTF-8'); ?> !important;
        box-shadow: none !important;
    }

    .<?= htmlspecialchars($instanceId, ENT_QUOTES, 'UTF-8'); ?> .calendario-principal__field.is-open {
        border-color: <?= htmlspecialchars((string) $focusBorderColor, ENT_QUOTES, 'UTF-8'); ?> !important;
    }
</style>

<div class="relative" id="<?= htmlspecialchars($instanceId, ENT_QUOTES, 'UTF-8'); ?>">
    <?php if ($label !== null && $label !== ''): ?>
        <label class="block text-[13px] font-bold text-black mb-1.5"<?= ($id !== '') ? ' for="' . htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
            <?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($required): ?><span class="text-red-600">*</span><?php endif; ?>
        </label>
    <?php endif; ?>

    <div id="<?= htmlspecialchars($customInputId, ENT_QUOTES, 'UTF-8'); ?>" class="calendario-principal__field w-full h-[40px] rounded-lg border-2 box-border transition-colors duration-300 text-[14px] px-[12px] py-[12px] text-gray-500 bg-white cursor-pointer flex justify-between items-center" style="border-color: <?= htmlspecialchars((string) $borderColor, ENT_QUOTES, 'UTF-8'); ?> !important;">
        <span id="<?= htmlspecialchars($dateDisplayId, ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars((string) $displayValue, ENT_QUOTES, 'UTF-8'); ?></span>
        <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
        </svg>
    </div>

    <input type="hidden" id="<?= htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8'); ?>" name="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8'); ?>" value="<?= htmlspecialchars((string) $inputValue, ENT_QUOTES, 'UTF-8'); ?>" <?= $required ? 'required' : ''; ?>>

    <div id="<?= htmlspecialchars($calendarId, ENT_QUOTES, 'UTF-8'); ?>" class="hidden absolute top-[70px] left-0 w-[300px] bg-white border border-gray-100 rounded-[16px] shadow-[0_4px_20px_rgba(0,0,0,0.08)] z-50 p-5">

        <div class="flex justify-between items-center mb-5">
            <button type="button" id="<?= htmlspecialchars($monthYearToggleId, ENT_QUOTES, 'UTF-8'); ?>" class="font-bold text-[15px] text-black flex items-center gap-1 cursor-pointer hover:text-gray-700">
                <span id="<?= htmlspecialchars($monthYearId, ENT_QUOTES, 'UTF-8'); ?>">Mes Año</span>
                <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
            </button>
            <div class="flex gap-5">
                <button type="button" id="<?= htmlspecialchars($prevMonthId, ENT_QUOTES, 'UTF-8'); ?>" class="text-red-500 hover:text-red-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
                </button>
                <button type="button" id="<?= htmlspecialchars($nextMonthId, ENT_QUOTES, 'UTF-8'); ?>" class="text-red-500 hover:text-red-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
                </button>
            </div>
        </div>

        <div id="<?= htmlspecialchars($monthYearPanelId, ENT_QUOTES, 'UTF-8'); ?>" class="hidden grid grid-cols-2 gap-2 mb-5">
            <select id="<?= htmlspecialchars($monthSelectId, ENT_QUOTES, 'UTF-8'); ?>" class="w-full border border-gray-300 rounded-[8px] px-3 py-2 text-[13px] bg-white text-gray-700 outline-none">
                <option value="0">Enero</option>
                <option value="1">Febrero</option>
                <option value="2">Marzo</option>
                <option value="3">Abril</option>
                <option value="4">Mayo</option>
                <option value="5">Junio</option>
                <option value="6">Julio</option>
                <option value="7">Agosto</option>
                <option value="8">Septiembre</option>
                <option value="9">Octubre</option>
                <option value="10">Noviembre</option>
                <option value="11">Diciembre</option>
            </select>
            <div class="flex gap-2">
                <select id="<?= htmlspecialchars($yearSelectId, ENT_QUOTES, 'UTF-8'); ?>" class="w-full border border-gray-300 rounded-[8px] px-3 py-2 text-[13px] bg-white text-gray-700 outline-none"></select>
                <button type="button" id="<?= htmlspecialchars($applyMonthYearId, ENT_QUOTES, 'UTF-8'); ?>" class="px-3 py-2 text-[13px] font-medium text-white bg-[#D35454] hover:bg-red-600 rounded-[8px] transition-colors shadow-sm">OK</button>
            </div>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center mb-3">
            <div class="text-[11px] font-bold text-gray-400">DOM</div>
            <div class="text-[11px] font-bold text-gray-400">LUN</div>
            <div class="text-[11px] font-bold text-gray-400">MAR</div>
            <div class="text-[11px] font-bold text-gray-400">MIE</div>
            <div class="text-[11px] font-bold text-gray-400">JUE</div>
            <div class="text-[11px] font-bold text-gray-400">VIE</div>
            <div class="text-[11px] font-bold text-gray-400">SAB</div>
        </div>

        <div id="<?= htmlspecialchars($datesGridId, ENT_QUOTES, 'UTF-8'); ?>" class="grid grid-cols-7 gap-y-2 gap-x-1 text-center">
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const datePickerContainer = document.getElementById(<?= json_encode($instanceId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const customDateInput = document.getElementById(<?= json_encode($customInputId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const calendarDropdown = document.getElementById(<?= json_encode($calendarId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const dateDisplay = document.getElementById(<?= json_encode($dateDisplayId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const realDateInput = document.getElementById(<?= json_encode((string) $id, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const monthYearDisplay = document.getElementById(<?= json_encode($monthYearId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const monthYearToggle = document.getElementById(<?= json_encode($monthYearToggleId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const monthYearPanel = document.getElementById(<?= json_encode($monthYearPanelId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const monthSelect = document.getElementById(<?= json_encode($monthSelectId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const yearSelect = document.getElementById(<?= json_encode($yearSelectId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const applyMonthYear = document.getElementById(<?= json_encode($applyMonthYearId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const datesGrid = document.getElementById(<?= json_encode($datesGridId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const prevMonthBtn = document.getElementById(<?= json_encode($prevMonthId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);
        const nextMonthBtn = document.getElementById(<?= json_encode($nextMonthId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>);

        if (datePickerContainer && customDateInput && calendarDropdown) {
            const meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

            let fechaActual = new Date();
            let mesRenderizado = fechaActual.getMonth();
            let añoRenderizado = fechaActual.getFullYear();
            let fechaSeleccionada = null;

            if (yearSelect) {
                for (let year = fechaActual.getFullYear() + 10; year >= fechaActual.getFullYear() - 100; year--) {
                    const option = document.createElement('option');
                    option.value = year;
                    option.textContent = year;
                    yearSelect.appendChild(option);
                }
            }

            customDateInput.addEventListener('click', () => {
                calendarDropdown.classList.toggle('hidden');
                customDateInput.classList.toggle('is-open');
                renderizarCalendario(mesRenderizado, añoRenderizado);
            });

            document.addEventListener('click', (e) => {
                if (!datePickerContainer.contains(e.target)) {
                    calendarDropdown.classList.add('hidden');
                    customDateInput.classList.remove('is-open');
                }
            });

            if (monthYearToggle) monthYearToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                if (monthSelect) monthSelect.value = String(mesRenderizado);
                if (yearSelect) yearSelect.value = String(añoRenderizado);
                monthYearPanel.classList.toggle('hidden');
            });

            if (applyMonthYear) applyMonthYear.addEventListener('click', (e) => {
                e.stopPropagation();
                mesRenderizado = parseInt(monthSelect.value, 10);
                añoRenderizado = parseInt(yearSelect.value, 10);
                monthYearPanel.classList.add('hidden');
                renderizarCalendario(mesRenderizado, añoRenderizado);
            });

            if (prevMonthBtn) prevMonthBtn.addEventListener('click', () => {
                mesRenderizado--;
                if (mesRenderizado < 0) { mesRenderizado = 11; añoRenderizado--; }
                if (monthYearPanel) monthYearPanel.classList.add('hidden');
                renderizarCalendario(mesRenderizado, añoRenderizado);
            });

            if (nextMonthBtn) nextMonthBtn.addEventListener('click', () => {
                mesRenderizado++;
                if (mesRenderizado > 11) { mesRenderizado = 0; añoRenderizado++; }
                if (monthYearPanel) monthYearPanel.classList.add('hidden');
                renderizarCalendario(mesRenderizado, añoRenderizado);
            });

            function renderizarCalendario(mes, año) {
                datesGrid.innerHTML = '';
                monthYearDisplay.innerText = `${meses[mes]} ${año}`;

                const primerDia = new Date(año, mes, 1).getDay();
                const diasEnMes = new Date(año, mes + 1, 0).getDate();

                for (let i = 0; i < primerDia; i++) {
                    datesGrid.innerHTML += `<div></div>`;
                }

                for (let dia = 1; dia <= diasEnMes; dia++) {
                    const esHoy = (dia === fechaActual.getDate() && mes === fechaActual.getMonth() && año === fechaActual.getFullYear());
                    const esSeleccionado = (fechaSeleccionada && dia === fechaSeleccionada.getDate() && mes === fechaSeleccionada.getMonth() && año === fechaSeleccionada.getFullYear());

                    let clasesDia = "w-8 h-8 flex items-center justify-center mx-auto text-[15px] cursor-pointer rounded-full transition-colors";

                    if (esSeleccionado) {
                        clasesDia += " bg-[#FFE6E6] text-red-600 font-medium";
                    } else if (esHoy) {
                        clasesDia += " text-red-500 hover:bg-gray-100";
                    } else {
                        clasesDia += " text-black hover:bg-gray-100";
                    }

                    const diaDiv = document.createElement('div');
                    diaDiv.className = clasesDia;
                    diaDiv.innerText = dia;

                    diaDiv.onclick = () => seleccionarFecha(dia, mes, año);

                    datesGrid.appendChild(diaDiv);
                }
            }

            function seleccionarFecha(dia, mes, año) {
                fechaSeleccionada = new Date(año, mes, dia);

                const diaF = dia.toString().padStart(2, '0');
                const mesF = (mes + 1).toString().padStart(2, '0');
                dateDisplay.innerText = `${diaF}/${mesF}/${año}`;
                dateDisplay.classList.remove('text-gray-500');
                dateDisplay.classList.add('text-black');

                realDateInput.value = `${año}-${mesF}-${diaF}`;

                calendarDropdown.classList.add('hidden');
                customDateInput.classList.remove('is-open');
                renderizarCalendario(mesRenderizado, añoRenderizado);
            }
        }
    });
</script>
