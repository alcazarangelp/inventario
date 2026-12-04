
<?php

function validarNombreProducto(string $nombre): bool
{
    $nombre = trim($nombre);

    return mb_strlen($nombre, 'UTF-8') >= 3
        && mb_strlen($nombre, 'UTF-8') <= 50;
}

function validarCantidadProducto($cantidad): bool
{
    if (!is_int($cantidad) && !is_string($cantidad)) {
        return false;
    }

    return filter_var(
        $cantidad,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) !== false;
}

function limpiarBusqueda($texto): string
{
    if (!is_string($texto)) {
        return '';
    }

    return mb_substr(trim($texto), 0, 50, 'UTF-8');
}

function patronBusqueda(string $texto): string
{
    // Escapar los comodines de LIKE para buscar el texto tal cual
    $texto = str_replace(
        ['\\', '%', '_'],
        ['\\\\', '\\%', '\\_'],
        limpiarBusqueda($texto)
    );

    return '%' . $texto . '%';
}
