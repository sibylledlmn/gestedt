<p style="margin-bottom: 0.5rem">Type de salle demandée :</p>

<label style="display: block; margin-bottom: 0.4rem">
    <input type="radio" name="type-salle" value="specifique" checked>
    Salle spécifique
</label>

<!-- Input avec autocomplétion alimentée depuis la table salles de la BDD -->
<!-- Visible uniquement quand "Salle spécifique" est sélectionné -->
<div class="conteneur-salle-spe">
<select name="salle-specifique" class="input-salle-spe choices-select" id="salle-specifique-<?= $suffixe ?>">
    <option value="">-- Choisir une salle --</option>
    <?php foreach ($salles as $salle) : ?>
        <option value="<?= $salle['id'] ?>"><?= htmlspecialchars($salle['numero_salle']) ?> — <?= htmlspecialchars($salle['type']) ?></option>
    <?php endforeach; ?>
</select>
<p class="cache">Veuillez sélectionner une salle</p>
</div>


<label style="display: block; margin-bottom: 0.4rem">
    <input type="radio" name="type-salle" value="info">
    Salle Informatique
</label>

<label style="display: block; margin-bottom: 0.4rem">
    <input type="radio" name="type-salle" value="td">
    Salle de TD
</label>