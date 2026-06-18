<?php

namespace App;

use PDO;

class EnseignantRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Retourne id, nom, prenom de tous les enseignants (pour les selects/chips des formulaires) */
    public function getIDNomPrenom(): array
    {
        return $this->pdo->query("SELECT id, nom, prenom FROM enseignants ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne toutes les colonnes de tous les enseignants (pour le tableau admin) */
    public function getToutesColonnes(): array
    {
        return $this->pdo->query("SELECT * FROM enseignants ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne tous les enseignants avec un champ 'selectionne' (1 ou 0).
     * Utilisé dans le formulaire de modification d'une demande (modifier_demande.php)
     * pour afficher la liste complète des enseignants et pré-cocher ceux déjà liés à la demande.
     */
    public function getTousAvecIndicateurSelection(int $id_modification): array
    {
        $stmt = $this->pdo->prepare("
            SELECT e.id, e.nom, e.prenom,
                   (de.id_enseignant IS NOT NULL) AS selectionne
            FROM enseignants e
            LEFT JOIN demandes_enseignants de
                ON e.id = de.id_enseignant AND de.id_demande = :id
            ORDER BY e.nom, e.prenom
        ");
        $stmt->execute(['id' => $id_modification]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne un enseignant par son email (pour la connexion) */
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->pdo->prepare("SELECT id, nom, prenom, email FROM enseignants WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Insère un nouvel enseignant dans la table (CRUD onglet gestion vue admin) */
    public function inserer(string $nom, string $prenom, string $email, string $code): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO enseignants (nom, prenom, email, code_ressource_ade) VALUES (:nom, :prenom, :email, :code)");
        $stmt->execute(['nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'code' => $code]);
    }

    /** Met à jour un enseignant (CRUD onglet gestion vue admin) */
    public function modifier(int $id, string $nom, string $prenom, string $email, string $code): void
    {
        $stmt = $this->pdo->prepare("UPDATE enseignants SET nom = :nom, prenom = :prenom, email = :email, code_ressource_ade = :code WHERE id = :id");
        $stmt->execute(['nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'code' => $code, 'id' => $id]);
    }

    /** Supprime un enseignant et toutes ses données liées (CRUD onglet gestion vue admin) */
    public function supprimer(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            // Supprimer les groupes et enseignants liés aux demandes des tickets de cet enseignant
            $this->pdo->prepare("
                DELETE dg FROM demandes_groupes dg
                JOIN demandes d ON dg.id_demande = d.id
                JOIN tickets t ON d.id_ticket = t.id
                WHERE t.id_enseignant_demandeur = :id
            ")->execute(['id' => $id]);

            $this->pdo->prepare("
                DELETE de FROM demandes_enseignants de
                JOIN demandes d ON de.id_demande = d.id
                JOIN tickets t ON d.id_ticket = t.id
                WHERE t.id_enseignant_demandeur = :id
            ")->execute(['id' => $id]);

            // Supprimer les demandes des tickets de cet enseignant
            $this->pdo->prepare("
                DELETE d FROM demandes d
                JOIN tickets t ON d.id_ticket = t.id
                WHERE t.id_enseignant_demandeur = :id
            ")->execute(['id' => $id]);

            // Supprimer les tickets de cet enseignant
            $this->pdo->prepare("DELETE FROM tickets WHERE id_enseignant_demandeur = :id")->execute(['id' => $id]);

            // Supprimer ses participations dans les demandes d'autres tickets
            $this->pdo->prepare("DELETE FROM demandes_enseignants WHERE id_enseignant = :id")->execute(['id' => $id]);

            // Supprimer l'enseignant lui-même
            $this->pdo->prepare("DELETE FROM enseignants WHERE id = :id")->execute(['id' => $id]);

            $this->pdo->commit();
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}