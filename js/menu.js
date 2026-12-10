class Menu {
    boton;
    menu;

    constructor() {
        this.boton = document.querySelector('header button');
        this.menu = document.querySelector('nav');
        this.boton.addEventListener('click', this.desplegar.bind(this));
    }

    desplegar() {
        const nav = document.querySelector('nav');
        nav.classList.toggle('abierto');

        const abierto = nav.classList.contains('abierto');
        this.boton.textContent = abierto ? 'x' : '☰';
        this.boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    }
}

const menu = new Menu();
