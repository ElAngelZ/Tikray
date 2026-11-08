/* ==========================================================
   LOGIN.JS - Auth page logic (Login/Register toggle)
   Works with: iniciosesion.html → backend/login.php
   ========================================================== */

const form = document.getElementById('auth-form');
const actionInput = document.getElementById('auth-action');
const subtitle = document.getElementById('auth-subtitle');
const btnText = document.getElementById('btn-text');
const btnEntrar = document.getElementById('btn-entrar');
const btnCambiar = document.getElementById('btn-cambiar');
const linkRegistro = document.getElementById('link-registro');

const fieldCorreo = document.getElementById('campo-correo');
const fieldVerifContrasena = document.getElementById('campo-verif-contrasena');
const helpText = document.getElementById('auth-help');
const errorBox = document.getElementById('auth-error');

const usuario = document.getElementById('usuario');
const correo = document.getElementById('correo');
const contrasena = document.getElementById('contrasena');
const verifContrasena = document.getElementById('verifContrasena');

let isRegister = false;

function showError(message) {
    errorBox.textContent = message;
    errorBox.classList.remove('oculto');
}

function hideError() {
    errorBox.textContent = '';
    errorBox.classList.add('oculto');
}

function toggleMode() {
    isRegister = !isRegister;
    hideError();

    fieldCorreo.classList.toggle('oculto', !isRegister);
    fieldVerifContrasena.classList.toggle('oculto', !isRegister);
    helpText.classList.toggle('oculto', !isRegister);

    if (isRegister) {
        subtitle.textContent = 'Crea tu cuenta en Tikray';
        btnText.textContent = 'Crear cuenta';
        btnCambiar.textContent = 'Ya tengo cuenta';
        linkRegistro.textContent = 'Inicia sesión';
        actionInput.value = 'registro';
    } else {
        subtitle.textContent = 'Inicia sesión en tu cuenta';
        btnText.textContent = 'Iniciar sesión';
        btnCambiar.textContent = 'Registrarse';
        linkRegistro.textContent = 'Regístrate';
        actionInput.value = 'login';
    }
}

function validate() {
    const user = usuario.value.trim();
    const email = correo.value.trim();
    const pass = contrasena.value;
    const pass2 = verifContrasena.value;

    if (!user || !pass) {
        return 'Completa usuario y contraseña.';
    }

    if (user.length < 3 || user.length > 30) {
        return 'Usuario: 3 a 30 caracteres.';
    }

    if (!/^[A-Za-z0-9_]+$/.test(user)) {
        return 'Solo letras, números y guion bajo.';
    }

    if (isRegister) {
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            return 'Correo inválido.';
        }
        if (pass.length < 6) {
            return 'Contraseña mínimo 6 caracteres.';
        }
        if (pass !== pass2) {
            return 'Las contraseñas no coinciden.';
        }
    }

    return '';
}

async function submitForm(formData) {
    try {
        const res = await fetch('backend/login.php', {
            method: 'POST',
            body: formData
        });
        return await res.json();
    } catch (e) {
        console.error(e);
        return { success: false, message: 'Error de conexión.' };
    }
}

btnCambiar.addEventListener('click', toggleMode);
linkRegistro.addEventListener('click', (e) => { e.preventDefault(); toggleMode(); });

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();

    const error = validate();
    if (error) {
        showError(error);
        return;
    }

    const formData = new FormData(form);
    btnEntrar.disabled = true;
    btnText.textContent = isRegister ? 'Creando...' : 'Entrando...';

    const result = await submitForm(formData);

    btnEntrar.disabled = false;
    btnText.textContent = isRegister ? 'Crear cuenta' : 'Iniciar sesión';

    if (result.success) {
        if (isRegister) {
            showError('¡Cuenta creada! Inicia sesión ahora.');
            errorBox.style.background = 'var(--success-light)';
            errorBox.style.borderColor = 'var(--success)';
            errorBox.style.color = 'var(--success)';
            form.reset();
            setTimeout(toggleMode, 1500);
        } else {
            window.location.href = 'backend/index.php';
        }
    } else {
        showError(result.message || 'Error desconocido.');
    }
});