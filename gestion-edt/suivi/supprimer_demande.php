<?php
require_once(__DIR__ . "/../includes/bdd.php");
require_once __DIR__ . '/../vendor/autoload.php';

use App\DemandeRequetes;
use App\TicketRequetes;

$demandeReq = new DemandeRequetes($pdo);
$ticketReq  = new TicketRequetes($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {

    $id    = $_POST['id'];
    $token = $_POST['token'] ?? '';

    if (!$ticketReq->verifierTokenModification($id, $token)) {
        http_response_code(403);
        exit('Accès non autorisé');
    }

    $demande = $demandeReq->findById($id);
    if (!$demande || strtolower($demande['statut']) === 'traitee') {
        http_response_code(403);
        exit('Cette demande ne peut plus être supprimée.');
    }

    $id_ticket = $demande['id_ticket'];
    $demandeReq->supprimer($id);
    $ticketReq->mettreAJourStatutSiTermine($id_ticket);

    header("Location: suivi_demandes.php?token=" . urlencode($token));
    exit;
}