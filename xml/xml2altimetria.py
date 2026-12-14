import os
import xml.etree.ElementTree as ET


class XmlToAltimetria:
    """Genera un SVG con la altimetría de la etapa a partir de etapaEsquema.xml.

   
    """

    def __init__(self, xml_path="etapaEsquema.xml", svg_path="altimetria.svg"):
        self.xml_path = xml_path
        self.svg_path = svg_path
        self.namespace = {"ns": "http://www.uniovi.es"}
        self.arbol = None
        self.raiz = None

    def cargar_xml(self):
        self.arbol = ET.parse(self.xml_path)
        self.raiz = self.arbol.getroot()

    def extraer_datos_altimetria(self):
        """Extrae una lista de (dist_km, alt_m, nombre, rotular) ordenada por distancia.

        Solo se rotulan la salida, la llegada y los hitos (sprints y puertos);
        los puntos anónimos se dibujan pero no se rotulan.

        Se usan expresiones XPath obligatoriamente para obtener los datos.
        """
        if self.raiz is None:
            return []

        datos = []

        # Extraer longitud total de la etapa
        longitud_elem = self.raiz.find("./ns:longitud_km", self.namespace)
        try:
            longitud_total = float(longitud_elem.text) if longitud_elem is not None and longitud_elem.text else None
        except ValueError:
            longitud_total = None

        # Salida: coordenada y altitud
        salida_alt_elem = self.raiz.find("./ns:salida/ns:lugar/ns:coordenadas/ns:coord_altitud", self.namespace)
        salida_alt = float(salida_alt_elem.text) if salida_alt_elem is not None and salida_alt_elem.text else None

        # Nombres de salida y llegada a partir del nombre de la etapa ("X a Y")
        nombre_etapa = self.raiz.find("./ns:nombre", self.namespace)
        localidades = nombre_etapa.text.split(" a ", 1) if nombre_etapa is not None and nombre_etapa.text else []
        nombre_salida = localidades[0].strip() if len(localidades) == 2 else 'Salida'
        nombre_llegada = localidades[1].strip() if len(localidades) == 2 else 'Llegada'

        # Por convención, distancia en salida = 0
        if salida_alt is not None:
            datos.append((0.0, salida_alt, nombre_salida, True))
        for punto in self.raiz.findall("./ns:puntos_anonimos/ns:punto", self.namespace):
            dist_elem = punto.find("./ns:distancia_km", self.namespace)
            alt_elem = punto.find("./ns:coordenadas/ns:coord_altitud", self.namespace)
            nombre = punto.get('nombre') if punto.get('nombre') else None
            try:
                dist = float(dist_elem.text) if dist_elem is not None and dist_elem.text else None
            except ValueError:
                dist = None
            try:
                alt = float(alt_elem.text) if alt_elem is not None and alt_elem.text else None
            except ValueError:
                alt = None
            if dist is not None and alt is not None:
                datos.append((dist, alt, nombre, False))

        # Hitos: sprints y puertos (se rotulan con su nombre y altitud)
        hitos_xpath = [("./ns:hitos/ns:sprints/ns:sprint", "./ns:nombre_sprint"),
                       ("./ns:hitos/ns:puertos/ns:puerto", "./ns:nombre_puerto")]
        for xpath_hito, xpath_nombre in hitos_xpath:
            for hito in self.raiz.findall(xpath_hito, self.namespace):
                nombre_elem = hito.find(xpath_nombre, self.namespace)
                dist_elem = hito.find("./ns:distancia_km", self.namespace)
                alt_elem = hito.find("./ns:coordenadas/ns:coord_altitud", self.namespace)
                try:
                    dist = float(dist_elem.text)
                    alt = float(alt_elem.text)
                except (AttributeError, TypeError, ValueError):
                    continue
                nombre = nombre_elem.text.strip() if nombre_elem is not None and nombre_elem.text else None
                datos.append((dist, alt, nombre, True))

        # Llegada: usar la longitud total como distancia (si no existe otra medida)
        llegada_alt_elem = self.raiz.find("./ns:llegada/ns:lugar/ns:coordenadas/ns:coord_altitud", self.namespace)
        llegada_alt = float(llegada_alt_elem.text) if llegada_alt_elem is not None and llegada_alt_elem.text else None
        if longitud_total is not None and llegada_alt is not None:
            datos.append((float(longitud_total), llegada_alt, nombre_llegada, True))

        # Ordenar por distancia
        datos = sorted(datos, key=self.distancia_dato)

        # Eliminar duplicados por distancia dejando el primero (por si salida o punto con distancia 0 ya existe)
        salida = []
        seen = set()
        for d in datos:
            if d[0] in seen:
                continue
            seen.add(d[0])
            salida.append(d)

        return salida

    def crear_svg(self, datos, width=1000, height=600, margin=50, zona_etiquetas=200):
        """Genera el contenido SVG en memoria (string) a partir de los datos.

        datos: lista de (dist_km, alt_m, nombre, rotular)
        """
        if not datos:
            raise ValueError('No hay datos para generar la altimetría')

        # Obtener rangos
        distancias = [d[0] for d in datos]
        alturas = [d[1] for d in datos]
        max_dist = max(distancias)
        min_alt = min(alturas)
        max_alt = max(alturas)
        if max_dist == 0:
            scale_x = 1.0
        else:
            scale_x = (width - 2 * margin) / max_dist
        alt_range = max_alt - min_alt if max_alt != min_alt else 1.0
        # La parte superior (zona_etiquetas) se reserva para los nombres de salida, hitos y llegada
        top_y = margin + zona_etiquetas
        scale_y = (height - margin - top_y) / alt_range

        # Parámetros de escala usados por los métodos self.x_of() e self.y_of()
        self.margin = margin
        self.height = height
        self.scale_x = scale_x
        self.scale_y = scale_y
        self.min_alt = min_alt

        # Construir puntos para la polilínea y para el polígono rellenado (cerrando en la base)
        points_profile = []
        for d, a, _, _ in datos:
            points_profile.append(f"{self.x_of(d):.2f},{self.y_of(a):.2f}")

        # puntos para el polígono relleno: empezar en baseline del primer punto,
        # seguir por todos los puntos del perfil y bajar al baseline del último
        baseline_y = height - margin
        x_first = self.x_of(distancias[0])
        x_last = self.x_of(distancias[-1])
        poly_points = [f"{x_first:.2f},{baseline_y:.2f}"]
        poly_points += points_profile
        poly_points.append(f"{x_last:.2f},{baseline_y:.2f}")

        # Empezar a componer SVG
        svg_parts = []
        # Tamaño de visualización: ancho 640 y alto proporcional (viewBox con el tamaño del rectángulo)
        ancho_visual = 640
        alto_visual = round(height / (width / ancho_visual))
        svg_parts.append(f'<svg xmlns="http://www.w3.org/2000/svg" width="{ancho_visual}" height="{alto_visual}" viewBox="0 0 {width} {height}">')
        svg_parts.append(f'<rect x="0" y="0" width="{width}" height="{height}" fill="white"/>')

        # Ejes
        svg_parts.append(f'<line x1="{margin}" y1="{baseline_y}" x2="{width-margin}" y2="{baseline_y}" stroke="black" stroke-width="1"/>')
        svg_parts.append(f'<line x1="{margin}" y1="{top_y}" x2="{margin}" y2="{baseline_y}" stroke="black" stroke-width="1"/>')

        # Líneas horizontales de escala (5 divisiones)
        for i in range(6):
            alt_i = min_alt + i * (alt_range / 5)
            y_i = self.y_of(alt_i)
            svg_parts.append(f'<line x1="{margin}" y1="{y_i:.2f}" x2="{width-margin}" y2="{y_i:.2f}" stroke="#dddddd" stroke-width="0.8"/>')
            svg_parts.append(f'<text x="{10}" y="{y_i - 2:.2f}" font-size="12" fill="black">{alt_i:.0f} m</text>')

        # Marcas y etiquetas en eje X cada N km (aprox 10 divisiones)
        num_ticks = 10
        for i in range(num_ticks + 1):
            dist_i = i * (max_dist / num_ticks) if max_dist > 0 else 0
            x_i = self.x_of(dist_i)
            svg_parts.append(f'<line x1="{x_i:.2f}" y1="{baseline_y}" x2="{x_i:.2f}" y2="{baseline_y+6}" stroke="black" stroke-width="1"/>')
            svg_parts.append(f'<text x="{x_i-10:.2f}" y="{baseline_y+20:.2f}" font-size="12" fill="black">{dist_i:.1f} km</text>')

        # Polígono relleno para el suelo del perfil
        svg_parts.append(f'<polygon points="{" ".join(poly_points)}" fill="#cfe9ff" stroke="none"/>')

        # Polilínea del perfil
        svg_parts.append(f'<polyline points="{" ".join(points_profile)}" fill="none" stroke="#1f77b4" stroke-width="2"/>')

        # Marcadores de todos los puntos; solo se rotulan salida, llegada e hitos
        # (texto vertical "Nombre / altitud m" con línea discontinua, como en la altimetría oficial)
        for d, a, nombre, rotular in datos:
            x = self.x_of(d)
            y = self.y_of(a)
            if not rotular:
                svg_parts.append(f'<circle cx="{x:.2f}" cy="{y:.2f}" r="2" fill="#1f77b4"/>')
                continue
            svg_parts.append(f'<line x1="{x:.2f}" y1="{baseline_y}" x2="{x:.2f}" y2="{top_y - 4}" stroke="#555555" stroke-width="1" stroke-dasharray="4,3"/>')
            svg_parts.append(f'<circle cx="{x:.2f}" cy="{y:.2f}" r="4" fill="#ff5722"/>')
            if nombre:
                etiqueta = f'{nombre} / {a:.0f} m'
                svg_parts.append(f'<text x="{x + 4:.2f}" y="{top_y - 8}" font-size="12" font-weight="bold" fill="black" transform="rotate(-90 {x + 4:.2f} {top_y - 8})">{etiqueta}</text>')
                svg_parts.append(f'<text x="{x - 10:.2f}" y="{baseline_y + 34:.2f}" font-size="11" font-weight="bold" fill="#c62828">{d:.1f} km</text>')

        # Título
        svg_parts.append(f'<text x="{width/2 - 150}" y="{margin/2}" font-size="16" fill="black">Altimetría de la etapa</text>')

        svg_parts.append('</svg>')

        return '\n'.join(svg_parts)

    def distancia_dato(self, dato):
        """Clave de ordenación: distancia (km) de un dato de altimetría."""
        return dato[0]

    def x_of(self, dist):
        """Convierte una distancia (km) en la coordenada X del SVG."""
        return self.margin + dist * self.scale_x

    def y_of(self, alt):
        """Convierte una altitud (m) en la coordenada Y del SVG (eje Y invertido)."""
        return self.height - self.margin - (alt - self.min_alt) * self.scale_y

    def escribir_svg(self, contenido):
        ruta_dir = os.path.dirname(os.path.abspath(self.xml_path))
        salida_path = os.path.join(ruta_dir, self.svg_path)
        with open(salida_path, 'w', encoding='utf-8') as f:
            f.write(contenido)
        return salida_path

    def ejecutar(self):
        self.cargar_xml()
        datos = self.extraer_datos_altimetria()
        svg = self.crear_svg(datos)
        salida = self.escribir_svg(svg)
        print(f'SVG generado: {salida}')


if __name__ == '__main__':
    ruta_base = os.path.dirname(os.path.abspath(__file__))
    xml_path = os.path.join(ruta_base, 'etapaEsquema.xml')
    svg_path = os.path.join(ruta_base, 'altimetria.svg')
    XmlToAltimetria(xml_path=xml_path, svg_path=svg_path).ejecutar()
