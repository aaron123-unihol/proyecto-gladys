<?php
// Configuración de conexión para Puerquitos Chuy
$host = "127.0.0.1"; 
$port = "5432"; 
$db   = "puerquitos_chuy";
$user = "postgres"; 
$pass = "aaron"; 

// Configuración de la Zona Horaria (Culiacán/Sinaloa)
date_default_timezone_set('America/Mazatlan');

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db";
    
    // Opciones adicionales para PDO
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en errores
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arreglos asociativos por defecto
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Usa consultas preparadas reales
    ];

    $pdo = new PDO($dsn, $user, $pass, $opciones);
    
    // Forzar codificación UTF8
    $pdo->exec("SET client_encoding TO 'UTF8'");

} catch (PDOException $e) {
    // Si falla la conexión, mostramos un error amigable
    die("<h3>Error de Conexión</h3> No se pudo conectar a la base de datos de Puerquitos Chuy. Verifica que PostgreSQL esté encendido.");
}
?>