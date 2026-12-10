class Ciclista {
    dorsal;
    nombre;
    apellidos;
    fechaNacimiento;
    nacionalidad;

    constructor(dorsal, nombre, apellidos, fechaNacimiento, nacionalidad) {
        this.dorsal = dorsal;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
    }

    getNombreCompleto() {
        return this.nombre + ' – ' + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ', ' + this.nacionalidad;
    }
}

class Equipo {
    nombre;
    codigoUci;
    pais;
    director;
    categoria;
    paginaWeb;

    constructor(nombre, codigoUci, pais) {
        this.nombre = nombre;
        this.codigoUci = codigoUci;
        this.pais = pais;
    }

    rellenarAtributos(director, categoria, paginaWeb) {
        this.director = director;
        this.categoria = categoria;
        this.paginaWeb = paginaWeb;
    }

    datosBasicos() {
        return this.nombre + ' (' + this.codigoUci + ')';
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return '<ul>' +
            '<li>Director: ' + this.director + '</li>' +
            '<li>Categoría: ' + this.categoria + '</li>' +
            '</ul>';
    }

    getPaginaWeb() {
        const primeraSeccion = document.querySelector('main section');
        const parrafo = document.createElement('p');
        parrafo.textContent = 'Ficha oficial del equipo en La Vuelta: ';
        const enlace = document.createElement('a');
        enlace.href = this.paginaWeb;
        enlace.textContent = this.paginaWeb;
        parrafo.appendChild(enlace);
        primeraSeccion.appendChild(parrafo);
    }

    async leerEquipo() {
        const respuesta = await fetch('js/recursos/lavuelta.json');
        const datos = await respuesta.json();

        const equipoEncontrado = datos.equipos.find((equipo) => equipo.codigo_uci === this.codigoUci);

        this.alinearCiclistas(equipoEncontrado.corredores);
    }

    alinearCiclistas(corredores) {
        this.alineacion = [];

        corredores.forEach((corredor) => {
            const ciclista = new Ciclista(
                corredor.dorsal,
                corredor.nombre,
                corredor.apellidos,
                corredor.fecha_nacimiento,
                corredor.nacionalidad
            );
            this.alineacion.push(ciclista);
        });

        this.mostrarAlineacion();
    }

    mostrarAlineacion() {
        const seccionAlineacion = document.querySelector('#alineacion');

        const alineacionOrdenada = [...this.alineacion].sort((a, b) => a.getDorsal() - b.getDorsal());

        alineacionOrdenada.forEach((ciclista) => {
            const articulo = document.createElement('article');

            const encabezado = document.createElement('h4');
            encabezado.textContent = ciclista.getNombreCompleto();
            articulo.appendChild(encabezado);

            const icono = document.createElement('img');
            icono.src = 'multimedia/ciclista-generico.png';
            icono.alt = 'Icono genérico de un ciclista';
            icono.width = 128;
            icono.height = 128;
            articulo.appendChild(icono);

            const parrafoDorsal = document.createElement('p');
            parrafoDorsal.textContent = ciclista.getDorsal();
            articulo.appendChild(parrafoDorsal);

            const parrafoAdicional = document.createElement('p');
            parrafoAdicional.textContent = ciclista.getInformacionAdicional();
            articulo.appendChild(parrafoAdicional);

            seccionAlineacion.appendChild(articulo);
        });
    }
}

const pinarelloQ365 = new Equipo('Pinarello-Q36.5 Pro Cycling Team', 'Q36', 'Suiza');
pinarelloQ365.rellenarAtributos('Alex Sans Vega', 'UCI ProTeam', 'https://www.lavuelta.es/es/equipo/PQT/pinarello-q36-5-pro-cycling-team');

const seccionEquipo = document.createElement('section');

const encabezadoEquipo = document.createElement('h3');
encabezadoEquipo.textContent = pinarelloQ365.datosBasicos() + ' - ' + pinarelloQ365.getPais();
seccionEquipo.appendChild(encabezadoEquipo);

seccionEquipo.insertAdjacentHTML('beforeend', pinarelloQ365.getInformacionSecundaria());

const encabezadoPinarello = document.querySelector('h2');
encabezadoPinarello.insertAdjacentElement('afterend', seccionEquipo);

pinarelloQ365.getPaginaWeb();
pinarelloQ365.leerEquipo();
