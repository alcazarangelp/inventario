<?php
$idSolicitud = bin2hex(random_bytes(8));
$inicioSolicitud = microtime(true);

function registrarEtapa(string $id, string $etapa, float $inicio): void {
    $tiempoMs = round((microtime(true) - $inicio) * 1000, 2);
    $mensaje = date('c')
        . " | solicitud=$id"
        . " | etapa=$etapa"
        . " | transcurrido_ms=$tiempoMs"
        . PHP_EOL;
    error_log(
        $mensaje,
        3,
        'C:/xampp/inventario-logs/eventos.log'
    );
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Etapa 1: recepción de la solicitud
registrarEtapa($idSolicitud, 'recepcion', $inicioSolicitud);

// Obtener los datos del formulario
$nombre = $_POST['nombre'] ?? '';
$cantidad = $_POST['cantidad'] ?? '';

// Comprobar que los datos tengan el tipo esperado
if (!is_string($nombre) || !is_string($cantidad)) {
    header('Location: index.php?estado=incompleto');
    exit;
}

// Eliminar espacios innecesarios
$nombre = trim($nombre);
$cantidad = trim($cantidad);

// Verificar campos vacíos
if ($nombre === '' || $cantidad === '') {
    header('Location: index.php?estado=incompleto');
    exit;
}

// Validar el nombre del producto
if (!validarNombreProducto($nombre)) {
    header('Location: index.php?estado=nombre_invalido');
    exit;
}

// Validar la cantidad
if (!validarCantidadProducto($cantidad)) {
    $mensaje = date('c')
        . " | WARNING | solicitud=$idSolicitud"
        . " | WARNING | Registro rechazado: cantidad invalida"
        . PHP_EOL;

    error_log(
        $mensaje,
        3,
        'C:/xampp/inventario-logs/eventos.log'
    );

    header('Location: index.php?estado=cantidad_invalida'); // o el estado que uses
    exit; // ¡Importante! Evita que continúe e inserte el producto
}

// Etapa 2: validación correcta
registrarEtapa($idSolicitud, 'validacion_correcta', $inicioSolicitud);

// Guardar en la base de datos
$sentencia = $conexion->prepare(
    'INSERT INTO productos (nombre, cantidad)
     VALUES (:nombre, :cantidad)'
);

// Etapa 3: inicio de la inserción
registrarEtapa($idSolicitud, 'inicio_insercion', $inicioSolicitud);

$sentencia->execute([
    'nombre' => $nombre,
    'cantidad' => (int) $cantidad
]);

// Etapa 4: fin de la inserción
registrarEtapa($idSolicitud, 'fin_insercion', $inicioSolicitud);

// Log de éxito (como en las primeras diapositivas)
$mensaje = date('c')
    . " | INFO | solicitud=$idSolicitud"
    . " | INFO | Producto registrado correctamente"
    . PHP_EOL;

error_log(
    $mensaje,
    3,
    'C:/xampp/inventario-logs/eventos.log'
);

// Etapa 5: envío de la redirección
registrarEtapa($idSolicitud, 'envio_redireccion', $inicioSolicitud);

// Regresar al formulario
header('Location: index.php?estado=guardado');
exit;