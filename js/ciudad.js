class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.rellenarAtributos();
    }

    rellenarAtributos() {
        this.poblacion = 89435;
        this.coordenadas = {
            latitud: 36.59689,
            longitud: -6.23287
        };
        this.puntoCentral = "Plaza de Toros de El Puerto de Santa María";
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `<ul><li>Gentilicio: ${this.gentilicio}</li><li>Población: ${this.poblacion.toLocaleString("es-ES")} habitantes</li></ul>`;
    }

    escribeCoordenadas() {
        const primeraSeccion = document.querySelector("main section");

        if (!primeraSeccion) {
            throw new Error("No se encontró la primera sección del documento HTML.");
        }

        const parrafo = document.createElement("p");
        parrafo.textContent = `Coordenadas de ${this.puntoCentral}: latitud ${this.coordenadas.latitud}, longitud ${this.coordenadas.longitud}.`;
        primeraSeccion.appendChild(parrafo);
    }

    getMeteorologia() {
        $.ajax({
            dataType: "xml",
            url: "https://api.openweathermap.org/data/2.5/weather",
            data: {
                lat: this.coordenadas.latitud,
                lon: this.coordenadas.longitud,
                mode: "xml",
                units: "metric",
                lang: "es",
                appid: "474a0e20fc5ddf8bf8c743121d6b97aa"
            },
            method: "GET",
            success: function (datos) {
                this.procesarXML(datos);
            }.bind(this),
            error: function () {
                $("main").append("<p>No se ha podido obtener la información meteorológica de OpenWeatherMap.</p>");
            }
        });
    }

    procesarXML(datos) {
        const xml = $(datos);
        const formatearHora = function (fechaUTC) {
            return new Date(fechaUTC + "Z").toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" });
        };

        const meteorologia = {
            temperatura: xml.find("temperature").attr("value"),
            sensacionTermica: xml.find("feels_like").attr("value"),
            humedad: xml.find("humidity").attr("value"),
            presion: xml.find("pressure").attr("value"),
            velocidadViento: xml.find("wind speed").attr("value"),
            direccionViento: xml.find("wind direction").attr("name"),
            salidaSol: formatearHora(xml.find("city sun").attr("rise")),
            puestaSol: formatearHora(xml.find("city sun").attr("set")),
            icono: xml.find("weather").attr("icon"),
            descripcion: xml.find("weather").attr("value")
        };

        this.mostrarMeteorologia(meteorologia);
    }

    mostrarMeteorologia(meteorologia) {
        const hoy = new Date();
        const fecha = String(hoy.getDate()).padStart(2, "0") + "/" +
            String(hoy.getMonth() + 1).padStart(2, "0") + "/" + hoy.getFullYear();

        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("El tiempo meteorológico hoy (" + fecha + ")"));
        seccion.append($("<img />").attr({
            src: "https://openweathermap.org/img/wn/" + meteorologia.icono + "@2x.png",
            alt: "Icono del tiempo: " + meteorologia.descripcion
        }));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Temperatura: " + meteorologia.temperatura + " °C"));
        lista.append($("<li></li>").text("Sensación térmica: " + meteorologia.sensacionTermica + " °C"));
        lista.append($("<li></li>").text("Humedad: " + meteorologia.humedad + " %"));
        lista.append($("<li></li>").text("Presión atmosférica: " + meteorologia.presion + " hPa"));
        lista.append($("<li></li>").text("Velocidad del viento: " + meteorologia.velocidadViento + " m/s"));
        lista.append($("<li></li>").text("Dirección del viento: " + meteorologia.direccionViento));
        lista.append($("<li></li>").text("Salida del sol: " + meteorologia.salidaSol));
        lista.append($("<li></li>").text("Puesta del sol: " + meteorologia.puestaSol));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

const ciudad = new Ciudad("El Puerto de Santa María", "España", "portuense");
const seccionCiudad = document.createElement("section");
const encabezadoCiudad = document.createElement("h3");
encabezadoCiudad.textContent = `${ciudad.getCiudad()}, ${ciudad.getPais()}`;
seccionCiudad.appendChild(encabezadoCiudad);
seccionCiudad.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

const encabezadoMeteorologia = document.querySelector("main h2");
if (!encabezadoMeteorologia) {
    throw new Error("No se encontró el encabezado de Meteorología.");
}

encabezadoMeteorologia.insertAdjacentElement("afterend", seccionCiudad);
ciudad.escribeCoordenadas();
ciudad.getMeteorologia();
