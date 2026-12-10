class Buscador {

    constructor() {
        const lupa = document.querySelector("search > label > img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const campo = document.querySelector("search > input");
        campo.addEventListener("keypress", (event) => {
            if (event.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();
        const resultados = [];
        const texto = document.querySelector("search > input").value;

        if (texto !== "") {
            const expresion = new RegExp(texto, "gi");

            const walker = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let nodo = walker.nextNode();

            while (nodo) {
                expresion.lastIndex = 0;
                if (expresion.test(nodo.textContent)) {
                    resultados.push(nodo);
                }
                nodo = walker.nextNode();
            }

            resultados.forEach((nodo) => {
                const partes = nodo.textContent.split(new RegExp(`(${texto})`, "gi"));
                nodo.replaceWith(...partes.map((parte, indice) => {
                    if (indice % 2 === 0) return document.createTextNode(parte);
                    const marca = document.createElement("mark");
                    marca.textContent = parte;
                    return marca;
                }));
            });
        }
    }

    limpiar_busqueda() {
        const marcas = document.querySelectorAll("mark");
        marcas.forEach((marca) => {
            marca.replaceWith(document.createTextNode(marca.textContent));
        });
        document.body.normalize();
    }
}

new Buscador();