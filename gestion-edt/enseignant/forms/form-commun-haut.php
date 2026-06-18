<!-- Champs communs à tous les formulaires : nom du cours, date, horaires -->


<label for="nom-cours">Nom du cours:</label>
<input type="text" name="nom-cours" required>

<label for="date">Date :</label>
<input type="date" name="date" required>

<!-- Inclusion du composant de choix d'horaire (heures début/fin) -->
<?php include 'choix-horaire.php'; ?>