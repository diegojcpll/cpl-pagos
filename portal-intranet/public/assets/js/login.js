/*
|--------------------------------------------------------------------------
| Pantalla de inicio de sesión del intranet (login_admin.php)
|--------------------------------------------------------------------------
| Resalta el rol elegido y permite ver u ocultar la contraseña.
*/

function highlightRoleOption(element) {
    document.querySelectorAll('.role-option').forEach(el => {
        el.style.borderColor = '#E5E7EB';
        el.style.background = '#FFFFFF';
    });
    element.style.borderColor = '#D60000';
    element.style.background = '#FFF5F5';
    const radio = element.querySelector('input[type="radio"]');
    if (radio) radio.checked = true;
}
document.addEventListener('DOMContentLoaded', () => {
    const checkedRadio = document.querySelector('input[name="selected_role_id"]:checked');
    if (checkedRadio) {
        highlightRoleOption(checkedRadio.closest('.role-option'));
    }
});

// Ojito de la contraseña: alterna entre ocultar y mostrar lo escrito.
document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-toggle-password]');
    if (!boton) return;

    const campo = document.getElementById(boton.dataset.togglePassword);
    if (!campo) return;

    const mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
    boton.querySelector('i').className = mostrar ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    campo.focus();
});
