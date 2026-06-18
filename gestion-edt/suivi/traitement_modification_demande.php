<?php
require_once(__DIR__ . "/../includes/bdd.php");
require_once __DIR__ . '/../vendor/autoload.php';

Use App\TicketRequetes;
Use App\DemandeRequetes;
$ticketReq = new TicketRequetes($pdo);
$demandeReq = new DemandeRequetes($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {

    $id = $_POST['id'];
    $token = $_POST['token'] ?? '';

    // Vérifier que le token correspond bien au ticket lié à cette demande
    if (!$ticketReq->verifierTokenModification($id, $token)) {
        http_response_code(403);
        exit('Accès non autorisé');
    }

    // Récupérer la demande depuis la BDD
    $demande = $demandeReq->findById($id);
    if (!$demande || strtolower($demande['statut']) === 'traitee') {
        http_response_code(403);
        exit('Cette demande ne peut plus être modifiée.');
    }

    $type = strtolower($demande['type_changement']);
    $precisions = $demande['precisions'] ?? '';

    $date       = $_POST['date'] ?? '';
    $heureDebut = $_POST['heure_debut_h'] . ':' . $_POST['heure_debut_m'] . ':00';
    $heureFin   = $_POST['heure_fin_h']   . ':' . $_POST['heure_fin_m']   . ':00';

    function redirectErreurCreneau(string $token, int $id, string $message): never {
        header('Location: modifier_demande.php?id=' . $id . '&token=' . urlencode($token) . '&erreur=' . urlencode($message));
        exit;
    }

    // Validation du créneau
    // ça aurait été bien de le faire pour la soumission des demandes de la vue enseignant aussi, pas critique mais à retenir pour futurs projets
    $dateObj    = new DateTime($date);
    $aujourdhui = new DateTime('today');
    $jourSemaine = (int) $dateObj->format('w'); // 0 = dimanche, 6 = samedi

    if ($dateObj < $aujourdhui) {
        redirectErreurCreneau($token, $id, "La date ne peut pas être dans le passé.");
    }
    if ($jourSemaine === 0) {
        redirectErreurCreneau($token, $id, "Les cours ne sont pas autorisés le dimanche.");
    }
    if ($heureFin <= $heureDebut) {
        redirectErreurCreneau($token, $id, "L'heure de fin doit être après l'heure de début.");
    }
    if ($jourSemaine === 6 && ($heureDebut < '08:00:00' || $heureFin > '12:00:00')) {
        redirectErreurCreneau($token, $id, "Le samedi, les cours sont autorisés uniquement entre 08:00 et 12:00.");
    }

    // Nouveau créneau (seulement si precisions contient 'creneau')
    $nouvelleDate       = null;
    $nouvelleHeureDebut = null;
    $nouvelleHeureFin   = null;
    if ($type === 'modification' && strpos($precisions, 'creneau') !== false) {
        $nouvelleDate       = $_POST['nouvelle_date'];
        $nouvelleHeureDebut = $_POST['nouvelle_heure_debut_h'] . ':' . $_POST['nouvelle_heure_debut_m'] . ':00';
        $nouvelleHeureFin   = $_POST['nouvelle_heure_fin_h']   . ':' . $_POST['nouvelle_heure_fin_m']   . ':00';

        $nouvelleDateObj    = new DateTime($nouvelleDate);
        $nouveauJour        = (int) $nouvelleDateObj->format('w');

        if ($nouvelleDateObj < $aujourdhui) {
            redirectErreurCreneau($token, $id, "La nouvelle date ne peut pas être dans le passé.");
        }
        if ($nouveauJour === 0) {
            redirectErreurCreneau($token, $id, "Les cours ne sont pas autorisés le dimanche.");
        }
        if ($nouvelleHeureFin <= $nouvelleHeureDebut) {
            redirectErreurCreneau($token, $id, "La nouvelle heure de fin doit être après l'heure de début.");
        }
        if ($nouveauJour === 6 && ($nouvelleHeureDebut < '08:00:00' || $nouvelleHeureFin > '12:00:00')) {
            redirectErreurCreneau($token, $id, "Le samedi, les cours sont autorisés uniquement entre 08:00 et 12:00.");
        }
    }

    // Salle (pour ajout, ou si precisions contient 'salle' ou 'creneau' car un changement de créneau implique aussi un changement de salle)
    $salleDemandee = null;
    $typeSalle     = null;
    if ($type === 'ajout' || ($type === 'modification' && (strpos($precisions, 'salle') !== false || strpos($precisions, 'creneau') !== false))) {
        if ($_POST['type-salle'] === 'specifique') {
            $salleDemandee = $_POST['salle-specifique'] ?: null;
        } else {
            $typeSalle = $_POST['type-salle'];
        }
    }

    // Mise à jour de la demande principale
    $demandeReq->modifier($id, $date, $heureDebut, $heureFin, $nouvelleDate, $nouvelleHeureDebut, $nouvelleHeureFin, $salleDemandee, $typeSalle);

    // Mise à jour des groupes
    $demandeReq->remplacerGroupes($id, $_POST['groupes']);


    // Mise à jour des enseignants
    $demandeReq->remplacerEnseignants($id, $_POST['enseignants']);


    header("Location: suivi_demandes.php?token=" . urlencode($token));
    exit;
}
