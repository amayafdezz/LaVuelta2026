# 02030-SVG.py
# # -*- coding: utf-8 -*-
""""
Crea archivos SVG con rectángulos, círculos, líneas, polilíneas y texto

"""

import xml.etree.ElementTree as ET

class Svg(object):
    """
    Genera archivos SVG con rectángulos, círculos, líneas, polilíneas y texto
   
    """
    def __init__(self):
        """
        Crea el elemento raíz, el espacio de nombres y la versión
        """
        self.raiz = ET.Element('svg', xmlns="http://www.w3.org/2000/svg", version="2.0")

    
    
    def addRect(self, x, y, width, height, fill, strokeWidth, stroke):
        ET.SubElement(
            self.raiz,
            'rect',
            x=str(x),
            y=str(y),
            width=str(width),
            height=str(height),
            fill=str(fill),
            strokeWidth=str(strokeWidth),
            stroke=str(stroke)
        )
        
    
    def addCircle(self, cx, cy, r, fill):
        ET.SubElement(
            self.raiz,
            'circle',
            cx=str(cx),
            cy=str(cy),
            r=str(r),
            fill=str(fill)
        )

            
    def addLine(self, x1, y1, x2, y2, stroke, strokeWith):
        ET.SubElement(
            self.raiz,
            'line',
            x1=str(x1),
            y1=str(y1),
            x2=str(x2),
            y2=str(y2),
            stroke=str(stroke),
            strokeWidth=str(strokeWith)
        )
        

    
    def addPolyline(self, points, stroke, strokeWith, fill):
        ET.SubElement(
            self.raiz,
            'polyline',
            points=str(points),
            stroke=str(stroke),
            strokeWidth=str(strokeWith),
            fill=str(fill)
        )
            
    
    
    def addText(self, texto, x, y, fontFamily, fontSize, style, transform=None):
        atributos = {
            'x': str(x),
            'y': str(y),
            'font-family': str(fontFamily),
            'font-size': str(fontSize),
            'style': str(style)
        }

        if transform is not None:
            atributos['transform'] = transform

        ET.SubElement(self.raiz, 'text', atributos).text = str(texto)


        
    def escribir(self,nombreArchivoSVG):
        """ 
        Escribe el archivo SVG con declaración y codificación
        """
        arbol = ET.ElementTree(self.raiz)
        
        """
        Introduce indentacióon y saltos de línea
        para generar XML en modo texto
        """
        ET.indent(arbol)
        
        arbol.write(nombreArchivoSVG, 
                    encoding='utf-8', 
                    xml_declaration=True
                    )
    
    def ver(self):
        """
        Muestra el archivo SVG. Se utiliza para depurar
        """
        print("\nElemento raiz = ", self.raiz.tag)

        if self.raiz.text != None:
            print("Contenido = "    , self.raiz.text.strip('\n')) #strip() elimina los '\n' del string
        else:
            print("Contenido = "    , self.raiz.text)
        
        print("Atributos = "    , self.raiz.attrib)

        # Recorrido de los elementos del árbol
        for hijo in self.raiz.findall('.//'): # Expresión XPath
            print("\nElemento = " , hijo.tag)
            if hijo.text != None:
                print("Contenido = ", hijo.text.strip('\n')) #strip() elimina los '\n' del string
            else:
                print("Contenido = ", hijo.text)    
            print("Atributos = ", hijo.attrib)


class Xml2Altimetria(object):
    def __init__(self, archivoXML, archivoSVG):
        self.archivoXML = archivoXML
        self.archivoSVG = archivoSVG
        self.espaciosNombres = {
            "v": "http://www.uniovi.es"
        }
        self.arbol = None
        self.raiz = None


    def leerXML(self):
        self.arbol = ET.parse(self.archivoXML)
        self.raiz = self.arbol.getroot()

    def obtenerNombreEtapa(self):
        resultado = self.raiz.findall(
            ".//v:nombreEtapa",
            self.espaciosNombres
        )

        if resultado:
            return resultado[0].text

        return "Perfil de altimetría"
    
    def obtenerLongitudEtapa(self):
        resultado = self.raiz.findall(
            ".//v:longEtapa",
            self.espaciosNombres
        )

        if resultado and resultado[0].text:
            return float(resultado[0].text)

        return 0.0

    def obtenerAltitud(self, elemento):
        altitud = elemento.find(
            "v:altitudGeo",
            self.espaciosNombres
        )

        if altitud is not None and altitud.text:
            return float(altitud.text)

        return None
    
    def obtenerDistancia(self, elemento):
        distancia = elemento.find(
            "v:distancia",
            self.espaciosNombres
        )

        if distancia is not None and distancia.text:
            return float(distancia.text)

        return None

    def obtenerPuntosAltimetria(self):
        puntos = []

        # Punto de salida: distancia 0 km
        salida = self.raiz.find(
            ".//v:lugarSalidaCoordenadas",
            self.espaciosNombres
        )

        if salida is not None:
            altitud = self.obtenerAltitud(salida)

            if altitud is not None:
                puntos.append((0.0, altitud, "Salida"))

        # Puertos de montaña
        puertos = self.raiz.findall(
            ".//v:hitos/v:puertoMontana",
            self.espaciosNombres
        )

        for puerto in puertos:
            distancia = self.obtenerDistancia(puerto)
            altitud = self.obtenerAltitud(puerto)
            nombre = puerto.find("v:nombre", self.espaciosNombres)

            if distancia is not None and altitud is not None:
                etiqueta = nombre.text if nombre is not None else "Puerto"
                puntos.append((distancia, altitud, etiqueta))

        # Sprint intermedio
        sprints = self.raiz.findall(
            ".//v:hitos/v:sprintIntermedio",
            self.espaciosNombres
        )

        for sprint in sprints:
            distancia = self.obtenerDistancia(sprint)
            altitud = self.obtenerAltitud(sprint)
            nombre = sprint.find("v:nombre", self.espaciosNombres)

            if distancia is not None and altitud is not None:
                etiqueta = nombre.text if nombre is not None else "Sprint"
                puntos.append((distancia, altitud, etiqueta))

        # Puntos anónimos
        anonimos = self.raiz.findall(
            ".//v:puntosAnonimos/v:puntoAnonimo",
            self.espaciosNombres
        )

        for punto in anonimos:
            distancia = self.obtenerDistancia(punto)
            altitud = self.obtenerAltitud(punto)
            nombre = punto.get("nombre", "Punto de paso")

            if distancia is not None and altitud is not None:
                puntos.append((distancia, altitud, nombre))

        # Punto de llegada: distancia total de la etapa
        llegada = self.raiz.find(
            ".//v:lugarLlegadaCoordenadas",
            self.espaciosNombres
        )

        if llegada is not None:
            altitud = self.obtenerAltitud(llegada)

            if altitud is not None:
                puntos.append((
                    self.obtenerLongitudEtapa(),
                    altitud,
                    "Llegada"
                ))

        # Ordenar los puntos desde el inicio hasta el final
        puntos.sort(key=lambda punto: punto[0])

        return puntos

   
    def generarSVG(self):
        puntos = self.obtenerPuntosAltimetria()
        longitud = self.obtenerLongitudEtapa()

        if len(puntos) < 2:
            print("Error: no hay suficientes puntos de altimetría.")
            return

        if longitud <= 0:
            print("Error: la longitud de la etapa no es válida.")
            return

        ancho = 1100
        alto = 850

        margenIzquierdo = 100
        margenDerecho = 40
        margenSuperior = 80
        margenInferior = 300

        anchoGrafico = ancho - margenIzquierdo - margenDerecho
        altoGrafico = alto - margenSuperior - margenInferior

        xInicio = margenIzquierdo
        yInicio = margenSuperior + altoGrafico
        xFinal = xInicio + anchoGrafico

        altitudMinima = int(min(p[1] for p in puntos) // 500 * 500)
        altitudMaxima = int(((max(p[1] for p in puntos) + 499) // 500) * 500)
        
        svg = Svg()

        # Escala horizontal: kilómetros
        for i in range(11):
            distancia = longitud * i / 10
            x = xInicio + anchoGrafico * i / 10

            svg.addLine(
                x, yInicio, x, yInicio + 5, "black", 1
            )

            svg.addText(
                f"{distancia:.0f}",
                x - 10,
                yInicio + 22,
                "Arial",
                12,
                ""
            )

        # Escala vertical: altitud cada 500 metros
        for altitud in range(
            altitudMinima, altitudMaxima + 1, 500
        ):
            y = yInicio - (
                (altitud - altitudMinima)
                / (altitudMaxima - altitudMinima)
                * altoGrafico
            )

            svg.addLine(
                xInicio, y, xFinal, y, "#cccccc", 1
            )

            svg.addText(
                str(altitud),
                xInicio - 10,
                y + 5,
                "Arial",
                12,
                "text-anchor:end"
            )

        # Nombres de los ejes
        svg.addText(
            "Distancia (km)",
            xInicio + anchoGrafico / 2 - 45,
            alto - 15,
            "Arial",
            14,
            ""
        )

        svg.addText(
            "Altitud (m)",
            25,
            margenSuperior + altoGrafico / 2,
            "Arial",
            14,
            "writing-mode:vertical-rl"
        )

        # Transformar distancia y altitud en coordenadas SVG
        coordenadas = []

        for distancia, altitud, nombre in puntos:
            x = xInicio + anchoGrafico * distancia / longitud

            y = yInicio - (
                (altitud - altitudMinima)
                / (altitudMaxima - altitudMinima)
                * altoGrafico
            )

            coordenadas.append((x, y))

                # Dibujar el perfil de altimetría
        # Se cierra la polilínea por el eje X (efecto suelo) para poder rellenarla
        cadenaPuntos = " ".join(
            f"{x:.2f},{y:.2f}"
            for x, y in coordenadas
        )
        cadenaPuntos += (
            f" {coordenadas[-1][0]:.2f},{yInicio:.2f}"
            f" {coordenadas[0][0]:.2f},{yInicio:.2f}"
            f" {coordenadas[0][0]:.2f},{coordenadas[0][1]:.2f}"
        )

        svg.addPolyline(
            cadenaPuntos,
            "red",
            3,
            "#ffcccc"
        )

        # Dibujar un círculo y el nombre vertical en cada punto
        for (distancia, altitud, nombre), (x, y) in zip(
            puntos, coordenadas
        ):
            svg.addCircle(x, y, 4, "red")

            # Girar el nombre 90 grados debajo del eje X
            svg.addText(
                nombre,
                x + 3,
                yInicio + 35,
                "Arial",
                10,
                "",
                f"rotate(90 {x + 3} {yInicio + 35})"
            )

        svg.escribir(self.archivoSVG)

        print("Archivo SVG generado correctamente:", self.archivoSVG)
    def ejecutar(self):
        print("El programa ha comenzado")

        self.leerXML()

        print("Elemento raíz:", self.raiz.tag)
        print("Nombre de la etapa:", self.obtenerNombreEtapa())

        puntos = self.obtenerPuntosAltimetria()
        print("Número de puntos encontrados:", len(puntos))

        self.generarSVG()


if __name__ == "__main__":
    programa = Xml2Altimetria("etapaEsquema.xml", "altimetria.svg")
    programa.ejecutar()

    