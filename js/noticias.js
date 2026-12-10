class Noticias {
    busqueda;
    url;
    apiToken = 'yH9WD7N7Nt1djLb59FnVFWTJgIT7FR44zO5K0ioO';
    noticias;

    constructor(busqueda, url) {
        this.busqueda = busqueda;
        this.url = url;
        this.noticias = [];
    }

    buscar() {
        const peticion = this.url +
            '?api_token=' + this.apiToken +
            '&search=' + encodeURIComponent(this.busqueda) +
            '&language=es' +
            '&limit=3';

        return fetch(peticion).then((respuesta) => respuesta.json());
    }

    procesarInformacion(json) {
        this.noticias = [];

        json.data.forEach((noticia) => {
            this.noticias.push({
                titular: noticia.title,
                entradilla: noticia.description,
                enlace: noticia.url,
                fuente: noticia.source
            });
        });

        this.mostrarNoticias();
    }

    mostrarNoticias() {
        const seccion = $('<section></section>');
        seccion.append($('<h3></h3>').text('Noticias'));

        if (this.noticias.length === 0) {
            seccion.append($('<p></p>').text('No se han encontrado noticias sobre La Vuelta 2026 y el equipo Pinarello-Q36.5.'));
        }

        this.noticias.forEach((noticia) => {            
            seccion.append($('<h4></h4>').text(noticia.titular));
            seccion.append($('<p></p>').text(noticia.entradilla));            

            const parrafoFuente = $('<p></p>').text('Fuente: ');
            parrafoFuente.append(
                $('<a></a>')
                    .attr({ href: noticia.enlace, target: '_blank' })
                    .text(noticia.fuente)
            );
            seccion.append(parrafoFuente);            
        });

        $('main').append(seccion);
    }
}

const noticias = new Noticias('"vuelta a españa" | "Q36.5"', 'https://api.thenewsapi.com/v1/news/all');
noticias.buscar().then((json) => noticias.procesarInformacion(json));
