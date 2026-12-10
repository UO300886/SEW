class Carrusel {
    busqueda;
    actual;
    maximo;
    fotografias;
    imagen;

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {
        var flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
        return $.getJSON(flickrAPI, {
            tags: this.busqueda,
            tagmode: 'any',
            format: 'json'
        }, (json) => {
            this.procesarJSONFotografias(json);
            this.mostrarFotografias();
        });
    }

    procesarJSONFotografias(json) {
        this.fotografias = [];

        json.items.slice(0, this.maximo + 1).forEach((item) => {
            this.fotografias.push({
                url: item.media.m.replace('_m.jpg', '_z.jpg'),
                titulo: item.title.trim() || 'Fotografía relacionada con La Vuelta 2026'
            });
        });

        this.maximo = this.fotografias.length - 1;
    }

    mostrarFotografias() {
        if (this.fotografias.length === 0) {
            return;
        }

        this.imagen = $('<img>').attr({
            src: this.fotografias[this.actual].url,
            alt: this.fotografias[this.actual].titulo
        });

        const articulo = $('<article></article>');
        articulo.append($('<h2></h2>').text('Instantáneas de LaVuelta'));
        articulo.append(this.imagen);

        $('main > h2').first().after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual++;
        if (this.actual > this.maximo) {
            this.actual = 0;
        }

        this.imagen.attr({
            src: this.fotografias[this.actual].url,
            alt: this.fotografias[this.actual].titulo
        });
    }
}

const carrusel = new Carrusel('lavuelta2026');
carrusel.getFotografias();
