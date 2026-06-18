
document.addEventListener('DOMContentLoaded', function () {

    // VARIABLES GLOBALES

    // récupération des demandes sauvegardées dans le localStorage, si vide tableau vide
    let demandes = JSON.parse(localStorage.getItem("demandes")) || [];

    // FONCTIONS UTILITAIRES

    function formaterDate(dateStr) {
    const date = new Date(dateStr);
    let dateFormatee = date.toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    return dateFormatee.charAt(0).toUpperCase() + dateFormatee.slice(1);
}

    // Affiche une notification
    function afficherNotification(message, type = 'succes') {
        let notification = document.getElementById('notification');
        if (!notification) {
            notification = document.createElement('div');
            notification.id = 'notification';
            document.body.appendChild(notification);
        }
        clearTimeout(notification._timeout);
        notification.textContent = message;
        notification.className = `notification-visible notification-${type}`;
        notification._timeout = setTimeout(() => notification.classList.remove('notification-visible'), 2500);
    }

    // Active ou désactive le bouton de validation selon si la liste est vide
    function mettreAJourBoutonValidation() {
        const bouton = document.querySelector('.bouton-validation-finale');
        bouton.disabled = demandes.length === 0;
    }

    // Sauvegarde des demandes de modification dans le localStorage
    function sauvegarderLesDemandes() {
        localStorage.setItem('demandes', JSON.stringify(demandes));
    }



    // Vérification de la validité du créneau horaire, selon ces critères :
    // - les champs ne sont pas vides
    // - la date n'est pas dans le passé
    // - pas de cours le dimanche
    // - l'heure de fin est postérieure à l'heure de début
    // - le samedi, cours uniquement entre 08:00 et 12:00
    // Retourne un objet { valide: true } ou { valide: false, message: "..." }
    function validerCreneauHoraire(dateStr, heureDebutStr, heureFinStr) {

        if (!dateStr || !heureDebutStr || !heureFinStr) {
            return { valide: false, message: "Tous les champs sont obligatoires." };
        }

        const date = new Date(dateStr);
        const aujourdHui = new Date();
        // On remet à minuit pour comparer uniquement les dates, pas les heures
        aujourdHui.setHours(0, 0, 0, 0);

        if (date < aujourdHui) {
            return { valide: false, message: "La date ne peut pas être dans le passé." };
        }

        // getDay() retourne 0 pour dimanche, 6 pour samedi
        if (date.getDay() === 0) {
            return { valide: false, message: "Les cours ne sont pas autorisés le dimanche." };
        }

        // On convertit les heures en minutes pour pouvoir les comparer
        const [hDebut, mDebut] = heureDebutStr.split(":").map(Number);
        const [hFin, mFin] = heureFinStr.split(":").map(Number);

        const debutEnMinutes = hDebut * 60 + mDebut;
        const finEnMinutes = hFin * 60 + mFin;

        if (finEnMinutes <= debutEnMinutes) {
            return { valide: false, message: "L'heure de fin doit être après l'heure de début." };
        }

        if (date.getDay() === 6) {
            const debutMatin = 8 * 60;
            const finMatin = 12 * 60;
            if (debutEnMinutes < debutMatin || finEnMinutes > finMatin) {
                return {
                    valide: false,
                    message: "Le samedi, les cours sont autorisés uniquement entre 08:00 et 12:00."
                };
            }
        }

        return { valide: true };
    }

    // Lit l'heure combinée depuis les deux selects de la div qui entoure les select (.selection-heure + .selection-minutes)
    function lireHeure(conteneur, classe) {
        const wrapper = conteneur.querySelector(classe);
        return wrapper.querySelector('.selection-heure').value + ':' + wrapper.querySelector('.selection-minutes').value;
    }

    // Pré-remplit les deux selects de la div qui les entoure à partir d'une chaîne "HH:MM"
    function ecrireHeure(conteneur, classe, valeur) {
        const wrapper = conteneur.querySelector(classe);
        const [h, m] = valeur.split(':');
        const selectHeure = wrapper.querySelector('.selection-heure');
        const selectMinutes = wrapper.querySelector('.selection-minutes');
        selectHeure.value = h;
        selectMinutes.value = m;
        restreindreMinutesSi18h(selectHeure, selectMinutes);
    }

    // Remet la classe cache sur les <p> d'erreur des selects Choices
    function cacherErreursFormulaire(formulaire) {
        formulaire.querySelectorAll('.choices + p, .erreur-creneau').forEach(p => p.classList.add('cache'));
    }

    // vérification qu'au moins un enseignant et groupe ai été choisi
    function validerGroupesEnseignants(formulaire) {
        const groupes = [];
        const groupesNoms = [];
        formulaire.querySelectorAll('select[name="groupes[]"] option:checked').forEach(function(option) {
            groupes.push(option.value);
            groupesNoms.push(option.text);
        });

        const enseignants = [];
        const enseignantsNoms = [];
        formulaire.querySelectorAll('select[name="enseignants[]"] option:checked').forEach(function(option) {
            enseignants.push(option.value);
            enseignantsNoms.push(option.text);
        });

        const selectGroupes = formulaire.querySelector('select[name="groupes[]"]');
        const selectEnseignants = formulaire.querySelector('select[name="enseignants[]"]');

        // Choices.js enveloppe le select dans un div.choices, donc on remonte au wrapper pour trouver le <p>
        const pGroupes = selectGroupes.closest('.choices').nextElementSibling;
        const pEnseignants = selectEnseignants.closest('.choices').nextElementSibling;

        // Affiche ou cache le message d'erreur selon si un groupe est sélectionné
        if (groupes.length === 0) {
            pGroupes.classList.remove('cache');
        } else {
            pGroupes.classList.add('cache');
        }

        // Affiche ou cache le message d'erreur selon si un enseignant est sélectionné
        if (enseignants.length === 0) {
            pEnseignants.classList.remove('cache');
        } else {
            pEnseignants.classList.add('cache');
        }

        const valide = groupes.length > 0 && enseignants.length > 0;
        return { valide, groupes, groupesNoms, enseignants, enseignantsNoms };
    }

    // INITIALISATION

    // Quand "salle spécifique" est coché on affiche l'input de recherche
    // Si on recoche autre chose ce champ disparait et se vide
    document.querySelectorAll('input[name="type-salle"]').forEach(radio => {
        radio.addEventListener('change', function () {
            const modale = this.closest('.modale-contenu');
            const inputSalle = modale.querySelector('.conteneur-salle-spe');
            if (this.value === 'specifique') {
                inputSalle.classList.remove('cache');
                inputSalle.querySelector('.choices + p')?.classList.add('cache');
            } else {
                inputSalle.classList.add('cache');
                inputSalle.value = '';
            }
        });
    });

// Initialisation de Choices.js sur tous les selects — instances stockées par ID pour le pré-remplissage
    const choicesInstances = {};
    document.querySelectorAll('.choices-select').forEach(function(select) {
        choicesInstances[select.id] = new Choices(select, {
            removeItemButton: true,
            placeholder: true,
            placeholderValue: 'Rechercher...',
            noResultsText: 'Aucun résultat',
            noChoicesText: 'Aucun choix disponible',
            itemSelectText: ''
        });
    });

    // Affiche les demandes déjà en mémoire dans le localStorage au chargement de la page
    afficherDemandes();


    // MODALE MODIFIER UNE SEANCE


    const boutonModifier = document.querySelector('.bouton-modifier');
    const modaleModifier = document.getElementById('modale-modifier');
    const formulaireModifier = modaleModifier.querySelector('form');

    // Éléments du formulaire dont on a besoin dans plusieurs endroits
    const selectTypeModif = formulaireModifier.querySelector('select[name="type-modification"]');
    const sectionNouveauCreneau = document.getElementById('section-nouveau-creneau');
    const champAutre = document.getElementById('champ-autre');

    const sectionSalleModifier = document.getElementById('section-salle-modifier');

    // Affiche ou cache les sections selon le type de modification sélectionné dans le select
    selectTypeModif.addEventListener('change', function () {
        const val = this.value;
        sectionNouveauCreneau.classList.toggle('cache', val !== 'creneau');
        champAutre.classList.toggle('cache', val !== 'autre');

        if (val === 'autre') {
            sectionSalleModifier.classList.add('cache');
            // reset des checkboxes
            formulaireModifier.querySelectorAll('input[name="modif-autre[]"]').forEach(cb => {
                cb.checked = false;
            });
        } else {
            sectionSalleModifier.classList.remove('cache');
        }
    });

    // En mode "Autre" : affiche ou cache les sections selon les checkboxes cochées
    formulaireModifier.querySelectorAll('input[name="modif-autre[]"]').forEach(cb => {
        cb.addEventListener('change', function () {
            if (this.value === 'creneau') {
                sectionNouveauCreneau.classList.toggle('cache', !this.checked);
            }
            const creneauCoche = formulaireModifier.querySelector('input[name="modif-autre[]"][value="creneau"]').checked;
            const salleCochee  = formulaireModifier.querySelector('input[name="modif-autre[]"][value="salle"]').checked;
            // La section salle s'affiche si "créneau" ou "salle" est coché
            sectionSalleModifier.classList.toggle('cache', !creneauCoche && !salleCochee);
        });
    });

    formulaireModifier.addEventListener('reset', function () {
        sectionNouveauCreneau.classList.add('cache');
        cacherErreursFormulaire(formulaireModifier);
    });

    // Vide tous les champs du formulaire de modification
    function reinitialiserFormulaireModification() {
        formulaireModifier.reset();
        sectionNouveauCreneau.classList.add('cache');
        sectionSalleModifier.classList.add('cache');
        champAutre.classList.add('cache');
        choicesInstances['groupes-modifier'].removeActiveItems();
        choicesInstances['enseignants-modifier'].removeActiveItems();
        choicesInstances['salle-specifique-modifier'].removeActiveItems();
        choicesInstances['salle-actuelle-modifier'].removeActiveItems();
    }

    // Demande retirée du panier pour être modifiée — restaurée si la croix est cliquée sans soumettre
    let demandeEnCoursDeModification = null;

    modaleModifier.querySelector('.fermer-modale').addEventListener('click', function () {
        if (demandeEnCoursDeModification !== null) {
            demandes.push(demandeEnCoursDeModification);
            demandeEnCoursDeModification = null;
            sauvegarderLesDemandes();
            afficherDemandes();
        }
    });

    // ouverture/fermeture de la modale
    boutonModifier.addEventListener('click', function () {
        if (modaleModifier.classList.contains('modale-active')) {
            cacherErreursFormulaire(formulaireModifier);
        } else {
            // Réinitialiser le formulaire avant d'ouvrir pour une nouvelle demande
            reinitialiserFormulaireModification();
        }
        modaleModifier.classList.toggle("cache");
        modaleModifier.classList.toggle("modale-active");
    });

    formulaireModifier.addEventListener("submit", function (e) {
        e.preventDefault();
        const type = formulaireModifier.querySelector('select[name="type-modification"]').value;

        if (!type) {
            afficherNotification("Veuillez sélectionner un type de modification.", 'erreur');
            return;
        }

        const date = formulaireModifier.querySelector('input[type="date"]').value;
        const nomCours = formulaireModifier.querySelector('input[name="nom-cours"]').value;
        const heureDebut = lireHeure(formulaireModifier, '.input-heure-debut');
        const heureFin = lireHeure(formulaireModifier, '.input-heure-fin');

        const validation = validerCreneauHoraire(date, heureDebut, heureFin);
        const pErreurCreneauMod = formulaireModifier.querySelector('.erreur-creneau');
        if (!validation.valide) {
            pErreurCreneauMod.textContent = validation.message;
            pErreurCreneauMod.classList.remove('cache');
            return;
        }
        pErreurCreneauMod.classList.add('cache');

        let nouvelleDemande;

        if (type === 'creneau') {
            const { valide, groupes, groupesNoms, enseignants, enseignantsNoms } = validerGroupesEnseignants(formulaireModifier);
            if (!valide) return;

            const nouvelleDate = formulaireModifier.querySelector('#nouvelle-date').value;
            if (!nouvelleDate) {
                afficherNotification("Veuillez remplir la nouvelle date.", 'erreur');
                return;
            }
            const nouvelleHeureDebut = lireHeure(sectionNouveauCreneau, '.input-heure-debut-nouvelle');
            const nouvelleHeureFin = lireHeure(sectionNouveauCreneau, '.input-heure-fin-nouvelle');

            // Collecte de la salle même pour un changement de créneau car cela implique un changement de salle
            // le formulaire de modification de la demande contient la salle demandée
            const typeSalleCreneau = formulaireModifier.querySelector('input[name="type-salle"]:checked').value;
            let salleCreneau = null, salleNomCreneau = null, typeSalleValeurCreneau = null;
            if (typeSalleCreneau === 'specifique') {
                const selectSalle = formulaireModifier.querySelector('.input-salle-spe');
                salleCreneau = selectSalle.value || null;
                if (salleCreneau) {
                    salleNomCreneau = selectSalle.options[selectSalle.selectedIndex].text;
                }
            } else if (typeSalleCreneau === 'info') {
                typeSalleValeurCreneau = 'Info';
            } else if (typeSalleCreneau === 'td') {
                typeSalleValeurCreneau = 'TD';
            }

            nouvelleDemande = {
                type: "Modification",
                precisions: ["creneau"],
                cours: nomCours,
                date: date,
                heureDebut: heureDebut,
                heureFin: heureFin,
                nouvelleDate: nouvelleDate,
                nouvelleHeureDebut: nouvelleHeureDebut,
                nouvelleHeureFin: nouvelleHeureFin,
                salle: salleCreneau,
                salleNom: salleNomCreneau,
                typeSalle: typeSalleValeurCreneau,
                groupes: groupes,
                groupesNoms: groupesNoms,
                enseignants: enseignants,
                enseignantsNoms: enseignantsNoms
            };

        } else if (type === 'salle') {
            const { valide, groupes, groupesNoms, enseignants, enseignantsNoms } = validerGroupesEnseignants(formulaireModifier);
            if (!valide) return;

            const typeSalle = formulaireModifier.querySelector('input[name="type-salle"]:checked').value;
            let salle = null, salleNom = null, typeSalleValeur = null;
            const pErreurSalle = formulaireModifier.querySelector('.conteneur-salle-spe .choices + p');

            if (typeSalle === 'specifique') {
                const selectSalle = formulaireModifier.querySelector('.input-salle-spe');
                salle = selectSalle.value;
                if (!salle) {
                    pErreurSalle.classList.remove('cache');
                    return;
                }
                pErreurSalle.classList.add('cache');
                salleNom = selectSalle.options[selectSalle.selectedIndex].text;
            } else if (typeSalle === 'info') {
                typeSalleValeur = 'Info';
            } else if (typeSalle === 'td') {
                typeSalleValeur = 'TD';
            }

            const selectSalleActuelle = formulaireModifier.querySelector('#salle-actuelle-modifier');
            const salleActuelle = selectSalleActuelle ? selectSalleActuelle.value : null;

            nouvelleDemande = {
                type: "Modification",
                precisions: ["salle"],
                cours: nomCours,
                date: date,
                heureDebut: heureDebut,
                heureFin: heureFin,
                groupes: groupes,
                groupesNoms: groupesNoms,
                enseignants: enseignants,
                enseignantsNoms: enseignantsNoms,
                salle: salle,
                salleNom: salleNom,
                typeSalle: typeSalleValeur,
                salleActuelle: salleActuelle || null
            };

        } else if (type === 'autre') {
            const coches = Array.from(formulaireModifier.querySelectorAll('input[name="modif-autre[]"]:checked')).map(cb => cb.value);
            if (coches.length === 0) {
                afficherNotification("Veuillez cocher au moins un type de modification.", 'erreur');
                return;
            }

            const { groupes, groupesNoms, enseignants, enseignantsNoms } = validerGroupesEnseignants(formulaireModifier);

            let nouvelleDate = null, nouvelleHeureDebut = null, nouvelleHeureFin = null;
            if (coches.includes('creneau')) {
                nouvelleDate = formulaireModifier.querySelector('#nouvelle-date').value;
                if (!nouvelleDate) {
                    afficherNotification("Veuillez remplir la nouvelle date.", 'erreur');
                    return;
                }
                nouvelleHeureDebut = lireHeure(sectionNouveauCreneau, '.input-heure-debut-nouvelle');
                nouvelleHeureFin = lireHeure(sectionNouveauCreneau, '.input-heure-fin-nouvelle');
            }

            let salle = null, salleNom = null, typeSalleValeur = null;
            if (coches.includes('salle') || coches.includes('creneau')) {
                const typeSalle = formulaireModifier.querySelector('input[name="type-salle"]:checked').value;
                const pErreurSalle = formulaireModifier.querySelector('.conteneur-salle-spe .choices + p');
                if (typeSalle === 'specifique') {
                    const selectSalle = formulaireModifier.querySelector('.input-salle-spe');
                    salle = selectSalle.value;
                    if (!salle) {
                        pErreurSalle.classList.remove('cache');
                        return;
                    }
                    pErreurSalle.classList.add('cache');
                    salleNom = selectSalle.options[selectSalle.selectedIndex].text;
                } else if (typeSalle === 'info') {
                    typeSalleValeur = 'Info';
                } else if (typeSalle === 'td') {
                    typeSalleValeur = 'TD';
                }
            }

            const selectSalleActuelle = formulaireModifier.querySelector('#salle-actuelle-modifier');
            const salleActuelle = selectSalleActuelle ? selectSalleActuelle.value : null;

            nouvelleDemande = {
                type: "Modification",
                precisions: coches,
                cours: nomCours,
                date: date,
                heureDebut: heureDebut,
                heureFin: heureFin,
                nouvelleDate: nouvelleDate,
                nouvelleHeureDebut: nouvelleHeureDebut,
                nouvelleHeureFin: nouvelleHeureFin,
                salle: salle,
                salleNom: salleNom,
                typeSalle: typeSalleValeur,
                groupes: groupes,
                groupesNoms: groupesNoms,
                enseignants: enseignants,
                enseignantsNoms: enseignantsNoms,
                salleActuelle: salleActuelle || null
            };
        }

        demandeEnCoursDeModification = null;
        demandes.push(nouvelleDemande);
        sauvegarderLesDemandes();
        afficherDemandes();
        afficherNotification("Demande enregistrée avec succès");
        reinitialiserFormulaireModification();
        modaleModifier.classList.add("cache");
        modaleModifier.classList.remove("modale-active");
    });

// MODALE AJOUTER UNE SEANCE

const boutonAjouter = document.querySelector('.bouton-ajouter');
const modaleAjouter = document.getElementById('modale-ajouter');
const formulaireAjouter = modaleAjouter.querySelector('form');

modaleAjouter.querySelector('.fermer-modale').addEventListener('click', function () {
    if (demandeEnCoursDeModification !== null) {
        demandes.push(demandeEnCoursDeModification);
        demandeEnCoursDeModification = null;
        sauvegarderLesDemandes();
        afficherDemandes();
    }
});

//ouverture/fermeture de la modale
boutonAjouter.addEventListener('click', function(){
    if (modaleAjouter.classList.contains('modale-active')) {
        cacherErreursFormulaire(formulaireAjouter);
    }
    modaleAjouter.classList.toggle("cache");
    modaleAjouter.classList.toggle("modale-active");
})

formulaireAjouter.addEventListener('reset', function () {
    cacherErreursFormulaire(formulaireAjouter);
});

formulaireAjouter.addEventListener('submit', function(event) {
    event.preventDefault();

    // Récupérer les valeurs du formulaire
    const date = formulaireAjouter.querySelector('input[type="date"]').value;
    const nomCours = formulaireAjouter.querySelector('input[name="nom-cours"]').value;

    const heureDebut = lireHeure(formulaireAjouter, '.input-heure-debut');
    const heureFin = lireHeure(formulaireAjouter, '.input-heure-fin');

    const validation = validerCreneauHoraire(date, heureDebut, heureFin);
    const pErreurCreneauAj = formulaireAjouter.querySelector('.erreur-creneau');
    if (!validation.valide) {
        pErreurCreneauAj.textContent = validation.message;
        pErreurCreneauAj.classList.remove('cache');
        return;
    }
    pErreurCreneauAj.classList.add('cache');

    // Récupérer le choix de la salle
    const typeSalle = formulaireAjouter.querySelector('input[name="type-salle"]:checked').value;
    const pErreurSalle = formulaireAjouter.querySelector('.conteneur-salle-spe .choices + p');
    let salle = null;
    let salleNom = null;
    let typeSalleValeur = null;

    if (typeSalle === 'specifique') {
        const selectSalle = formulaireAjouter.querySelector('.input-salle-spe');
        salle = selectSalle.value;
        if (!salle) {
            pErreurSalle.classList.remove('cache');
            return;
        }
        pErreurSalle.classList.add('cache');
        salleNom = selectSalle.options[selectSalle.selectedIndex].text;
    } else if (typeSalle === 'info') {
        typeSalleValeur = 'Info';
    } else if (typeSalle === 'td') {
        typeSalleValeur = 'TD';
    }

    const { valide, groupes, groupesNoms, enseignants, enseignantsNoms } = validerGroupesEnseignants(formulaireAjouter);
    if (!valide) {
        return;
    }

    const nouvelleDemande = {
        type: "Ajout",
        cours: nomCours,
        date: date,
        heureDebut: heureDebut,
        heureFin: heureFin,
        groupes: groupes,
        groupesNoms: groupesNoms,
        enseignants: enseignants,
        enseignantsNoms: enseignantsNoms,
        salle: salle,
        salleNom: salleNom,
        typeSalle: typeSalleValeur
    };

    demandeEnCoursDeModification = null;
    demandes.push(nouvelleDemande);
    sauvegarderLesDemandes();
    afficherDemandes();
    afficherNotification("Demande enregistrée avec succès");

    modaleAjouter.classList.remove("modale-active");
    modaleAjouter.classList.add("cache");

    // Remettre le formulaire à zéro
    formulaireAjouter.reset();
})




 // MODALE SUPPRIMER UNE SEANCE

    const boutonSupprimer = document.querySelector('.bouton-suppression-cours');
    const modaleSupprimer = document.getElementById('modale-supprimer');
    const formulaireSupprimer = modaleSupprimer.querySelector('form');

    modaleSupprimer.querySelector('.fermer-modale').addEventListener('click', function () {
        if (demandeEnCoursDeModification !== null) {
            demandes.push(demandeEnCoursDeModification);
            demandeEnCoursDeModification = null;
            sauvegarderLesDemandes();
            afficherDemandes();
        }
    });

    // Ouvre/ferme la modale
    boutonSupprimer.addEventListener('click', function () {
        if (modaleSupprimer.classList.contains('modale-active')) {
            cacherErreursFormulaire(formulaireSupprimer);
        }
        modaleSupprimer.classList.toggle("cache");
        modaleSupprimer.classList.toggle("modale-active");
    });

    formulaireSupprimer.addEventListener('reset', function () {
        cacherErreursFormulaire(formulaireSupprimer);
    });

    formulaireSupprimer.addEventListener('submit', function (event) {
        event.preventDefault();

        const date = formulaireSupprimer.querySelector('input[type="date"]').value;
        const nomCours = formulaireSupprimer.querySelector('input[name="nom-cours"]').value;


        const heureDebut = lireHeure(formulaireSupprimer, '.input-heure-debut');
        const heureFin = lireHeure(formulaireSupprimer, '.input-heure-fin');

        const validation = validerCreneauHoraire(date, heureDebut, heureFin);
        const pErreurCreneauSup = formulaireSupprimer.querySelector('.erreur-creneau');
        if (!validation.valide) {
            pErreurCreneauSup.textContent = validation.message;
            pErreurCreneauSup.classList.remove('cache');
            return;
        }
        pErreurCreneauSup.classList.add('cache');

        const { valide, groupes, groupesNoms, enseignants, enseignantsNoms } = validerGroupesEnseignants(formulaireSupprimer);
        if (!valide) {
            return;
        }

        // Construit l'objet demande et l'ajoute au panier
        const nouvelleDemande = {
            type: "Suppression",
            cours: nomCours,
            date: date,
            heureDebut: heureDebut,
            heureFin: heureFin,
            groupes: groupes,
            groupesNoms: groupesNoms,
            enseignants: enseignants,
            enseignantsNoms: enseignantsNoms,
            salle: null
        };

        demandeEnCoursDeModification = null;
        demandes.push(nouvelleDemande);
        sauvegarderLesDemandes();
        afficherDemandes();
        afficherNotification("Demande enregistrée avec succès");

        modaleSupprimer.classList.toggle("modale-active");
        modaleSupprimer.classList.toggle("cache");
        formulaireSupprimer.reset();
    });


    // LISTE RECAPITULATIVE DES DEMANDES


function afficherDemandes(){
    mettreAJourBoutonValidation();
    const listeDemandes = document.querySelector('.liste-demandes');
    listeDemandes.innerHTML = '';
    if (demandes.length === 0) {
        listeDemandes.innerHTML = '<div class="liste-vide">Aucune demande pour le moment</div>';
        return;
    }

    demandes.forEach((demande, index) => {
        const div = document.createElement('div');
        div.classList.add('demande-item');
        div.classList.add('type-' + demande.type.toLowerCase());
        div.dataset.index = index;
        // Au clic sur une demande de la liste récapitulative, on ouvre la modale de détail de la demande
        div.addEventListener('click', function () {
            ouvrirModaleDetail(index);
        });
        const ligne1 = document.createElement('div');
        ligne1.classList.add('demande-item-type');
        let labelPrecisions = '';
        if (demande.precisions && demande.precisions.length) {
            labelPrecisions = ' (' + demande.precisions.join(', ') + ')';
        }
        ligne1.textContent = `${demande.type}${labelPrecisions} — ${demande.cours}`;
        const ligne2 = document.createElement('div');
        ligne2.classList.add('demande-item-detail');
        const dateFormatee = formaterDate(demande.date);
        ligne2.textContent = `${dateFormatee} de ${demande.heureDebut} à ${demande.heureFin}`;
        div.appendChild(ligne1);
        div.appendChild(ligne2);

        listeDemandes.appendChild(div);
    });
}

    // MODALE DETAIL D'UNE DEMANDE

    function ouvrirModaleDetail(index) {
        const demande = demandes[index];

        // Remplit les champs de la modale avec les données de la demande
        let labelPrecisionsModaleDetail = '';
        if (demande.precisions && demande.precisions.length) {
            labelPrecisionsModaleDetail = ' (' + demande.precisions.join(', ') + ')';
        }
        document.getElementById("detail-type").textContent = demande.type + labelPrecisionsModaleDetail;
        document.getElementById("detail-cours").textContent = demande.cours;
        document.getElementById("detail-date").textContent = formaterDate(demande.date);
        document.getElementById("detail-horaire").textContent = `${demande.heureDebut} à ${demande.heureFin}`;
        document.getElementById("detail-groupes").textContent = (demande.groupesNoms || []).join(', ');
        document.getElementById("detail-enseignants").textContent = (demande.enseignantsNoms || []).join(', ');

        const ligneSalle = document.getElementById("detail-salle").closest('p');
        // On affiche la salle si elle a été renseignée dans la demande (salle spécifique ou type de salle)
        // On ne se base pas sur les précisions car une demande de créneau peut aussi inclure une salle
        const montrerSalle = demande.salle || demande.typeSalle;
        if (demande.type === 'Suppression' || !montrerSalle) {
            ligneSalle.classList.add('cache');
        } else {
            ligneSalle.classList.remove('cache');
            let affichageSalle;
            if (demande.salleNom) {
                affichageSalle = demande.salleNom;
            } else if (demande.typeSalle === 'Info') {
                affichageSalle = "Salle Informatique";
            } else if (demande.typeSalle === 'TD') {
                affichageSalle = "Salle de TD";
            } else {
                affichageSalle = "Non spécifiée";
            }
            document.getElementById("detail-salle").textContent = affichageSalle;
        }

        const modale = document.getElementById("modale-detail");
        modale.classList.remove("cache");
        modale.classList.add("modale-active");

        // Supprime la demande du panier après confirmation
        document.getElementById("btn-supprimer-demande").onclick = function () {
            if (confirm("Voulez-vous vraiment supprimer cette demande ?")) {
                demandes.splice(index, 1);
                sauvegarderLesDemandes();
                afficherDemandes();
                fermerModaleDetail();
            }
        };

        // Retire la demande du panier et rouvre le formulaire pré-rempli pour la modifier
        document.getElementById("btn-modifier-demande").onclick = function () {
            const demandeAModifier = demandes[index];
            demandes.splice(index, 1);
            sauvegarderLesDemandes();
            afficherDemandes();
            fermerModaleDetail()
            switch (demandeAModifier.type) {
            case "Modification":
                ouvrirFormulaireModification(demandeAModifier);
                break;
            case "Ajout":
                ouvrirFormulaireAjout(demandeAModifier);
                break;
            case "Suppression":
                ouvrirFormulaireSuppression(demandeAModifier);
                break;
        }
    };
    }


    function fermerModaleDetail() {
        const modale = document.getElementById("modale-detail");
        modale.classList.add("cache");
        modale.classList.remove("modale-active");
    }


    document.querySelector("#modale-detail .fermer-modale")
        .addEventListener("click", fermerModaleDetail);


// RÉOUVERTURE DES FORMULAIRES PRÉ-REMPLIS (modification d'une demande du panier)

    function ouvrirFormulaireModification(demande) {

    const modaleModifier = document.getElementById('modale-modifier');
    const formulaire = modaleModifier.querySelector('form');

    formulaire.querySelector('input[name="nom-cours"]').value = demande.cours;
    formulaire.querySelector('input[type="date"]').value = demande.date;
    ecrireHeure(formulaire, '.input-heure-debut', demande.heureDebut);
    ecrireHeure(formulaire, '.input-heure-fin', demande.heureFin);

    const selectGroupes = formulaire.querySelector('select[name="groupes[]"]');
    const choicesGroupesMod = choicesInstances[selectGroupes.id];
    choicesGroupesMod.removeActiveItems();
    choicesGroupesMod.setChoiceByValue(demande.groupes);

    const selectEnseignants = formulaire.querySelector('select[name="enseignants[]"]');
    const choicesEnseignantsMod = choicesInstances[selectEnseignants.id];
    choicesEnseignantsMod.removeActiveItems();
    choicesEnseignantsMod.setChoiceByValue(demande.enseignants);

    const precs = demande.precisions || [];

    // Réinitialiser les sections
    sectionNouveauCreneau.classList.add('cache');
    sectionSalleModifier.classList.add('cache');
    champAutre.classList.add('cache');
    formulaire.querySelectorAll('input[name="modif-autre[]"]').forEach(cb => cb.checked = false);

    if (precs.length === 1 && precs[0] === 'creneau') {
        formulaire.querySelector('select[name="type-modification"]').value = 'creneau';
        sectionNouveauCreneau.classList.remove('cache');
        sectionSalleModifier.classList.remove('cache');
    } else if (precs.length === 1 && precs[0] === 'salle') {
        formulaire.querySelector('select[name="type-modification"]').value = 'salle';
        sectionSalleModifier.classList.remove('cache');
    } else {
        formulaire.querySelector('select[name="type-modification"]').value = 'autre';
        champAutre.classList.remove('cache');
        precs.forEach(p => {
            const cb = formulaire.querySelector(`input[name="modif-autre[]"][value="${p}"]`);
            if (cb) cb.checked = true;
        });
        if (precs.includes('creneau')) sectionNouveauCreneau.classList.remove('cache');
        if (precs.includes('salle')) sectionSalleModifier.classList.remove('cache');
    }

    if (precs.includes('creneau') && demande.nouvelleDate) {
        formulaire.querySelector('#nouvelle-date').value = demande.nouvelleDate;
        ecrireHeure(sectionNouveauCreneau, '.input-heure-debut-nouvelle', demande.nouvelleHeureDebut);
        ecrireHeure(sectionNouveauCreneau, '.input-heure-fin-nouvelle', demande.nouvelleHeureFin);
    }

    demandeEnCoursDeModification = demande;

    // Pré-remplissage de la salle actuelle
    if (demande.salleActuelle) {
        choicesInstances['salle-actuelle-modifier'].removeActiveItems();
        choicesInstances['salle-actuelle-modifier'].setChoiceByValue(String(demande.salleActuelle));
    }

    // Pré-remplissage de la salle demandée si elle était renseignée dans la demande d'origine

    if (demande.salle || demande.typeSalle) {
        if (demande.salle) {
            formulaire.querySelector('input[name="type-salle"][value="specifique"]').checked = true;
            formulaire.querySelector('.conteneur-salle-spe').classList.remove('cache');
            choicesInstances[formulaire.querySelector('.input-salle-spe').id].setChoiceByValue(demande.salle);
        } else if (demande.typeSalle) {
            const valeurRadio = demande.typeSalle === 'Info' ? 'info' : 'td';
            formulaire.querySelector(`input[name="type-salle"][value="${valeurRadio}"]`).checked = true;
            formulaire.querySelector('.conteneur-salle-spe').classList.add('cache');
        }
    }

    modaleModifier.classList.remove("cache");
    modaleModifier.classList.add("modale-active");
}

function ouvrirFormulaireAjout(demande) {
    demandeEnCoursDeModification = demande;

    const modaleAjouter = document.getElementById('modale-ajouter');
    const formulaire = modaleAjouter.querySelector('form');

    formulaire.querySelector('input[name="nom-cours"]').value = demande.cours;
    formulaire.querySelector('input[type="date"]').value = demande.date;
    ecrireHeure(formulaire, '.input-heure-debut', demande.heureDebut);
    ecrireHeure(formulaire, '.input-heure-fin', demande.heureFin);

    const selectGroupes = formulaire.querySelector('select[name="groupes[]"]');
    const choicesGroupesAj = choicesInstances[selectGroupes.id];
    choicesGroupesAj.removeActiveItems();
    choicesGroupesAj.setChoiceByValue(demande.groupes);

    const selectEnseignants = formulaire.querySelector('select[name="enseignants[]"]');
    const choicesEnseignantsAj = choicesInstances[selectEnseignants.id];
    choicesEnseignantsAj.removeActiveItems();
    choicesEnseignantsAj.setChoiceByValue(demande.enseignants);

    // Pré-remplissage de la salle
    if (demande.salle) {
        formulaire.querySelector('input[name="type-salle"][value="specifique"]').checked = true;
        const conteneurSalle = formulaire.querySelector('.conteneur-salle-spe');
        conteneurSalle.classList.remove('cache');
        const selectSalle = formulaire.querySelector('.input-salle-spe');
        const choicesSalle = choicesInstances[selectSalle.id];
        choicesSalle.setChoiceByValue(demande.salle);
    } else if (demande.typeSalle) {
        const valeurRadio = demande.typeSalle === 'Info' ? 'info' : 'td';
        formulaire.querySelector(`input[name="type-salle"][value="${valeurRadio}"]`).checked = true;
        formulaire.querySelector('.conteneur-salle-spe').classList.add('cache');
    }

    modaleAjouter.classList.remove("cache");
    modaleAjouter.classList.add("modale-active");
}

function ouvrirFormulaireSuppression(demande) {
    demandeEnCoursDeModification = demande;

    const modaleSupprimer = document.getElementById('modale-supprimer');
    const formulaire = modaleSupprimer.querySelector('form');

    formulaire.querySelector('input[name="nom-cours"]').value = demande.cours;
    formulaire.querySelector('input[type="date"]').value = demande.date;
    ecrireHeure(formulaire, '.input-heure-debut', demande.heureDebut);
    ecrireHeure(formulaire, '.input-heure-fin', demande.heureFin);

    // Sélection des groupes
    const selectGroupes = formulaire.querySelector('select[name="groupes[]"]');
    const choicesGroupesSup = choicesInstances[selectGroupes.id];
    choicesGroupesSup.removeActiveItems();
    choicesGroupesSup.setChoiceByValue(demande.groupes);

    // Sélection des enseignants
    const selectEnseignants = formulaire.querySelector('select[name="enseignants[]"]');
    const choicesEnseignantsSup = choicesInstances[selectEnseignants.id];
    choicesEnseignantsSup.removeActiveItems();
    choicesEnseignantsSup.setChoiceByValue(demande.enseignants);

    // Ouvrir la modale
    modaleSupprimer.classList.remove("cache");
    modaleSupprimer.classList.add("modale-active");
}

// MODALE CONFIRMATION / ENVOI

const boutonValidationFinale = document.querySelector('.bouton-validation-finale');
const modaleConfirmation = document.getElementById('modale-confirmation');
const btnAnnulerConfirmation = document.getElementById('btn-annuler-confirmation');
const btnConfirmerValidation = document.getElementById('btn-confirmer-validation');

// Ouvrir la modale de confirmation
boutonValidationFinale.addEventListener('click', function() {
    
    modaleConfirmation.classList.remove("cache");
    modaleConfirmation.classList.add("modale-active");
});

// Fermer avec le bouton X
const fermerConfirmation = modaleConfirmation.querySelector('.fermer-modale');
fermerConfirmation.addEventListener('click', function() {
    modaleConfirmation.classList.add("cache");
    modaleConfirmation.classList.remove("modale-active");
});

// Bouton Annuler
btnAnnulerConfirmation.addEventListener('click', function() {
    modaleConfirmation.classList.add("cache");
    modaleConfirmation.classList.remove("modale-active");
});

// Bouton Confirmer - Vider la liste affichée, envoie les demandes au serveur
btnConfirmerValidation.addEventListener('click', function() {
    fetch("../enseignant/traitement_soumission_demandes.php", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(demandes)
    })
    .then(function(response) { return response.json(); })
    .then(function(data) {
        if (data.success) {
            // Vider le tableau de demandes
            demandes = [];
            localStorage.setItem("demandes", JSON.stringify(demandes));

            // Rafraîchir l'affichage
            afficherDemandes();

            // Fermer la modale
            modaleConfirmation.classList.add("cache");
            modaleConfirmation.classList.remove("modale-active");

            afficherNotification("Vos demandes ont été validées. Un email de confirmation vous sera envoyé.");
            mettreAJourBoutonValidation();
        } else {
            afficherNotification("Erreur : " + data.message, 'erreur');
        }
    })
    .catch(function(err) {
        console.error("Erreur fetch :", err);
        afficherNotification("Erreur réseau ou serveur.", 'erreur');
    });
});

});
