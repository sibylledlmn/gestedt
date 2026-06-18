<?php
session_start();
header("Content-Type: application/json");

require_once '../includes/bdd.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\AdminRequetes;
use App\EnseignantRequetes;

$adminReq      = new AdminRequetes($pdo);
$enseignantReq = new EnseignantRequetes($pdo);

$identifiant = trim($_POST['identifiant'] ?? ''); 
$password    = $_POST['password'] ?? '';
$type        = $_POST['type'] ?? '';

try {

    $identifiant = trim($_POST['identifiant'] ?? '');
    $type = $_POST['type'] ?? '';

 // ADMIN UNIQUEMENT
if ($type === "admin") {

    $admin = $adminReq->findByPseudo($identifiant);

    if ($admin && $password === $admin['mot_de_passe']) {
        $_SESSION['admin'] = $admin;

        echo json_encode([
            "success" => true,
            "type" => "admin"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Pseudo ou mot de passe incorrect."
        ]);
    }

    exit();
}

// ENSEIGNANT UNIQUEMENT
if ($type === "enseignant") {

    $enseignant = $enseignantReq->findByEmail($identifiant);

    if ($enseignant) {
        $_SESSION['enseignant'] = $enseignant;

        echo json_encode([
            "success" => true,
            "type" => "enseignant"
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Email incorrect."
        ]);
    }

    exit();
}

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur."
    ]);
}