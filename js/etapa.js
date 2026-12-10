class Etapa{
    xml;

    constructor(){
        this.xml = "";
        document.getElementById("archivoXML").addEventListener("change", (evento) => {
            this.cargarArchivo(evento.target.files);
        });
    }

    cargarArchivo(archivos){
        var archivo = archivos[0];
        var lector = new FileReader();
        lector.onload = () => {
            this.xml = lector.result;
            this.procesarXML();
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.xml = new DOMParser().parseFromString(this.xml, "application/xml");
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        const cargador = new CargadorKML();
        cargador.leerArchivoKML();
        this.limpiarSelector();
    }

    actualizarTitulo() {
        const numEtapa = this.xml.querySelector("numEtapa").textContent;
        const salida = this.xml.querySelector("lugarSalida").textContent;
        const llegada = this.xml.querySelector("lugarLlegada").textContent;
        const [anio, mes, dia] = this.xml.querySelector("fecha").textContent.split("-");

        document.querySelector("h2").textContent =
            "Etapa " + numEtapa + ": " + salida + " a " + llegada + " (" + dia + "/" + mes + "/" + anio + ")";
    }

    generarInformacionGeneral() {
        const xml = $(this.xml);

        const longitud = xml.find("longEtapa");
        const desnivel = xml.find("desnivel");

        const tiempo = xml.find("tiempoGanador").text().match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
        const tiempoGanador = (tiempo[1] || "0") + ":" +
                            (tiempo[2] || "0").padStart(2, "0") + ":" +
                            (tiempo[3] || "0").padStart(2, "0");

        const coordenadas = (lugar) => {
            const lon = lugar.find("longitudGeo");
            const lat = lugar.find("latitudGeo");
            const alt = lugar.find("altitudGeo");
            return "longitud " + lon.text() + " " + lon.attr("unidad") +
                ", latitud " + lat.text() + " " + lat.attr("unidad") +
                ", altitud " + alt.text() + " " + alt.attr("unidad");
        };

        const seccion = $("<section>");
        seccion.append($("<h3>").text("Datos"));

        const datos = $("<ul>");
        datos.append($("<li>").text("Longitud: " + longitud.text() + " " + longitud.attr("unidad")));
        datos.append($("<li>").text("Desnivel: " + desnivel.text() + " " + desnivel.attr("unidad")));
        datos.append($("<li>").text("Coordenadas de la salida: " + coordenadas(xml.find("lugarSalidaCoordenadas"))));
        datos.append($("<li>").text("Coordenadas de la meta: " + coordenadas(xml.find("lugarLlegadaCoordenadas"))));
        datos.append($("<li>").text("Tiempo del ganador: " + tiempoGanador));
        seccion.append(datos);

        seccion.append($("<h4>").text("Referencias"));

        const referencias = $("<ul>");
        xml.find("referencia").each(function () {
            const url = $(this).text();
            referencias.append(
                $("<li>").append($("<a>").attr({ href: url, target: "_blank" }).text(url))
            );
        });
        seccion.append(referencias);

        $("h2").after(seccion);
    }

    generarClasificaciones() {
        const xml = $(this.xml);

        const duracion = (texto) => {
            const t = texto.match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
            const minutos = t[2] || "0";
            const segundos = (t[3] || "0").padStart(2, "0");
            return t[1] ? t[1] + ":" + minutos.padStart(2, "0") + ":" + segundos
                        : minutos + ":" + segundos;
        };

        const clasificaciones = [
            ["clasificacionEtapa", "corredor", "Clasificación de la etapa"],
            ["clasificacionGeneral", "corredor", "Clasificación general"],
            ["clasificacionEquipos", "equipoClasificado", "Clasificación general por equipos"]
        ];

        const seccion = $("<section>");
        seccion.append($("<h3>").text("Clasificaciones"));

        clasificaciones.forEach(([elemento, hijo, titulo]) => {
            seccion.append($("<h4>").text(titulo));
            const lista = $("<ol>");
            xml.find(elemento).find(hijo).each(function () {
                const nombre = $(this).children("nombre").text();
                const equipo = $(this).children("equipo").text();
                const diferencia = $(this).children("diferencia").text();
                let texto = nombre;
                if (equipo) texto += " (" + equipo + ")";
                if (diferencia) texto += " +" + duracion(diferencia);
                lista.append($("<li>").text(texto));
            });
            seccion.append(lista);
        });

        $("h2").next("section").after(seccion);
    }



    generarMultimedia() {
        const xml = $(this.xml);

        const seccion = $("<section>");
        seccion.append($("<h3>").text("Multimedia"));

        xml.find("fotografia").each(function () {
            seccion.append($("<img>").attr({
                src: $(this).attr("nombreArchivo"),
                alt: $(this).attr("descripcion")
            }));
        });

        xml.find("video").each(function () {
            const archivo = $(this).attr("nombreArchivo");
            const extension = archivo.split(".").pop();
            seccion.append($("<video>").attr("controls", "").append(
                $("<source>").attr({ src: archivo, type: "video/" + extension })
            ));
        });

        xml.find("sonido").each(function () {
            const archivo = $(this).attr("nombreArchivo");
            const extension = archivo.split(".").pop();
            seccion.append($("<audio>").attr("controls", "").append(
                $("<source>").attr({ src: archivo, type: extension === "mp3" ? "audio/mpeg" : "audio/" + extension })
            ));
        });

        $("h2").next("section").next("section").after(seccion);
    }


    generarAltimetria() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Altimetría"));
        seccion.append($("<img>").attr({
            src: "xml/altimetria.svg",
            alt: "Gráfico de altimetría de la etapa"
        }));
        $("main").append(seccion);
    }


    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}



class CargadorKML {
    ruta_kml;
    puntos_kml;
    salida;

    constructor() {
        this.ruta_kml = "xml/etapa.kml";
    }

    async leerArchivoKML() {
        const respuesta = await fetch(this.ruta_kml);
        this.xml = await respuesta.text();
        this.procesarArchivoKML();
        this.insertarCapaKML();
    }

    procesarArchivoKML() {
        const kml = new DOMParser().parseFromString(this.xml, "application/xml");

        const coordenadas = kml.querySelector("LineString coordinates").textContent.trim().split(/\s+/);
        this.puntos_kml = coordenadas.map(punto => {
            const [longitud, latitud] = punto.split(",");
            return [parseFloat(latitud), parseFloat(longitud)];
        });

        kml.querySelectorAll("Placemark").forEach(placemark => {
            const nombre = placemark.querySelector("name");
            if (nombre && nombre.textContent === "Salida") {
                const [longitud, latitud] = placemark.querySelector("Point coordinates").textContent.trim().split(",");
                this.salida = [parseFloat(latitud), parseFloat(longitud)];
            }
        });
    }

    insertarCapaKML() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Mapa dinámico"));
        const divMapa = $("<div>");
        seccion.append(divMapa);
        $("main").append(seccion);

        const mapa = L.map(divMapa[0]).setView(this.salida, 11);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(mapa);

        L.marker(this.salida).addTo(mapa);

        L.polyline(this.puntos_kml, { color: "red" }).addTo(mapa);
    }
}






const etapa = new Etapa();