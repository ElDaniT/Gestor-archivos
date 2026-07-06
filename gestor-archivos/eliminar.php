<?php
session_start();
require_once __DIR__ . '/GestorArchivos.php';

// Solo aceptar peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['nombre'])) {
    $_SESSION['mensaje'] = 'Solicitud inválida.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: index.php');
    exit;
}

// Validar token CSRF antes de eliminar nada
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $_SESSION['mensaje'] = 'Token de seguridad inválido. Intenta de nuevo.';
    $_SESSION['tipo_mensaje'] = 'error';
    header('Location: index.php');
    exit;
}

$gestor = new GestorArchivos(__DIR__ . '/uploads');
$resultado = $gestor->eliminar($_POST['nombre']);

$_SESSION['mensaje'] = $resultado['message'];
$_SESSION['tipo_mensaje'] = $resultado['success'] ? 'exito' : 'error';

header('Location: index.php#listado');
exit;
