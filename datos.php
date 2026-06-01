<?php

$conexion = new mysqli("localhost", "user23060323", "root1234", "dbtemperaturas323");

if ($conexion->connect_error) {
    die("Error de conexión");
}

$sql = "SELECT nombre, fecha_hora, temperatura
        FROM temperaturas_vista
        ORDER BY fecha_hora ASC";

$resultado = $conexion->query($sql);

$datos = [];

while ($fila = $resultado->fetch_assoc()) {
    $lugar = $fila['nombre'];

    if (!isset($datos[$lugar])) {
        $datos[$lugar] = [];
    }

    $datos[$lugar][] = [
        "fecha_hora" => $fila['fecha_hora'],
        "temperatura" => $fila['temperatura']
    ];
}

header('Content-Type: application/json');
echo json_encode($datos);

$conexion->close();