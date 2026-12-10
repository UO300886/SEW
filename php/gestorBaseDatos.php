<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 *
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión con el servidor MySQL y nombre de la base de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";

        /* Garantiza que los errores de mysqli se lancen como excepciones mysqli_sql_exception */
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }

    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Ejecuta un script SQL con varias sentencias */
    private function ejecutarScript(mysqli $conexion, string $script): void
    {
        $conexion->multi_query($script);
        while ($conexion->more_results()) {
            $conexion->next_result();
        }
    }

    /* Convierte una excepción en un mensaje comprensible para la zona de administración */
    private function describirError(Exception $e): string
    {
        if ($e instanceof mysqli_sql_exception) {
            switch ($e->getCode()) {
                case 1050:
                    return "La base de datos ya existe. Bórrala o inicialízala antes de volver a crearla.";
                case 1062:
                    return "Estos datos ya están cargados. Inicializa la base de datos antes de volver a cargarlos.";
                case 1146:
                    return "La base de datos está incompleta. Bórrala y vuelve a crearla.";
                case 1452:
                    return "Faltan datos de los que dependen estos registros. Carga primero las etapas (CSV) "
                         . "y los equipos y corredores (JSON). Detalle: " . $e->getMessage();
            }
        }

        if (str_contains($e->getMessage(), "Unknown database")) {
            return "La base de datos no existe. Créala primero.";
        }

        return $e->getMessage();
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    /* Requiere control de excepciones y finally */
    public function crearBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $this->leerScriptSQL("crearBD-Lavuelta2026.sql"));

            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al crear la base de datos: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al crear la base de datos: " . $this->describirError($e);
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    /* Requiere control de excepciones y finally */
    public function borrarBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $this->leerScriptSQL("borrarBD-Lavuelta2026.sql"));

            return "Base de datos '{$this->database}' eliminada correctamente.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al borrar la base de datos: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al borrar la base de datos: " . $this->describirError($e);
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Es necesario rereactivar las claves foráneas antes de finalizar el método */
    /* Requiere control de excepciones y finally */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;

        try {
            $conexion = $this->conectarServidor();
            $this->ejecutarScript($conexion, $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql"));
            $conexion->query("SET FOREIGN_KEY_CHECKS = 1");

            return "Base de datos '{$this->database}' inicializada: todas las tablas están vacías.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al inicializar la base de datos: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al inicializar la base de datos: " . $this->describirError($e);
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    /* Requiere control de excepciones y finally */
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $fichero = null;

        try {
            $ruta = __DIR__ . "/etapas.csv";
            $fichero = fopen($ruta, "r");
            if ($fichero === false) {
                throw new Exception("No se pudo abrir el archivo 'etapas.csv'.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarEtapa.sql"));
            $sentencia->bind_param("isssd", $etapa, $fecha, $salida, $llegada, $kilometros);

            fgetcsv($fichero, 0, ";", "\"", "\\"); /* Descarta la fila de cabecera */
            $cargadas = 0;

            while (($fila = fgetcsv($fichero, 0, ";", "\"", "\\")) !== false) {
                if (count($fila) < 5) {
                    continue; /* Línea vacía */
                }

                $etapa = (int) $fila[0];
                $fecha = trim($fila[1]);
                $salida = trim($fila[2]);
                $llegada = trim($fila[3]);
                $kilometros = (float) preg_replace("/[^0-9.]/", "", $fila[4]); /* "9.4 km" -> 9.4 */

                $sentencia->execute();
                $cargadas++;
            }

            return "Se han cargado $cargadas etapas desde etapas.csv.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al cargar las etapas desde CSV: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al cargar las etapas desde CSV: " . $this->describirError($e);
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
            if (is_resource($fichero)) {
                fclose($fichero);
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    /* Requiere control de excepciones y finally */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;

        try {
            $contenido = file_get_contents(__DIR__ . "/../js/recursos/lavuelta.json");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'js/recursos/lavuelta.json'.");
            }

            $json = json_decode($contenido);
            if ($json == null) {
                throw new Exception("Error en el archivo JSON recibido.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($this->leerScriptSQL("insertarEquipo.sql"));
            $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
            $sentenciaCorredor = $conexion->prepare($this->leerScriptSQL("insertarCorredor.sql"));
            $sentenciaCorredor->bind_param("issi", $dorsal, $nombreCorredor, $nacionalidad, $idEquipo);

            $idEquipo = 0;
            $totalCorredores = 0;

            foreach ($json->equipos as $equipo) {
                $idEquipo++;
                $codigoUci = $equipo->codigo_uci;
                $nombreEquipo = $equipo->nombre;
                $sentenciaEquipo->execute();

                foreach ($equipo->corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $nombreCorredor = trim($corredor->nombre . " " . $corredor->apellidos);
                    $nacionalidad = $corredor->nacionalidad_codigo;
                    $sentenciaCorredor->execute();
                    $totalCorredores++;
                }
            }

            return "Se han cargado $idEquipo equipos y $totalCorredores corredores desde lavuelta.json.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al cargar los equipos y corredores desde JSON: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al cargar los equipos y corredores desde JSON: " . $this->describirError($e);
        } finally {
            if ($sentenciaEquipo instanceof mysqli_stmt) {
                $sentenciaEquipo->close();
            }
            if ($sentenciaCorredor instanceof mysqli_stmt) {
                $sentenciaCorredor->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    /* Requiere control de excepciones y finally */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;

        try {
            $contenido = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($contenido === false) {
                throw new Exception("No se pudo leer el archivo 'abandonos.xml'.");
            }

            $xml = new SimpleXMLElement($contenido);

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarAbandono.sql"));
            $sentencia->bind_param("iis", $dorsal, $etapa, $motivo);

            $cargados = 0;

            foreach ($xml->etapa as $nodoEtapa) {
                $etapa = (int) $nodoEtapa["numero"];

                foreach ($nodoEtapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);
                    $sentencia->execute();
                    $cargados++;
                }
            }

            return "Se han cargado $cargados abandonos desde abandonos.xml.";
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al cargar los abandonos desde XML: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al cargar los abandonos desde XML: " . $this->describirError($e);
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    /* Requiere control de excepciones y finally en la lectura del fichero csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            /* Lee la información de la etapa 21 desde el fichero etapa21.csv y la devuelve */
            $fichero = null;
            $corredores = [];

            try {
                $fichero = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($fichero === false) {
                    throw new Exception("No se pudo abrir el archivo 'etapa21.csv'.");
                }

                fgetcsv($fichero, 0, ";", "\"", "\\"); /* Descarta la fila de cabecera */

                while (($fila = fgetcsv($fichero, 0, ";", "\"", "\\")) !== false) {
                    if (count($fila) < 8) {
                        continue; /* Línea vacía */
                    }
                    $corredores[] = new Corredor(
                        $fila[0], $fila[1], $fila[2], $fila[3],
                        $fila[4], $fila[5], $fila[6], $fila[7]
                    );
                }
            } catch (Exception $e) {
                throw new Exception("Error al leer la etapa 21: " . $e->getMessage());
            } finally {
                if (is_resource($fichero)) {
                    fclose($fichero);
                }
            }

            return $corredores;
        }

        /* Procesa la información de la etapa desde ScraperVuelta y la devuelve */
        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }

    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    /* Se debe configurar el tiempo limite con set_time_limit para evitar el limite de tiempo de PHP para operaciones largas */
    /* Requiere control de excepciones y finally */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        $conexion = null;
        $sentencia = null;

        try {
            $conexion = $this->conectarBaseDatos();

            /* Las clasificaciones dependen de los corredores y de las etapas ya cargados */
            $dorsalesRegistrados = [];
            foreach ($conexion->query("SELECT dorsal FROM corredores") as $fila) {
                $dorsalesRegistrados[(int) $fila["dorsal"]] = true;
            }
            $etapasRegistradas = (int) $conexion->query("SELECT COUNT(*) FROM etapas")->fetch_row()[0];

            if (empty($dorsalesRegistrados) || $etapasRegistradas < $etapa) {
                throw new Exception("Carga primero las etapas (CSV) y los equipos y corredores (JSON).");
            }

            /* Descarga todas las etapas antes de modificar la base de datos para no dejar cargas a medias */
            $datosEtapas = [];
            for ($numero = 1; $numero <= $etapa; $numero++) {
                set_time_limit(120); /* Cada descarga dispone de su propio margen de tiempo */
                $datosEtapas[$numero] = $this->descargarDatosEtapa($numero);
            }

            $conexion->query($this->leerScriptSQL("vaciarClasificacionEtapa.sql"));

            $sentencia = $conexion->prepare($this->leerScriptSQL("insertarClasificacionEtapa.sql"));
            $sentencia->bind_param("iiiiii", $numero, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);

            $cargados = 0;
            $ignorados = 0;
            $etapasSinDatos = [];

            foreach ($datosEtapas as $numero => $corredores) {
                $cargadosEtapa = 0;
                $dorsalesEtapa = [];

                foreach ($corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;

                    /* La etapa sin clasificación publicada llega como un único registro con dorsal 0 */
                    if ($dorsal === 0) {
                        continue;
                    }
                    if (!isset($dorsalesRegistrados[$dorsal]) || isset($dorsalesEtapa[$dorsal])) {
                        $ignorados++;
                        continue;
                    }

                    $dorsalesEtapa[$dorsal] = true;
                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->execute();
                    $cargadosEtapa++;
                }

                if ($cargadosEtapa === 0) {
                    $etapasSinDatos[] = $numero;
                }
                $cargados += $cargadosEtapa;
            }

            $mensaje = "Se han cargado $cargados clasificaciones individuales de las etapas 1 a $etapa.";
            if (!empty($etapasSinDatos)) {
                $mensaje .= " Etapas sin clasificación publicada: " . implode(", ", $etapasSinDatos) . ".";
            }
            if ($ignorados > 0) {
                $mensaje .= " Filas ignoradas por dorsal desconocido o repetido: $ignorados.";
            }

            return $mensaje;
        } catch (mysqli_sql_exception $e) {
            return "Error de MySQL al obtener las clasificaciones: " . $this->describirError($e);
        } catch (Exception $e) {
            return "Error general al obtener las clasificaciones: " . $this->describirError($e);
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    /* Requiere control de excepciones y finally */
    public function obtenerDatosClasificaciones(): array
    {
        $datos = [
            'etapaActual' => 0,
            'infoEtapa'   => '',
            'etapa'       => [],
            'general'     => [],
            'equipos'     => []
        ];
        $conexion = null;

        try {
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($this->leerScriptSQL("consultarUltimaEtapa.sql"));
            $ultimaEtapa = (int) $resultado->fetch_assoc()["ultima"];
            $resultado->free();

            if ($ultimaEtapa === 0) {
                return $datos;
            }

            $datos['etapaActual'] = $ultimaEtapa;
            $datos['infoEtapa'] = $this->obtenerInfoEtapa($conexion, $ultimaEtapa);
            $datos['etapa'] = $this->obtenerClasificacionEtapaIndividual($conexion, $ultimaEtapa);
            $datos['general'] = $this->obtenerClasificacionGeneral($conexion, $ultimaEtapa);
            $datos['equipos'] = $this->obtenerClasificacionEquipos($conexion, $ultimaEtapa);

            return $datos;
        } catch (Exception $e) {
            throw new Exception($this->describirError($e));
        } finally {
            if ($conexion instanceof mysqli) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));

        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $fila = $sentencia->get_result()->fetch_assoc();
        } finally {
            $sentencia->close();
        }

        if ($fila === null) {
            return "";
        }

        $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);

        return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fecha->format("d/m/Y");
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        $clasificacion = [];

        try {
            $sentencia->bind_param("i", $etapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => (int) $fila["posicion"],
                    'dorsal'       => (int) $fila["dorsal"],
                    'ciclista'     => $fila["ciclista"],
                    'nacionalidad' => $fila["nacionalidad"],
                    'equipo'       => $fila["equipo"],
                    'tiempo'       => $fila["tiempo"]
                ];
            }
        } finally {
            $sentencia->close();
        }

        return $clasificacion;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        $clasificacion = [];

        try {
            $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            $posicion = 1;
            while ($fila = $resultado->fetch_assoc()) {
                $clasificacion[] = [
                    'posicion'     => $posicion++,
                    'dorsal'       => (int) $fila["dorsal"],
                    'ciclista'     => $fila["ciclista"],
                    'nacionalidad' => $fila["nacionalidad"],
                    'equipo'       => $fila["equipo"],
                    'tiempo'       => $fila["tiempo_total"]
                ];
            }
        } finally {
            $sentencia->close();
        }

        return $clasificacion;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        $tiemposPorEtapa = [];
        $equipos = [];

        try {
            $sentencia->bind_param("i", $hastaEtapa);
            $sentencia->execute();
            $resultado = $sentencia->get_result();

            while ($fila = $resultado->fetch_assoc()) {
                $idEquipo = (int) $fila["id_equipo"];
                $tiemposPorEtapa[(int) $fila["etapa"]][$idEquipo][] = (int) $fila["tiempo_segundos"];
                $equipos[$idEquipo] = ['codigo_uci' => $fila["codigo_uci"], 'equipo' => $fila["equipo"], 'segundos' => 0];
            }
        } finally {
            $sentencia->close();
        }

        /* En cada etapa solo cuentan los 3 mejores tiempos de cada equipo */
        foreach ($tiemposPorEtapa as $tiemposEquipos) {
            foreach ($tiemposEquipos as $idEquipo => $tiempos) {
                sort($tiempos);
                $equipos[$idEquipo]['segundos'] += array_sum(array_slice($tiempos, 0, 3));
            }
        }

        usort($equipos, static fn(array $a, array $b): int => $a['segundos'] <=> $b['segundos']);

        $clasificacion = [];
        foreach ($equipos as $indice => $equipo) {
            $clasificacion[] = [
                'posicion'   => $indice + 1,
                'codigo_uci' => $equipo['codigo_uci'],
                'equipo'     => $equipo['equipo'],
                'tiempo'     => sprintf(
                    "%02d:%02d:%02d",
                    intdiv($equipo['segundos'], 3600),
                    intdiv($equipo['segundos'] % 3600, 60),
                    $equipo['segundos'] % 60
                )
            ];
        }

        return $clasificacion;
    }

    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
