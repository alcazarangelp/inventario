
<?php
$idSolicitud = bin2hex(random_bytes(8));
$inicioSolicitud = microtime(true);

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

//Obtener los datos del formulario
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
    . " | WARNING | solicitud= $idSolicitud"
    . " | WARNING | Registro rechazado:cantidad inválida"
    . PHP_EOL;

error_log(
    $mensaje,
    3,
    'C:/xampp/inventario-logs/eventos.log'
);
}

// Guardar en la base de datos
$sentencia = $conexion->prepare(
    'INSERT INTO productos (nombre, cantidad)
     VALUES (:nombre, :cantidad)'
);

$sentencia->execute([
    'nombre' => $nombre,
    'cantidad' => (int) $cantidad
]);
$mensaje = date('c')
    . " | INFO | solicitud= $idSolicitud"
    . " | INFO | Producto registrado correctamente"
    . PHP_EOL;
error_log(
    $mensaje,
    3,
    'C:/xampp/inventario-logs/eventos.log'
);

// Regresar al formulario
header('Location: index.php?estado=guardado');
exit;
