<?php
date_default_timezone_set('America/Mazatlan');

$dsn = 'mysql:host=localhost;dbname=dbtemperaturas323';
$username = 'user23060323';
$password = 'root1234';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

$ema = $_POST["ema"];
$nom = $_POST["nom"];
$pass = bin2hex(random_bytes(8)); // 16 caracteres

try {
    $pdo = new PDO($dsn, $username, $password, $options);

    $stat = $pdo->prepare("SELECT nombre FROM usuarios WHERE email = ?");
    $stat->execute([$ema]);
    
    if($row = $stat->fetch()){
        echo "Correo ya existe. A nombre de: " . $row['nombre']; 
        exit;
    }

    $sql = "INSERT INTO usuarios (id, email, password, nombre) VALUES (Null, :ema, :pass, :nom)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':ema', $ema);
    $stmt->bindParam(':pass', $pass);
    $stmt->bindParam(':nom', $nom);

    if ($stmt->execute()) {
        $stat = $pdo->prepare("SELECT password FROM usuarios WHERE email = ?");
        $stat->execute([$ema]);
        if($row = $stat->fetch()){
            echo "SUCCESS|" . $row['password']; 
            exit;
        }
    } else {
        echo "Error al crear el registro";
    }

} catch (PDOException $e) {
    echo "Error de conexión o consulta: " . $e->getMessage();
}
?>