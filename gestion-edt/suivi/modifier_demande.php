
<?php
$masquerBoutonDeconnexion = true;

$titrePage = "Modifier une demande";
require_once("../includes/header.php");
require_once("../includes/bdd.php");
require_once __DIR__ . '/../vendor/autoload.php';

use App\DemandeRequetes;
use App\EnseignantRequetes;
use App\GroupeRequetes;
use App\SalleRequetes;

$demandeReq    = new DemandeRequetes($pdo);
$enseignantReq = new EnseignantRequetes($pdo);
$groupeReq     = new GroupeRequetes($pdo);
$salleReq      = new SalleRequetes($pdo);

// Récupération de la demande et des données associées depuis la BDD
$id = $_GET['id'] ?? null;
$token = $_GET['token'] ?? '';
$demande = $demandeReq->findById($id);

$tousEnseignants = $enseignantReq->getTousAvecIndicateurSelection($id);
$enseignants = array_filter($tousEnseignants, function ($e) {
    return $e['selectionne'];
});
$idsEnseignantsSelectionnes = array_column($enseignants, 'id');

$tousGroupes = $groupeReq->getTousAvecIndicateurSelection($id);
$groupes = array_filter($tousGroupes, function ($g) {
    return $g['selectionne'];
});
$idsGroupesSelectionnes = array_column($groupes, 'id');

$salles = $salleReq->getIdNumType();

// Pré-sélection du radio salle : "specifique" si une salle précise avait été demandée, sinon le type (info/td)
$typeSallePrechoisie = !empty($demande['salle_demandee']) ? 'specifique' : strtolower($demande['type_salle_demandee'] ?? 'specifique');

$hDebut = substr($demande['heure_debut'], 0, 5);
$hFin = substr($demande['heure_fin'], 0, 5);
$nHDebut = !empty($demande['nouvelle_heure_debut']) ? substr($demande['nouvelle_heure_debut'], 0, 5) : '';
$nHFin   = !empty($demande['nouvelle_heure_fin'])   ? substr($demande['nouvelle_heure_fin'], 0, 5)   : '';
$hDebutH  = substr($hDebut, 0, 2);
$hDebutM  = substr($hDebut, 3, 2);
$hFinH    = substr($hFin, 0, 2);
$hFinM    = substr($hFin, 3, 2);
$nHDebutH = $nHDebut ? substr($nHDebut, 0, 2) : '08';
$nHDebutM = $nHDebut ? substr($nHDebut, 3, 2) : '00';
$nHFinH   = $nHFin   ? substr($nHFin, 0, 2)   : '08';
$nHFinM   = $nHFin   ? substr($nHFin, 3, 2)   : '00';
$nouvelleDate = $demande['nouvelle_date'] ?? '';
$partiesDate = explode('-', $demande['date']);
$annee = (int)$partiesDate[0];
$moisNum = (int)$partiesDate[1];
$jour = (int)$partiesDate[2];
$jours = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
$mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$dateObj = mktime(12, 0, 0, $moisNum, $jour, $annee);
$dateFormatee = $jours[date('w', $dateObj)] . ' ' . $jour . ' ' . $mois[$moisNum] . ' ' . $annee;

?>

<div class="conteneur">
    <a href="suivi_demandes.php?token=<?= htmlspecialchars($token) ?>" class="lien-retour">← Retour au suivi</a>

    <?php if (!empty($_GET['erreur'])): ?>
        <p class="message-erreur"><?= htmlspecialchars($_GET['erreur']) ?></p>
    <?php endif; ?>

    <h2 class="titre-page">Modifier la demande</h2>
    <p class="sous-titre"><?= htmlspecialchars($demande['nom_cours']) ?> · demande de <?= strtolower($demande['type_changement']) ?> soumise le <?= htmlspecialchars($dateFormatee) ?> </p>

    <div class="grille-modifier">

        <!-- Colonne gauche : affichage en lecture seule de la demande telle qu'elle est en BDD -->
        <div class="colonne-actuelle">
            <p class="label-colonne">Demande actuelle</p>
            <div class="carte-demande">
                <div class="carte-body">
                    <div class="info-item">
                        <span class="info-label">Date</span>
                        <span class="info-valeur"><?= htmlspecialchars($dateFormatee) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Horaire</span>
                        <span class="info-valeur"><?= htmlspecialchars($hDebut) ?> – <?= htmlspecialchars($hFin) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Groupes</span>
                        <span class="info-valeur">
                            <?php foreach ($groupes as $groupe): ?>
                       <?= htmlspecialchars($groupe['nom']) ?>
                        <?php endforeach; ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Enseignants</span>
                        <span class="info-valeur">
                                  <?php foreach ($enseignants as $enseignant): ?>
                                      <?= htmlspecialchars($enseignant['prenom']) ?> <?= htmlspecialchars($enseignant['nom']) ?>
                                  <?php endforeach; ?>
                        </span>
                    </div>
                    <?php if (strtolower($demande['type_changement']) !== 'suppression'): ?>
                        <div class="info-item">
                            <span class="info-label">Salle demandée</span>
                            <span class="info-valeur">
                    <?php
                    if (!empty($demande['numero_salle'])) {
                        echo htmlspecialchars($demande['numero_salle']);
                    } elseif (!empty($demande['type_salle_demandee'])) {
                        echo htmlspecialchars($demande['type_salle_demandee']);
                    } else {
                        echo '-';
                    }
                    ?>
                </span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Colonne droite : formulaire de modification, adapté selon le type de demande (suppression / ajout / modification) -->
        <!-- A penser pour une prochiane fois : les champs date, heures, groupes et enseignants sont répétés dans chaque branche.
            on aurait pu mettre le code dans un fichier commun et les ajouter avec des includes, comme pour la vue enseignant  -->
        <div class="colonne-formulaire">
            <p class="label-colonne">Nouvelles valeurs</p>
            <div class="carte-demande">
                <form method="POST" action="traitement_modification_demande.php">
                    <input type="hidden" name="id" value="<?= $demande['id'] ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

                    <?php if (strtolower($demande['type_changement']) === 'suppression'): ?>
                        <?php $suffixe = 'supprimer'; ?>

                        <span>Nom du cours : <?= htmlspecialchars($demande['nom_cours'])?></span>

                        <label for="date">Date :</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($demande['date']) ?>" required>

                        <label>Heure de début :</label>
                        <div class="selection-horaire">
                            <select class="selection-heure" name="heure_debut_h" required>
                                <?php for ($h = 8; $h <= 17; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hDebutH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_debut_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hDebutM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <label>Heure de fin :</label>
                        <div class="selection-horaire input-heure-fin">
                            <select class="selection-heure" name="heure_fin_h" required>
                                <?php for ($h = 8; $h <= 18; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hFinH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_fin_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hFinM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="cache erreur-creneau"></p>

                        <label>Groupe(s) :</label>
                        <select class="choices-select" name="groupes[]" id="groupes-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousGroupes as $groupe) : ?>
                                <option value="<?= $groupe['id'] ?>" <?= in_array($groupe['id'], $idsGroupesSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($groupe['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un groupe</p>

                        <label>Enseignant(s) :</label>
                        <select class="choices-select" name="enseignants[]" id="enseignants-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousEnseignants as $enseignant) : ?>
                                <option value="<?= $enseignant['id'] ?>" <?= in_array($enseignant['id'], $idsEnseignantsSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($enseignant['nom']) ?> <?= htmlspecialchars($enseignant['prenom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un enseignant</p>

                    <?php elseif (strtolower($demande['type_changement']) === 'ajout'): ?>
                        <?php $suffixe = 'ajouter'; ?>

                        <span>Nom du cours : <?= htmlspecialchars($demande['nom_cours'])?></span>

                        <label for="date">Date :</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($demande['date']) ?>" required>

                        <label>Heure de début :</label>
                        <div class="selection-horaire">
                            <select class="selection-heure" name="heure_debut_h" required>
                                <?php for ($h = 8; $h <= 17; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hDebutH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_debut_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hDebutM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <label>Heure de fin :</label>
                        <div class="selection-horaire input-heure-fin">
                            <select class="selection-heure" name="heure_fin_h" required>
                                <?php for ($h = 8; $h <= 18; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hFinH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_fin_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hFinM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="cache erreur-creneau"></p>

                        <label>Groupe(s) :</label>
                        <select class="choices-select" name="groupes[]" id="groupes-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousGroupes as $groupe) : ?>
                                <option value="<?= $groupe['id'] ?>" <?= in_array($groupe['id'], $idsGroupesSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($groupe['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un groupe</p>

                        <label>Enseignant(s) :</label>
                        <select class="choices-select" name="enseignants[]" id="enseignants-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousEnseignants as $enseignant) : ?>
                                <option value="<?= $enseignant['id'] ?>" <?= in_array($enseignant['id'], $idsEnseignantsSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($enseignant['nom']) ?> <?= htmlspecialchars($enseignant['prenom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un enseignant</p>

                        <p>Type de salle demandée :</p>
                        <label>
                            <input type="radio" name="type-salle" value="specifique" <?= $typeSallePrechoisie === 'specifique' ? 'checked' : '' ?>>
                            Salle spécifique
                        </label>
                        <div class="conteneur-salle-spe">
                            <select name="salle-specifique" class="input-salle-spe choices-select" id="salle-specifique-<?= $suffixe ?>">
                                <option value="">-- Choisir une salle --</option>
                                <?php foreach ($salles as $salle) : ?>
                                    <option value="<?= $salle['id'] ?>" <?= ($demande['salle_demandee'] == $salle['id']) ? 'selected' : '' ?>><?= htmlspecialchars($salle['numero_salle']) ?> — <?= htmlspecialchars($salle['type']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="cache">Veuillez sélectionner une salle</p>
                        </div>
                        <label>
                            <input type="radio" name="type-salle" value="info" <?= $typeSallePrechoisie === 'info' ? 'checked' : '' ?>>
                            Salle Informatique
                        </label>
                        <label>
                            <input type="radio" name="type-salle" value="td" <?= $typeSallePrechoisie === 'td' ? 'checked' : '' ?>>
                            Salle de TD
                        </label>

                    <?php elseif (strtolower($demande['type_changement']) === 'modification'): ?>
                        <?php
                        $suffixe = 'modifier';
                        $precisions = $demande['precisions'] ?? '';
                        $avecCreneau = strpos($precisions, 'creneau') !== false;
                        $avecSalle   = strpos($precisions, 'salle') !== false;
                        ?>

                        <span>Nom du cours : <?= htmlspecialchars($demande['nom_cours'])?></span>
                        <?php if ($precisions): ?>
                            <p class="form-section-titre">Type(s) de modification : <?= htmlspecialchars($precisions) ?></p>
                        <?php endif; ?>

                        <label>Date :</label>
                        <input type="date" name="date" value="<?= htmlspecialchars($demande['date']) ?>" required>

                        <label>Heure de début :</label>
                        <div class="selection-horaire">
                            <select class="selection-heure" name="heure_debut_h" required>
                                <?php for ($h = 8; $h <= 17; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hDebutH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_debut_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hDebutM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <label>Heure de fin :</label>
                        <div class="selection-horaire input-heure-fin">
                            <select class="selection-heure" name="heure_fin_h" required>
                                <?php for ($h = 8; $h <= 18; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $hFinH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="heure_fin_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $hFinM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="cache erreur-creneau"></p>

                        <label>Groupe(s) :</label>
                        <select class="choices-select" name="groupes[]" id="groupes-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousGroupes as $groupe) : ?>
                                <option value="<?= $groupe['id'] ?>" <?= in_array($groupe['id'], $idsGroupesSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($groupe['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un groupe</p>

                        <label>Enseignant(s) :</label>
                        <select class="choices-select" name="enseignants[]" id="enseignants-<?= $suffixe ?>" multiple>
                            <?php foreach ($tousEnseignants as $enseignant) : ?>
                                <option value="<?= $enseignant['id'] ?>" <?= in_array($enseignant['id'], $idsEnseignantsSelectionnes) ? 'selected' : '' ?>><?= htmlspecialchars($enseignant['nom']) ?> <?= htmlspecialchars($enseignant['prenom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="cache">Veuillez sélectionner au moins un enseignant</p>

                            <!-- Nouveau créneau : affiché seulement si la demande inclut un changement de créneau -->
                        <?php if ($avecCreneau): ?>
                        <p class="label-section">Nouveau créneau souhaité</p>
                        <label>Nouvelle date :</label>
                        <input type="date" name="nouvelle_date" value="<?= htmlspecialchars($nouvelleDate) ?>" required>
                        <label>Nouvelle heure de début :</label>
                        <div class="selection-horaire">
                            <select class="selection-heure" name="nouvelle_heure_debut_h" required>
                                <?php for ($h = 8; $h <= 17; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $nHDebutH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="nouvelle_heure_debut_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $nHDebutM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <label>Nouvelle heure de fin :</label>
                        <div class="selection-horaire input-heure-fin-nouvelle">
                            <select class="selection-heure" name="nouvelle_heure_fin_h" required>
                                <?php for ($h = 8; $h <= 18; $h++): $heure = sprintf('%02d', $h); ?>
                                <option value="<?= $heure ?>" <?= $nHFinH === $heure ? 'selected' : '' ?>><?= $heure ?></option>
                                <?php endfor; ?>
                            </select>
                            <span>:</span>
                            <select class="selection-minutes" name="nouvelle_heure_fin_m" required>
                                <?php foreach (['00', '15', '30', '45'] as $m): ?>
                                <option value="<?= $m ?>" <?= $nHFinM === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="cache erreur-creneau erreur-nouveau-creneau"></p>
                        <?php endif; ?>

                        <!-- Salle : affichée si la demande inclut un changement de salle ou de créneau -->
                        <?php if ($avecSalle || $avecCreneau): ?>
                        <p>Nouvelle salle souhaitée :</p>
                        <label>
                            <input type="radio" name="type-salle" value="specifique" <?= $typeSallePrechoisie === 'specifique' ? 'checked' : '' ?>>
                            Salle spécifique
                        </label>
                        <div class="conteneur-salle-spe">
                            <select name="salle-specifique" class="input-salle-spe choices-select" id="salle-specifique-<?= $suffixe ?>">
                                <option value="">-- Choisir une salle --</option>
                                <?php foreach ($salles as $salle) : ?>
                                    <option value="<?= $salle['id'] ?>" <?= ($demande['salle_demandee'] == $salle['id']) ? 'selected' : '' ?>><?= htmlspecialchars($salle['numero_salle']) ?> — <?= htmlspecialchars($salle['type']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="cache">Veuillez sélectionner une salle</p>
                        </div>
                        <label>
                            <input type="radio" name="type-salle" value="info" <?= $typeSallePrechoisie === 'info' ? 'checked' : '' ?>>
                            Salle Informatique
                        </label>
                        <label>
                            <input type="radio" name="type-salle" value="td" <?= $typeSallePrechoisie === 'td' ? 'checked' : '' ?>>
                            Salle de TD
                        </label>
                        <?php endif; ?>

                    <?php endif; ?>

                    <button type="submit" class="bouton-validation-finale">Enregistrer les modifications</button>
                </form>
            </div>
        </div>

    </div>

</div>

<script src="../js/modifier_demande.js"></script>
</body>
</html>