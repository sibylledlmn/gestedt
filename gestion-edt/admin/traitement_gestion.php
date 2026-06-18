<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header('Location: ../connexion/vue_connexion.php');
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once '../includes/bdd.php';

use App\EnseignantRequetes;
use App\GroupeRequetes;
use App\SalleRequetes;


$enseignantReq = new EnseignantRequetes($pdo);
$salleReq = new SalleRequetes($pdo);
$groupeReq = new GroupeRequetes($pdo);
$action   = $_POST['action'] ?? '';
$nom      = trim($_POST['nom'] ?? '');
$prenom   = trim($_POST['prenom'] ?? '');
$email    = trim($_POST['email'] ?? '');
$code     = trim($_POST['code'] ?? '');
$id       = $_POST['id'] ?? null;
$parentId = !empty($_POST['groupe_parent_id']) ? $_POST['groupe_parent_id'] : null;
$numero   = trim($_POST['numero'] ?? '');
$type     = trim($_POST['type'] ?? '');

function redirectErreur(): never {
    header('Location: vue_admin.php?erreur=champs_manquants&onglet=gestion');
    exit;
}

if ($action === 'ajouter_enseignant') {
    if (!$nom || !$prenom || !$email || !$code) redirectErreur();
    $enseignantReq->inserer($nom, $prenom, $email, $code);
}

if ($action === 'ajouter_salle') {
    if (!$numero || !$type || !$code) redirectErreur();
    $salleReq->inserer($numero, $type, $code);
}

if ($action === 'ajouter_groupe') {
    $codeObligatoire = !empty($parentId);
    if (!$nom || ($codeObligatoire && !$code)) redirectErreur();
    $groupeReq->inserer($nom, $code ?: null, $parentId);
}

if ($action === 'modifier_enseignant') {
    if (!$id || !$nom || !$prenom || !$email || !$code) redirectErreur();
    $enseignantReq->modifier($id, $nom, $prenom, $email, $code);
}

if ($action === 'modifier_salle') {
    if (!$id || !$numero || !$type || !$code) redirectErreur();
    $salleReq->modifier($id, $numero, $type, $code);
}

if ($action === 'modifier_groupe') {
    $codeObligatoire = !empty($parentId);
    if (!$id || !$nom || ($codeObligatoire && !$code)) redirectErreur();
    $groupeReq->modifier($id, $nom, $code ?: null, $parentId);
}

if ($action === 'supprimer_enseignant') {
    if (!$id) redirectErreur();
    $enseignantReq->supprimer($id);
}

if ($action === 'supprimer_salle') {
    if (!$id) redirectErreur();
    $salleReq->supprimer($id);
}

if ($action === 'supprimer_groupe') {
    if (!$id) redirectErreur();
    $groupeReq->supprimer($id);
}

header('Location: vue_admin.php?onglet=gestion');
exit;
