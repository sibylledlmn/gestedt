<?php
session_start();

if (!isset($_SESSION['admin'])) {
    header("Location: ../connexion/vue_connexion.php");
    exit();
}

require_once '../includes/bdd.php';
require_once __DIR__ . '/../vendor/autoload.php';

use App\DemandeRequetes;
use App\EnseignantRequetes;
use App\GroupeRequetes;
use App\SalleRequetes;

$demandeReq    = new DemandeRequetes($pdo);
$enseignantReq = new EnseignantRequetes($pdo);
$groupeReq     = new GroupeRequetes($pdo);
$salleReq      = new SalleRequetes($pdo);

$nbDemandes    = $demandeReq->compterEnAttente();
$demandesAdmin = $demandeReq->getEnAttenteAvecEnseignant();

$titrePage = "Interface Administrateur - Gestion EDT";
include '../includes/header.php';

$salles        = $salleReq->getToutesColones();
$enseignants   = $enseignantReq->getToutesColonnes();
$groupes       = $groupeReq->getToutesColonnes();
$groupesParNom = array_column($groupes, 'nom', 'id');


?>

<!-- Contenu principal -->
<div class="conteneur">

    <h2 class="identite-enseignant">Espace Administrateur</h2>

    <!-- Onglets -->
    <nav class="onglets-nav">
        <button class="onglet actif">
            Demandes à traiter
            <span class="compteur-demandes"><?= $nbDemandes ?></span>
        </button>
        <button class="onglet">Historique</button>
        <button class="onglet onglet-gestion">Gestion</button>
    </nav>

    <!-- Demandes à traiter -->
    <div class="vue-onglet actif" id="vue-demandes">

        <div class="liste-demandes-admin" id="liste-demandes">
            <?php if (empty($demandesAdmin)): ?>
                <div class="liste-vide">Aucune demande en attente</div>
            <?php else: ?>

                <?php foreach ($demandesAdmin as $demande): ?>
                    <?php
                    // TYPE (de / d')
                    $type = strtolower($demande['type_changement']);
                    if ($type === 'ajout') {
                        $typeAffiche = "d'ajout";
                    } else {
                        $typeAffiche = "de $type";
                    }

                    // DATE en français
                    $timestamp = strtotime($demande['date']);
                    $jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
                    $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
                    $dateFormatee = $jours[date('w', $timestamp)] . ' ' .
                                    date('d', $timestamp) . ' ' .
                                    $mois[(int)date('m', $timestamp)] . ' ' .
                                    date('Y', $timestamp);

                    // ENSEIGNANTS et GROUPES avec codes ADE
                    $enseignantsDemande = $demandeReq->getEnseignantsAvecCodes($demande['id']);
                    $groupesDemande     = $demandeReq->getGroupesAvecCodes($demande['id']);
                    $nomsEnseignants    = array_map(fn($e) => mb_strtoupper($e['nom'], 'UTF-8') . ', ' . $e['prenom'], $enseignantsDemande);
                    $codesEnseignants   = array_filter(array_map(fn($e) => $e['code_ressource_ade'], $enseignantsDemande));
                    $nomsGroupes        = array_map(fn($g) => $g['nom'], $groupesDemande);
                    $codesGroupes       = $demandeReq->getCodesAdeEffectifsGroupes($demande['id']);

                    // NOUVELLE DATE formatée
                    $nouvelleDateFormatee = '';
                    if (!empty($demande['nouvelle_date'])) {
                        $tsNouvelle = strtotime($demande['nouvelle_date']);
                        $nouvelleDateFormatee = $jours[date('w', $tsNouvelle)] . ' ' .
                                                date('d', $tsNouvelle) . ' ' .
                                                $mois[(int)date('m', $tsNouvelle)] . ' ' .
                                                date('Y', $tsNouvelle);
                    }

                    // Code salle actuelle
                        $codeSalle = '';
                        if (!empty($demande['salle_actuelle'])) {
                            foreach ($salleReq->getToutesColones() as $s) {
                                if ($s['id'] == $demande['salle_actuelle']) {
                                    $codeSalle = $s['code_ressource'];
                                    break;
                                }
                            }
                        }

                    // Numéro de la salle actuelle
                        $numeroSalle = '';
                        if (!empty($demande['salle_actuelle'])) {
                            foreach ($salleReq->getToutesColones() as $s) {
                                if ($s['id'] == $demande['salle_actuelle']) {
                                    $numeroSalle = $s['numero_salle'];
                                    break;
                                }
                            }
                        }

                    // Numéro et code de la salle demandée
                        $numeroSalleDemandee = '';
                        $codeSalleDemandee = '';
                        if (!empty($demande['salle_demandee'])) {
                            foreach ($salleReq->getToutesColones() as $s) {
                                if ($s['id'] == $demande['salle_demandee']) {
                                    $numeroSalleDemandee = $s['numero_salle'];
                                    $codeSalleDemandee = $s['code_ressource'];
                                    break;
                                }
                            }
                        }
                    ?>
                    
                    <div class="demande-item"
                        data-id="<?= $demande['id'] ?>"
                        data-nom="<?= htmlspecialchars($demande['nom']) ?>"
                        data-prenom="<?= htmlspecialchars($demande['prenom']) ?>"
                        data-cours="<?= htmlspecialchars($demande['nom_cours']) ?>"
                        data-date="<?= $dateFormatee ?>"
                        data-heure="<?= substr($demande['heure_debut'],0,5) ?>-<?= substr($demande['heure_fin'],0,5) ?>"
                        data-type="<?= htmlspecialchars($demande['type_changement']) ?>"
                        data-precisions="<?= htmlspecialchars($demande['precisions'] ?? '') ?>"
                        data-nouvelle-date="<?= htmlspecialchars($nouvelleDateFormatee) ?>"
                        data-nouvelle-heure="<?= htmlspecialchars(substr($demande['nouvelle_heure_debut'] ?? '',0,5)) ?>-<?= htmlspecialchars(substr($demande['nouvelle_heure_fin'] ?? '',0,5)) ?>"
                        data-enseignants="<?= htmlspecialchars(implode(' | ', $nomsEnseignants)) ?>"
                        data-codes-enseignants="<?= htmlspecialchars(implode(', ', $codesEnseignants)) ?>"
                        data-groupes="<?= htmlspecialchars(implode(', ', $nomsGroupes)) ?>"
                        data-codes-groupes="<?= htmlspecialchars(implode(', ', $codesGroupes)) ?>"
                        data-type-salle="<?= htmlspecialchars($demande['type_salle_demandee'] ?? '') ?>"
                        data-code-salle="<?= htmlspecialchars($codeSalleDemandee) ?>"
                        data-numero-salle="<?= htmlspecialchars($numeroSalle) ?>"
                        data-numero-salle-demandee="<?= htmlspecialchars($numeroSalleDemandee) ?>"
                        data-commentaire="<?= htmlspecialchars($demande['commentaire_admin'] ?? '') ?>"
                    >
                        <div class="demande-item-contenu">
                            <strong>
                                <?= mb_strtoupper(htmlspecialchars($demande['nom']), 'UTF-8') ?>, <?= htmlspecialchars($demande['prenom']) ?>
                                - Demande <?= $typeAffiche ?>
                            </strong>
                            <div class="demande-item-details">
                                <?= htmlspecialchars($demande['nom_cours']) ?> -
                                <?= $dateFormatee ?>
                                <?= substr($demande['heure_debut'],0,5) ?>-<?= substr($demande['heure_fin'],0,5) ?>
                            </div>
                        </div>

                        <div class="demande-item-statut">
                            <?php
                            $statut = strtolower($demande['statut']);
                            if ($statut === 'nouvelle') {
                                $classeStatut = 'statut-nouvelle';
                                $texteStatut = 'Nouvelle';
                            } elseif ($statut === 'en attente') {
                                $classeStatut = 'statut-attente';
                                $texteStatut = 'En attente';
                            } else {
                                $classeStatut = '';
                                $texteStatut = $demande['statut'];
                            }
                            ?>
                            <span class="badge <?= $classeStatut ?>">
                                <?= $texteStatut ?>
                            </span>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="conteneur-btn-validation-finale">
            <button class="bouton-validation-finale">Valider les changements de statuts</button>
        </div>

    </div>

    <!-- Historique -->
    <div class="vue-onglet cache" id="vue-historique">

        <div class="filtres-historique">
            <select class="filtre-select" id="filtre-type">
                <option value="">Tous les types</option>
                <option value="modification">Modifications</option>
                <option value="ajout">Ajouts</option>
                <option value="suppression">Suppressions</option>
            </select>
        </div>

        <div class="liste-demandes-admin" id="liste-historique">
            <div class="liste-vide">Aucune demande dans l'historique</div>
        </div>

    </div>

    <!-- Gestion -->
    <div class="vue-onglet cache" id="vue-gestion">
        <?php if (isset($_GET['erreur']) && $_GET['erreur'] === 'champs_manquants'): ?>
            <p class="message-erreur">Tous les champs obligatoires doivent être remplis.</p>
        <?php endif; ?>
        <div class="sections-gestion">

            <!-- Section Enseignants -->
            <div class="section-gestion">
                <h3 class="section-gestion-titre">Enseignants</h3>
                <button class="bouton-ajouter-gestion" id="bouton-ajouter-enseignant">Ajouter un enseignant</button>

<!--                Formulaire ajout ligne enseignant dans la BDD-->

                <div class="formulaire-ajout cache" id="formulaire-ajout-enseignant">
                    <form method="POST" action="traitement_gestion.php">
                        <input type="hidden" name="action" value="ajouter_enseignant">
                        <input type="text" name="nom" placeholder="Nom" required>
                        <input type="text" name="prenom" placeholder="Prénom" required>
                        <input type="email" name="email" placeholder="Email" required>
                        <input type="text" name="code" placeholder="Code ADE">
                        <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                        <button type="button" class="bouton-annuler-ajout">Annuler</button>
                    </form>
                </div>


                <div class="tableau-gestion-wrapper">
                    <table class="tableau-gestion" id="table-enseignants">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Prénom</th>
                                <th>Email</th>
                                <th>Code ADE</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($enseignants as $enseignant): ?>
                        <tr>
                            <td><?= htmlspecialchars($enseignant['nom']) ?></td>
                            <td><?= htmlspecialchars($enseignant['prenom']) ?></td>
                            <td><?= htmlspecialchars($enseignant['email']) ?></td>
                            <td><?= htmlspecialchars($enseignant['code_ressource_ade']) ?></td>
                            <td>
                                <button class="bouton-modifier-enseignant bouton-action-modifier" data-cible="modifier-enseignant-<?= $enseignant['id'] ?>">Modifier</button>
                                <form method="POST" action="traitement_gestion.php">
                                    <input type="hidden" name="action" value="supprimer_enseignant">
                                    <input type="hidden" name="id" value="<?= $enseignant['id'] ?>">
                                    <button type="submit" class="bouton-action-supprimer"
                                            onclick="return confirm('Supprimer <?= htmlspecialchars($enseignant['prenom'] . ' ' . $enseignant['nom'], ENT_QUOTES) ?> ? Tous ses tickets et demandes seront également supprimés.');">
                                        Supprimer
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr class="cache" id="modifier-enseignant-<?= $enseignant['id'] ?>">
                            <td colspan="5">
                                <form method="POST" action="traitement_gestion.php">
                                    <input type="hidden" name="action" value="modifier_enseignant">
                                    <input type="hidden" name="id" value="<?= $enseignant['id'] ?>">
                                    <input type="text" name="nom" value="<?= htmlspecialchars($enseignant['nom']) ?>" required>
                                    <input type="text" name="prenom" value="<?= htmlspecialchars($enseignant['prenom']) ?>" required>
                                    <input type="email" name="email" value="<?= htmlspecialchars($enseignant['email']) ?>" required>
                                    <input type="text" name="code" value="<?= htmlspecialchars($enseignant['code_ressource_ade']) ?>">
                                    <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                                    <button type="button" class="bouton-annuler-modifier" data-cible="modifier-enseignant-<?= $enseignant['id'] ?>">Annuler</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Salles -->
            <div class="section-gestion">
                <h3 class="section-gestion-titre">Salles</h3>
                <button class="bouton-ajouter-gestion" id="bouton-ajouter-salle">Ajouter une salle</button>

<!--                Formulaire ajout ligne salle dans la BDD-->

                <div class="formulaire-ajout cache" id="formulaire-ajout-salle">
                    <form method="POST" action="traitement_gestion.php">
                        <input type="hidden" name="action" value="ajouter_salle">
                        <input type="text" name="numero" placeholder="Numéro" required>
                        <input type="text" name="type" placeholder="Type" required>
                        <input type="text" name="code" placeholder="Code ADE">
                        <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                        <button type="button" class="bouton-annuler-ajout">Annuler</button>
                    </form>
                </div>

                <div class="tableau-gestion-wrapper">
                    <table class="tableau-gestion" id="table-salles">
                        <thead>
                            <tr>
                                <th>Numéro</th>
                                <th>Type</th>
                                <th>Code ADE</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($salles as $salle): ?>
                            <tr>
                                <td><?= htmlspecialchars($salle['numero_salle']) ?></td>
                                <td><?= htmlspecialchars($salle['type']) ?></td>
                                <td><?= htmlspecialchars($salle['code_ressource']) ?></td>
                                <td>
                                    <button class="bouton-modifier-salle bouton-action-modifier" data-cible="modifier-salle-<?= $salle['id'] ?>">Modifier</button>
                                    <form method="POST" action="traitement_gestion.php">
                                        <input type="hidden" name="action" value="supprimer_salle">
                                        <input type="hidden" name="id" value="<?= $salle['id'] ?>">
                                        <button type="submit" class="bouton-action-supprimer"
                                                onclick="return confirm('Supprimer la salle <?= htmlspecialchars($salle['numero_salle'], ENT_QUOTES) ?> ?');">
                                            Supprimer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="cache" id="modifier-salle-<?= $salle['id'] ?>">
                                <td colspan="4">
                                    <form method="POST" action="traitement_gestion.php">
                                        <input type="hidden" name="action" value="modifier_salle">
                                        <input type="hidden" name="id" value="<?= $salle['id'] ?>">
                                        <input type="text" name="numero" value="<?= htmlspecialchars($salle['numero_salle']) ?>" required>
                                        <input type="text" name="type" value="<?= htmlspecialchars($salle['type']) ?>" required>
                                        <input type="text" name="code" value="<?= htmlspecialchars($salle['code_ressource']) ?>">
                                        <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                                        <button type="button" class="bouton-annuler-modifier" data-cible="modifier-salle-<?= $salle['id'] ?>">Annuler</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Groupes -->
            <div class="section-gestion">
                <h3 class="section-gestion-titre">Groupes</h3>
                <button class="bouton-ajouter-gestion" id="bouton-ajouter-groupe">Ajouter un groupe</button>


                <!--                Formulaire ajout ligne groupe dans la BDD-->

                <div class="formulaire-ajout cache" id="formulaire-ajout-groupe">
                    <form method="POST" action="traitement_gestion.php">
                        <input type="hidden" name="action" value="ajouter_groupe">
                        <input type="text" name="nom" placeholder="Nom" required>
                        <input type="text" name="code" placeholder="Code ADE">
                        <span>Groupe parent :</span>
                        <select name="groupe_parent_id" id="select-groupe-parent">
                            <option value="">Aucun</option>
                            <?php foreach ($groupes as $g): ?>
                                <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                        <button type="button" class="bouton-annuler-ajout">Annuler</button>
                    </form>
                </div>


                <div class="tableau-gestion-wrapper">
                    <table class="tableau-gestion" id="table-groupes">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Code ADE</th>
                                <th>Parent</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($groupes as $groupe): ?>
                            <tr>
                                <td><?= htmlspecialchars($groupe['nom']) ?></td>
                                <td><?= htmlspecialchars($groupe['code_ressource_ade']) ?></td>
                                <td><?= htmlspecialchars($groupesParNom[$groupe['groupe_parent_id'] ?? ''] ?? '—') ?></td>
                                <td>
                                    <button class="bouton-modifier-groupe bouton-action-modifier" data-cible="modifier-groupe-<?= $groupe['id'] ?>">Modifier</button>
                                    <form method="POST" action="traitement_gestion.php">
                                        <input type="hidden" name="action" value="supprimer_groupe">
                                        <input type="hidden" name="id" value="<?= $groupe['id'] ?>">
                                        <button type="submit" class="bouton-action-supprimer"
                                                onclick="return confirm('Supprimer le groupe <?= htmlspecialchars($groupe['nom'], ENT_QUOTES) ?> ? Les sous-groupes seront détachés.');">
                                            Supprimer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="cache" id="modifier-groupe-<?= $groupe['id'] ?>">
                                <td colspan="4">
                                    <form method="POST" action="traitement_gestion.php">
                                        <input type="hidden" name="action" value="modifier_groupe">
                                        <input type="hidden" name="id" value="<?= $groupe['id'] ?>">
                                        <input type="text" name="nom" value="<?= htmlspecialchars($groupe['nom']) ?>" required>
                                        <input type="text" name="code" value="<?= htmlspecialchars($groupe['code_ressource_ade']) ?>">
                                        <select name="groupe_parent_id">
                                            <option value="">Aucun</option>
                                            <?php foreach ($groupes as $g): ?>
                                                <?php if ($g['id'] !== $groupe['id']): ?>
                                                    <option value="<?= $g['id'] ?>" <?= $g['id'] == $groupe['groupe_parent_id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($g['nom']) ?>
                                                    </option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="bouton-confirmer-ajout">Confirmer</button>
                                        <button type="button" class="bouton-annuler-modifier" data-cible="modifier-groupe-<?= $groupe['id'] ?>">Annuler</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

</div>



<!-- Modale de détail d'une demande -->
<div class="modale" id="modale-detail">
    <div class="modale-contenu">
        <button class="fermer-modale">&times;</button>
        <h2 id="titre-modale-detail">Détail de la demande</h2>

        <!-- Infos de la demande (à injecter) -->
        <div class="section-detail" id="contenu-detail"></div>

        <!-- Codes ressources ADE -->
        <div class="section-codes-ade">
            <h3 class="section-codes-titre">Codes ressources ADE</h3>
            <div id="contenu-codes"></div>
        </div>

        <!-- Commentaire de l'administrateur -->
        <div class="section-commentaire">
            <h3>Commentaire pour l'enseignant</h3>
            <div class="boutons-commentaire">
                <textarea class="textarea-commentaire" id="textarea-commentaire"
                    placeholder="Ajoutez un commentaire (optionnel). Il sera envoyé par mail à l'enseignant."></textarea>
                <div class="actions-commentaire">
                    <button class="bouton-supprimer-commentaire">Supprimer le commentaire</button>
                </div>
            </div>
            <small>Votre commentaire sera enregistré lorsque vous validerez ou mettrez en attente la demande. Un mail sera envoyé à l'enseignant lors de la confirmation finale.</small>
            <div class="commentaire-precedent cache" id="commentaire-precedent">
                <p class="label-commentaire-precedent">Commentaire précédent :</p>
                <p id="texte-commentaire-precedent"></p>
            </div>
        </div>

        <!-- Modifier le statut de la demande -->
        <div class="boutons-modale-detail">
            <button class="bouton bouton-valider-demande">Valider la demande</button>
            <button class="bouton bouton-mettre-en-attente">Mettre en attente</button>
        </div>

        <!-- Avertissement fermeture sans statut -->
        <div class="avertissement-fermeture cache">
            <p>Vous avez ajouté un commentaire sans changer le statut. Il sera perdu si vous fermez.</p>
            <div class="avertissement-fermeture-actions">
                <button class="bouton-rester">Rester</button>
                <button class="bouton-fermer-perte-commentaire">Fermer quand même</button>
            </div>
        </div>
    </div>
</div>




<script src="../js/vue_admin.js"></script>
</body>
</html>