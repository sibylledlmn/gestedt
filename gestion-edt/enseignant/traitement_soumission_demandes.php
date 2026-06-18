<?php
ini_set('display_errors', 1);
error_reporting(E_ALL); 
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
require_once '../includes/bdd.php';
require_once '../mail/envoyer_mail.php';
header('Content-Type: application/json');

use App\SalleRequetes;
use App\TicketRequetes;
use App\DemandeRequetes;
$ticketReq = new TicketRequetes($pdo);
$demandeReq = new DemandeRequetes($pdo);
$salleReq = new SalleRequetes($pdo);


if (!isset($_SESSION['enseignant'])) {
    echo json_encode(["success" => false, "message" => "Non connecté"]);
    exit();
}

$id_enseignant = $_SESSION['enseignant']['id'];

$demandes = json_decode(file_get_contents('php://input'), true);

if (empty($demandes)) {
    echo json_encode(["success" => false, "message" => "Aucune demande reçue"]);
    exit();
}

// token unique pour le lien de suivi par mail
$token = bin2hex(random_bytes(32));
// Créé le ticket + récupère l'id auto-incrémenté du ticket qu'on vient d'insérer (pour pouvoir le mettre dans chaque modification)
$id_ticket = $ticketReq->inserer($id_enseignant, $token);

if (!$id_ticket) {
    echo json_encode(["success" => false, "message" => "Une erreur est survenue, veuillez réessayer."]);
    exit();
}



// Insertion dans la table demandes

foreach ($demandes as $demande) {
    $id_salle = null;
    if (!empty($demande['salle'])) {
        $id_salle = (int) $demande['salle'];  // le JS envoie l'id de la salle, pas son numéro lisible
    }

    $precisions = !empty($demande['precisions']) ? implode(',', $demande['precisions']) : null;

    $id_salle_actuelle = !empty($demande['salleActuelle']) ? (int) $demande['salleActuelle'] : null;

    $id_modification = $demandeReq->inserer($id_ticket, $demande['type'],
        $precisions,
        $demande['cours'],
        $demande['date'],
        $demande['heureDebut'],
        $demande['heureFin'],
        $demande['nouvelleDate'] ?? null,
        $demande['nouvelleHeureDebut'] ?? null,
        $demande['nouvelleHeureFin'] ?? null,
        $id_salle,
        $demande['typeSalle'] ?? null,
        $id_salle_actuelle);



    if (!empty($demande['groupes'])) {
        foreach ($demande['groupes'] as $id_groupe) {
            $demandeReq->insererGroupe($id_modification, $id_groupe);
        }
    }

    if (!empty($demande['enseignants'])) {
        foreach ($demande['enseignants'] as $id_ens) {
            $demandeReq->insererEnseignant($id_modification, $id_ens);
        }
    }
}

// ==========================
// ENVOI DU MAIL
// ==========================

$enseignant = $_SESSION['enseignant'];
$email = $enseignant['email'];
$nom = $enseignant['prenom'] . " " . $enseignant['nom'];
$mailEnvoye = envoyerMail($email, $nom, $token, $demandes);

// ==========================
// RÉPONSE AU JS
// ==========================
echo json_encode(["success" => true, "token" => $token]);
