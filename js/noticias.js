class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiToken = "wuJdyj8MCawq7BuW5MnuppsnYDBIFvPyjunuRgCK";
    }

    buscar() {
        const parametros = new URLSearchParams({
            api_token: this.apiToken,
            search: this.busqueda,
            language: "es"
        });

        return fetch(this.url + "?" + parametros.toString())
            .then(function (respuesta) {
                if (!respuesta.ok) {
                    throw new Error("Error en la respuesta de TheNewsApi: " + respuesta.status);
                }
                return respuesta.json();
            })
            .then(function (datos) {
                this.procesarInformacion(datos);
            }.bind(this))
            .catch(function () {
                const seccion = $("<section></section>");
                seccion.append($("<h3></h3>").text("Noticias"));
                seccion.append($("<p></p>").text("No se han podido obtener las noticias de TheNewsApi."));
                $("main").append(seccion);
            });
    }

    procesarInformacion(datos) {
        const noticias = [];
        $.each(datos.data, function (indice, noticia) {
            noticias.push({
                titular: noticia.title,
                entradilla: noticia.description || noticia.snippet,
                enlace: noticia.url,
                fuente: noticia.source
            });
        });
        this.mostrarNoticias(noticias);
    }

    mostrarNoticias(noticias) {
        const seccion = $("<section></section>");
        seccion.append($("<h3></h3>").text("Noticias"));

        if (noticias.length === 0) {
            seccion.append($("<p></p>").text("No se han encontrado noticias."));
        }

        $.each(noticias, function (indice, noticia) {
            const articulo = $("<article></article>");
            articulo.append($("<h4></h4>").text(noticia.titular));
            articulo.append($("<p></p>").text(noticia.entradilla));
            const parrafoEnlace = $("<p></p>").text("Fuente: ");
            parrafoEnlace.append($("<a></a>").attr("href", noticia.enlace).text(noticia.fuente));
            articulo.append(parrafoEnlace);
            seccion.append(articulo);
        });

        $("main").append(seccion);
    }
}

const noticias = new Noticias("Groupama FDJ");
noticias.buscar();
