class Formulario {
    puntuacion;
    dureza;
    descripcion;
    usuario;
    
    constructor() {
        this.puntuacion = 0;

        const boton = document.querySelector("main form button[type='submit']");
        boton.addEventListener("click", this.analizar.bind(this));
    }

    
    analizar(event) {
        event.preventDefault();
        this.puntuacion = 0;

        // Formulario más próximo al botón pulsado
        const form = event.target.closest("form");

        // Pregunta 1: número de la etapa
        const numEtapa = form.querySelector('input[name="numEtapa"]').value;
        if (Number(numEtapa) === 4) {
            this.puntuacion++;
        }

        // Pregunta 2: fecha de la etapa (el input date devuelve "aaaa-mm-dd")
        const fecha = form.querySelector('input[name="fechaEtapa"]').value;
        if (fecha === "2026-08-25") {
            this.puntuacion++;
        }

        // Pregunta 3: lugar de salida
        const salida = form.querySelector('select[name="lugarSalida"]').value;
        if (salida === "Andorra La Vella") {
            this.puntuacion++;
        }

        // Pregunta 4: lugar de llegada
        const llegada = form.querySelector('select[name="lugarLlegada"]').value;
        if (llegada === "Andorra La Vella") {
            this.puntuacion++;
        }

        // Pregunta 5: tipo de etapa (radio botón marcado)
        const tipo = form.querySelector('input[name="tipoEtapa"]:checked');
        if (tipo !== null && tipo.value === "montana") {
            this.puntuacion++;
        }

        // Pregunta 6: hitos (acierto solo si todas las casillas coinciden)
        const puertoMontana = form.querySelector('input[name="puertoMontana"]').checked;
        const puertoEspecial = form.querySelector('input[name="puertoEspecial"]').checked;
        const sprintIntermedio = form.querySelector('input[name="sprintIntermedio"]').checked;
        const sprintBonificado = form.querySelector('input[name="sprintBonificado"]').checked;
        const sinHitos = form.querySelector('input[name="sinHitos"]').checked;
        if (puertoMontana && !puertoEspecial && sprintIntermedio && !sprintBonificado && !sinHitos) {
            this.puntuacion++;
        }

        // Pregunta 7: longitud de la etapa (km)
        const longitud = Number(form.querySelector('input[name="longitudEtapa"]').value);
        if (longitud === 104.8) {
            this.puntuacion++;
        }

        // Pregunta 8: desnivel de la etapa (m)
        const desnivel = Number(form.querySelector('input[name="desnivel"]').value);
        if (desnivel === 2953) {
            this.puntuacion++;
        }

        // Respuestas que no puntúan, se guardan para el mensaje de calificación
        this.dureza = form.querySelector('input[name="dificultad"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="nombreEstudiante"]').value;

        this.calificar();
    }

    
    calificar() {
        const parrafo = document.createElement("p");
        parrafo.textContent = this.usuario + " has obtenido " + this.puntuacion +
            " puntos, la dureza que has asignado a la etapa es " + this.dureza +
            " y tu descripción " + this.descripcion;

        const form = document.querySelector("main form");
        form.insertAdjacentElement("afterend", parrafo);

    }
}
new Formulario();