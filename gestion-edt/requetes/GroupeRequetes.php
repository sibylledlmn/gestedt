<?php

namespace App;

use PDO;

class GroupeRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Retourne id, nom de tous les groupes (pour les selects) */
    public function getIdNom(): array
    {
        return $this->pdo->query("SELECT id, nom FROM groupes ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne toutes les colonnes de tous les groupes (pour le tableau admin) */
    public function getToutesColonnes(): array
    {
        return $this->pdo->query("SELECT * FROM groupes ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne tous les enseignants avec un champ 'selectionne' (1 ou 0).
     * Utilisé dans le formulaire de modification d'une demande (modifier_demande.php)
     * pour afficher la liste complète des groupes et pré-cocher ceux déjà liés à la demande.
     */
    public function getTousAvecIndicateurSelection(int $id_modification): array
    {
        $stmt = $this->pdo->prepare("
            SELECT g.id, g.nom,
                   (dg.id_groupe IS NOT NULL) AS selectionne
            FROM groupes g
            LEFT JOIN demandes_groupes dg
                ON g.id = dg.id_groupe AND dg.id_demande = :id
            ORDER BY g.nom
        ");
        $stmt->execute(['id' => $id_modification]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Insère un nouveau groupe (CRUD onglet gestion vue admin)  */
    public function inserer(string $nom, ?string $code, ?int $groupe_parent_id): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO groupes (nom, code_ressource_ade, groupe_parent_id) VALUES (:nom, :code, :parent)");
        $stmt->execute(['nom' => $nom, 'code' => $code, 'parent' => $groupe_parent_id]);
    }

    /** Met à jour un groupe  (CRUD onglet gestion vue admin) */
    public function modifier(int $id, string $nom, ?string $code, ?int $groupe_parent_id): void
    {
        $stmt = $this->pdo->prepare("UPDATE groupes SET nom = :nom, code_ressource_ade = :code, groupe_parent_id = :parent WHERE id = :id");
        $stmt->execute(['nom' => $nom, 'code' => $code, 'parent' => $groupe_parent_id, 'id' => $id]);
    }

    /** Supprime un groupe (CRUD onglet gestion vue admin) */
    public function supprimer(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            // Retirer le groupe des demandes sans les supprimer
            $this->pdo->prepare("DELETE FROM demandes_groupes WHERE id_groupe = :id")->execute(['id' => $id]);
            // Détacher les sous-groupes sans les supprimer
            $this->pdo->prepare("UPDATE groupes SET groupe_parent_id = NULL WHERE groupe_parent_id = :id")->execute(['id' => $id]);
            $this->pdo->prepare("DELETE FROM groupes WHERE id = :id")->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}