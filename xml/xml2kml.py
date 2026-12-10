#!/usr/bin/env python3
# xml2kml.py
# -*- coding: utf-8 -*-
"""
Genera el archivo "etapa.kml" a partir de "etapaEsquema.xml"

Practica 3: XML - Esquemas y Procesamiento. Ejercicio 2
Proyecto LaVuelta2026 Etapa 20

Se marcan en rojo la salida y la meta, en verde los puertos de montana,
en azul los sprints intermedios y en amarillo los puntos anonimos del
recorrido.

Se usa: python3 xml2kml.py [etapaEsquema.xml] [etapa.kml]

@version 1.0 03/Octubre/2026
@author: Pelayo Mayordomo González
"""

import sys
import xml.etree.ElementTree as ET
from lxml import etree


class Kml(object):
    # Espacio de nombres de "etapaEsquema.xml"
    NS_URI = "http://www.uniovi.es"
    NS = {"u": NS_URI}

    COLOR_ROJO = "ff0000ff"       # salida y meta
    COLOR_VERDE = "ff00ff00"      # puertos de montana
    COLOR_AZUL = "ffff0000"       # sprints intermedios
    COLOR_AMARILLO = "ff00ffff"   # puntos anonimos
    COLOR_RUTA = "ff0080ff"       # linea del recorrido

    def __init__(self, nombreArchivoXML):
        """
        Crea el elemento raiz <kml> y el elemento <Document>, y guarda el
        nombre del archivo XML de entrada
        """
        self.nombreArchivoXML = nombreArchivoXML
        self.raiz = ET.Element('kml', xmlns="http://www.opengis.net/kml/2.2")
        self.doc = ET.SubElement(self.raiz, 'Document')
        self.arbolEntrada = None   # arbol DOM de etapaEsquema.xml (lxml)
        self.raizEntrada = None

    # Lectura del XML de entrada y extraccion de datos con XPath
    def leerXML(self):
        """Lee "etapaEsquema.xml" y genera en memoria el arbol DOM con lxml"""
        try:
            with open(self.nombreArchivoXML, 'rb') as f:
                self.arbolEntrada = etree.parse(f)
        except IOError:
            print('No se encuentra el archivo', self.nombreArchivoXML)
            exit()
        except etree.XMLSyntaxError:
            print('Error procesando el archivo XML =', self.nombreArchivoXML)
            exit()

        self.raizEntrada = self.arbolEntrada.getroot()

    def textoXPath(self, contexto, expresionXPath):
        """Evalua una expresion XPath y devuelve el texto del primer resultado"""
        resultado = contexto.xpath(expresionXPath, namespaces=self.NS)
        return resultado[0].strip() if resultado else None

    def extraerCoordenadas(self, contexto):
        """Extrae longitud, latitud y altitud de un elemento <coordenadas...> mediante XPath"""
        lon = self.textoXPath(contexto, './u:longitudGeo/text()')
        lat = self.textoXPath(contexto, './u:latitudGeo/text()')
        alt = self.textoXPath(contexto, './u:altitud/text()')
        return lon, lat, alt

    def extraerSalida(self):
        """Extrae con XPath el nombre y las coordenadas del punto de salida"""
        nombre = self.textoXPath(self.raizEntrada, './u:salida/text()') or 'Salida'
        ctx = self.raizEntrada.xpath('./u:coordenadasSalida', namespaces=self.NS)[0]
        lon, lat, alt = self.extraerCoordenadas(ctx)
        return nombre, lon, lat, alt

    def extraerMeta(self):
        """Extrae con XPath el nombre y las coordenadas de la meta"""
        nombre = self.textoXPath(self.raizEntrada, './u:meta/text()') or 'Meta'
        ctx = self.raizEntrada.xpath('./u:coordenadasMeta', namespaces=self.NS)[0]
        lon, lat, alt = self.extraerCoordenadas(ctx)
        return nombre, lon, lat, alt

    def extraerPuertos(self):
        """Extrae con XPath la lista de puertos de montana (nombre, coordenadas y categoria)"""
        puertos = []
        for puerto in self.raizEntrada.xpath('.//u:hitos/u:puerto', namespaces=self.NS):
            nombre = self.textoXPath(puerto, './u:nombre/text()')
            categoria = puerto.xpath('./@categoria', namespaces=self.NS)
            categoria = categoria[0] if categoria else ''
            ctx = puerto.xpath('./u:coordenadas', namespaces=self.NS)[0]
            lon, lat, alt = self.extraerCoordenadas(ctx)
            distancia = self.textoXPath(ctx, './u:distancia/text()')
            puertos.append((nombre, lon, lat, alt, distancia, categoria))
        return puertos

    def extraerSprints(self):
        """Extrae con XPath la lista de sprints intermedios (nombre y coordenadas)"""
        sprints = []
        for sprint in self.raizEntrada.xpath('.//u:hitos/u:sprint', namespaces=self.NS):
            nombre = self.textoXPath(sprint, './u:nombre/text()')
            ctx = sprint.xpath('./u:coordenadas', namespaces=self.NS)[0]
            lon, lat, alt = self.extraerCoordenadas(ctx)
            distancia = self.textoXPath(ctx, './u:distancia/text()')
            sprints.append((nombre, lon, lat, alt, distancia))
        return sprints

    def extraerPuntosAnonimos(self):
        """Extrae con XPath la lista de puntos anonimos del recorrido"""
        puntos = []
        for punto in self.raizEntrada.xpath('.//u:puntosAnonimos/u:punto', namespaces=self.NS):
            nombre = punto.xpath('./@nombre', namespaces=self.NS)
            nombre = nombre[0] if nombre else 'P'
            lon, lat, alt = self.extraerCoordenadas(punto)
            distancia = self.textoXPath(punto, './u:distancia/text()')
            puntos.append((nombre, lon, lat, alt, distancia))
        return puntos

    def extraerCoordenadasRuta(self):
        """
        Construye, mediante XPath, la cadena de coordenadas del recorrido
        completo (salida, puertos, sprints, puntos anonimos y meta)
        ordenada por distancia, para dibujar la <LineString> de la etapa.
        Evita repetir dos veces el mismo punto cuando un puerto coincide
        con la meta (final en alto, como Collado del Alguacil).
        """
        nombreSalida, lonS, latS, altS = self.extraerSalida()
        puntosRuta = [(0.0, lonS, latS, altS)]

        for _, lon, lat, alt, distancia, _ in self.extraerPuertos():
            puntosRuta.append((float(distancia), lon, lat, alt))
        for _, lon, lat, alt, distancia in self.extraerSprints():
            puntosRuta.append((float(distancia), lon, lat, alt))
        for _, lon, lat, alt, distancia in self.extraerPuntosAnonimos():
            puntosRuta.append((float(distancia), lon, lat, alt))

        nombreMeta, lonM, latM, altM = self.extraerMeta()
        longitudEtapa = self.textoXPath(self.raizEntrada, './u:longitud/text()')
        puntosRuta.append((float(longitudEtapa), lonM, latM, altM))

        puntosRuta.sort(key=lambda p: p[0])

        # Elimina vertices consecutivos identicos
        puntosRuta = self._sinConsecutivosRepetidos(puntosRuta)

        return '\n'.join('{},{},{}'.format(lon, lat, alt)
                          for _, lon, lat, alt in puntosRuta)

    @staticmethod
    def _sinConsecutivosRepetidos(puntos):
        """Elimina puntos consecutivos con las mismas coordenadas"""
        limpios = []
        for p in puntos:
            if limpios and limpios[-1][1] == p[1] and limpios[-1][2] == p[2]:
                continue
            limpios.append(p)
        return limpios

    # Construccion del documento KML
    def addPlacemark(self, nombre, descripcion, long, lat, alt, modoAltitud, color):
        """Anade un elemento <Placemark> con un punto <Point> coloreado con <Style>"""
        pm = ET.SubElement(self.doc, 'Placemark')
        ET.SubElement(pm, 'name').text = nombre
        ET.SubElement(pm, 'description').text = descripcion

        estilo = ET.SubElement(pm, 'Style')
        icono = ET.SubElement(estilo, 'IconStyle')
        ET.SubElement(icono, 'color').text = color

        punto = ET.SubElement(pm, 'Point')
        ET.SubElement(punto, 'coordinates').text = '{},{},{}'.format(long, lat, alt)
        ET.SubElement(punto, 'altitudeMode').text = modoAltitud

    def addLineString(self, nombre, extrude, tesela, listaCoordenadas, modoAltitud, color, ancho):
        """Anade un elemento <Placemark> con una linea <LineString> (recorrido de la etapa)"""
        pm = ET.SubElement(self.doc, 'Placemark')
        ET.SubElement(pm, 'name').text = nombre

        ls = ET.SubElement(pm, 'LineString')
        ET.SubElement(ls, 'extrude').text = extrude
        ET.SubElement(ls, 'tessellate').text = tesela
        ET.SubElement(ls, 'coordinates').text = listaCoordenadas
        ET.SubElement(ls, 'altitudeMode').text = modoAltitud

        estilo = ET.SubElement(pm, 'Style')
        linea = ET.SubElement(estilo, 'LineStyle')
        ET.SubElement(linea, 'color').text = color
        ET.SubElement(linea, 'width').text = ancho

    def generarDocumento(self):
        """
        Lee el XML, extrae los datos mediante XPath y anade los Placemark de cada tipo de hito
        """
        self.leerXML()

        longitudEtapa = float(self.textoXPath(self.raizEntrada, './u:longitud/text()'))

        nombreSalida, lonS, latS, altS = self.extraerSalida()
        self.addPlacemark(nombreSalida, 'Salida de la etapa', lonS, latS, altS,
                           'relativeToGround', self.COLOR_ROJO)

        # Un puerto que coincide con el km final de la etapa (final en alto,
        # como Collado del Alguacil) ya se dibuja como meta: se omite aqui
        # para no superponer dos marcadores en el mismo punto, y se guarda
        # su categoria para anadirla a la descripcion de la meta.
        categoriaFinalEnAlto = None
        for nombre, lon, lat, alt, distancia, categoria in self.extraerPuertos():
            if abs(float(distancia) - longitudEtapa) < 0.05:
                categoriaFinalEnAlto = categoria
                continue
            descripcion = 'Puerto de montana, categoria {}, km {}'.format(categoria, distancia)
            self.addPlacemark(nombre, descripcion, lon, lat, alt,
                               'relativeToGround', self.COLOR_VERDE)

        for nombre, lon, lat, alt, distancia in self.extraerSprints():
            descripcion = 'Sprint intermedio, km {}'.format(distancia)
            self.addPlacemark(nombre, descripcion, lon, lat, alt,
                               'relativeToGround', self.COLOR_AZUL)

        for nombre, lon, lat, alt, distancia in self.extraerPuntosAnonimos():
            descripcion = 'Punto anonimo del recorrido, km {}'.format(distancia)
            self.addPlacemark(nombre, descripcion, lon, lat, alt,
                               'relativeToGround', self.COLOR_AMARILLO)

        nombreMeta, lonM, latM, altM = self.extraerMeta()
        descripcionMeta = 'Meta de la etapa'
        if categoriaFinalEnAlto:
            descripcionMeta += ' (final en alto, puerto categoria {})'.format(categoriaFinalEnAlto)
        self.addPlacemark(nombreMeta, descripcionMeta, lonM, latM, altM,
                           'relativeToGround', self.COLOR_ROJO)

        coordenadasRuta = self.extraerCoordenadasRuta()
        self.addLineString('Recorrido etapa 20', '1', '1', coordenadasRuta,
                            'relativeToGround', self.COLOR_RUTA, '4')

    def escribir(self, nombreArchivoKML):
        """Escribe el archivo KML con declaracion y codificacion UTF-8"""
        arbol = ET.ElementTree(self.raiz)
        # Introduce indentacion y saltos de linea para generar XML en modo texto
        ET.indent(arbol)
        arbol.write(nombreArchivoKML, encoding='utf-8', xml_declaration=True)

    def ver(self):
        """Muestra por pantalla un resumen del KML generado. Se utiliza para depurar"""
        print("\nElemento raiz = ", self.raiz.tag)
        print("Atributos = ", self.raiz.attrib)

        # Recorrido de los Placemark del arbol (expresion XPath de ElementTree)
        for nombre in self.raiz.findall('.//Placemark/name'):
            print("Placemark =", nombre.text)


def main():
    print(Kml.__doc__)

    nombreEntrada = sys.argv[1] if len(sys.argv) > 1 else "etapaEsquema.xml"
    nombreSalida = sys.argv[2] if len(sys.argv) > 2 else "etapa.kml"

    nuevoKML = Kml(nombreEntrada)
    nuevoKML.generarDocumento()

    """Visualizacion del KML creado"""
    nuevoKML.ver()

    """Creacion del archivo en formato KML"""
    nuevoKML.escribir(nombreSalida)
    print("\nCreado el archivo:", nombreSalida)


if __name__ == "__main__":
    main()