<?php
/*
 * Clase ControladorClasificaciones - Capa de Controlador (LaVuelta2026)
 * 
 * Coordina la obtención de los datos desde el modelo (Gestor) y prepara
 * el contenido HTML formateado y escapado para la vista pública (clasificaciones.php).
 *
 * v1 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);

require_once 'gestorBaseDatos.php';

class ControladorClasificaciones
{
    private GestorBaseDatos $gestor;

    public function __construct()
    {
        $this->gestor = new GestorBaseDatos();
    }

    /* Genera el HTML listo para insertar dentro de <main> sin lógica en la vista */
    public function obtenerContenidoMain(): string
    {
        try {
            $datos = $this->gestor->obtenerDatosClasificaciones();
        } catch (Exception $e) {
            $errorSeguro = htmlspecialchars($e->getMessage());
            return "<h2>Clasificaciones Oficiales</h2>\n"
                 . "<section>\n"
                 . "    <h3>Aviso</h3>\n"
                 . "    <p>No se pudieron cargar las clasificaciones: $errorSeguro</p>\n"
                 . "</section>\n";
        }

        $etapa = $datos['etapaActual'];

        if ($etapa === 0) {
            return "<h2>Clasificaciones Oficiales</h2>\n"
                 . "<section>\n"
                 . "    <h3>Sin datos disponibles</h3>\n"
                 . "    <p>Aún no se han cargado clasificaciones en la base de datos.</p>\n"
                 . "</section>\n";
        }

        $titulo = "Clasificaciones Oficiales - Etapa $etapa";
        if ($datos['infoEtapa'] !== '') {
            $titulo .= " (" . htmlspecialchars($datos['infoEtapa']) . ")";
        }

        $html = "<h2>$titulo</h2>\n";

        $secciones = [
            "Clasificación de la Etapa $etapa" => $this->formatearTablaCorredores($datos['etapa']),
            "Clasificación General Individual (Tras Etapa $etapa)" => $this->formatearTablaCorredores($datos['general']),
            "Clasificación General por Equipos (Tras Etapa $etapa)" => $this->formatearTablaEquipos($datos['equipos'])
        ];

        foreach ($secciones as $subtitulo => $contenidoPre) {
            $textoSeguro = htmlspecialchars($contenidoPre);
            $html .= "<section>\n"
                   . "    <h3>$subtitulo</h3>\n"
                   . "    <pre>$textoSeguro</pre>\n"
                   . "    <p><a href=\"#top\">Volver arriba</a></p>\n"
                   . "</section>\n";
        }

        return $html;
    }

    /* Formatea en columnas alineadas (UTF-8) las clasificaciones de corredores */
    private function formatearTablaCorredores(array $lista): string
    {
        if (empty($lista)) {
            return "No hay datos disponibles.";
        }

        $salida  = $this->rellenarEspaciosUtf8("Pos", 5)
                 . $this->rellenarEspaciosUtf8("Dorsal", 8)
                 . $this->rellenarEspaciosUtf8("Ciclista", 28)
                 . $this->rellenarEspaciosUtf8("País", 6)
                 . $this->rellenarEspaciosUtf8("Equipo", 32)
                 . "Tiempo\n";
        $salida .= str_repeat("-", 88) . "\n";

        foreach ($lista as $fila) {
            $salida .= $this->rellenarEspaciosUtf8((string) $fila['posicion'], 5)
                     . $this->rellenarEspaciosUtf8((string) $fila['dorsal'], 8)
                     . $this->rellenarEspaciosUtf8($fila['ciclista'], 28)
                     . $this->rellenarEspaciosUtf8($fila['nacionalidad'], 6)
                     . $this->rellenarEspaciosUtf8($fila['equipo'], 32)
                     . $fila['tiempo'] . "\n";
        }

        return $salida;
    }

    /* Formatea en columnas alineadas (UTF-8) la clasificación por equipos */
    private function formatearTablaEquipos(array $lista): string
    {
        if (empty($lista)) {
            return "No hay datos disponibles.";
        }

        $salida  = $this->rellenarEspaciosUtf8("Pos", 5)
                 . $this->rellenarEspaciosUtf8("UCI", 6)
                 . $this->rellenarEspaciosUtf8("Equipo", 35)
                 . "Tiempo Total\n";
        $salida .= str_repeat("-", 58) . "\n";

        foreach ($lista as $fila) {
            $salida .= $this->rellenarEspaciosUtf8((string) $fila['posicion'], 5)
                     . $this->rellenarEspaciosUtf8($fila['codigo_uci'], 6)
                     . $this->rellenarEspaciosUtf8($fila['equipo'], 35)
                     . $fila['tiempo'] . "\n";
        }

        return $salida;
    }

    /* Rellena con espacios a la derecha respetando caracteres multibyte (tildes, ñ, diéresis) */
    private function rellenarEspaciosUtf8(string $texto, int $longitud): string
    {
        $recortado = mb_substr($texto, 0, $longitud - 1, 'UTF-8');
        $faltan = $longitud - mb_strlen($recortado, 'UTF-8');
        return $recortado . str_repeat(' ', max(0, $faltan));
    }
}
