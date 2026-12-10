class Formulario {
    puntuacion;
    dureza;
    descripcion;
    usuario;

    constructor() {
        this.puntuacion = 0;

        const formulario = document.querySelector('form');
        const boton = formulario.querySelector('button[type="submit"]');
        boton.addEventListener('click', this.analizar.bind(this));
    }

    analizar(event) {
        // Evita que el envío real del formulario recargue la página y
        // borre el mensaje de calificación que se añade a continuación.
        event.preventDefault();

        const form = event.target.closest('form');

        // Respuestas que no puntúan pero son necesarias para el mensaje final
        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="usuario"]').value;

        if (form.querySelector('input[name="numero-etapa"]').value === '20') {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="fecha"]').value === '2026-09-12') {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="salida"]').value === 'La Calahorra') {
            this.puntuacion++;
        }

        if (form.querySelector('select[name="llegada"]').value === 'Collado del Alguacil') {
            this.puntuacion++;
        }

        const tipoEtapaMarcado = form.querySelector('input[name="tipo-etapa"]:checked');
        if (tipoEtapaMarcado && tipoEtapaMarcado.value === 'montana') {
            this.puntuacion++;
        }

        const hitosMarcados = Array.from(form.querySelectorAll('input[name="hitos"]:checked'))
            .map((casilla) => casilla.value)
            .sort();
        const hitosCorrectos = ['especial', 'puerto', 'sprint-intermedio'];
        if (JSON.stringify(hitosMarcados) === JSON.stringify(hitosCorrectos)) {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="km"]').value === '186.8') {
            this.puntuacion++;
        }

        if (form.querySelector('input[name="desnivel"]').value === '4890') {
            this.puntuacion++;
        }

        this.calificar();
    }

    calificar() {
        const parrafo = document.createElement('p');
        parrafo.textContent = this.usuario + ' ha obtenido ' + this.puntuacion +
            ' puntos, la dureza que has asignado a la etapa es ' + this.dureza +
            ' y tu descripción ' + this.descripcion;

        const formulario = document.querySelector('form');
        formulario.insertAdjacentElement('afterend', parrafo);
    }
}

const formulario = new Formulario();
