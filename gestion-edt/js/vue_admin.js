document.addEventListener('DOMContentLoaded', function () {

    let demandeActive = null;
    let commentaireOriginal = '';

    // objet contenant les demandes dont le statut a été changé, en attente de validation finale
    const changementsStatuts = {};

    // fonction pour fermer la modale de détail, quand on clique sur un bouton pour changer le statut ou quand on la ferme avec la croix
    function fermerModaleDetail() {
        document.getElementById("modale-detail").classList.remove("modale-active");
        document.querySelector(".avertissement-fermeture").classList.add("cache");
        document.getElementById("textarea-commentaire").value = '';
    }


    // ONGLETS

    const boutonsOnglets = document.querySelectorAll('.onglet');
    const vuesOnglets = document.querySelectorAll('.vue-onglet');

    boutonsOnglets.forEach(function (bouton, index) {
        bouton.addEventListener('click', function () {
            // Retirer l'état actif de tous les boutons
            boutonsOnglets.forEach(function (b) {
                b.classList.remove('actif');
            });

            // Cacher toutes les vues
            vuesOnglets.forEach(function (v) {
                v.classList.remove('actif');
                v.classList.add('cache');
            });

            // Activer le bouton cliqué et afficher la vue correspondante
            bouton.classList.add('actif');
            vuesOnglets[index].classList.remove('cache');
            vuesOnglets[index].classList.add('actif');
        });
    });

    // Activer l'onglet indiqué dans l'URL au chargement (pour onglet gestion quand rechargement de la page après changement dans la bdd)
    const params = new URLSearchParams(window.location.search);
    if (params.get('onglet') === 'gestion') {
        boutonsOnglets[2].click();
    }


    // ONGLET DEMANDES

    // Ouverture de la modale de détail au clic sur une demande de la liste
    document.querySelectorAll(".demande-item").forEach(function(item) {
        item.addEventListener("click", function (e) {
            const dataDemande = e.currentTarget.dataset;
            const modale = document.getElementById("modale-detail");
            const contenu = document.getElementById("contenu-detail");

            // Titre selon le type de demande
            const titres = { 'Modification': 'Modification de cours', 'Ajout': 'Ajout de cours', 'Suppression': 'Suppression de cours' };
            document.getElementById("titre-modale-detail").textContent = titres[dataDemande.type] || 'Détail de la demande';

            // Infos de base communes à tous les types
            let html = `
                <div class="ligne-detail"><span class="label-detail">Demandeur :</span><span class="valeur-detail">${dataDemande.nom.toUpperCase()}, ${dataDemande.prenom}</span></div>
                <div class="ligne-detail"><span class="label-detail">Cours :</span><span class="valeur-detail">${dataDemande.cours}</span></div>
                <div class="ligne-detail"><span class="label-detail">Date :</span><span class="valeur-detail">${dataDemande.date}</span></div>
                <div class="ligne-detail"><span class="label-detail">Horaire :</span><span class="valeur-detail">${dataDemande.heure}</span></div>
                <div class="ligne-detail"><span class="label-detail">Groupe(s) :</span><span class="valeur-detail">${dataDemande.groupes || '—'}</span></div>
                <div class="ligne-detail"><span class="label-detail">Enseignant(s) :</span><span class="valeur-detail">${dataDemande.enseignants || '—'}</span></div>
            `;

            // Champs spécifiques pour les demandes de modification
            if (dataDemande.type === 'Modification') {
                const traductionPrecs = {
                    'creneau': 'Créneau',
                    'salle': 'Salle',
                    'enseignants': 'Enseignant(s)',
                    'groupes': 'Groupe(s)'
                };
                const precs = dataDemande.precisions ? dataDemande.precisions.split(',') : [];
                const typeModifTexte = precs.map(function(p) { return traductionPrecs[p] || p; }).join(', ');

                html += `<div class="ligne-detail"><span class="label-detail">Type de modification :</span><span class="valeur-detail">${typeModifTexte}</span></div>`;

                if (dataDemande.numeroSalle) {
                    html += `<div class="ligne-detail"><span class="label-detail">Salle actuelle :</span><span class="valeur-detail">${dataDemande.numeroSalle}</span></div>`;
                }

                if (precs.includes('creneau') && dataDemande.nouvelleDate) {
                    html += `<div class="ligne-detail"><span class="label-detail">Nouveau créneau :</span><span class="valeur-detail">${dataDemande.nouvelleDate} ${dataDemande.nouvelleHeure}</span></div>`;
                }
            }

            // Salle demandée — pour Modification et Ajout, si elle a été renseignée
            if (dataDemande.type !== 'Suppression' && (dataDemande.numeroSalleDemandee || dataDemande.typeSalle)) {
                const nouvelleSalle = dataDemande.numeroSalleDemandee || dataDemande.typeSalle;
                html += `<div class="ligne-detail"><span class="label-detail">Salle demandée :</span><span class="valeur-detail">${nouvelleSalle}</span></div>`;
            }

            contenu.innerHTML = html;

            // affichage des codes ADE
            document.getElementById("contenu-codes").innerHTML = `
                <div class="ligne-code"><span class="label-code">Code enseignant(s) :</span><span class="valeur-code">${dataDemande.codesEnseignants || '—'}</span></div>
                <div class="ligne-code"><span class="label-code">Code groupe(s) :</span><span class="valeur-code">${dataDemande.codesGroupes || '—'}</span></div>
                <div class="ligne-code"><span class="label-code">Code salle demandée :</span><span class="valeur-code">${dataDemande.codeSalle || '—'}</span></div>
            `;

            // Retenir quelle demande est ouverte pour les boutons valider/en attente
            demandeActive = e.currentTarget;

            // Pré-remplissage du textarea de commentaire :
            // - si l'admin a déjà modifié le statut de cette demande sans sauvegarder, on remet son commentaire en cours
            // - sinon on affiche le commentaire déjà enregistré en BDD (pour ne pas l'écraser accidentellement)
            const divCommentairePrecedent = document.getElementById("commentaire-precedent");
            divCommentairePrecedent.classList.add("cache");
            if (changementsStatuts[dataDemande.id]) {
                document.getElementById("textarea-commentaire").value = changementsStatuts[dataDemande.id].commentaire || '';
            } else {
                document.getElementById("textarea-commentaire").value = dataDemande.commentaire || '';
            }
            // on retient la valeur initiale pour détecter si l'admin a modifié le commentaire sans changer le statut
            commentaireOriginal = document.getElementById("textarea-commentaire").value;

            modale.classList.add("modale-active");
        });
    });

    // Fermeture de la modale — avertissement si un commentaire a été saisi pour ne pas le perdre accidentellement
    document.querySelector(".fermer-modale").addEventListener("click", function() {
        const commentaire = document.getElementById("textarea-commentaire").value.trim();
        const id = demandeActive?.dataset.id;
        const aStatut = changementsStatuts[id]?.statut;

        if (commentaire !== commentaireOriginal && !aStatut) {
            document.querySelector(".avertissement-fermeture").classList.remove("cache");
            return;
        }

        fermerModaleDetail();
    });

    // propose choix de rester ou quitter quand meme
    document.querySelector(".bouton-rester").addEventListener("click", function() {
        document.querySelector(".avertissement-fermeture").classList.add("cache");
    });

    document.querySelector(".bouton-fermer-perte-commentaire").addEventListener("click", function() {
        fermerModaleDetail();
    });

    // passer le statut de la demande à validée (visuellement, que sur l'interface), et
    // ajout dans objet JS pour que PHP le récupère plus tard si validation finale
    // ajoute aussi le commentaire si il y en a eu un
    // modifie aussi les badges si besoin
    document.querySelector(".bouton-valider-demande").addEventListener("click", function () {
        if (!demandeActive) return;
        const id = demandeActive.dataset.id;
        const commentaire = document.getElementById("textarea-commentaire").value.trim();
        changementsStatuts[id] = { statut: 'traitee', commentaire: commentaire };
        const badge = demandeActive.querySelector('.badge');
        badge.className = 'badge statut-traite';
        badge.textContent = 'Validée';
        if (!demandeActive.querySelector('.badge-non-sauvegarde')) {
            const badgeNonSauvegarde = document.createElement('span');
            badgeNonSauvegarde.className = 'badge-non-sauvegarde';
            badgeNonSauvegarde.textContent = 'Non sauvegardé';
            demandeActive.querySelector('.demande-item-statut').appendChild(badgeNonSauvegarde);
        }
        if (commentaire && !demandeActive.querySelector('.badge-mail')) {
            const badgeMail = document.createElement('span');
            badgeMail.className = 'badge-mail';
            badgeMail.textContent = '✉';
            demandeActive.querySelector('.demande-item-statut').appendChild(badgeMail);
        }
        fermerModaleDetail();
    });

    // idem pour en attente
    document.querySelector(".bouton-mettre-en-attente").addEventListener("click", function () {
        if (!demandeActive) return;
        const id = demandeActive.dataset.id;
        const commentaire = document.getElementById("textarea-commentaire").value.trim();
        changementsStatuts[id] = { statut: 'en attente', commentaire: commentaire };
        const badge = demandeActive.querySelector('.badge');
        badge.className = 'badge statut-attente';
        badge.textContent = 'En attente';
        if (!demandeActive.querySelector('.badge-non-sauvegarde')) {
            const badgeNonSauvegarde = document.createElement('span');
            badgeNonSauvegarde.className = 'badge-non-sauvegarde';
            badgeNonSauvegarde.textContent = 'Non sauvegardé';
            demandeActive.querySelector('.demande-item-statut').appendChild(badgeNonSauvegarde);
        }
        if (commentaire && !demandeActive.querySelector('.badge-mail')) {
            const badgeMail = document.createElement('span');
            badgeMail.className = 'badge-mail';
            badgeMail.textContent = '✉';
            demandeActive.querySelector('.demande-item-statut').appendChild(badgeMail);
        }
        fermerModaleDetail();
    });

    // supprimer le commentaire en cours
    document.querySelector(".bouton-supprimer-commentaire").addEventListener("click", function () {
        document.getElementById("textarea-commentaire").value = '';
    });

    // validation finale des changements de statut, envoie en BDD
    // conversion de changementsStatuts en JSON
    document.querySelector(".bouton-validation-finale").addEventListener("click", function () {
        if (Object.keys(changementsStatuts).length === 0) return;

        fetch('traitement_statuts.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(changementsStatuts)
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) window.location.reload();
        });
    });


    // ONGLET GESTION

    // boutons ajouter de l'onglet gestion, pour ajouter une ligne à la bdd, rend visible le formulaire d'ajout
    document.getElementById('bouton-ajouter-enseignant').addEventListener('click', function () {
        document.getElementById('formulaire-ajout-enseignant').classList.toggle('cache');
    });
    document.getElementById('bouton-ajouter-salle').addEventListener('click', function () {
        document.getElementById('formulaire-ajout-salle').classList.toggle('cache');
    });
    document.getElementById('bouton-ajouter-groupe').addEventListener('click', function () {
        document.getElementById('formulaire-ajout-groupe').classList.toggle('cache');
    });

    // Avertissement avant soumission d'un formulaire de gestion si des statuts (premier onglet) non sauvegardés
    document.querySelectorAll('#vue-gestion form').forEach(function(formulaire) {
        formulaire.addEventListener('submit', function(e) {
            if (Object.keys(changementsStatuts).length > 0) {
                const confirmer = confirm("Attention : vous avez des changements de statuts non sauvegardés. Ils seront perdus si vous continuez. Voulez-vous continuer quand même ?");
                if (!confirmer) {
                    e.preventDefault();
                }
            }
        });
    });

    // ajoute écouteur de click sur tous les boutons modifier des lignes en bdd
    // pour chaque bouton modifier du tableau, on récupère le data-id du bouton cliqué
    // sert à afficher/cacher le formulaire de modification correspondant dans la ligne du tableau
    document.querySelectorAll('.bouton-modifier-enseignant').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById(this.dataset.cible).classList.toggle('cache');
        });
    });
    document.querySelectorAll('.bouton-modifier-salle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById(this.dataset.cible).classList.toggle('cache');
        });
    });
    document.querySelectorAll('.bouton-modifier-groupe').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById(this.dataset.cible).classList.toggle('cache');
        });
    });

    // meme principe que bouton modifier
    document.querySelectorAll('.bouton-annuler-modifier').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById(this.dataset.cible).classList.add('cache');
        });
    });

    // annuler l'ajout en cours d'une nouvelle ligne en BDD, vide les champs et cache le formulaire
    document.querySelectorAll('.bouton-annuler-ajout').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('.formulaire-ajout');
            form.querySelectorAll('input:not([type="hidden"])').forEach(function(i) { i.value = ''; });
            form.classList.add('cache');
        });
    });

});