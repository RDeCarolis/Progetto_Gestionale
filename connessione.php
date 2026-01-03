<?php

// Parametri di connessione
$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "prova";

// Crea connessione
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica connessione
if ($conn->connect_error) {
    die("Connessione al database fallita: " . $conn->connect_error);
}

// Imposta charset UTF-8 completo (utf8mb4 per supporto caratteri speciali)
$conn->set_charset("utf8mb4");

// Imposta SQL_MODE per compatibilità ottimale
$conn->query("SET sql_mode = 'TRADITIONAL'");

// Forza encoding UTF-8 per la sessione
$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

?>

