<?php

/**
 * Cerrar sesión del usuario
 * PHP PROCEDURAL
 */
include('config/config.php');

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la sesión
session_destroy();

// Redirigir al login
header('Location: ' . SITE_URL . '/login.php');
exit();
