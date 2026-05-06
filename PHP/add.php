<?php
// 1. Paramètres de connexion basés sur ton SQL
$host = 'localhost';
$db   = 'CyberEDU';
$user = 'webmaster';
$pass = 'Admin123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// 2. CONFIGURATION DU COMPTE ADMIN À CRÉER
$nom      = "Web";
$prenom   = "Master"; // Ajouté car NOT NULL dans ton SQL
$email    = "webmaster@gmail.com";
$password = "Admin123"; // Change-le !

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // On respecte les colonnes : nom, prenom, email, password, role
    $sql = "INSERT INTO users (nom, prenom, email, password, role) VALUES (?, ?, ?, ?, 'admin')";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nom, $prenom, $email, $hash]);
    
    echo "--- SUCCÈS ---<br>";
    echo "Le compte administrateur a été créé avec succès.<br>";
    echo "Identifiant : " . htmlspecialchars($email) . "<br>";
    echo "<b>IMPORTANT : Supprime ce fichier du serveur immédiatement !</b>";
} catch (Exception $e) {
    echo "Erreur lors de la création : " . $e->getMessage();
}
?>