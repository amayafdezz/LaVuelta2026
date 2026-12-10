class Ciclista{
    dorsal;
    nacionalidad;
    nacionalidad_codigo;
    nombre;
    apellidos;
    fecha_nacimiento;

    constructor(dorsal, nacionalidad, nacionalidad_codigo, nombre, apellidos, fecha_nacimiento){
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidad_codigo = nacionalidad_codigo;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fecha_nacimiento = fecha_nacimiento;
    }


    getNombreCompleto(){
        return this.nombre + " - " + this.apellidos;
    }

    getDorsal(){
        return this.dorsal;
    }

    getInformacionAdicional(){
        return this.fecha_nacimiento + ", " + this.nacionalidad;
    }


}


class Equipo{
    nombreEquipo;
    codigoUCI;
    pais;
    director;
    categoria;
    paginaweb;
    alineacion;

    constructor(nombreEquipo, codigoUCI, pais){
        this.nombreEquipo=nombreEquipo;
        this.codigoUCI=codigoUCI;
        this.pais=pais;
        this.director="";
        this.categoria="";
        this.paginaweb="";
        this.alineacion=[];

    }

    rellenarAtributos(){
        this.director = "VALLS FERRI Rafael";
        this.categoria = "UCI WorldTeam";
        this.paginaweb ="https://www.lavuelta.es/es/equipo/JAY/team-jayco-alula";
    }

    datosBasicos(){
        return this.nombreEquipo + " " + this.codigoUCI;
    }

    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        return "<ul>" +
                    "<li>Director del equipo: " + this.director + "</li>" +
                    "<li>Categoria: " + this.categoria + "</li>" + 
                "</ul>";
    }

    getPaginaWeb(){
        var seccionWeb = document.querySelector("section");
        var parrafoWeb = document.createElement("p");
        var enlaceWeb = document.createElement("a");

        enlaceWeb.href = this.paginaweb;
        enlaceWeb.title = "Ficha del equipo en la web oficial de La Vuelta";
        enlaceWeb.textContent = this.paginaweb;
        
        parrafoWeb.textContent = "Ficha del equipo en la web oficial de La Vuelta: ";
        parrafoWeb.appendChild(enlaceWeb);
        seccionWeb.appendChild(parrafoWeb);
    }


    async leerEquipo(){
        try{
            const respuesta = await fetch("js/recursos/lavuelta.json");
            if(!respuesta.ok)
                throw new Error('No se pudo leer lavuelta.json');
            const datos = await respuesta.json();
            const infoEquipo = datos.equipos.find(e => e.codigo_uci === this.codigoUCI);
            this.alinearCiclistas(infoEquipo);


        }catch(error){
            console.error("Error al obtener el equipo: " + error.message);
        }
        
    }


    alinearCiclistas(infoEquipo){
        infoEquipo.corredores.forEach((element) => {
            const ciclista = new Ciclista(
                element.dorsal,
                element.nacionalidad,
                element.nacionalidad_codigo,
                element.nombre,
                element.apellidos,
                element.fecha_nacimiento
            )

            this.alineacion.push(ciclista);
        });
        console.log(this.alineacion);
        
    }

    mostrarAlineacion(){
        var seccionEquipo = document.querySelector("section");

        var seccionAlineacion = document.createElement("section");
        var titulo = document.createElement("h3");
        titulo.textContent = "Alineación de corredores";
        seccionAlineacion.appendChild(titulo);

        // Ordenar ascendentemente por dorsal
        this.alineacion.sort((a, b) => a.getDorsal() - b.getDorsal());

        this.alineacion.forEach(ciclista => {
            var articulo = document.createElement("article");

            var nombre = document.createElement("h4");
            nombre.textContent = ciclista.getNombreCompleto();

            var imagen = document.createElement("img");
            imagen.src = "multimedia/iconoCiclista.png";
            imagen.alt = "Icono de ciclista";
            imagen.width = 128;
            imagen.height = 128;       

            var dorsal = document.createElement("p");
            dorsal.textContent = ciclista.getDorsal();

            var info = document.createElement("p");
            info.textContent = ciclista.getInformacionAdicional();

            articulo.appendChild(nombre);
            articulo.appendChild(imagen);
            articulo.appendChild(dorsal);
            articulo.appendChild(info);

            seccionAlineacion.appendChild(articulo);
        });

        seccionEquipo.insertAdjacentElement("afterend", seccionAlineacion);
    }

    
}


var seccion = document.createElement("section");

var equipo = new Equipo("Team Jayco AlUla", "JAY", "Australia");
equipo.rellenarAtributos();


var encabezado = document.createElement("h3");
encabezado.textContent = equipo.datosBasicos() + " - " + equipo.getPais();
seccion.appendChild(encabezado);

seccion.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

var h2 = document.querySelector("h2");
h2.insertAdjacentElement("afterend", seccion);


equipo.getPaginaWeb();
equipo.leerEquipo().then(() => equipo.mostrarAlineacion());