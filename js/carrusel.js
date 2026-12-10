class Carrusel{
    busqueda;
    actual;
    maximo;

 

    constructor() {
        this.busqueda = "lavueltaespaña,lavuelta";
        this.actual = 0;
        this.maximo = 4;
    }

    getFotografias() {
        const flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
        $.ajax({
            dataType: "json",
            url: flickrAPI,
            method: "GET",
            data: {
                tags: this.busqueda,
                tagmode: "any",
                format: "json"
            },
            success: (datos) => {
                $.each(datos.items, function(i, item) {
                    item.media.m = item.media.m.replace("_m.", "_z.");
                });
               
                this.mostrarFotografias(this.procesarJSONFotografias(datos));
            }
        });
       
    }

    procesarJSONFotografias(datos) {
        const fotografias = [];
        for (let i = 0; i <= this.maximo; i++) {
            fotografias.push({
                titulo: datos.items[i].title,
                url: datos.items[i].media.m
            });
        }
        return fotografias;
    }

    mostrarFotografias(fotografias) {
        const articulo = $("<article>");
        const encabezado = $("<h2>").text("Instantáneas de LaVuelta");
        const imagen = $("<img>").attr({
            src: fotografias[this.actual].url,
            alt: fotografias[this.actual].titulo
        });

        articulo.append(encabezado);
        articulo.append(imagen);
        $("main > h2").after(articulo);

        setInterval(this.cambiarFotografia.bind(this, fotografias), 3000);
    }


    cambiarFotografia(fotografias) {
        this.actual++;
        if (this.actual > this.maximo) {
            this.actual = 0;
        }

        $("main > article > img").attr({
            src: fotografias[this.actual].url,
            alt: fotografias[this.actual].titulo
        });
    }

}