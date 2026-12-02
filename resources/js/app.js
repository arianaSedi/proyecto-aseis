import './bootstrap';

const menuPerfil = document.getElementById('menuPerfil');

if (menuPerfil) {
    const control = menuPerfil.querySelector('summary');

    function cerrarMenuPerfil() {
        menuPerfil.open = false;
        control.focus();
    }

    menuPerfil.querySelector('[data-cerrar-menu-perfil]').addEventListener('click', cerrarMenuPerfil);

    document.addEventListener('click', (evento) => {
        if (menuPerfil.open && !menuPerfil.contains(evento.target)) {
            menuPerfil.open = false;
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && menuPerfil.open) {
            cerrarMenuPerfil();
        }
    });
}
