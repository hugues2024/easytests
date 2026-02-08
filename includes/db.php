<?php

// Paramètres de connexion à la base de données
define('DB_SERVER', 'localhost'); // Généralement 'localhost' si la base est sur le même serveur
define('DB_USERNAME', 'root'); // Remplacez par votre nom d'utilisateur de base de données
define('DB_PASSWORD', ''); // Remplacez par votre mot de passe de base de données
define('DB_NAME', 'easytests'); // Le nom de votre base de données, 'easytests' selon votre fichier SQL

// Tenter de se connecter à la base de données MySQL
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Vérifier la connexion
if($conn === false){
    die("ERREUR : Impossible de se connecter à la base de données. " . mysqli_connect_error());
}

?>


