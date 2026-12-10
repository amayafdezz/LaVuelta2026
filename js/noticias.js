class Noticias{
    busqueda;
    url;

    constructor(){
        this.busqueda = '"La Vuelta" + Jayco';
        this.url = "https://api.thenewsapi.com/v1/news/all";
    }


    async buscar() {
        const url = `${this.url}?api_token=WUE5Pizx968yZmguvy3zYkju00kJ0BF2oRI22eWw&search=${encodeURIComponent(this.busqueda)}&language=es`;
        const respuesta = await fetch(url);
        return respuesta.json();
    }


    procesarInformacion(datos) {
        return datos.data;
    }

    mostrarNoticias(noticias) {
        const seccion = $("<section>");
        const encabezado = $("<h3>").text("Noticias");
        seccion.append(encabezado);
        noticias.forEach(noticia => {
            var articulo = $("<article>");
            articulo.append($("<h4>").text(noticia.title));
            articulo.append($("<p>").text(noticia.description));
            articulo.append($("<p>").append(
                $("<a>").attr("href", noticia.url).text("Leer noticia completa")
            ));
            seccion.append(articulo);
        });

        $("main").append(seccion);
    }

}

const noticias = new Noticias();
noticias.buscar().then(datos => noticias.mostrarNoticias(noticias.procesarInformacion(datos)));

