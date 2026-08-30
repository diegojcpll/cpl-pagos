document.addEventListener('DOMContentLoaded', () => {
  const monthNames = [
    'Enero', 'Febrero', 'Marzo', 'Abril',
    'Mayo', 'Junio', 'Julio', 'Agosto',
    'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
  ];

  const root = document.querySelector('.cpl-calendar-page');
  const calendarComponent = document.querySelector('.js-calendario-eventos');

  const publicationYear = document.getElementById('publicationYear');
  const categoryFilter = document.getElementById('categoryFilter');

  const calendarMonthLabel = calendarComponent?.querySelector('.js-calendar-month-label');
  const calendarDays = calendarComponent?.querySelector('.js-calendar-days');
  const liveClock = calendarComponent?.querySelector('.js-calendar-live-clock');

  const upcomingEvents = Array.from(document.querySelectorAll('.js-upcoming-event'));
  const dailyEvents = Array.from(document.querySelectorAll('.js-daily-event'));

  const emptyUpcoming = document.getElementById('emptyUpcoming');
  const emptyDaily = document.getElementById('emptyDaily');

  const prevMonthBtn = calendarComponent?.querySelector('.js-calendar-prev-month');
  const nextMonthBtn = calendarComponent?.querySelector('.js-calendar-next-month');

  const prevUpcomingBtn = document.getElementById('prevUpcomingBtn');
  const nextUpcomingBtn = document.getElementById('nextUpcomingBtn');

  const prevDayBtn = document.getElementById('prevDayBtn');
  const nextDayBtn = document.getElementById('nextDayBtn');

  const perPageDaily = 2;
  const perPageUpcoming = 3;

  const now = new Date();
  const today = new Date(
    now.getFullYear(),
    now.getMonth(),
    now.getDate(),
    12,
    0,
    0
  );

  const todayKey = toKey(today);

  let selectedYear =
    publicationYear?.value ||
    root?.dataset.initialYear ||
    calendarComponent?.dataset.initialYear ||
    String(today.getFullYear());

  let selectedDate =
    pickInitialDate(selectedYear) ||
    todayKey;

  let viewDate = fromKey(selectedDate);

  let dailyPage = 0;
  let upcomingPage = 0;

  function toKey(date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  }

  function fromKey(key) {
    if (!key) {
      return new Date(today.getFullYear(), today.getMonth(), today.getDate(), 12, 0, 0);
    }

    const parts = String(key).split('-');
    const y = parseInt(parts[0], 10);
    const m = parseInt(parts[1], 10);
    const d = parseInt(parts[2], 10);

    if (!y || !m || !d) {
      return new Date(today.getFullYear(), today.getMonth(), today.getDate(), 12, 0, 0);
    }

    return new Date(y, m - 1, d, 12, 0, 0);
  }

  function matchesFilters(el) {
    const year = publicationYear?.value || selectedYear;
    const category = categoryFilter?.value || 'all';

    return (
      el.dataset.year === String(year) &&
      (
        category === 'all' ||
        el.dataset.category === category
      )
    );
  }

  function allFilteredEvents() {
    return upcomingEvents
      .filter(matchesFilters)
      .sort((a, b) => a.dataset.date.localeCompare(b.dataset.date));
  }

  function pickInitialDate(year) {
    const eventsOfYear = upcomingEvents
      .filter(el => el.dataset.year === String(year))
      .sort((a, b) => a.dataset.date.localeCompare(b.dataset.date));

    if (String(today.getFullYear()) === String(year)) {
      return todayKey;
    }

    return eventsOfYear[0]?.dataset.date || `${year}-01-01`;
  }

  function resetPages() {
    dailyPage = 0;
    upcomingPage = 0;
  }

  function hideElement(el, shouldHide) {
    if (!el) return;
    el.classList.toggle('hidden', shouldHide);
    el.classList.toggle('is-hidden', shouldHide);
  }

  function removeDailyPlaceholders() {
    document
      .querySelectorAll('.cpl-daily-placeholder')
      .forEach(el => el.remove());
  }

  function addDailyPlaceholders(missingCards) {
    const dailyGrid = document.getElementById('dailyActivities');
    const template = document.getElementById('dailyPlaceholderTemplate');

    if (!dailyGrid || !template || missingCards <= 0) {
      return;
    }

    for (let i = 0; i < missingCards; i++) {
      const placeholder = template.content.firstElementChild.cloneNode(true);
      dailyGrid.appendChild(placeholder);
    }
  }

  function initMediaCarousels(scope = document) {
    const carousels = Array.from(scope.querySelectorAll('.js-card-media-carousel'));

    carousels.forEach((carousel) => {
      if (carousel.dataset.carouselReady === 'true') {
        return;
      }

      const slides = Array.from(carousel.querySelectorAll(
        '.cpl-card-principal__slide, .cpl-card-lista__slide'
      ));

      if (slides.length <= 1) {
        carousel.dataset.carouselReady = 'true';
        return;
      }

      const prevBtn = carousel.querySelector('.js-card-carousel-prev');
      const nextBtn = carousel.querySelector('.js-card-carousel-next');
      const interval = parseInt(carousel.dataset.interval || '2000', 10) || 2000;

      let currentIndex = Math.max(0, slides.findIndex(slide => slide.classList.contains('is-active')));
      let timer = null;

      function stopVideos() {
        slides.forEach((slide) => {
          const video = slide.querySelector('video');
          if (video) {
            video.pause();
          }
        });
      }

      function showSlide(index) {
        currentIndex = (index + slides.length) % slides.length;

        slides.forEach((slide, slideIndex) => {
          slide.classList.toggle('is-active', slideIndex === currentIndex);
          slide.classList.toggle('hidden', slideIndex !== currentIndex);
        });

        stopVideos();
      }

      function nextSlide() {
        showSlide(currentIndex + 1);
      }

      function prevSlide() {
        showSlide(currentIndex - 1);
      }

      function startAutoplay() {
        stopAutoplay();
        timer = window.setInterval(nextSlide, interval);
      }

      function stopAutoplay() {
        if (timer) {
          window.clearInterval(timer);
          timer = null;
        }
      }

      function restartAutoplay() {
        stopAutoplay();
        startAutoplay();
      }

      prevBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        prevSlide();
        restartAutoplay();
      });

      nextBtn?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        nextSlide();
        restartAutoplay();
      });

      carousel.addEventListener('mouseenter', stopAutoplay);
      carousel.addEventListener('mouseleave', startAutoplay);

      carousel.addEventListener('touchstart', stopAutoplay, { passive: true });
      carousel.addEventListener('touchend', startAutoplay, { passive: true });

      showSlide(currentIndex);
      startAutoplay();

      carousel.dataset.carouselReady = 'true';
    });
  }

  function renderCalendar() {
    if (!calendarMonthLabel || !calendarDays) {
      return;
    }

    const year = viewDate.getFullYear();
    const month = viewDate.getMonth();

    calendarMonthLabel.textContent = `${monthNames[month]} ${year}`;
    calendarDays.innerHTML = '';

    const firstDay = new Date(year, month, 1, 12, 0, 0).getDay();
    const daysInMonth = new Date(year, month + 1, 0, 12, 0, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0, 12, 0, 0).getDate();

    const dateSet = new Set(
      allFilteredEvents().map(el => el.dataset.date)
    );

    for (let i = firstDay - 1; i >= 0; i--) {
      const div = document.createElement('div');
      div.className = 'relative flex items-center justify-center rounded-xl text-base font-medium text-[#b5b5b5] pointer-events-none';
      div.textContent = daysInPrevMonth - i;
      calendarDays.appendChild(div);
    }

    for (let day = 1; day <= daysInMonth; day++) {
      const key = toKey(new Date(year, month, day, 12, 0, 0));

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'relative flex items-center justify-center rounded-xl text-base font-medium text-[#111111] cursor-pointer transition hover:bg-[#f6f6f6] border-0 bg-transparent';
      btn.textContent = day;

      if (dateSet.has(key)) {
        const dot = document.createElement('span');
        dot.className = 'absolute bottom-[5px] left-1/2 w-[5px] h-[5px] -translate-x-1/2 rounded-full bg-[#c90000]';
        btn.appendChild(dot);
      }

      if (selectedDate === key) {
        btn.classList.add('bg-[#f5dadd]', 'text-[#7d1f28]', 'font-extrabold');
      }

      btn.addEventListener('click', () => {
        selectedDate = key;
        selectedYear = String(year);

        if (publicationYear) {
          publicationYear.value = selectedYear;
        }

        viewDate = new Date(year, month, 1, 12, 0, 0);
        resetPages();
        renderAll();
      });

      calendarDays.appendChild(btn);
    }

    const totalCells = firstDay + daysInMonth;
    const remainingCells = Math.max(0, 42 - totalCells);

    for (let day = 1; day <= remainingCells; day++) {
      const div = document.createElement('div');
      div.className = 'relative flex items-center justify-center rounded-xl text-base font-medium text-[#b5b5b5] pointer-events-none';
      div.textContent = day;
      calendarDays.appendChild(div);
    }
  }

  function renderDaily() {
    removeDailyPlaceholders();

    const filteredDaily = dailyEvents
      .filter(el =>
        matchesFilters(el) &&
        el.dataset.date === selectedDate
      )
      .sort((a, b) => a.dataset.date.localeCompare(b.dataset.date));

    const totalPages = Math.max(1, Math.ceil(filteredDaily.length / perPageDaily));

    if (dailyPage > totalPages - 1) {
      dailyPage = totalPages - 1;
    }

    const start = dailyPage * perPageDaily;
    const pageItems = filteredDaily.slice(start, start + perPageDaily);
    const visibleSet = new Set(pageItems);

    dailyEvents.forEach(el => {
      hideElement(el, !visibleSet.has(el));
    });

    if (emptyDaily) {
      emptyDaily.style.display = 'none';
    }

    const missingCards = perPageDaily - pageItems.length;
    addDailyPlaceholders(missingCards);

    if (prevDayBtn) {
      prevDayBtn.disabled = dailyPage === 0;
    }

    if (nextDayBtn) {
      nextDayBtn.disabled = dailyPage >= totalPages - 1 || filteredDaily.length === 0;
    }

    initMediaCarousels(document.getElementById('dailyActivities') || document);
  }

  function renderUpcoming() {
    const filteredUpcoming = allFilteredEvents()
      .filter(el => el.dataset.date > selectedDate);

    const totalPages = Math.max(1, Math.ceil(filteredUpcoming.length / perPageUpcoming));

    if (upcomingPage > totalPages - 1) {
      upcomingPage = totalPages - 1;
    }

    const start = upcomingPage * perPageUpcoming;
    const pageItems = filteredUpcoming.slice(start, start + perPageUpcoming);
    const visibleSet = new Set(pageItems);

    upcomingEvents.forEach(el => {
      hideElement(el, !visibleSet.has(el));
    });

    if (emptyUpcoming) {
      emptyUpcoming.style.display = filteredUpcoming.length ? 'none' : 'block';
    }

    if (prevUpcomingBtn) {
      prevUpcomingBtn.disabled = upcomingPage === 0;
    }

    if (nextUpcomingBtn) {
      nextUpcomingBtn.disabled = upcomingPage >= totalPages - 1 || filteredUpcoming.length === 0;
    }

    initMediaCarousels(document.getElementById('upcomingActivities') || document);
  }

  function updateClock() {
    if (!liveClock) {
      return;
    }

    liveClock.textContent = new Date().toLocaleTimeString(
      'es-PE',
      {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
      }
    );
  }

  function blockDisabledCardButtons() {
    document.addEventListener('click', (event) => {
      const blockedButton = event.target.closest(
        '.cpl-card-principal__button[data-disabled="true"], ' +
        '.cpl-card-lista__button[data-disabled="true"], ' +
        '.card-principal__button[data-disabled="true"], ' +
        '.card-lista__button[data-disabled="true"], ' +
        '.cpl-card-principal__button[href="#"], ' +
        '.cpl-card-lista__button[href="#"], ' +
        '.card-principal__button[href="#"], ' +
        '.card-lista__button[href="#"]'
      );

      if (!blockedButton) {
        return;
      }

      event.preventDefault();
      event.stopPropagation();
    });
  }

  function renderAll() {
    renderCalendar();
    renderDaily();
    renderUpcoming();
    initMediaCarousels();
  }

  prevMonthBtn?.addEventListener('click', () => {
    viewDate = new Date(
      viewDate.getFullYear(),
      viewDate.getMonth() - 1,
      1,
      12,
      0,
      0
    );

    renderCalendar();
  });

  nextMonthBtn?.addEventListener('click', () => {
    viewDate = new Date(
      viewDate.getFullYear(),
      viewDate.getMonth() + 1,
      1,
      12,
      0,
      0
    );

    renderCalendar();
  });

  prevDayBtn?.addEventListener('click', () => {
    if (dailyPage > 0) {
      dailyPage--;
      renderDaily();
    }
  });

  nextDayBtn?.addEventListener('click', () => {
    dailyPage++;
    renderDaily();
  });

  prevUpcomingBtn?.addEventListener('click', () => {
    if (upcomingPage > 0) {
      upcomingPage--;
      renderUpcoming();
    }
  });

  nextUpcomingBtn?.addEventListener('click', () => {
    upcomingPage++;
    renderUpcoming();
  });

  publicationYear?.addEventListener('change', () => {
    selectedYear = publicationYear.value;
    selectedDate = pickInitialDate(selectedYear);
    viewDate = fromKey(selectedDate);
    resetPages();
    renderAll();
  });

  categoryFilter?.addEventListener('change', () => {
    const first = allFilteredEvents()[0];

    selectedDate =
      first?.dataset.date ||
      pickInitialDate(publicationYear?.value || selectedYear);

    viewDate = fromKey(selectedDate);
    resetPages();
    renderAll();
  });

  blockDisabledCardButtons();

  updateClock();
  setInterval(updateClock, 1000);

  renderAll();
});
