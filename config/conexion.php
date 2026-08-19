<?php
// config/conexion.php

$host = 'localhost';
$dbname = 'imprenta_sacos_db';
$user = 'root'; // Cambia esto en tu hosting gratuito
$password = ''; // Cambia esto en tu hosting gratuito

try {
    // Configuramos la conexión PDO
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Muestra errores claramente
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arrays asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Mayor seguridad
    ];
    
    $conexion = new PDO($dsn, $user, $password, $opciones);
    //echo("exitosa");
    // echo "Conexión exitosa"; // Descomenta esta línea solo para probar que funciona
    
} catch (PDOException $e) {
    // Si algo falla, detenemos todo y mostramos el error
    die("Error de conexión a la base de datos: " . $e->getMessage());
}
?>