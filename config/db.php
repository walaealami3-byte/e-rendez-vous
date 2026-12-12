<?php

$host   = "localhost";
$dbname = "e_rendezvous";
$user   = "root";      
$pass   = "";          

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            // Fait en sorte que les erreurs SQL soient des exceptions PHP (plus facile à déboguer)
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Retourne les résultats sous forme de tableaux associatifs (par nom de colonne)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}