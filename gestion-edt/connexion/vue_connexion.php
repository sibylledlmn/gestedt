<?php 
$titrePage = "Connexion";
$masquerBoutonDeconnexion = true;
include '../includes/header.php'; 
?>

<body>

<div class="conteneur">
    <div id="connexion">
        <h2>Connexion</h2>
        
        <div id="selection-type-utilisateur">
            <button class="bouton" id="bouton-enseignant">Enseignant</button>
            <button class="bouton" id="bouton-administrateur">Administrateur</button>
        </div>

        <form class="cache" id="formulaire-email">

            <div>
                <label id="label-identifiant">Adresse email :</label>
                <input type="text" id="identifiant" name="identifiant" placeholder="exemple@univ-lyon1.fr" required>
            </div>
            
            <div id="mot-de-passe" class="cache">
                <label for="password">Mot de passe :</label>
                <input type="password" id="password" placeholder="Votre mot de passe">
            </div>

            <button type="submit" class="bouton-validation-finale">Se connecter</button>
            <button type="button" id="bouton-retour">Retour</button>

            <!-- message AJAX -->
            <p id="message-erreur" style="color:red; margin-top:10px;"></p>

        </form>
    </div>
</div>

<script src="../js/connexion.js"></script>
</body>
</html>