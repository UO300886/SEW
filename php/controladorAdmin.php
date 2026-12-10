<?php
/*
 * Clase ControladorAdmin - Capa de Controlador (LaVuelta2026)
 * 
 * Gestiona las peticiones POST procedentes del panel de administración (admin.php),
 * verifica la autenticación del usuario, delega las operaciones en el modelo (GestorBaseDatos),
 * aplica el patrón Post/Redirect/Get mediante variables de sesión y genera el contenido
 * HTML dinámico de la vista según el estado de la sesión.
 *
 * v1 - B. Cristina Pelayo García-Bustelo
 */


declare(strict_types=1);

require_once 'autenticacion.php';
require_once 'gestorBaseDatos.php';

class ControladorAdmin
{
    private Autenticacion $auth;
    private GestorBaseDatos $gestor;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->auth = new Autenticacion();
        $this->gestor = new GestorBaseDatos();
    }

    /* Punto de entrada principal para procesar cualquier petición POST de admin.php */
    public function procesarPeticion(): void
    {
        if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST["accion"])) {
            $this->redirigir("admin.php");
        }

        $accion = $_POST["accion"];

        /* Acciones públicas de sesión (login / logout) */
        if ($accion === "login") {
            $this->auth->login($_POST["usuario"] ?? "", $_POST["password"] ?? "");
            $this->redirigir("admin.php");
        }

        if ($accion === "logout") {
            $this->auth->logout();
            $this->redirigir("admin.php");
        }

        /* Protección para operaciones de base de datos */
        if (!$this->auth->estaLogueado()) {
            $_SESSION["mensaje"] = "Acceso denegado. Debes iniciar sesión.";
            $this->redirigir("admin.php");
        }

        /* Ejecución de acciones protegidas sobre la base de datos */
        $this->ejecutarAccionProtegida($accion);
    }

    /* Comprueba la acción solicitada e invoca al método correspondiente de Gestor, guarda el resultado en sesión */
    private function ejecutarAccionProtegida(string $accion): void
    {
        switch ($accion) {
            case "crear":
                $_SESSION["mensaje"] = $this->gestor->crearBaseDatos();
                break;

            case "borrar":
                $_SESSION["mensaje"] = $this->gestor->borrarBaseDatos();
                break;

            case "inicializar":
                $_SESSION["mensaje"] = $this->gestor->inicializarBaseDatos();
                break;

            case "cargarJSON":
                $_SESSION["mensaje"] = $this->gestor->cargarJSON();
                break;

            case "cargarCSV":
                $_SESSION["mensaje"] = $this->gestor->cargarCSV();
                break;

            case "cargarXML":
                $_SESSION["mensaje"] = $this->gestor->cargarXML();
                break;

            case "solicitarNumeroEtapa":
                $_SESSION["mostrar_form_etapa"] = true;
                break;

            case "obtenerClasificaciones":
                $numEtapa = filter_input(INPUT_POST, "num_etapa", FILTER_VALIDATE_INT);
                if ($numEtapa === false || $numEtapa === null || $numEtapa < 1 || $numEtapa > 21) {
                    $_SESSION["mensaje"] = "Debes introducir un número de etapa válido (entre 1 y 21).";
                } else {
                    $_SESSION["mensaje"] = $this->gestor->obtenerClasificacionEtapas($numEtapa);
                }
                break;

            default:
                $_SESSION["mensaje"] = "Acción no válida.";
                break;
        }

        $this->redirigir("admin.php");
    }

    /* Centraliza la redirección HTTP y detiene la ejecución del script para volver a admin.php */
    private function redirigir(string $url): void
    {
        header("Location: $url");
        exit();
    }

    /* Genera el HTML de administración para insertar dentro de <main> de admin*/
    public function obtenerContenidoMain(): string
    {
        $html = "<h2>Zona privada de Administración</h2>\n";

        if (!$this->auth->estaLogueado()) {
            $html .= <<<HTML
            <section>
                <h3>Iniciar sesión</h3>
                <form action="controladorAdmin.php" method="post">
                    <p>
                        <label for="usuario">Usuario:</label>
                        <input type="text" id="usuario" name="usuario" required>
                    </p>
                    <p>
                        <label for="password">Contraseña:</label>
                        <input type="password" id="password" name="password" required>
                    </p>
                    <button type="submit" name="accion" value="login">Iniciar sesión</button>
                </form>
            </section>
            HTML;
        } else {
            $usuarioSeguro = htmlspecialchars($_SESSION["usuario"]);
            $html .= <<<HTML
            <section>
                <h3>Usuario registrado: $usuarioSeguro</h3>
                <form action="controladorAdmin.php" method="post">
                    <button type="submit" name="accion" value="logout">Cerrar sesión</button>
                </form>
            </section>

            <section>
                <h3>Operaciones sobre la base de datos</h3>
                <form action="controladorAdmin.php" method="post">
                    <button type="submit" name="accion" value="crear">Crear BD</button>
                    <button type="submit" name="accion" value="borrar">Borrar BD</button>
                    <button type="submit" name="accion" value="inicializar">Reinicializar BD</button>
                </form>
            </section>

            <section>
                <h3>Operaciones de carga de datos en la base de datos</h3>
                <form action="controladorAdmin.php" method="post">
                    <button type="submit" name="accion" value="cargarCSV">Cargar Etapas (CSV)</button>
                    <button type="submit" name="accion" value="cargarJSON">Cargar Equipos y Corredores (JSON)</button>
                    <button type="submit" name="accion" value="cargarXML">Cargar Abandonos (XML)</button>
                    <button type="submit" name="accion" value="solicitarNumeroEtapa">Obtener Clasificación etapas (SCRAPER)</button>
                </form>
            </section>
            HTML;

            if (isset($_SESSION["mostrar_form_etapa"])) {
                unset($_SESSION["mostrar_form_etapa"]);
                $html .= <<<HTML
                <section>
                    <h3>Obtener clasificación hasta la etapa</h3>
                    <p>Nota: El proceso puede tardar varios segundos en función del número de etapa seleccionado. Por favor, espera a que finalice sin recargar la página.</p>
                    <form action="controladorAdmin.php" method="post">
                        <p>
                            <label for="num_etapa">Número de etapa (1 - 21):</label>
                            <input type="number" id="num_etapa" name="num_etapa" min="1" max="21" required>
                        </p>
                        <button type="submit" name="accion" value="obtenerClasificaciones">Cargar clasificaciones</button>
                    </form>
                </section>
                HTML;
            }
        }

        if (isset($_SESSION["mensaje"])) {
            $mensajeSeguro = htmlspecialchars($_SESSION["mensaje"]);
            unset($_SESSION["mensaje"]);
            $html .= <<<HTML
            <section>
                <h3>Mensajes de las acciones</h3>
                <p>$mensajeSeguro</p>
            </section>
            HTML;
        }

        return $html;
    }


}

/* Ejecución al recibir la petición desde el formulario de admin.php */
/* Solo procesamos acciones automáticamente si la petición entra por POST */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $controlador = new ControladorAdmin();
    $controlador->procesarPeticion();
}
