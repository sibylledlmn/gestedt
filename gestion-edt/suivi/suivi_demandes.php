
<?php


$titrePage = "Suivre mes demandes";
$masquerBoutonDeconnexion = true;

require_once("../includes/header.php");
require_once("../includes/bdd.php");
require_once __DIR__ . '/../vendor/autoload.php';

use App\DemandeRequetes;
use App\TicketRequetes;
$demandeReq = new DemandeRequetes($pdo);
$ticketReq = new TicketRequetes($pdo);


// Récupération du token depuis l'URL
$token = $_GET['token'] ?? '';
if (empty($token)) {
    die("Lien invalide ou expiré.");
}

// Récupération du ticket et de l'enseignant via le token
$ticket = $ticketReq->findByToken($token);

if (!$ticket) {
    die("Aucun ticket trouvé pour ce lien.");
}

// Récupération des demandes liées au ticket
$demandes = $demandeReq->findByTicket($ticket['id']);

?>

<div class="conteneur">

    <!-- NOM ET PRÉNOM DE L'ENSEIGNANT -->
    <h2 class="titre-page">Bonjour, <strong><?= htmlspecialchars($ticket['nom'] . ' ' . $ticket['prenom']) ?></strong></h2>

    <!-- DATE DE SOUMISSION DU TICKET + NOMBRE DE DEMANDES -->
    <?php
    $jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
    $mois  = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $tsCreation = strtotime($ticket['date_creation']);
    $dateCreationFormatee = $jours[date('w', $tsCreation)] . ' ' . date('d', $tsCreation) . ' ' . $mois[(int)date('m', $tsCreation)] . ' ' . date('Y', $tsCreation);
    ?>
    <p class="sous-titre">
        Demandes soumises le <?= $dateCreationFormatee ?> · <?= count($demandes) ?> <?= count($demandes) > 1 ? 'demandes' : 'demande' ?>
    </p>

    <?php if (empty($demandes)): ?>
        <p class="aucune-demande">Aucune demande.</p>
    <?php else: ?>
        <?php foreach ($demandes as $demande): ?>

            <?php
            // ----- Formatage date et heures -----
            $tsDate = strtotime($demande['date']);
            $dateFormatee = $jours[date('w', $tsDate)] . ' ' . date('d', $tsDate) . ' ' . $mois[(int)date('m', $tsDate)] . ' ' . date('Y', $tsDate);
            $hDebut = substr($demande['heure_debut'], 0, 5);
            $hFin   = substr($demande['heure_fin'], 0, 5);

            // ----- Type de demande -----
            $precisions = $demande['precisions'] ?? '';
            switch (strtolower($demande['type_changement'])) {
                case 'suppression':
                    $classeType = "badge-suppression";
                    $texteType = "Suppression";
                    break;
                case 'ajout':
                    $classeType = "badge-ajout";
                    $texteType = "Ajout";
                    break;
                case 'modification':
                    $classeType = "badge-modification";
                    $texteType = "Modification" . ($precisions ? " ($precisions)" : "");
                    break;
                default:
                    $classeType = "";
                    $texteType = "Inconnu";
            }

            // ----- Statut -----
            if (strtolower($demande['statut']) === 'traitee') {
                $classeStatut = "statut-traite";
                $texteStatut = "Traité";
                $classeCommentaire = "commentaire-traite";
            } else {
                $classeStatut = "statut-attente";
                $texteStatut = "En attente";
                $classeCommentaire = "commentaire-attente";
            }
            ?>

            <div class="carte-demande">

                <div class="carte-header">
                    <div class="carte-type">
                        <span class="badge-type <?= $classeType ?>"><?= $texteType ?></span>
                        <span class="cours-nom"><?= htmlspecialchars($demande['nom_cours']) ?></span>
                    </div>
                    <span class="badge-statut <?= $classeStatut ?>"><?= $texteStatut ?></span>
                </div>

                <?php
                $enseignants = $demandeReq->getEnseignantsAvecCodes($demande['id']);
                $groupes     = $demandeReq->getGroupesAvecCodes($demande['id']);
                ?>
                <div class="carte-body">
                    <div class="info-item">
                        <span class="info-label">Date</span>
                        <span class="info-valeur"><?= $dateFormatee ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Horaire</span>
                        <span class="info-valeur"><?= $hDebut ?> – <?= $hFin ?></span>
                    </div>
                    <?php if (!empty($demande['nouvelle_date']) || !empty($demande['nouvelle_heure_debut'])): ?>
                    <div class="info-item">
                        <span class="info-label">Nouveau créneau</span>
                        <span class="info-valeur">
                            <?php
                            if (!empty($demande['nouvelle_date'])) {
                                $tsNouvDate = strtotime($demande['nouvelle_date']);
                                echo $jours[date('w', $tsNouvDate)] . ' ' . date('d', $tsNouvDate) . ' ' . $mois[(int)date('m', $tsNouvDate)] . ' ' . date('Y', $tsNouvDate);
                            }
                            if (!empty($demande['nouvelle_heure_debut']) && !empty($demande['nouvelle_heure_fin'])) {
                                $nhDebut = substr($demande['nouvelle_heure_debut'], 0, 5);
                                $nhFin   = substr($demande['nouvelle_heure_fin'], 0, 5);
                                echo (!empty($demande['nouvelle_date']) ? ', ' : '') . $nhDebut . ' – ' . $nhFin;
                            }
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($demande['numero_salle_actuelle'])): ?>
                    <div class="info-item">
                        <span class="info-label">Salle actuelle</span>
                        <span class="info-valeur"><?= htmlspecialchars($demande['numero_salle_actuelle']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($demande['numero_salle']) || !empty($demande['type_salle_demandee'])): ?>
                    <div class="info-item">
                        <span class="info-label">Salle demandée</span>
                        <span class="info-valeur">
                            <?php
                            if (!empty($demande['numero_salle'])) {
                                echo htmlspecialchars($demande['numero_salle']);
                            } else {
                                echo htmlspecialchars($demande['type_salle_demandee']);
                            }
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($groupes)): ?>
                    <div class="info-item">
                        <span class="info-label"><?= count($groupes) > 1 ? 'Groupes' : 'Groupe' ?></span>
                        <span class="info-valeur"><?= htmlspecialchars(implode(', ', array_column($groupes, 'nom'))) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($enseignants)): ?>
                    <div class="info-item">
                        <span class="info-label"><?= count($enseignants) > 1 ? 'Enseignants' : 'Enseignant' ?></span>
                        <span class="info-valeur">
                            <?php
                            $nomsEnseignants = array_map(fn($e) => htmlspecialchars($e['prenom'] . ' ' . $e['nom']), $enseignants);
                            echo implode(', ', $nomsEnseignants);
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="carte-commentaire <?= $classeCommentaire ?>">
                    <div class="commentaire-label">Commentaire de l'administrateur</div>
                    <div class="commentaire-texte">
                        <?= htmlspecialchars($demande['commentaire_admin'] ?? 'Aucun commentaire') ?>
                    </div>
                </div>

                <?php if (strtolower($demande['statut']) !== 'traitee'): ?>
                    <div class="carte-actions">
                        <a href="modifier_demande.php?id=<?= $demande['id'] ?>&token=<?= htmlspecialchars($token) ?>" class="btn-action btn-modifier">Modifier</a>
                        <form method="POST" action="supprimer_demande.php" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $demande['id'] ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                            <button type="submit" class="btn-action btn-annuler"
                                    onclick="return confirm('Voulez-vous vraiment annuler cette demande ?');">
                                ✕ Annuler la demande
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>
    <?php endif; ?>

</div>

</body>
</html>