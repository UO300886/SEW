class Ciudad {
    nombre;
    pais;
    gentilicio;
    poblacion;
    latitud;
    longitud;
    apiKey = '506b7f90b52a33c0b986a0b3ffbb402c';
    urlMeteorologia = 'https://api.openweathermap.org/data/2.5/weather';
    xml;

    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
    }

    rellenarAtributos(poblacion, latitud, longitud) {
        this.poblacion = poblacion;     
        this.latitud = latitud;     
        this.longitud = longitud;    
    }
    
    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return '<ul>' +
            '<li>Gentilicio: ' + this.gentilicio + '</li>' +
            '<li>Población: ' + this.poblacion + ' habitantes</li>' +
            '</ul>';
    }

    escribeCoordenadas() {
        const primeraSeccion = document.querySelector('section');
        const parrafo = document.createElement('p');
        parrafo.textContent = 'Coordenadas del punto central: ' + this.latitud + 'º N, ' + Math.abs(this.longitud) + 'º O';
        primeraSeccion.appendChild(parrafo);
    }

    getMeteorologia() {
        return $.ajax({
            url: this.urlMeteorologia,
            method: 'GET',
            dataType: 'xml',
            data: {
                lat: this.latitud,
                lon: this.longitud,
                mode: 'xml',
                units: 'metric',
                lang: 'es',
                appid: this.apiKey
            },
            success: (xml) => {
                this.xml = xml;
                this.procesarXML(xml);
            }
        });
    }

    procesarXML(xml) {
        const datos = $(xml);

        const horaLocal = (instanteUtc) => new Date(instanteUtc + 'Z').toLocaleTimeString('es-ES', {
            hour: '2-digit',
            minute: '2-digit',
            timeZone: 'Europe/Madrid'
        });

        const informacion = {
            temperatura: datos.find('temperature').attr('value') + ' °C',
            sensacion: datos.find('feels_like').attr('value') + ' °C',
            humedad: datos.find('humidity').attr('value') + ' %',
            presion: datos.find('pressure').attr('value') + ' hPa',
            velocidadViento: datos.find('wind > speed').attr('value') + ' m/s',
            direccionViento: datos.find('wind > direction').attr('value') + '° (' + datos.find('wind > direction').attr('code') + ')',
            amanecer: horaLocal(datos.find('city > sun').attr('rise')),
            ocaso: horaLocal(datos.find('city > sun').attr('set')),
            descripcion: datos.find('weather').attr('value'),
            icono: 'https://openweathermap.org/img/wn/' + datos.find('weather').attr('icon') + '@2x.png'
        };

        this.mostrarMeteorologia(informacion);
    }

    mostrarMeteorologia(informacion) {
        const hoy = new Date().toLocaleDateString('es-ES', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });

        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('El tiempo meteorológico hoy (' + hoy + ')'));
        seccion.append($('<img>').attr({
            src: informacion.icono,
            alt: 'Icono del tiempo actual: ' + informacion.descripcion,
            width: 100,
            height: 100
        }));

        const lista = $('<ul></ul>');
        lista.append($('<li></li>').text('Temperatura: ' + informacion.temperatura));
        lista.append($('<li></li>').text('Sensación térmica: ' + informacion.sensacion));
        lista.append($('<li></li>').text('Humedad: ' + informacion.humedad));
        lista.append($('<li></li>').text('Presión atmosférica: ' + informacion.presion));
        lista.append($('<li></li>').text('Velocidad del viento: ' + informacion.velocidadViento));
        lista.append($('<li></li>').text('Dirección del viento: ' + informacion.direccionViento));
        lista.append($('<li></li>').text('Hora de salida del sol: ' + informacion.amanecer));
        lista.append($('<li></li>').text('Hora de puesta del sol: ' + informacion.ocaso));
        seccion.append(lista);

        $('main').append(seccion);
    }
}


const laCalahorra = new Ciudad('La Calahorra', 'España', 'calahorreño/a');
laCalahorra.rellenarAtributos(681, 37.179, -3.087);

var seccionCiudad = document.createElement('section');

var encabezadoCiudad = document.createElement('h3');
encabezadoCiudad.textContent = laCalahorra.getCiudad() + ', ' + laCalahorra.getPais();
seccionCiudad.appendChild(encabezadoCiudad);

seccionCiudad.insertAdjacentHTML('beforeend', laCalahorra.getInformacionSecundaria());

var encabezadoMeteorologia = document.querySelector('h2');
encabezadoMeteorologia.insertAdjacentElement('afterend', seccionCiudad);

laCalahorra.escribeCoordenadas();
laCalahorra.getMeteorologia();