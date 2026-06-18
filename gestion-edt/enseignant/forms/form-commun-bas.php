<!-- Sélection des groupes concernés par la séance via un système de chips -->
<!-- $suffixe est défini avant l'include pour rendre les ids uniques par type de formulaire -->

<!-- Sélection des groupes concernés par la séance -->
<label>Groupe(s) :</label>
<select class="choices-select" name="groupes[]" id="groupes-<?= $suffixe ?>" multiple>
    <?php foreach ($groupes as $groupe) : ?>
        <option value="<?= $groupe['id'] ?>"><?= htmlspecialchars($groupe['nom']) ?></option>
    <?php endforeach; ?>
</select>
<p class="cache">Veuillez selectionner au moins un groupe</p>

<!-- Sélection des enseignants concernés par la séance -->
<label>Enseignant(s) :</label>
<select class="choices-select" name="enseignants[]" id="enseignants-<?= $suffixe ?>" multiple>
    <?php foreach ($enseignants as $enseignant) : ?>
        <option value="<?= $enseignant['id'] ?>"><?= htmlspecialchars($enseignant['nom']) ?> <?= htmlspecialchars($enseignant['prenom']) ?></option>
    <?php endforeach; ?>
</select>
<p class="cache">Veuillez selectionner au moins un enseignant</p>

