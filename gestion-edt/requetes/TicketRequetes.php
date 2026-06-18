<?php

namespace App;

use PDO;

class TicketRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Insère un nouveau ticket en BDD et retourne son id */
    public function inserer(int $id_enseignant, string $token): int
    {
        $stmt = $this->pdo->prepare("INSERT INTO tickets (id_enseignant_demandeur, statut_global, token_suivi) VALUES (?, 'émis', ?)");
        $stmt->execute([$id_enseignant, $token]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Vérifie que le token fourni correspond bien au ticket lié à une modification donnée.
     * Utilisé dans traitement_modification_demande.php pour s'assurer que l'enseignant
     * qui modifie la demande est bien celui qui en est l'auteur.
     */
    public function verifierTokenModification(int $id_modification, string $token): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT t.token_suivi FROM tickets t
            JOIN demandes d ON d.id_ticket = t.id
            WHERE d.id = :id
        ");
        $stmt->execute(['id' => $id_modification]);
        $tokenAttendu = $stmt->fetchColumn();
        return $tokenAttendu !== false && $token === $tokenAttendu;
    }

    /** Si toutes les modifications d'un ticket sont traitées, passe le ticket en statut 'terminé' */
    public function mettreAJourStatutSiTermine(int $id_ticket): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) 
            FROM demandes
            WHERE id_ticket = :id
            AND statut != 'traitee'"
        );

        $stmt->execute(['id' => $id_ticket]);

        // Toutes les modifications sont traitées
        if ((int) $stmt->fetchColumn() === 0) {

            // Vérifie si le ticket était déjà terminé
            $check = $this->pdo->prepare(
                "SELECT statut_global 
                FROM tickets 
                WHERE id = :id"
            );

            $check->execute(['id' => $id_ticket]);

            $statutActuel = $check->fetchColumn();

            // Évite les mails en double
            if ($statutActuel !== 'terminé') {

                $this->pdo->prepare(
                    "UPDATE tickets 
                    SET statut_global = 'terminé' 
                    WHERE id = :id"
                )->execute(['id' => $id_ticket]);

                return true;
            }
        }

        return false;
    }

    /** Utilisé dans suivi_demandes.php : récupère le ticket via le token de l'URL, avec le nom et prénom de l'enseignant pour affichage */
    public function findByToken(string $token): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT t.*, e.nom, e.prenom
            FROM tickets t
            JOIN enseignants e ON t.id_enseignant_demandeur = e.id
            WHERE t.token_suivi = :token
        ");
        $stmt->execute(['token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findEnseignantDemandeurParModification(int $id_modification): array|false {
        $stmt = $this->pdo->prepare("SELECT e.email, e.nom, e.prenom, t.token_suivi
  FROM tickets t                                                                                                                                                                                                                    
  JOIN enseignants e ON t.id_enseignant_demandeur = e.id
  JOIN demandes d ON d.id_ticket = t.id
  WHERE d.id = :id_modification");
        $stmt->execute(['id_modification' => $id_modification]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findEnseignantDemandeurParTicket(int $id_ticket): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT e.email, e.nom, e.prenom, t.token_suivi
            FROM tickets t
            JOIN enseignants e 
                ON t.id_enseignant_demandeur = e.id
            WHERE t.id = :id_ticket
        ");

        $stmt->execute(['id_ticket' => $id_ticket]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }    
}