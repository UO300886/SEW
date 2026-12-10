class Buscador {
    lupa;
    campoBusqueda;

    constructor() {
        this.lupa = document.querySelector('search label img');
        this.campoBusqueda = document.querySelector('search input');

        this.lupa.addEventListener('click', this.buscar.bind(this));
        this.campoBusqueda.addEventListener('keypress', this.manejarTecla.bind(this));
    }

    manejarTecla(event) {
        if (event.key === 'Enter') {
            this.buscar();
        }
    }

    buscar() {
        // Antes de una nueva búsqueda se elimina el resaltado anterior
        this.limpiar_busqueda();

        const texto = this.campoBusqueda.value.trim();
        if (texto === '') {
            return;
        }

        const regexp = new RegExp(texto, 'gi');

        const nodosTexto = document.createTreeWalker(document.querySelector('body'), NodeFilter.SHOW_TEXT);
        const resultados = [];
        let nodo = nodosTexto.nextNode();

        while (nodo) {
            // Se reinicia lastIndex en cada nodo: al reutilizar el mismo
            // objeto RegExp con la bandera "g" en varias cadenas distintas,
            // test() continuaría buscando desde la posición alcanzada en el
            // nodo anterior en vez de empezar desde el principio del nuevo.
            regexp.lastIndex = 0;
            if (regexp.test(nodo.textContent)) {
                resultados.push(nodo);
            }
            nodo = nodosTexto.nextNode();
        }

        resultados.forEach((nodoEncontrado) => {
            const partes = nodoEncontrado.textContent.split(new RegExp(`(${texto})`, 'gi'));
            nodoEncontrado.replaceWith(...partes.map((parte, indice) => {
                if (indice % 2 === 0) return document.createTextNode(parte);
                const marca = document.createElement('mark');
                marca.textContent = parte;
                return marca;
            }));
        });
    }

    limpiar_busqueda() {
        document.querySelectorAll('mark').forEach((marca) => {
            const textoOriginal = document.createTextNode(marca.textContent);
            marca.replaceWith(textoOriginal);
        });
        document.querySelector('body').normalize();
    }
}

const buscador = new Buscador();
