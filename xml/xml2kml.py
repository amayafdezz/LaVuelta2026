# 02020-KML.py
# # -*- coding: utf-8 -*-
""""
Crea archivos KML con puntos y líneas


"""

import xml.etree.ElementTree as ET

class Kml(object):
    """
    Genera archivo KML con puntos y líneas
    
    """
    def __init__(self):
        """
        Crea el elemento raíz y el espacio de nombres
        """
        self.raiz = ET.Element('kml', xmlns="http://www.opengis.net/kml/2.2")
        self.doc = ET.SubElement(self.raiz,'Document')

    def addPlacemark(self,nombre,descripcion,long,lat,alt, modoAltitud, color):
        """
        Añade un elemento <Placemark> con puntos <Point>
        """
        pm = ET.SubElement(self.doc,'Placemark')
        ET.SubElement(pm,'name').text = nombre
        ET.SubElement(pm,'description').text = descripcion

         #Colorear puntos
        estilo = ET.SubElement(pm,"Style")
        iconStyle = ET.SubElement(estilo, "IconStyle")
        ET.SubElement(iconStyle, "color").text = color

        
        punto = ET.SubElement(pm,'Point')
        ET.SubElement(punto,'coordinates').text = '{},{},{}'.format(long,lat,alt)
        ET.SubElement(punto,'altitudeMode').text = modoAltitud

    def addLineString(self,nombre,extrude,tesela, listaCoordenadas, modoAltitud, color, ancho):
        """
        Añade un elemento <Placemark> con líneas <LineString>
        """
        ET.SubElement(self.doc,'name').text = nombre
        pm = ET.SubElement(self.doc,'Placemark')
        ls = ET.SubElement(pm, 'LineString')
        ET.SubElement(ls,'extrude').text = extrude
        ET.SubElement(ls,'tessellation').text = tesela
        ET.SubElement(ls,'coordinates').text = listaCoordenadas
        ET.SubElement(ls,'altitudeMode').text = modoAltitud 

        estilo = ET.SubElement(pm, 'Style')
        linea = ET.SubElement(estilo, 'LineStyle')
        ET.SubElement (linea, 'color').text = color
        ET.SubElement (linea, 'width').text = ancho

    def escribir(self,nombreArchivoKML):
        """
        Escribe el archivo KML con declaración y codificación
        """
        arbol = ET.ElementTree(self.raiz)
        """
        Introduce indentacióon y saltos de línea
        para generar XML en modo texto
        """
        ET.indent(arbol)
        arbol.write(nombreArchivoKML, encoding='utf-8', xml_declaration=True)
    
    def ver(self):
        """
        Muestra el archivo KML. Se utiliza para depurar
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


class Xml2kml(object):

    def __init__(self, archivo_xml, archivo_kml):
        self.archivo_xml = archivo_xml
        self.archivo_kml = archivo_kml
        self.espaciosNombres = {
            "v": "http://www.uniovi.es"
        }

    def leer_xml(self):
        arbol = ET.parse(self.archivo_xml)
        self.raiz = arbol.getroot()

    def ver_xml(self):
        print("Elemento raíz:", self.raiz.tag)
        print("Archivo XML leído correctamente")

    
    def obtener_nombre_etapa(self):
        nombre = self.raiz.find(
            ".//v:nombreEtapa",
            self.espaciosNombres
        )
        return nombre.text

    
        
    def obtener_salida(self):
        salida = self.raiz.find(
            ".//v:lugarSalida",
            self.espaciosNombres
        )

        coordenadas = self.raiz.find(
            ".//v:lugarSalidaCoordenadas",
            self.espaciosNombres
        )

        longitud = coordenadas.find(
            "v:longitudGeo",
            self.espaciosNombres
        )

        latitud = coordenadas.find(
            "v:latitudGeo",
            self.espaciosNombres
        )

        altitud = coordenadas.find(
            "v:altitudGeo",
            self.espaciosNombres
        )

        return (
            salida.text,
            longitud.text,
            latitud.text,
            altitud.text
        )

    
    def obtener_llegada(self):
        llegada = self.raiz.find(
            ".//v:lugarLlegada",
            self.espaciosNombres
        )

        coordenadas = self.raiz.find(
            ".//v:lugarLlegadaCoordenadas",
            self.espaciosNombres
        )

        longitud = coordenadas.find(
            "v:longitudGeo",
            self.espaciosNombres
        )

        latitud = coordenadas.find(
            "v:latitudGeo",
            self.espaciosNombres
        )

        altitud = coordenadas.find(
            "v:altitudGeo",
            self.espaciosNombres
        )

        return (
            llegada.text,
            longitud.text,
            latitud.text,
            altitud.text
        )

    
    def obtener_puertos(self):
        puertos = []

        for puerto in self.raiz.findall(
            ".//v:puertoMontana",
            self.espaciosNombres
        ):
            nombre = puerto.find(
                "v:nombre",
                self.espaciosNombres
            ).text

            longitud = puerto.find(
                "v:longitudGeo",
                self.espaciosNombres
            ).text

            latitud = puerto.find(
                "v:latitudGeo",
                self.espaciosNombres
            ).text

            altitud = puerto.find(
                "v:altitudGeo",
                self.espaciosNombres
            ).text

            distancia = puerto.find(
                "v:distancia",
                self.espaciosNombres
            ).text

            puertos.append(
                (nombre, longitud, latitud, altitud, distancia)
            )

        return puertos

    
    def obtener_sprint(self):
        sprint = self.raiz.find(
            ".//v:sprintIntermedio",
            self.espaciosNombres
        )

        nombre = sprint.find(
            "v:nombre",
            self.espaciosNombres
        ).text

        longitud = sprint.find(
            "v:longitudGeo",
            self.espaciosNombres
        ).text

        latitud = sprint.find(
            "v:latitudGeo",
            self.espaciosNombres
        ).text

        altitud = sprint.find(
            "v:altitudGeo",
            self.espaciosNombres
        ).text

        distancia = sprint.find(
            "v:distancia",
            self.espaciosNombres
        ).text

        return nombre, longitud, latitud, altitud, distancia

    
    def obtener_puntos_anonimos(self):
        puntos = []

        for punto in self.raiz.findall(
            ".//v:puntoAnonimo",
            self.espaciosNombres
        ):
            nombre = punto.get("nombre")

            longitud = punto.find(
                "v:longitudGeo",
                self.espaciosNombres
            ).text

            latitud = punto.find(
                "v:latitudGeo",
                self.espaciosNombres
            ).text

            altitud = punto.find(
                "v:altitudGeo",
                self.espaciosNombres
            ).text

            distancia = punto.find(
                "v:distancia",
                self.espaciosNombres
            ).text

            puntos.append(
                (nombre, longitud, latitud, altitud, distancia)
            )

        return puntos

    def ejecutar(self):
        print("El programa ha comenzado")

        self.leer_xml()
        self.ver_xml()

        print("Nombre de la etapa:", self.obtener_nombre_etapa())

        salida = self.obtener_salida()
        print("Lugar de salida:", salida[0])
        print("Longitud:", salida[1])
        print("Latitud:", salida[2])
        print("Altitud:", salida[3])

        llegada = self.obtener_llegada()
        print("Lugar de llegada:", llegada[0])
        print("Longitud:", llegada[1])
        print("Latitud:", llegada[2])
        print("Altitud:", llegada[3])

        print("Puertos de montaña: ")
        puertos = self.obtener_puertos()
        for puerto in puertos:
            print(puerto)

        sprint = self.obtener_sprint()
        print("Sprint intermedio:", sprint)

        print("Puntos anonimos: ")
        puntos = self.obtener_puntos_anonimos()
        for punto in puntos:
            print(punto)

        mapa = Kml()
        mapa.addPlacemark("Salida", "Inicio de la etapa", salida[1], salida[2], salida[3], "absolute", "ff0000ff")
        mapa.addPlacemark("Llegada", "Final de la etapa", llegada[1], llegada[2], llegada[3], "absolute", "ff0000ff")

        for puerto in puertos:
            mapa.addPlacemark(
                puerto[0],
                "Puerto de montaña",
                puerto[1],
                puerto[2],
                puerto[3],
                "absolute",
                "ff00ff00"
            )

        mapa.addPlacemark(
            sprint[0],
            "Sprint intermedio",
            sprint[1],
            sprint[2],
            sprint[3],
            "absolute",
            "ffff0000"
        )


        for punto in puntos:
            mapa.addPlacemark(
                punto[0],
                "Punto de interés de la etapa",
                punto[1],
                punto[2],
                punto[3],
                "absolute",
                "ff00ffff"
            )


        # Preparar los puntos intermedios del recorrido
        puntos_recorrido = puertos + [sprint] + puntos

        # Ordenarlos según la distancia desde la salida
        puntos_recorrido.sort(key=lambda punto: float(punto[4]))

        # Crear la lista de coordenadas empezando por la salida
        lista_coordenadas = (
            f"{salida[1]},{salida[2]},{salida[3]} "
        )

        # Añadir las coordenadas de cada punto intermedio
        for punto in puntos_recorrido:
            lista_coordenadas += (
                f"{punto[1]},{punto[2]},{punto[3]} "
            )

        # Terminar el recorrido en la llegada
        lista_coordenadas += (
            f"{llegada[1]},{llegada[2]},{llegada[3]}"
        )

        # Dibujar la línea en el mapa
        mapa.addLineString(
            "Recorrido de la etapa",
            "1",
            "1",
            lista_coordenadas,
            "absolute",
            "ff0000ff",
            "4"
        )


        mapa.escribir(self.archivo_kml)


if __name__ == "__main__":
    programa = Xml2kml("etapaEsquema.xml", "etapa.kml")
    programa.ejecutar()
