<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

require_once '../includes/bdd.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../mail/envoyer_mail.php';


use App\DemandeRequetes;
use App\TicketRequetes;

// Récupération des demandes dont le statut a été modifié sur l'interface pour modification réelle en base de donnée
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data) || empty($data)) {
    echo json_encode(['success' => false, 'message' => 'Aucun changement']);
    exit();
}

$statutsValides = ['traitee', 'en attente'];
$demandeReq = new DemandeRequetes($pdo);
$ticketReq  = new TicketRequetes($pdo);

$idsDemandes = [];
$demandesAvecNouveauCommentaire = [];
foreach ($data as $id => $infos) {
    $statut      = $infos['statut'] ?? null;
    $commentaire = !empty($infos['commentaire']) ? $infos['commentaire'] : null;
    // ignore les statuts non reconnus
    if (!in_array($statut, $statutsValides, true)) continue;
    // on récupère l'état actuel de la demande en BDD pour pouvoir comparer les commentaires avant maj
    $demandeActuelle = $demandeReq->findById((int)$id);
    // marquage de la demande pour envoi de mail si le commentaire a été modifié (comparaison avant mise à jour)
    if ($demandeActuelle && $commentaire !== null && $commentaire !== $demandeActuelle['commentaire_admin']) {
        $demandesAvecNouveauCommentaire[] = (int) $id;
    }
    $demandeReq->mettreAJourStatut((int) $id, $statut, $commentaire);
    $idsDemandes[] = (int) $id;
}

foreach ($demandeReq->getIdTickets($idsDemandes) as $id_ticket) {

    // teste si on peut passer le ticket en terminé, revoie true si c'est le cas et que ça a été fait
    $ticketTermine = $ticketReq->mettreAJourStatutSiTermine((int) $id_ticket);

    // Envoi du mail uniquement si le ticket vient de passer terminé
    if ($ticketTermine) {

        $enseignant = $ticketReq->findEnseignantDemandeurParTicket((int) $id_ticket);

        if (!$enseignant) continue;

        // Toutes les demandes du ticket
        $demandesTicket = $demandeReq->findByTicket((int) $id_ticket);

        envoyerMailTicketTermine(
            $enseignant['email'],
            $enseignant['prenom'] . ' ' . $enseignant['nom'],
            $enseignant['token_suivi'],
            $demandesTicket
        );
    }
}

foreach($demandesAvecNouveauCommentaire as $id){
    $enseignant = $ticketReq->findEnseignantDemandeurParModification($id);
    if (!$enseignant) continue;
    $demande = $demandeReq->findById((int)$id);
    envoyerMailCommentaire($enseignant['email'], $enseignant['prenom'] . ' ' . $enseignant['nom'], $enseignant['token_suivi'], $demande, $demande['commentaire_admin']);
}

echo json_encode(['success' => true]);