<?php

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/src/validaciones.php';

$estado = $_GET['estado'] ?? '';

// Procesar el formulario cuando se envía (las funciones se llaman aquí)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $cantidad = $_POST['cantidad'] ?? '';

    if ($nombre === '' || $cantidad === '') {
        header('Location: index.php?estado=incompleto');
        exit;
    }

    // Llamada a la función de validación de nombre
    if (!validarNombreProducto($nombre)) {
        header('Location: index.php?estado=nombre_corto');
        exit;
    }

    // Llamada a la función de validación de cantidad
    if (!validarCantidadProducto($cantidad)) {
        header('Location: index.php?estado=cantidad_invalida');
        exit;
    }

    // Si pasa las validaciones, guardar en la base de datos
    $sentencia = $conexion->prepare(
        'INSERT INTO productos (nombre, cantidad)
         VALUES (:nombre, :cantidad)'
    );

    $sentencia->execute([
        'nombre' => $nombre,
        'cantidad' => (int) $cantidad
    ]);

    header('Location: index.php?estado=guardado');
    exit;
}

// Texto escrito en el buscador de productos
$buscar = limpiarBusqueda($_GET['buscar'] ?? '');

// Consultar los productos para mostrarlos en la tabla
if ($buscar !== '') {
    // Buscar por nombre con una consulta preparada
    $consulta = $conexion->prepare(
        "SELECT
            id,
            nombre,
            cantidad,
            fecharegistro
        FROM productos
        WHERE nombre LIKE :patron
        ORDER BY id asc"
    );

    $consulta->execute([
        'patron' => patronBusqueda($buscar)
    ]);
} else {
    $consulta = $conexion->query(
        'SELECT
            id,
            nombre,
            cantidad,
            fecharegistro
        FROM productos
        ORDER BY id asc'
    );
}

$productos = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>INVENTARIO</title>

    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>
    <header class="encabezado">
        <div class="contenido-encabezado">
            <p class="etiqueta">GPDS</p>

            <h1>INVENTARIO</h1>

            <p>
                Registro y consulta de productos
            </p>
        </div>
    </header>

    <main class="contenedor">
        <section class="tarjeta formulario">
            <h2>Registrar producto</h2>

            <p class="descripcion">
                Escriba el nombre del producto y su cantidad.
            </p>

            <?php if ($estado === 'guardado'): ?>
                <div class="mensaje correcto">
                    Producto registrado correctamente.
                </div>
            <?php endif; ?>

            <?php if ($estado === 'incompleto'): ?>
                <div class="mensaje error">
                    Debe completar todos los campos.
                </div>
            <?php endif; ?>

            <?php if ($estado === 'nombre_corto'): ?>
                <div class="mensaje error">
                    El nombre del producto debe tener al menos 3 caracteres.
                </div>
            <?php endif; ?>

            <?php if ($estado === 'cantidad_invalida'): ?>
                <div class="mensaje error">
                    La cantidad debe ser un número mayor a 0.
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">
                <div class="campo">
                    <label for="nombre">
                        Nombre del producto
                    </label>

                    <input
                        type="text"
                        id="nombre"
                        name="nombre"
                        maxlength="100"
                        minlength="3"
                        placeholder="Ejemplo: Café"
                        required
                    >
                </div>

                <div class="campo">
                    <label for="cantidad">
                        Cantidad
                    </label>

                    <input
                        type="number"
                        id="cantidad"
                        name="cantidad"
                        min="1"
                        placeholder="Ejemplo: 10"
                        required
                    >
                </div>

                <button type="submit">
                    Registrar producto
                </button>
            </form>
        </section>

        <section class="tarjeta listado">
            <div class="titulo-listado">
                <div>
                    <h2>Productos registrados</h2>

                    <p class="descripcion">
                        Total: <?php echo count($productos); ?>
                    </p>
                </div>
            </div>

            <form class="buscador" action="index.php" method="GET">
                <label for="buscar">
                    Buscar producto por nombre
                </label>

                <div class="buscador-controles">
                    <input
                        type="search"
                        id="buscar"
                        name="buscar"
                        maxlength="50"
                        placeholder="Ejemplo: galletas"
                        value="<?php echo htmlspecialchars($buscar); ?>"
                    >

                    <button type="submit">
                        Buscar
                    </button>

                    <?php if ($buscar !== ''): ?>
                        <a class="limpiar" href="index.php">
                            Ver todos
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($buscar !== ''): ?>
                <p class="descripcion">
                    Resultados para:
                    <strong><?php echo htmlspecialchars($buscar); ?></strong>
                </p>
            <?php endif; ?>

            <div class="tabla-contenedor">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($productos) === 0): ?>
                            <tr>
                                <td colspan="5" class="sin-registros">
                                    <?php if ($buscar !== ''): ?>
                                        No se encontraron productos con ese nombre.
                                    <?php else: ?>
                                        No hay productos registrados.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($productos as $producto): ?>
                            <tr>
                                <td>
                                    <?php echo $producto['id']; ?>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $producto['nombre']
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo $producto['cantidad']; ?>
                                </td>

                                <td>
                                    <?php if ($producto['cantidad'] > 0): ?>
                                        <span class="estado disponible">
                                            Disponible
                                        </span>
                                    <?php else: ?>
                                        <span class="estado agotado">
                                            Sin existencia
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php
                                    echo $producto['fecharegistro'];
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer>
        U1. Planeación del proceso de desarrollo de software
    </footer>
</body>
</html>
