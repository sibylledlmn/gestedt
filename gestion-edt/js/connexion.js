const boutonEnseignant = document.getElementById("bouton-enseignant");
const boutonAdmin = document.getElementById("bouton-administrateur");
const selectionUtilisateur = document.getElementById("selection-type-utilisateur");
const formulaireEmail = document.getElementById("formulaire-email");
const boutonRetour = document.getElementById("bouton-retour");
const messageErreur = document.getElementById("message-erreur");
let typeUtilisateur = "";
const label = document.getElementById("label-identifiant");
const input = document.getElementById("identifiant");
const mdp = document.getElementById("mot-de-passe");
const passwordInput = document.getElementById("password");

boutonEnseignant.addEventListener('click', function(){
    typeUtilisateur = "enseignant";

    selectionUtilisateur.classList.add("cache");
    formulaireEmail.classList.remove("cache");

    label.textContent = "Adresse email :";
    input.placeholder = "exemple@univ-lyon1.fr";

    mdp.classList.add("cache");        
    passwordInput.value = "";     

    messageErreur.textContent = "";
    input.value = "";
})

boutonAdmin.addEventListener('click', function(){
    typeUtilisateur = "admin";

    selectionUtilisateur.classList.add("cache");
    formulaireEmail.classList.remove("cache");

    label.textContent = "Pseudo :";
    input.placeholder = "Votre pseudo";
    mdp.classList.remove("cache");

    messageErreur.textContent = "";
    input.value = "";
    passwordInput.value = "";
})

boutonRetour.addEventListener('click', function(){
    selectionUtilisateur.classList.remove("cache");
    formulaireEmail.classList.add("cache");

    messageErreur.textContent = "";
    input.value = "";
})

formulaireEmail.addEventListener("submit", function(e) {
    e.preventDefault();

    // on vide l'ancien message
    messageErreur.textContent = "";

    const identifiant = input.value;
    const password = passwordInput.value;

    fetch("traitement_connexion.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body: "identifiant=" + encodeURIComponent(identifiant) +
                "&password=" + encodeURIComponent(password) +
                "&type=" + encodeURIComponent(typeUtilisateur)
    })
    .then(response => {
        return response.json();
    })
    .then(data => {

        console.log(data);

        if (data.success === true) {
            if (data.type === "admin") {
                window.location.href = "../admin/vue_admin.php";
            } else {
                window.location.href = "../enseignant/vue_enseignant.php";
            }
        }        
        else {
            messageErreur.textContent = data.message;
        }
    })
    .catch(error => {
        console.error(error);
        messageErreur.textContent = "Erreur serveur.";
    });
});
