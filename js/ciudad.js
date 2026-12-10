class Ciudad {
    nombre;
    pais;
    gentilicio;
    poblacion;
    coordenadas;

    constructor(nombre, pais, gentilicio){
        this.nombre=nombre;
        this.pais=pais;
        this.gentilicio=gentilicio;
        this.poblacion=0;
        this.coordenadas= {
            longitud: 0,
            latitud: 0,
           
        };
    }

    rellenarAtributos(){
        this.poblacion=26658;
        this.coordenadas.longitud= 1.52109;
        this.coordenadas.latitud= 42.50779;   
    }

    getCiudad(){
        return this.nombre;
    }

    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        return  "<ul>" + 
                    "<li>Gentilicio: " + this.gentilicio + "</li>" + 
                    "<li>Poblacion: " + this.poblacion + " habitantes</li>" + 
                "</ul>";
    }

    escribeCoordenadas(){
        var seccionCoord = document.querySelector("section");
        var parrafoCoord = document.createElement("p");
        parrafoCoord.textContent = 
            "Coordenadas del punto central: " + 
            "latitud: " + this.coordenadas.latitud + "º, " +
            "longitud: " + this.coordenadas.longitud + "º.";
        seccionCoord.appendChild(parrafoCoord);
    }


    getMeteorologia() {
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather",
            method: "GET",
            data: {
                lat: 42.506150,
                lon: 1.521745,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: "1892dab9bc78abda440fbf34a5df6a2f"
            },
            success: (datos) => {
                this.mostrarMeteorologia(this.procesarXML(datos));
            }
        });
    }

    procesarXML(datos){

        var minutosZonaHoraria = new Date().getTimezoneOffset();
        var salidaSol = $('sun', datos).attr("rise");
        var salidaSolMiliSeg1970 = Date.parse(salidaSol) - minutosZonaHoraria * 60 * 1000;
        var puestaSol = $('sun', datos).attr("set");
        var puestaSolMiliSeg1970 = Date.parse(puestaSol) - minutosZonaHoraria * 60 * 1000;

        return { 
            temperatura: $('temperature', datos).attr("value"),
            sensacionTermica: $('feels_like', datos).attr("value"),
            humedad: $('humidity', datos).attr("value"),
            presion: $('pressure', datos).attr("value"),
            velocidadViento: $('speed', datos).attr("value"),
            direccionViento: $('direction', datos).attr("value"),
            salidaSolLocal: (new Date(salidaSolMiliSeg1970)).toLocaleTimeString("es-ES"),
            puestaSolLocal: (new Date(puestaSolMiliSeg1970)).toLocaleTimeString("es-ES"),
            icono: $('weather', datos).attr("icon")



        };
    }

    mostrarMeteorologia(meteo) {
        var fecha = new Date().toLocaleDateString("es-ES", {
            day: "2-digit",
            month: "2-digit",
            year: "numeric"
        });

        var seccion = $("<section>");
        seccion.append($("<h3>").text("El tiempo meteorológico hoy (" + fecha + ")"));
        seccion.append($("<img>").attr({
            src: "https://openweathermap.org/img/wn/" + meteo.icono + "@2x.png",
            alt: meteo.icono
        }));

        var lista = $("<ul>");
        lista.append($("<li>").text("Temperatura: " + meteo.temperatura + " °C"));
        lista.append($("<li>").text("Sensación térmica: " + meteo.sensacionTermica + " °C"));
        lista.append($("<li>").text("Humedad: " + meteo.humedad + " %"));
        lista.append($("<li>").text("Presión atmosférica: " + meteo.presion + " hPa"));
        lista.append($("<li>").text("Velocidad del viento: " + meteo.velocidadViento + " m/s"));
        lista.append($("<li>").text("Dirección del viento: " + meteo.direccionViento + " grados"));
        lista.append($("<li>").text("Salida del sol: " + meteo.salidaSolLocal));
        lista.append($("<li>").text("Puesta del sol: " + meteo.puestaSolLocal));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

var seccion = document.createElement("section");

var ciudad = new Ciudad("Andorra la Vella", "Principado de Andorra", "andorrano");
ciudad.rellenarAtributos();
var encabezado = document.createElement("h3");
encabezado.textContent = 
    ciudad.getCiudad() + " - " + ciudad.getPais();
seccion.appendChild(encabezado);

seccion.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

var h2 = document.querySelector("h2");
h2.insertAdjacentElement("afterend", seccion);

ciudad.escribeCoordenadas();
ciudad.getMeteorologia();