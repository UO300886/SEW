class Etapa {
    xml;
    datos;

    constructor() {
        this.xml = '';
        $('#archivoxXML').on('change', this.cargarArchivo.bind(this));
    }

    cargarArchivo() {
        const archivo = $('#archivoxXML')[0].files[0];
        if (!archivo) {
            return;
        }

        const lector = new FileReader();
        lector.onload = () => {
            this.xml = lector.result;
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        try {
            this.datos = $($.parseXML(this.xml));
        } catch (error) {
            $('main').append($('<p></p>').text('El archivo seleccionado no es un documento XML válido.'));
            return;
        }

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML();
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }

    quitarProvincia(texto) {
        return texto.replace(/\s*\(.*\)\s*$/, '');
    }

    formatearFecha(fecha) {
        const [anio, mes, dia] = fecha.split('-');
        return dia + '/' + mes + '/' + anio;
    }

    texto(nombre) {
        return this.datos.find('etapa > ' + nombre).first().text().trim();
    }

    coordenadas(nombre) {
        const bloque = this.datos.find('etapa > ' + nombre);
        return 'longitud ' + bloque.find('longitudGeo').text() + '°, ' +
            'latitud ' + bloque.find('latitudGeo').text() + '°, ' +
            'altitud ' + bloque.find('altitud').text() + ' m';
    }

    actualizarTitulo() {
        const numero = this.datos.find('etapa').attr('numero');
        const salida = this.quitarProvincia(this.texto('salida'));
        const meta = this.quitarProvincia(this.texto('meta'));
        const fecha = this.formatearFecha(this.texto('fecha'));

        $('main > h2').text('Etapa ' + numero + ': ' + salida + ' a ' + meta + ' (' + fecha + ')');
    }

    generarInformacionGeneral() {
        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('Datos'));

        const lista = $('<ul></ul>');
        lista.append($('<li></li>').text('Longitud: ' + this.texto('longitud') + ' km'));
        lista.append($('<li></li>').text('Desnivel: ' + this.texto('desnivel') + ' m'));
        lista.append($('<li></li>').text('Tiempo del ganador: ' + this.texto('tiempoGanador')));
        lista.append($('<li></li>').text('Coordenadas de la salida: ' + this.coordenadas('coordenadasSalida')));
        lista.append($('<li></li>').text('Coordenadas de la meta: ' + this.coordenadas('coordenadasMeta')));
        seccion.append(lista);

        seccion.append($('<h4></h4>').text('Referencias'));
        const referencias = $('<ul></ul>');
        this.datos.find('etapa > referencias > referencia').each(function () {
            const enlace = $('<a></a>')
                .attr({ href: $(this).text().trim(), target: '_blank' })
                .text($(this).text().trim());
            referencias.append($('<li></li>').append(enlace));
        });
        seccion.append(referencias);

        $('main').append(seccion);
    }

    generarClasificaciones() {
        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('Clasificaciones'));

        const clasificaciones = [
            { elemento: 'clasificacionEtapa', titulo: 'Clasificación de la etapa', hijo: 'ciclista' },
            { elemento: 'clasificacionGeneral', titulo: 'Clasificación general', hijo: 'ciclista' },
            { elemento: 'clasificacionEquipos', titulo: 'Clasificación general por equipos', hijo: 'equipo' }
        ];

        clasificaciones.forEach((clasificacion) => {
            seccion.append($('<h4></h4>').text(clasificacion.titulo));

            const lista = $('<ol></ol>');
            this.datos.find('etapa > ' + clasificacion.elemento + ' > ' + clasificacion.hijo).each(function () {
                let linea = $(this).text().trim();
                if ($(this).attr('diferencia')) {
                    linea += ' (' + $(this).attr('diferencia') + ')';
                }
                lista.append($('<li></li>').text(linea));
            });
            seccion.append(lista);
        });

        $('main').append(seccion);
    }

    describirArchivo(ruta) {
        return ruta.split('/').pop().replace(/\.[^.]+$/, '').replaceAll('_', ' ');
    }

    generarMultimedia() {
        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('Multimedia'));

        seccion.append($('<h4></h4>').text('Fotografías'));
        this.datos.find('etapa > fotografias > foto').each((indice, foto) => {
            const ruta = $(foto).text().trim();
            seccion.append($('<img>').attr({
                src: ruta,
                alt: 'Fotografía de la etapa: ' + this.describirArchivo(ruta)
            }));
        });

        seccion.append($('<h4></h4>').text('Vídeos'));
        this.datos.find('etapa > videos > video').each(function () {
            const ruta = $(this).text().trim();
            const video = $('<video controls></video>');
            video.append($('<source>').attr({ src: ruta, type: 'video/mp4' }));
            seccion.append(video);
        });

        seccion.append($('<h4></h4>').text('Podcasts'));
        this.datos.find('etapa > podcasts > podcast').each(function () {
            const ruta = $(this).text().trim();
            const audio = $('<audio controls></audio>');
            audio.append($('<source>').attr({ src: ruta, type: 'audio/mpeg' }));
            seccion.append(audio);
        });

        $('main').append(seccion);
    }

    generarAltimetria() {
        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('Altimetría'));
        seccion.append($('<img>').attr({
            src: 'xml/altimetria.svg',
            alt: 'Perfil de altimetría de la etapa 20, de La Calahorra a Collado del Alguacil'
        }));

        $('main').append(seccion);
    }

    limpiarSelector() {
        $('label[for="archivoxXML"]').remove();
        $('#archivoxXML').remove();
    }
}

class CargadorKML {
    ruta_kml;
    xml;
    puntos_kml;
    salida;

    constructor() {
        this.ruta_kml = 'xml/etapa.kml';
        this.xml = '';
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then((respuesta) => respuesta.text())
            .then((texto) => {
                this.xml = texto;
                this.procesarArchivoKML();
                this.insertarCapaKML();
            });
    }

    leerCoordenadas(texto) {
        const [longitud, latitud, altitud] = texto.trim().split(',').map(Number);
        return { longitud: longitud, latitud: latitud, altitud: altitud };
    }

    procesarArchivoKML() {
        const kml = $($.parseXML(this.xml));

        this.puntos_kml = kml.find('LineString coordinates').text()
            .trim()
            .split(/\s+/)
            .map((punto) => this.leerCoordenadas(punto));

        this.salida = this.leerCoordenadas(kml.find('Placemark').first().find('Point coordinates').text());
    }

    insertarCapaKML() {
        const encabezado = $('<h3></h3>').text('Mapa dinámico');
        const contenedor = $('<div></div>');
        const seccion = $('<section></section>').append(encabezado, contenedor);
        $('main').append(seccion);

        const centro = [this.salida.latitud, this.salida.longitud];
        const mapa = L.map(contenedor[0]).setView(centro, 10);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(mapa);

        const recorrido = this.puntos_kml.map((punto) => [punto.latitud, punto.longitud]);

        L.polyline(recorrido, { color: '#0000ff', weight: 4 }).addTo(mapa);
        L.marker(centro).addTo(mapa).bindPopup('Salida de la etapa: La Calahorra');
    }
}

const etapa = new Etapa();
