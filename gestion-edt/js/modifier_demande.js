document.addEventListener('DOMContentLoaded', function () {

    // Initialisation Choices.js
    document.querySelectorAll('.choices-select').forEach(function(select) {
        new Choices(select, {
            removeItemButton: true,
            placeholder: true,
            placeholderValue: 'Rechercher...',
            noResultsText: 'Aucun résultat',
            noChoicesText: 'Aucun choix disponible',
            itemSelectText: ''
        });
    });


});