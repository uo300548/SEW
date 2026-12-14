class Etapa {
    constructor() {
        this.xml = null;
        $("#archivoXML").on("change", function (evento) {
            this.cargarArchivo(evento.target.files);
        }.bind(this));
    }

    cargarArchivo(archivos) {
        const archivo = archivos[0];
        if (!archivo) {
            return;
        }

        const lector = new FileReader();
        lector.onload = function () {
            this.xml = lector.result;
            this.procesarXML();
        }.bind(this);
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.documento = $($.parseXML(this.xml));

        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();
        const cargadorKML = new CargadorKML("xml/etapa.kml");
        cargadorKML.leerArchivoKML();
        this.limpiarSelector();
    }

    formatearTiempo(duracion) {
        const partes = duracion.match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
        const texto = [];
        if (partes[1]) { texto.push(partes[1] + " h"); }
        if (partes[2]) { texto.push(partes[2] + " min"); }
        if (partes[3]) { texto.push(partes[3] + " s"); }
        return texto.join(" ");
    }

    formatearFecha(fecha) {
        const partes = fecha.split("-");
        return partes[2] + "/" + partes[1] + "/" + partes[0];
    }

    textoCoordenadas(lugar) {
        const coordenadas = lugar.find("coordenadas");
        return "latitud " + coordenadas.find("coord_latitud").text() +
            ", longitud " + coordenadas.find("coord_longitud").text() +
            ", altitud " + coordenadas.find("coord_altitud").text() + " m";
    }

    actualizarTitulo() {
        const numero = this.documento.find("etapa > numero").text();
        const localidades = this.documento.find("etapa > nombre").text().split(" a ");
        const fecha = this.formatearFecha(this.documento.find("etapa > fecha").text());

        $("main > h2").text("Etapa " + numero + ": " + localidades[0] + " a " + localidades[1] + " (" + fecha + ")");
    }

    generarInformacionGeneral() {
        const etapa = this.documento.find("etapa");
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Datos"));

        const lista = $("<ul></ul>");
        lista.append($("<li></li>").text("Longitud: " + etapa.children("longitud_km").text() + " km"));
        lista.append($("<li></li>").text("Desnivel: " + etapa.children("desnivel_m").text() + " m"));
        lista.append($("<li></li>").text("Tiempo del ganador: " + this.formatearTiempo(etapa.children("tiempo_ganador").text())));
        lista.append($("<li></li>").text("Coordenadas de la salida: " + this.textoCoordenadas(etapa.find("salida lugar"))));
        lista.append($("<li></li>").text("Coordenadas de la meta: " + this.textoCoordenadas(etapa.find("llegada lugar"))));
        seccion.append(lista);

        seccion.append($("<h4></h4>").text("Referencias"));
        const referencias = $("<ul></ul>");
        etapa.find("referencias referencia").each(function () {
            const texto = $(this).text();
            const separador = texto.lastIndexOf(" - ");
            const enlace = $("<a></a>")
                .attr({ href: texto.substring(separador + 3), target: "_blank" })
                .text(texto.substring(0, separador));
            referencias.append($("<li></li>").append(enlace));
        });
        seccion.append(referencias);

        $("main").append(seccion);
    }

    crearClasificacion(titulo, elementos, etiquetaNombre) {
        const fragmento = $(document.createDocumentFragment());
        fragmento.append($("<h4></h4>").text(titulo));

        const lista = $("<ol></ol>");
        elementos.each(function (indice, elemento) {
            const posicion = $(elemento);
            let texto = posicion.children(etiquetaNombre).text();
            if (posicion.children("equipo").length > 0) {
                texto += " (" + posicion.children("equipo").text() + ")";
            }
            if (posicion.children("tiempo").length > 0) {
                texto += " - " + this.formatearTiempo(posicion.children("tiempo").text());
            }
            if (posicion.children("diferencia").length > 0) {
                texto += " (+" + this.formatearTiempo(posicion.children("diferencia").text()) + ")";
            }
            lista.append($("<li></li>").text(texto));
        }.bind(this));
        fragmento.append(lista);

        return fragmento;
    }

    generarClasificaciones() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Clasificaciones"));

        seccion.append(this.crearClasificacion("Clasificación de la etapa",
            this.documento.find("clasificacion_etapa").children(), "nombre_corredor"));
        seccion.append(this.crearClasificacion("Clasificación general",
            this.documento.find("clasificacion_general").children(), "nombre_corredor"));
        seccion.append(this.crearClasificacion("Clasificación general por equipos",
            this.documento.find("clasificacion_equipos").children(), "nombre_equipo"));

        $("main").append(seccion);
    }

    generarMultimedia() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Multimedia"));

        this.documento.find("galeria_fotos foto").each(function () {
            seccion.append($("<img />").attr({
                src: $(this).attr("ruta"),
                alt: $(this).text()
            }));
        });

        this.documento.find("galeria_videos video").each(function () {
            const video = $("<video></video>").attr({ controls: "controls", title: $(this).text() });
            video.append($("<source />").attr({ src: $(this).attr("ruta"), type: "video/mp4" }));
            seccion.append(video);
        });

        this.documento.find("galeria_sonidos sonido").each(function () {
            const audio = $("<audio></audio>").attr({ controls: "controls", title: $(this).text() });
            audio.append($("<source />").attr({ src: $(this).attr("ruta"), type: "audio/mpeg" }));
            seccion.append(audio);
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Altimetría"));
        seccion.append($("<img />").attr({
            src: "xml/altimetria.svg",
            alt: "Gráfico de altimetría de la etapa " + this.documento.find("etapa > numero").text()
        }));
        $("main").append(seccion);
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

class CargadorKML {
    constructor(ruta_kml) {
        this.ruta_kml = ruta_kml;
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then(function (respuesta) {
                if (!respuesta.ok) {
                    throw new Error("No se ha podido leer el archivo KML: " + respuesta.status);
                }
                return respuesta.text();
            })
            .then(function (texto) {
                this.xml = texto;
                this.procesarArchivoKML();
                this.insertarCapaKML();
            }.bind(this))
            .catch(function () {
                $("main").append($("<p></p>").text("No se ha podido cargar el mapa dinámico de la etapa."));
            });
    }

    procesarArchivoKML() {
        const kml = $($.parseXML(this.xml));

        // Coordenadas KML: longitud,latitud,altitud -> Leaflet usa [latitud, longitud]
        const convertir = function (texto) {
            const valores = texto.split(",");
            return [parseFloat(valores[1]), parseFloat(valores[0])];
        };

        this.puntos_kml = [];
        const coordenadasRecorrido = kml.find("LineString coordinates").text().trim().split(/\s+/);
        $.each(coordenadasRecorrido, function (indice, coordenada) {
            this.puntos_kml.push(convertir(coordenada));
        }.bind(this));

        const placemarkSalida = kml.find("Placemark").filter(function () {
            return $(this).children("name").text() === "Salida";
        });
        this.salida = {
            coordenadas: convertir(placemarkSalida.find("Point coordinates").text().trim()),
            descripcion: placemarkSalida.children("description").text()
        };
    }

    insertarCapaKML() {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Mapa dinámico"));
        const contenedor = $("<div></div>");
        seccion.append(contenedor);
        $("main").append(seccion);

        const mapa = L.map(contenedor[0]).setView(this.salida.coordenadas, 10);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(mapa);

        L.marker(this.salida.coordenadas)
            .addTo(mapa)
            .bindPopup("Salida: " + this.salida.descripcion);

        L.polyline(this.puntos_kml, { color: "red", weight: 4 }).addTo(mapa);
    }
}

const etapa = new Etapa();
