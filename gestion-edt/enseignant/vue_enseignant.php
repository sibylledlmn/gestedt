
   <?php
    session_start();

    if (!isset($_SESSION['enseignant'])) {
        header("Location: ../connexion/vue_connexion.php");
        exit();
    }

    $enseignant = $_SESSION['enseignant'];

   require_once '../includes/bdd.php';
   require_once __DIR__ . '/../vendor/autoload.php';

   use App\EnseignantRequetes;
   use App\GroupeRequetes;
   use App\SalleRequetes;

   $enseignantReq = new EnseignantRequetes($pdo);
   $groupeReq     = new GroupeRequetes($pdo);
   $salleReq      = new SalleRequetes($pdo);

   $enseignants = $enseignantReq->getIDNomPrenom();
   $groupes     = $groupeReq->getIdNom();
   $salles      = $salleReq->getIdNumType();

   $titrePage = "Interface Enseignant";
   include '../includes/header.php';

   ?>


    <main>
        <div class="conteneur">

        <p class="identite-enseignant">
            <?= htmlspecialchars($enseignant['nom']) . " " . htmlspecialchars($enseignant['prenom']) ?>
        </p>


        <div class="boutons-action">
            <button class="bouton bouton-modifier">Modifier une séance</button>
            <button class="bouton bouton-ajouter">Ajouter une séance</button>
            <button class="bouton bouton-suppression-cours">Supprimer une séance</button>
        </div>

        <!-- Récapitulatif des demandes -->
        <section class="section-recap-demandes">
            <h2>Récapitulatif de mes demandes :</h2>
            <div class="liste-demandes">
                <div class="liste-vide">Aucune demande pour le moment</div>
            </div>
        </section>

        <!-- Bouton de validation -->
        <div class="conteneur-btn-validation-finale">
            <button class="bouton-validation-finale">Valider mes demandes</button>
        </div>
    </div>
</main>



<!-- Modale Modifier un cours  -->

   <div class="cache" id="modale-modifier">
       <div class="modale-contenu">
           <button class="fermer-modale">&times;</button>
           <h2>Modifier une séance</h2>
           <form>
               <select name="type-modification" required>
                   <option value="">-- Sélectionner --</option>
                   <option value="creneau">Changement de créneau</option>
                   <option value="salle">Changement de salle</option>
                   <option value="autre">Autre</option>
               </select>

               <div id="champ-autre" class="cache">
                    <p class="form-section-titre">Type(s) de modification :</p>
                    <label><input type="checkbox" name="modif-autre[]" value="creneau"> Changement de créneau</label>
                    <label><input type="checkbox" name="modif-autre[]" value="salle"> Changement de salle</label>
                    <label><input type="checkbox" name="modif-autre[]" value="enseignants"> Changement d'enseignant(s)</label>
                    <label><input type="checkbox" name="modif-autre[]" value="groupes"> Changement de groupe(s)</label>
               </div>

               <p class="form-section-titre">Cours à modifier</p>

               <?php
               $suffixe = 'modifier';
               include 'forms/form-commun-haut.php';
               ?>
               <div id="section-nouveau-creneau" class="cache">
                   <p class="form-section-titre">Nouveau créneau</p>
                   <label for="nouvelle-date">Nouvelle date :
                       <input type="date" id="nouvelle-date">
                   </label>
                   <label>Nouvelle heure de début :</label>
                   <div class="selection-horaire input-heure-debut-nouvelle">
                       <select class="selection-heure">
                           <option value="08">08</option><option value="09">09</option><option value="10">10</option>
                           <option value="11">11</option><option value="12">12</option><option value="13">13</option>
                           <option value="14">14</option><option value="15">15</option><option value="16">16</option>
                           <option value="17">17</option>
                       </select>
                       <span>:</span>
                       <select class="selection-minutes">
                           <option value="00">00</option><option value="15">15</option>
                           <option value="30">30</option><option value="45">45</option>
                       </select>
                   </div>
                   <label>Nouvelle heure de fin :</label>
                   <div class="selection-horaire input-heure-fin-nouvelle">
                       <select class="selection-heure">
                           <option value="08">08</option><option value="09">09</option><option value="10">10</option>
                           <option value="11">11</option><option value="12">12</option><option value="13">13</option>
                           <option value="14">14</option><option value="15">15</option><option value="16">16</option>
                           <option value="17">17</option><option value="18">18</option>
                       </select>
                       <span>:</span>
                       <select class="selection-minutes">
                           <option value="00">00</option><option value="15">15</option>
                           <option value="30">30</option><option value="45">45</option>
                       </select>
                   </div>
               </div>

               <?php include 'forms/form-commun-bas.php'; ?>
               <div id="section-salle-modifier">
                   <?php include 'forms/choix-salle.php'; ?>
               </div>
            
               <br>
               <label>Salle actuelle :</label>
                <select name="salle-actuelle" id="salle-actuelle-modifier" class="choices-select" required>
                    <option value="">-- Choisir une salle --</option>
                    <?php foreach ($salles as $salle) : ?>
                        <option value="<?= $salle['id'] ?>"><?= htmlspecialchars($salle['numero_salle']) ?> (<?= htmlspecialchars($salle['type']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="modale-valider" id="valider-modifier">Valider</button>
           </form>
       </div>
   </div>


<!--   MODALE AJOUT DE COURS-->

<div class="cache" id="modale-ajouter">
    <div class="modale-contenu">
                 <button class="fermer-modale">&times;</button>
        <h2>Ajouter une séance</h2>
        <form>
            <?php
            $suffixe = 'ajouter';
            include 'forms/form-commun.php';
            include 'forms/choix-salle.php';
            ?>
                    <button type="submit" class="modale-valider" id="valider-ajouter">Valider</button>

        </form>
    </div>
</div>

<!--   MODALE SUPPRIMER COURS-->

<div class="cache" id="modale-supprimer">
    <div class="modale-contenu">
        <button class="fermer-modale">&times;</button>
        <h2>Supprimer une séance</h2>
        <form id="form-supprimer">
            <?php
            $suffixe = 'supprimer';
            include 'forms/form-commun.php';
            ?>
            <button type="submit" class="modale-valider" id="valider-supprimer">Valider</button>

        </form>
    </div>
</div>

<!-- Modale récapitulative de la demande -->
 <div class="cache" id="modale-detail">
    <div class="modale-contenu">
        <button class="fermer-modale">&times;</button>
        <h2>Détail de la demande</h2>

        <p><strong>Type :</strong> <span id="detail-type"></span></p>
        <p><strong>Cours :</strong> <span id="detail-cours"></span></p>
        <p><strong>Date :</strong> <span id="detail-date"></span></p>
        <p><strong>Horaire :</strong> <span id="detail-horaire"></span></p>
        <p><strong>Groupes :</strong> <span id="detail-groupes"></span></p>
        <p><strong>Enseignants :</strong> <span id="detail-enseignants"></span></p>
        <p><strong>Salle demandée :</strong> <span id="detail-salle"></span></p>

        <div class="modale-contenu-actions">
            <button class="bouton bouton-modifier-demande" id="btn-modifier-demande">Modifier</button>
            <button class="bouton bouton-supprimer" id="btn-supprimer-demande">Supprimer</button>
        </div>
    </div>
</div>


<!-- Modale confirmation de validation -->
<div class="cache" id="modale-confirmation">
    <div class="modale-contenu">
        <button class="fermer-modale">&times;</button>
        <h2>Confirmation</h2>
        <p>Êtes-vous sûr de vouloir valider vos demandes ? Un email de confirmation vous sera envoyé.</p>
        <div class="modale-contenu-actions">
            <button class="bouton bouton-annuler" id="btn-annuler-confirmation">Annuler</button>
            <button class="bouton bouton-confirmer" id="btn-confirmer-validation">Confirmer</button>
        </div>
    </div>
</div>

   <script src="../js/commun.js"></script>
   <script src="../js/vue_enseignant.js"></script>

</body>

</html>

