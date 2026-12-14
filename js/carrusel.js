class Carrusel {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {
        $.ajax({
            dataType: "jsonp",
            url: "https://api.flickr.com/services/feeds/photos_public.gne",
            jsonp: "jsoncallback",
            data: {
                tags: this.busqueda,
                tagmode: "all",
                format: "json"
            },
            method: "GET",
            success: function (datos) {
                this.procesarJSONFotografias(datos);
                this.mostrarFotografias();
            }.bind(this),
            error: function () {
                $("main > h2").after("<p>No se han podido obtener las fotografías de Flickr.</p>");
            }
        });
    }

    procesarJSONFotografias(datos) {
        this.fotografias = [];
        $.each(datos.items, function (indice, item) {
            if (indice > this.maximo) {
                return false;
            }
            this.fotografias.push({
                // Sufijo _z: imagen de 640 píxeles en el borde más grande
                url: item.media.m.replace("_m.", "_z."),
                titulo: item.title
            });
        }.bind(this));
    }

    mostrarFotografias() {
        if (this.fotografias.length === 0) {
            return;
        }
        this.maximo = this.fotografias.length - 1;

        const articulo = $("<article></article>");
        articulo.append($("<h2></h2>").text("Instantáneas de LaVuelta"));
        articulo.append($("<img />").attr({
            src: this.fotografias[this.actual].url,
            alt: this.fotografias[this.actual].titulo
        }));
        $("main > h2").after(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual = this.actual < this.maximo ? this.actual + 1 : 0;
        $("article h2 + img").attr({
            src: this.fotografias[this.actual].url,
            alt: this.fotografias[this.actual].titulo
        });
    }
}
