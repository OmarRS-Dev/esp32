<?php

date_default_timezone_set('America/Mazatlan');

$dsn = 'mysql:host=localhost;dbname=dbtemperaturas323';
$username = 'user23060323';
$password = 'root1234';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];
    $lug= $_POST["lugares"];
    $fecha = date("Y-m-d H:i:s");
try {
    $pdo = new PDO($dsn, $username, $password, $options);

     $stat = $pdo->prepare("SELECT nombre FROM lugares WHERE nombre = ?");
     $stat->execute([$lug]);
        while($row = $stat->fetch()){
            echo "ESTE LUGAR YA EXISTE EN LA BASE DE DATOS";
            exit;
        }

   $pdo = new PDO($dsn, $username, $password, $options);
            $sql = "INSERT INTO lugares VALUES (Null, :nombre, 1 , :fechaCreado, :fechaActualizado)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':nombre', $lug);
            $stmt->bindParam(':fechaCreado', $fecha);
            $stmt->bindParam(':fechaActualizado', $fecha);

            if ($stmt->execute()) {
                echo "Registro creado exitosamente";
            } else {
                echo "Error al crear el registro";
            }

            exit;

} catch (PDOException $e) {
    echo "Error de conexión o consulta: " . $e->getMessage();
}
?>