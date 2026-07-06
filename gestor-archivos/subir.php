<?php
session_start();
require_once __DIR__ . '/GestorArchivos.php';

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['archivo'])) {
    $_SESSION['mensaje'] = 'Solicitud inválida.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: index.php');
    exit;
}

$gestor = new GestorArchivos(__DIR__ . '/uploads');
$resultado = $gestor->subir($_FILES['archivo']);

// Mensaje explícito de guardado exitoso
if ($resultado['success']) {
    $_SESSION['mensaje']      = '¡Archivo guardado correctamente! ' . $resultado['message'];
    $_SESSION['tipo_mensaje'] = 'exito';
} else {
    $_SESSION['mensaje']      = $resultado['message'];
    $_SESSION['tipo_mensaje'] = 'error';
}

header('Location: index.php#listado');
exit;
