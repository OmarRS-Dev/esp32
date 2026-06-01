<?php

date_default_timezone_set('America/Mazatlan');

$dsn = 'mysql:host=localhost;dbname=dbtemperaturas323';
$username = 'user23060323';
$password = 'root1234';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];
    $ubi= $_POST["ubicacion"];
    $tem= $_POST["temperatura"];
    $fecha = date("Y-m-d H:i:s");
    $usu= $_POST["usuario"];
    $pas= $_POST["password"];
try {
    $pdo = new PDO($dsn, $username, $password, $options);
    $existeLugar = 0;

     $stat = $pdo->prepare("SELECT id FROM lugares WHERE id = ?");
     $stat->execute([$ubi]);
        while($row = $stat->fetch()){
            $existeLugar = 1;
        }

        if($existeLugar == 0){
            echo "ESE LUGAR NO EXISTE EN LA BASE DE DATOS";
            exit;
        }

    $stat = $pdo->prepare("SELECT nombre FROM usuarios WHERE email = ? AND password = ?");
     $stat->execute([$usu,$pas]);
        while($row = $stat->fetch()){                

            $pdo = new PDO($dsn, $username, $password, $options);
            $sql = "INSERT INTO temperaturas (id, id_lugar, fecha_hora, temperatura) VALUES (Null,  :ubicacion, :fecha, :temperatura)";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':ubicacion', $ubi);
            $stmt->bindParam(':temperatura', $tem);
            $stmt->bindParam(':fecha', $fecha);

            if ($stmt->execute()) {
                echo "Registro creado exitosamente";
            } else {
                echo "Error al crear el registro";
            }

            exit;
        }

    echo "ERROR DE EMAIL O PASSWORD";

} catch (PDOException $e) {
    echo "Error de conexión o consulta: " . $e->getMessage();
}
?>