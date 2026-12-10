<?php
/*
 * Clase Autenticacion - Seguridad y Control de Sesión (LaVuelta2026)
 * 
 * Gestiona el inicio y cierre de sesión del administrador del sistema,
 * regenerando el identificador de sesión y almacenando mensajes de estado.
 * 
 * Se utiliza hash y password_verify (para no dejar la pass vista)
 * el hash se ha generado con password_hash("lavuelta2026", PASSWORD_DEFAULT) 
 *
 * v1 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);

class Autenticacion
{
    private const USUARIO_ADMIN = "admin";
    private const PASSWORD_HASH = '$2y$12$As4/qGKqvcfOeAGepd8kpOToZXEcemn5yFeQ3KamNLnWDAPR1yblG';

     /* Valida las credenciales e inicia la sesión del administrador */
    public function login(string $usuario, string $password): void
    {
        $usuario = trim($usuario);
        $password = trim($password);

        if ($usuario === self::USUARIO_ADMIN && password_verify($password, self::PASSWORD_HASH)) {
            session_regenerate_id(true);
            $_SESSION["logueado"] = true;
            $_SESSION["usuario"] = $usuario;
            $_SESSION["mensaje"] = "Autenticación realizada correctamente.";
        } else {
            $_SESSION["mensaje"] = "Usuario o contraseña incorrectos.";
        }
    }

    /* Cierra la sesión actual eliminando los datos del administrador */
    public function logout(): void
    {
        unset($_SESSION["logueado"], $_SESSION["usuario"]);
        $_SESSION["mensaje"] = "Sesión cerrada correctamente.";
    }

    /* Comprueba si existe una sesión de administrador activa */
    public function estaLogueado(): bool
    {
        return isset($_SESSION["logueado"]) && $_SESSION["logueado"] === true;
    }
}
