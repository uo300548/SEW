class Buscador {
    constructor() {
        const lupa = document.querySelector("search label img");
        lupa.addEventListener("click", this.buscar.bind(this));

        const entrada = document.querySelector("search input");
        entrada.addEventListener("keypress", (evento) => {
            if (evento.key === "Enter") {
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = document.querySelector("search input").value;

        if (texto !== "") {
            const regexp = new RegExp(texto, "gi");
            const nodos = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);

            let node = nodos.nextNode();
            while (node) {
                regexp.lastIndex = 0;
                if (regexp.test(node.textContent)) {
                    resultados.push(node);
                }
                node = nodos.nextNode();
            }

            resultados.forEach((node) => {
                const partes = node.textContent.split(new RegExp(`(${texto})`, "gi"));
                node.replaceWith(...partes.map((parte, indice) => {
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

const buscador = new Buscador();
