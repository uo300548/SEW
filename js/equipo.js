class Ciclista {
    constructor(dorsal, nombre, apellidos, fechaNacimiento, nacionalidad, nacionalidadCodigo) {
        this.dorsal = dorsal;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
        this.nacionalidad = nacionalidad;
        this.nacionalidadCodigo = nacionalidadCodigo;
    }

    getNombreCompleto() {
        return `${this.nombre} – ${this.apellidos}`;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return `${this.fechaNacimiento}, ${this.nacionalidad}`;
    }
}

class Equipo {
    constructor(nombre, codigoUCI, pais) {
        this.nombre = nombre;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
        this.alineacion = [];
        this.rellenarAtributos();
    }

    rellenarAtributos() {
        this.director = "BRICAUD Thierry";
        this.categoria = "UCI WorldTeam";
        this.paginaWeb = "https://www.lavuelta.es/es/equipo/GFC/groupama-fdj-united";
    }

    datosBasicos() {
        return `${this.nombre} (${this.codigoUCI})`;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul><li>Director deportivo: ${this.director}</li><li>Categoría: ${this.categoria}</li></ul>`;
    }

    getPaginaWeb() {
        const primeraSeccion = document.querySelector("main section");

        if (!primeraSeccion) {
            throw new Error("No se encontró la primera sección del documento HTML.");
        }

        const parrafo = document.createElement("p");
        const enlace = document.createElement("a");
        enlace.href = this.paginaWeb;
        enlace.textContent = "Ficha oficial del equipo en La Vuelta";
        parrafo.appendChild(enlace);
        primeraSeccion.appendChild(parrafo);
    }

    async leerEquipo() {
        const respuesta = await fetch("js/lavuelta.json");

        if (!respuesta.ok) {
            throw new Error(`No se pudo leer el fichero lavuelta.json (${respuesta.status}).`);
        }

        const datos = await respuesta.json();
        const datosEquipo = datos.equipos.find((e) => e.codigo_uci === this.codigoUCI);

        if (!datosEquipo) {
            throw new Error(`No se encontró el equipo ${this.codigoUCI} en lavuelta.json.`);
        }

        this.alinearCiclistas(datosEquipo.corredores);
    }

    alinearCiclistas(corredores) {
        this.alineacion = [];
        corredores.forEach((corredor) => {
            this.alineacion.push(new Ciclista(
                corredor.dorsal,
                corredor.nombre,
                corredor.apellidos,
                corredor.fecha_nacimiento,
                corredor.nacionalidad,
                corredor.nacionalidad_codigo
            ));
        });
    }

    mostrarAlineacion() {
        const seccionAlineacion = document.querySelector("main section:last-of-type");

        if (!seccionAlineacion) {
            throw new Error("No se encontró la sección de alineación del documento HTML.");
        }

        const ordenados = [...this.alineacion].sort((a, b) => a.getDorsal() - b.getDorsal());

        ordenados.forEach((ciclista) => {
            const articulo = `<article>
            <h4>${ciclista.getNombreCompleto()}</h4>
            <img src="multimedia/ciclista_ico.png" alt="Icono de ciclista genérico" width="128" height="128" />
            <p>${ciclista.getDorsal()}</p>
            <p>${ciclista.getInformacionAdicional()}</p>
         </article>`;
            seccionAlineacion.insertAdjacentHTML("beforeend", articulo);
        });
    }
}

const equipo = new Equipo("GROUPAMA-FDJ UNITED", "GFC", "Francia");
const seccionEquipo = document.createElement("section");
const encabezadoEquipo = document.createElement("h3");
encabezadoEquipo.textContent = `${equipo.datosBasicos()} - ${equipo.getPais()}`;
seccionEquipo.appendChild(encabezadoEquipo);
seccionEquipo.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

const encabezadoPrincipal = document.querySelector("main h2");
if (!encabezadoPrincipal) {
    throw new Error("No se encontró el encabezado principal de la página Equipo.");
}

encabezadoPrincipal.insertAdjacentElement("afterend", seccionEquipo);
equipo.getPaginaWeb();
equipo.leerEquipo().then(() => equipo.mostrarAlineacion());
