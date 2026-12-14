class Menu {
    constructor() {
        this.boton = document.querySelector("header > button");
        this.menu = document.querySelector("header nav");

        this.boton.addEventListener("click", () => this.desplegar());
    }

    desplegar() {
        const nav = document.querySelector("nav");
        nav.classList.toggle("abierto");

        const abierto = nav.classList.contains("abierto");
        this.boton.textContent = abierto ? "x" : "☰";
        this.boton.setAttribute("aria-expanded", abierto ? "true" : "false");
    }
}

const menu = new Menu();
