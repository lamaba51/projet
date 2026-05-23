<?php
$host = 'localhost';
$dbname = 'suivi_colis';
$username = 'root'; 
$password = '';     

try {
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur critique de connexion : " . $e->getMessage());
}
?>