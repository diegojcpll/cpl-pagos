document.addEventListener('DOMContentLoaded', function () {
  const sidebar = document.getElementById('adminSidebar');
  const layout = document.getElementById('adminLayout');
  const sidebarToggle = document.getElementById('sidebarToggle');
  const menuButtons = document.querySelectorAll('[data-toggle-menu]');

  menuButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      if (!sidebar || sidebar.classList.contains('is-collapsed')) {
        return;
      }

      const group = button.closest('.admin-sidebar__group');

      if (!group) {
        return;
      }

      const isOpen = group.classList.contains('is-open');

      document.querySelectorAll('.admin-sidebar__group').forEach(function (item) {
        if (item !== group) {
          item.classList.remove('is-open');

          const otherButton = item.querySelector('[data-toggle-menu]');
          if (otherButton) {
            otherButton.setAttribute('aria-expanded', 'false');
          }
        }
      });

      if (isOpen) {
        group.classList.remove('is-open');
        button.setAttribute('aria-expanded', 'false');
      } else {
        group.classList.add('is-open');
        button.setAttribute('aria-expanded', 'true');
      }
    });
  });

  if (sidebar && layout && sidebarToggle) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.toggle('is-collapsed');
      layout.classList.toggle('sidebar-collapsed');

      if (sidebar.classList.contains('is-collapsed')) {
        document.querySelectorAll('.admin-sidebar__group').forEach(function (group) {
          group.classList.remove('is-open');

          const button = group.querySelector('[data-toggle-menu]');
          if (button) {
            button.setAttribute('aria-expanded', 'false');
          }
        });
      } else {
        const activeGroup = document.querySelector('.admin-sidebar__group.has-active');

        if (activeGroup) {
          activeGroup.classList.add('is-open');

          const activeButton = activeGroup.querySelector('[data-toggle-menu]');
          if (activeButton) {
            activeButton.setAttribute('aria-expanded', 'true');
          }
        }
      }
    });
  }

  const userDropdownToggle = document.querySelector('.admin-topbar__user-toggle');
  const userDropdown = userDropdownToggle ? userDropdownToggle.closest('.admin-topbar__user-dropdown') : null;

  if (userDropdownToggle && userDropdown) {
    userDropdownToggle.addEventListener('click', function (event) {
      event.stopPropagation();
      const isOpen = userDropdown.classList.toggle('open');
      userDropdownToggle.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', function (event) {
      if (!event.target.closest('.admin-topbar__user-dropdown')) {
        userDropdown.classList.remove('open');
        userDropdownToggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
});