<?php
$calendarId = $calendarId ?? 'calendarioEventos';
$calendarInitialYear = $calendarInitialYear ?? date('Y');
$calendarInitialDate = $calendarInitialDate ?? date('Y-m-d');
$calendarExtraClass = $calendarExtraClass ?? '';

$calendarMonthLabelId = $calendarId . 'MonthLabel';
$calendarDaysId = $calendarId . 'Days';
$calendarLiveClockId = $calendarId . 'LiveClock';
$calendarPrevBtnId = $calendarId . 'PrevMonth';
$calendarNextBtnId = $calendarId . 'NextMonth';
?>

<section
    id="<?= htmlspecialchars($calendarId, ENT_QUOTES, 'UTF-8'); ?>"
    class="cpl-panel cpl-calendar-card cpl-calendar-eventos js-calendario-eventos <?= htmlspecialchars($calendarExtraClass, ENT_QUOTES, 'UTF-8'); ?>"
    data-initial-year="<?= htmlspecialchars((string)$calendarInitialYear, ENT_QUOTES, 'UTF-8'); ?>"
    data-initial-date="<?= htmlspecialchars((string)$calendarInitialDate, ENT_QUOTES, 'UTF-8'); ?>"
>
    <div class="cpl-calendar-header">
        <h2
            id="<?= htmlspecialchars($calendarMonthLabelId, ENT_QUOTES, 'UTF-8'); ?>"
            class="cpl-calendar-month js-calendar-month-label"
        >
            Abril 2026
        </h2>

        <div class="cpl-calendar-nav">
            <button
                id="<?= htmlspecialchars($calendarPrevBtnId, ENT_QUOTES, 'UTF-8'); ?>"
                type="button"
                class="cpl-nav-btn js-calendar-prev-month"
                aria-label="Mes anterior"
            >
                ‹
            </button>

            <button
                id="<?= htmlspecialchars($calendarNextBtnId, ENT_QUOTES, 'UTF-8'); ?>"
                type="button"
                class="cpl-nav-btn js-calendar-next-month"
                aria-label="Mes siguiente"
            >
                ›
            </button>
        </div>
    </div>

    <div class="cpl-weekdays" aria-hidden="true">
        <span>DOM</span>
        <span>LUN</span>
        <span>MAR</span>
        <span>MIÉ</span>
        <span>JUE</span>
        <span>VIE</span>
        <span>SÁB</span>
    </div>

    <div
        id="<?= htmlspecialchars($calendarDaysId, ENT_QUOTES, 'UTF-8'); ?>"
        class="cpl-days-grid js-calendar-days"
    ></div>

    <div class="cpl-calendar-footer">
        
        <strong
            id="<?= htmlspecialchars($calendarLiveClockId, ENT_QUOTES, 'UTF-8'); ?>"
            class="js-calendar-live-clock"
        >
            --:--
        </strong>
    </div>
</section>