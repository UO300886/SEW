#!/usr/bin/env python3
# xml2altimetria.py
# -*- coding: utf-8 -*-
"""
Genera el archivo "altimetria.svg" a partir de "etapaEsquema.xml"

Practica 3: XML - Esquemas y Procesamiento. Ejercicio 3
Proyecto LaVuelta2026 Etapa 20

Dibuja el perfil de altimetria de la etapa (distancia/altitud) con una
polilinea rellena, y marca la salida, la meta, los puertos de montana y
los sprints con su nombre en texto vertical.

Se usa: python3 xml2altimetria.py [etapaEsquema.xml] [altimetria.svg]

@version 1.0 03/Octubre/2026
@author: Pelayo Mayordomo González
"""

import sys
import textwrap
import xml.etree.ElementTree as ET
from lxml import etree


class Svg(object):
    """
    Genera el archivo SVG con el perfil de altimetria de la etapa
    """
    # Espacio de nombres de "etapaEsquema.xml"
    NS_URI = "http://www.uniovi.es"
    NS = {"u": NS_URI}

    # Colores del perfil, de las lineas y de las insignias
    COLOR_FONDO = "white"
    COLOR_PERFIL = "#e63b1f"
    COLOR_SUBIDA = "#a52d17"
    COLOR_REJILLA = "#5c1409"
    COLOR_LINEA = "#222222"
    COLOR_TEXTO = "#111111"
    COLOR_TEXTO_SUAVE = "#666666"
    COLOR_SALIDA = "#5bc0e6"
    COLOR_META = "#e63b1f"
    COLOR_PUERTO = "#c27fc4"
    COLOR_ESPECIAL = "#8e4a9e"
    COLOR_BONIFICADO = "#a4b96b"
    COLOR_SPRINT = "#dfe78f"

    FUENTE = "Arial, Helvetica, sans-serif"

    # Lienzo (viewBox) y posicion de los elementos dentro de el
    ANCHO = 1000
    ALTO = 520
    MARGEN_IZQ = 100
    MARGEN_DER = 100
    BASE_Y = 445
    ALTO_PERFIL = 170
    CIMA_LINEAS = 265

    # Insignias
    INSIGNIA_ANCHO = 34
    INSIGNIA_ALTO = 40
    INSIGNIA_SEPARACION = 12

    SIMBOLOS_CATEGORIA = {
        "primera": "1", "segunda": "2", "tercera": "3",
        "especial": "E", "bonificado": "B",
    }

    def __init__(self, nombreArchivoXML):
        """
        Crea el elemento raiz <svg>, el espacio de nombres y la version,
        y guarda el nombre del archivo XML de entrada
        """
        self.nombreArchivoXML = nombreArchivoXML
        self.raiz = ET.Element('svg', xmlns="http://www.w3.org/2000/svg", version="1.1")
        self.raiz.set('width', '640')
        self.raiz.set('height', str(round(640 / (self.ANCHO / self.ALTO), 2)))
        self.raiz.set('viewBox', '0 0 {} {}'.format(self.ANCHO, self.ALTO))

        self.arbolEntrada = None   # arbol DOM de etapaEsquema.xml (lxml)
        self.raizEntrada = None
        self.nombreEtapa = ""
        self.numeroEtapa = ""
        self.longitudEtapa = 0.0
        self.desnivelEtapa = 0
        self.nombreSalida = ""
        self.nombreMeta = ""
        self.puntos = []           # lista de dicts: distancia, altitud, nombre, tipo, categoria
        self.perfil = []           # lista de dicts: distancia, altitud (sin distancias repetidas)
        self.hitos = []            # lista de grupos de puntos con la misma distancia
        self.subidas = []          # lista de (indiceInicio, indiceFin) sobre self.perfil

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

    def extraerPerfil(self):
        """Recorre el arbol DOM con expresiones XPath y construye la lista
        ordenada de puntos (distancia, altitud, nombre, tipo) del perfil"""
        self.nombreEtapa = self.textoXPath(self.raizEntrada, './u:nombre/text()') or 'Etapa'
        numero = self.raizEntrada.xpath('./@numero')
        self.numeroEtapa = numero[0] if numero else ''
        self.longitudEtapa = float(self.textoXPath(self.raizEntrada, './u:longitud/text()') or 0)
        self.desnivelEtapa = int(self.textoXPath(self.raizEntrada, './u:desnivel/text()') or 0)
        self.nombreSalida = self.textoXPath(self.raizEntrada, './u:salida/text()') or 'Salida'
        self.nombreMeta = self.textoXPath(self.raizEntrada, './u:meta/text()') or 'Meta'

        self._extraerSalida()
        self._extraerPuertos()
        self._extraerSprints()
        self._extraerPuntosAnonimos()
        self._extraerMeta()

        self.puntos.sort(key=lambda p: p["distancia"])
        self._construirPerfil()
        self._agruparHitos()
        self._calcularSubidas()

    def _extraerSalida(self):
        ctx = self.raizEntrada.xpath('./u:coordenadasSalida', namespaces=self.NS)[0]
        alt = float(self.textoXPath(ctx, './u:altitud/text()'))
        self.puntos.append({"distancia": 0.0, "altitud": alt, "nombre": self.nombreSalida, "tipo": "salida"})

    def _extraerMeta(self):
        ctx = self.raizEntrada.xpath('./u:coordenadasMeta', namespaces=self.NS)[0]
        alt = float(self.textoXPath(ctx, './u:altitud/text()'))
        self.puntos.append({"distancia": self.longitudEtapa, "altitud": alt,
                             "nombre": self.nombreMeta, "tipo": "meta"})

    def _extraerPuertos(self):
        for puerto in self.raizEntrada.xpath('.//u:hitos/u:puerto', namespaces=self.NS):
            nombre = self.textoXPath(puerto, './u:nombre/text()')
            categoria = puerto.xpath('./@categoria', namespaces=self.NS)
            categoria = categoria[0] if categoria else ''
            ctx = puerto.xpath('./u:coordenadas', namespaces=self.NS)[0]
            dist = float(self.textoXPath(ctx, './u:distancia/text()'))
            alt = float(self.textoXPath(ctx, './u:altitud/text()'))
            self.puntos.append({"distancia": dist, "altitud": alt, "nombre": nombre,
                                 "tipo": "puerto", "categoria": categoria})

    def _extraerSprints(self):
        for sprint in self.raizEntrada.xpath('.//u:hitos/u:sprint', namespaces=self.NS):
            nombre = self.textoXPath(sprint, './u:nombre/text()')
            ctx = sprint.xpath('./u:coordenadas', namespaces=self.NS)[0]
            dist = float(self.textoXPath(ctx, './u:distancia/text()'))
            alt = float(self.textoXPath(ctx, './u:altitud/text()'))
            self.puntos.append({"distancia": dist, "altitud": alt, "nombre": nombre, "tipo": "sprint"})

    def _extraerPuntosAnonimos(self):
        for punto in self.raizEntrada.xpath('.//u:puntosAnonimos/u:punto', namespaces=self.NS):
            nombre = punto.xpath('./@nombre', namespaces=self.NS)
            nombre = nombre[0] if nombre else 'P'
            dist = float(self.textoXPath(punto, './u:distancia/text()'))
            alt = float(self.textoXPath(punto, './u:altitud/text()'))
            self.puntos.append({"distancia": dist, "altitud": alt, "nombre": nombre, "tipo": "anonimo"})

    def _construirPerfil(self):
        """Lista de vertices de la polilinea: un unico punto por distancia"""
        for p in self.puntos:
            if self.perfil and abs(p["distancia"] - self.perfil[-1]["distancia"]) < 0.05:
                continue
            self.perfil.append({"distancia": p["distancia"], "altitud": p["altitud"]})

    def _agruparHitos(self):
        """
        Agrupa los puntos con nombre (salida, meta, puertos y sprints) que
        coinciden en la misma distancia, como el puerto de Collado del
        Alguacil que termina en la meta, para dibujar una sola linea con
        varias insignias apiladas
        """
        prioridad = {"salida": 0, "meta": 0, "sprint": 1, "puerto": 2}
        etiquetados = [p for p in self.puntos if p["tipo"] != "anonimo"]
        for p in etiquetados:
            if self.hitos and abs(p["distancia"] - self.hitos[-1]["distancia"]) < 0.05:
                self.hitos[-1]["miembros"].append(p)
            else:
                self.hitos.append({"distancia": p["distancia"], "altitud": p["altitud"], "miembros": [p]})
        for hito in self.hitos:
            hito["miembros"].sort(key=lambda p: prioridad[p["tipo"]])

    def _calcularSubidas(self):
        """Para cada puerto, la subida empieza en el minimo local anterior"""
        for p in self.puntos:
            if p["tipo"] != "puerto":
                continue
            fin = self._indicePerfil(p["distancia"])
            inicio = fin
            while inicio > 0 and self.perfil[inicio - 1]["altitud"] < self.perfil[inicio]["altitud"]:
                inicio -= 1
            if inicio < fin:
                self.subidas.append((inicio, fin))

    def _indicePerfil(self, distancia):
        for i, vertice in enumerate(self.perfil):
            if abs(vertice["distancia"] - distancia) < 0.05:
                return i
        return 0

    # Calculo de escalas distancia/altitud -> coordenadas del lienzo
    def calcularEscalas(self):
        altitudes = [p["altitud"] for p in self.puntos]
        self.altMin = (min(altitudes) // 200) * 200
        self.altMax = -(-max(altitudes) // 200) * 200
        self.anchoPlot = self.ANCHO - self.MARGEN_IZQ - self.MARGEN_DER

    def escalaX(self, distanciaKm):
        return self.MARGEN_IZQ + (distanciaKm / self.longitudEtapa) * self.anchoPlot

    def escalaY(self, altitudM):
        proporcion = (altitudM - self.altMin) / (self.altMax - self.altMin)
        return self.BASE_Y - proporcion * self.ALTO_PERFIL

    # Formato de los numeros (coma decimal y punto de millares)
    @staticmethod
    def formatoDistancia(distanciaKm):
        return '{:g}'.format(round(distanciaKm, 1)).replace('.', ',')

    @staticmethod
    def formatoAltitud(altitudM):
        return '{:,}'.format(int(altitudM)).replace(',', '.')

    # Construccion del documento SVG
    def addRect(self, x, y, width, height, fill, strokeWidth, stroke):
        """Anade un elemento <rect>"""
        atributos = {'x': str(x), 'y': str(y), 'width': str(width), 'height': str(height),
                     'fill': fill, 'stroke-width': str(strokeWidth), 'stroke': stroke}
        ET.SubElement(self.raiz, 'rect', attrib=atributos)

    def addLine(self, x1, y1, x2, y2, stroke, strokeWidth, padre=None, opacidad=1):
        """Anade un elemento <line>"""
        atributos = {'x1': str(x1), 'y1': str(y1), 'x2': str(x2), 'y2': str(y2),
                     'stroke': stroke, 'stroke-width': str(strokeWidth),
                     'stroke-opacity': str(opacidad)}
        ET.SubElement(self.raiz if padre is None else padre, 'line', attrib=atributos)

    def addPolyline(self, points, stroke, strokeWidth, fill):
        """Anade un elemento <polyline>"""
        atributos = {'points': points, 'stroke': stroke, 'stroke-width': str(strokeWidth), 'fill': fill}
        ET.SubElement(self.raiz, 'polyline', attrib=atributos)

    def addPath(self, d, fill):
        """Anade un elemento <path>"""
        ET.SubElement(self.raiz, 'path', attrib={'d': d, 'fill': fill})

    def addClip(self, identificador, points):
        """Anade un <clipPath> con un poligono dentro de <defs> y devuelve
        el grupo <g> que recorta su contenido con esa forma"""
        defs = ET.SubElement(self.raiz, 'defs')
        recorte = ET.SubElement(defs, 'clipPath', id=identificador)
        ET.SubElement(recorte, 'polygon', points=points)
        return ET.SubElement(self.raiz, 'g', attrib={'clip-path': 'url(#{})'.format(identificador)})

    def addText(self, texto, x, y, fontFamily, fontSize, style):
        """Anade un elemento <text>. El color, la alineacion y la
        orientacion (texto vertical) se indican dentro de 'style', igual
        que en el ejemplo "polilinea-texto.svg" de teoria"""
        atributos = {'x': str(x), 'y': str(y), 'font-family': fontFamily,
                     'font-size': str(fontSize), 'style': style}
        ET.SubElement(self.raiz, 'text', attrib=atributos).text = texto

    def addTextoDoble(self, x, y, fontSize, estilo, partes):
        """Anade un <text> horizontal formado por varios <tspan> con
        estilos distintos: partes = [(texto, estilo), ...]"""
        atributos = {'x': str(x), 'y': str(y), 'font-family': self.FUENTE,
                     'font-size': str(fontSize), 'style': estilo}
        texto = ET.SubElement(self.raiz, 'text', attrib=atributos)
        for i, (contenido, estiloParte) in enumerate(partes):
            atributosParte = {'style': estiloParte}
            if i > 0:
                atributosParte['dx'] = str(round(fontSize * 0.3, 2))
            ET.SubElement(texto, 'tspan', attrib=atributosParte).text = contenido

    def addTextoVertical(self, lineas, sufijo, x, y, fontSize, estiloNombre, estiloSufijo):
        """Anade un <text> girado 90 grados que se lee de abajo a arriba.
        Cada elemento de 'lineas' es una linea de texto (la primera queda
        a la izquierda) y 'sufijo' se escribe a continuacion de la ultima"""
        atributos = {'x': str(x), 'y': str(y), 'font-family': self.FUENTE,
                     'font-size': str(fontSize),
                     'transform': 'rotate(-90 {} {})'.format(x, y)}
        texto = ET.SubElement(self.raiz, 'text', attrib=atributos)
        for i, linea in enumerate(lineas):
            atributosLinea = {'x': str(x), 'style': estiloNombre}
            if i > 0:
                atributosLinea['dy'] = str(round(fontSize * 1.15, 2))
            ET.SubElement(texto, 'tspan', attrib=atributosLinea).text = linea
        ET.SubElement(texto, 'tspan', attrib={'style': estiloSufijo, 'dx': str(round(fontSize * 0.3, 2))}).text = sufijo

    # Dibujo del perfil de altimetria
    def dibujarFondo(self):
        """Rectangulo blanco de fondo"""
        self.addRect(0, 0, self.ANCHO, self.ALTO, self.COLOR_FONDO, 0, 'none')

    def puntosPoligono(self, inicio, fin):
        """Cadena 'points' del poligono formado por los vertices del perfil
        entre los indices dados y el suelo del grafico"""
        vertices = self.perfil[inicio:fin + 1]
        poligono = [(self.escalaX(vertices[0]["distancia"]), self.BASE_Y)]
        poligono += [(self.escalaX(v["distancia"]), self.escalaY(v["altitud"])) for v in vertices]
        poligono.append((self.escalaX(vertices[-1]["distancia"]), self.BASE_Y))
        return ' '.join('{:.2f},{:.2f}'.format(x, y) for x, y in poligono)

    def dibujarEjeVertical(self):
        """Etiquetas de altitud a la izquierda del perfil"""
        altitud = self.altMin
        while altitud <= self.altMax:
            self.addText(str(int(altitud)), self.MARGEN_IZQ - 8, round(self.escalaY(altitud) + 4, 2),
                         self.FUENTE, 12, 'fill:{}; text-anchor:end;'.format(self.COLOR_TEXTO_SUAVE))
            altitud += 200

    def dibujarPerfil(self):
        """Polilinea cerrada y rellena (efecto suelo), las subidas a los
        puertos en un tono mas oscuro y las lineas horizontales de altitud"""
        total = self.puntosPoligono(0, len(self.perfil) - 1)
        self.addPolyline(total, self.COLOR_PERFIL, 1, self.COLOR_PERFIL)
        for inicio, fin in self.subidas:
            self.addPolyline(self.puntosPoligono(inicio, fin), self.COLOR_SUBIDA, 1, self.COLOR_SUBIDA)

        grupo = self.addClip('perfil', total)
        altitud = self.altMin + 200
        while altitud < self.altMax:
            y = round(self.escalaY(altitud), 2)
            self.addLine(self.MARGEN_IZQ, y, self.ANCHO - self.MARGEN_DER, y,
                         self.COLOR_REJILLA, 0.8, grupo, 0.45)
            altitud += 200

    def dibujarInsignia(self, x, y, texto, color, colorTexto, esMeta=False):
        """Insignia en forma de escudo con el texto centrado"""
        a = self.INSIGNIA_ANCHO / 2
        h = self.INSIGNIA_ALTO
        d = 'M {},{} H {} V {} Q {},{} {},{} Q {},{} {},{} Z'.format(
            x - a, y, x + a, y + h * 0.6, x + a, y + h, x, y + h, x - a, y + h, x - a, y + h * 0.6)
        self.addPath(d, color)
        if esMeta:
            lado = self.INSIGNIA_ANCHO / 5
            for i in range(5):
                relleno = 'white' if i % 2 else color
                self.addRect(round(x - a + i * lado, 2), y - lado, round(lado, 2), round(lado, 2),
                             relleno, 0.8, color)
        tamano = 22 if len(texto) == 1 else 17
        self.addText(texto, x, y + h * 0.62, self.FUENTE, tamano,
                     'fill:{}; font-weight:bold; text-anchor:middle;'.format(colorTexto))

    def insigniaDe(self, punto):
        """Devuelve (texto, color de fondo, color de texto) de un punto"""
        tipo = punto["tipo"]
        if tipo == "salida":
            return "S", self.COLOR_SALIDA, "white"
        if tipo == "meta":
            return "M", self.COLOR_META, "white"
        if tipo == "sprint":
            return "SP", self.COLOR_SPRINT, self.COLOR_TEXTO
        categoria = punto.get("categoria", "")
        if categoria == "bonificado":
            color = self.COLOR_BONIFICADO
        elif categoria == "especial":
            color = self.COLOR_ESPECIAL
        else:
            color = self.COLOR_PUERTO
        return self.SIMBOLOS_CATEGORIA.get(categoria, "?"), color, "white"

    def dibujarHitos(self):
        """Linea vertical, insignias, nombre en texto vertical y distancia
        de cada hito de la etapa"""
        for hito in self.hitos:
            x = round(self.escalaX(hito["distancia"]), 2)
            miembros = hito["miembros"]
            self.addLine(x, self.CIMA_LINEAS, x, self.BASE_Y, self.COLOR_LINEA, 1)

            y = self.CIMA_LINEAS
            for punto in miembros:
                y -= self.INSIGNIA_ALTO
                texto, color, colorTexto = self.insigniaDe(punto)
                self.dibujarInsignia(x, y, texto, color, colorTexto, punto["tipo"] == "meta")
                y -= self.INSIGNIA_SEPARACION

            if not any(p["tipo"] in ("salida", "meta") for p in miembros):
                lineas = textwrap.wrap(miembros[-1]["nombre"], 16)
                separacion = round(16 * 1.15, 2)
                self.addTextoVertical(lineas, '/ {} m'.format(self.formatoAltitud(hito["altitud"])),
                                      round(x - 4 - separacion * (len(lineas) - 1), 2), y + self.INSIGNIA_SEPARACION - 8,
                                      16, 'fill:{}; font-weight:bold;'.format(self.COLOR_TEXTO),
                                      'fill:{};'.format(self.COLOR_TEXTO_SUAVE))

            etiqueta = self.formatoDistancia(hito["distancia"])
            if hito is self.hitos[-1]:
                etiqueta += ' km'
            self.addText(etiqueta, x, self.BASE_Y + 21, self.FUENTE, 14,
                         'fill:{}; font-weight:bold; text-anchor:middle;'.format(self.COLOR_TEXTO))

    def dibujarEtiquetasExtremos(self):
        """Nombre y altitud de la salida (izquierda) y de la meta (derecha)
        en texto vertical y en mayusculas"""
        extremos = [(self.nombreSalida, self.perfil[0]["altitud"], 22),
                    (self.nombreMeta, self.perfil[-1]["altitud"], self.ANCHO - self.MARGEN_DER + 40)]
        for nombre, altitud, x in extremos:
            principal, separador, resto = nombre.upper().partition(' (')
            lineas = [principal] + (['(' + resto] if separador else [])
            self.addTextoVertical(lineas, '/ {} m'.format(self.formatoAltitud(altitud)),
                                  x, self.BASE_Y, 20, 'fill:{}; font-weight:bold;'.format(self.COLOR_TEXTO),
                                  'fill:{};'.format(self.COLOR_TEXTO_SUAVE))

    def dibujarDesnivel(self):
        self.addTextoDoble(self.ANCHO / 2, self.ALTO - 22, 18, 'text-anchor:middle;',
                           [('Desnivel positivo:', 'font-weight:bold;'),
                            ('{} m'.format(self.formatoAltitud(self.desnivelEtapa)), 'font-weight:normal;')])

    def limpiarEspacios(self):
        """Quita la indentacion dentro de los <text> para que no aparezcan
        espacios entre los <tspan>"""
        for texto in self.raiz.iter('text'):
            if len(texto):
                texto.text = None
                for parte in texto:
                    parte.tail = None

    def escribir(self, nombreArchivoSVG):
        arbol = ET.ElementTree(self.raiz)
        # Introduce indentacion y saltos de linea para generar XML en modo texto
        ET.indent(arbol)
        self.limpiarEspacios()
        arbol.write(nombreArchivoSVG, encoding='utf-8', xml_declaration=True)

    def ver(self):
        """Muestra por pantalla un resumen del SVG generado"""
        print("\nElemento raiz = ", self.raiz.tag)
        print("Atributos = ", self.raiz.attrib)

        # Recorrido de los elementos de texto del arbol (expresion XPath de ElementTree)
        for texto in self.raiz.findall('.//text'):
            print("Texto =", ''.join(texto.itertext()))

    def generarGrafico(self):
        """Lee el XML, extrae el perfil con XPath, calcula las escalas y
        dibuja el perfil de altimetria completo"""
        self.leerXML()
        self.extraerPerfil()
        self.calcularEscalas()

        self.dibujarFondo()
        self.dibujarEjeVertical()
        self.dibujarPerfil()
        self.dibujarHitos()
        self.dibujarEtiquetasExtremos()
        self.dibujarDesnivel()


def main():
    print(Svg.__doc__)

    nombreEntrada = sys.argv[1] if len(sys.argv) > 1 else "etapaEsquema.xml"
    nombreSalida = sys.argv[2] if len(sys.argv) > 2 else "altimetria.svg"

    nuevoSVG = Svg(nombreEntrada)
    nuevoSVG.generarGrafico()

    nuevoSVG.ver()

    nuevoSVG.escribir(nombreSalida)
    print("\nCreado el archivo:", nombreSalida)


if __name__ == "__main__":
    main()