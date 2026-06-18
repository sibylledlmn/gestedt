# GestEDT — IUT Lyon 1, Département Informatique

Application web de gestion des demandes de modification d'emploi du temps.
Elle permet aux enseignants de soumettre des demandes (modification, ajout, suppression de cours) et aux administrateurs de les traiter.

---

## Fonctionnalités principales

- **Enseignant** : soumission de demandes via des formulaires guidés, suivi de l'avancement via un lien personnel reçu par mail
- **Administrateur** : traitement des demandes, ajout de commentaires, gestion des enseignants / salles / groupes dans la base de donnée
- **Mails automatiques** : confirmation de soumission, notification lors d'un nouveau commentaire admin, notification lorsque toutes les demandes d'un ticket sont traitées
- **PWA** : installable sur mobile depuis le navigateur

---

## Technologies

| Côté | Technologies |
|---|---|
| Back-end | PHP 8.1, PDO (MySQL) |
| Front-end | HTML, CSS, JavaScript natif |
| Base de données | MySQL |
| Envoi de mails | PHPMailer (SMTP Gmail, TLS) |
| Librairie JS | Choices.js (selects avec recherche) |
| PWA | Web App Manifest, Service Worker |
| Dépendances | Composer (autoloading namespace `App\`) |

---

## Prérequis

- XAMPP (Apache + MySQL)
- PHP 8.1+
- Composer

---

## Installation

### 1. Cloner le projet

Placer le projet dans :
```
xampp/htdocs/sae_edt_iut_info/gestion-edt/
```

### 2. Base de données

- Créer une base de données MySQL nommée `sae_edt`
- Importer le fichier `sql/schema.sql` (structure uniquement, sans données)
- Insérer manuellement un compte administrateur dans la table `administrateurs` :

```sql
INSERT INTO administrateurs (pseudo, mot_de_passe) VALUES ('admin', 'votre_mot_de_passe');
```

### 3. Configuration BDD (optionnel)

Par défaut, l'application se connecte avec les paramètres XAMPP standard (`root`, pas de mot de passe, base `sae_edt`).

Si la configuration locale est différente, créer un fichier `includes/bdd_local.php` (non versionné) :

```php
<?php
$pdo = new PDO("mysql:host=localhost;dbname=sae_edt", "utilisateur", "mot_de_passe");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
```

### 4. Autoloading Composer

Depuis la racine du projet :
```bash
composer dump-autoload
```

### 5. Lancer l'application

Démarrer Apache et MySQL depuis le panneau XAMPP, puis accéder à :
```
http://localhost/sae_edt_iut_info/gestion-edt/
```

---

## Tester sur mobile (PWA)

Le service worker nécessite HTTPS. En local, utiliser [ngrok](https://ngrok.com) :

```bash
ngrok http 80
```

Puis accéder à l'URL fournie depuis le téléphone :
```
https://xxxx.ngrok-free.app/sae_edt_iut_info/gestion-edt/
```

Pour installer la PWA :
- **Android** : 3 points → "Ajouter à l'écran d'accueil"
- **iPhone** : bouton partager → "Sur l'écran d'accueil"

---

---

## Fonctionnalités non implémentées

### Historique des demandes

L'onglet "Historique" de l'interface administrateur est présent dans l'interface mais non fonctionnel. Cette fonctionnalité devait permettre de consulter les demandes déjà traitées. Elle n'a pas pu être développée suite au départ d'un membre de l'équipe en cours de projet. Elle pourrait être ajoutée ultérieurement.

---

## Notes techniques

### Envoi de mails

PHPMailer est configuré sur SMTP Gmail avec TLS. La vérification SSL est désactivée (`verify_peer => false`) pour contourner un problème de certificats sous XAMPP en local. Ce paramètre devra être réactivé en production.

### Interface admin sur mobile

L'interface administrateur est conçue pour un usage sur ordinateur, en parallèle du logiciel ADE. L'onglet "Gestion" est masqué sur mobile (écrans ≤ 768px).