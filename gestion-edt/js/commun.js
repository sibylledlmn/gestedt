
// Restriction des minutes à 00 quand 18h est sélectionné comme heure de fin
function restreindreMinutesSi18h(selectHeure, selectMinutes) {
    if (selectHeure.value === '18') {
        selectMinutes.value = '00';
        Array.from(selectMinutes.options).forEach(function(opt) {
            opt.disabled = opt.value !== '00';
        });
    } else {
        Array.from(selectMinutes.options).forEach(function(opt) {
            opt.disabled = false;
        });
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.input-heure-fin .selection-heure, .input-heure-fin-nouvelle .selection-heure').forEach(function(selectHeure) {
        const selectMinutes = selectHeure.closest('.selection-horaire').querySelector('.selection-minutes');
        // Appliquer au chargement (utile quand PHP pré-remplit 18h)
        restreindreMinutesSi18h(selectHeure, selectMinutes);
        selectHeure.addEventListener('change', function() {
            restreindreMinutesSi18h(selectHeure, selectMinutes);
        });
    });
});

document.querySelectorAll('.fermer-modale').forEach(bouton => {
    bouton.addEventListener('click', function(){

        const modale = this.closest('.modale-active');

        modale.classList.toggle("cache");
        modale.classList.toggle("modale-active");
        const formulaire = this.parentElement.querySelector('form');
        if (formulaire) formulaire.reset();
    
        

    })
});

