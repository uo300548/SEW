class Formulario {
    constructor() {
        this.puntuacion = 0;

        const boton = document.querySelector("main form button[type='submit']");

        if (!boton) {
            throw new Error("No se encontró el botón de envío del formulario.");
        }

        boton.addEventListener("click", (evento) => this.analizar(evento));
    }

    analizar(evento) {
        evento.preventDefault();
        this.puntuacion = 0;

        const form = evento.target.closest("form");

        const numeroEtapa = form.querySelector('input[name="numero-etapa"]').value;
        const fecha = form.querySelector('input[name="fecha"]').value;
        const salida = form.querySelector('select[name="salida"]').value;
        const llegada = form.querySelector('select[name="llegada"]').value;
        const tipoEtapa = form.querySelector('input[name="tipoEtapa"]:checked');
        const hitos = Array.from(form.querySelectorAll('input[name="hitos"]:checked')).map((hito) => hito.value);
        const longitud = form.querySelector('input[name="longitud"]').value;
        const desnivel = form.querySelector('input[name="desnivel"]').value;

        this.dureza = form.querySelector('input[name="dureza"]').value;
        this.descripcion = form.querySelector('textarea[name="descripcion"]').value;
        this.usuario = form.querySelector('input[name="usuario"]').value;

        if (Number(numeroEtapa) === 18) {
            this.puntuacion++;
        }
        if (fecha === "2026-09-10") {
            this.puntuacion++;
        }
        if (salida === "elpuerto") {
            this.puntuacion++;
        }
        if (llegada === "jerez") {
            this.puntuacion++;
        }
        if (tipoEtapa && tipoEtapa.value === "contrarreloj-individual") {
            this.puntuacion++;
        }
        if (hitos.length === 1 && hitos[0] === "sprint-intermedio") {
            this.puntuacion++;
        }
        if (Number(longitud) === 32.3) {
            this.puntuacion++;
        }
        if (Number(desnivel) === 190) {
            this.puntuacion++;
        }

        this.calificar();
    }

    calificar() {
        const form = document.querySelector("main form");
        const parrafo = document.createElement("p");
        parrafo.textContent = `${this.usuario} has obtenido ${this.puntuacion} puntos, la dureza que has asignado a la etapa es ${this.dureza} y tu descripción ${this.descripcion}`;
        form.insertAdjacentElement("afterend", parrafo);
    }
}

const formulario = new Formulario();
