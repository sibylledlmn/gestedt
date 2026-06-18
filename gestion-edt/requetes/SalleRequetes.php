<?php

namespace App;

use PDO;

class SalleRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Retourne id, numero_salle, type de toutes les salles (pour les selects) */
    public function getIdNumType(): array
    {
        return $this->pdo->query("SELECT id, numero_salle, type FROM salles ORDER BY numero_salle")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne toutes les colonnes de toutes les salles (pour le tableau admin) */
    public function getToutesColones(): array
    {
        return $this->pdo->query("SELECT * FROM salles ORDER BY numero_salle")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne l'id d'une salle par son numéro */
    public function findIdByNumero(string $numero): int|false
    {
        $stmt = $this->pdo->prepare("SELECT id FROM salles WHERE numero_salle = ?");
        $stmt->execute([$numero]);
        return $stmt->fetchColumn();
    }

    /** Insère une nouvelle salle (CRUD onglet gestion vue admin) */
    public function inserer(string $numero, string $type, string $code): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO salles (numero_salle, type, code_ressource) VALUES (:numero, :type, :code)");
        $stmt->execute(['numero' => $numero, 'type' => $type, 'code' => $code]);
    }

    /** Met à jour une salle (CRUD onglet gestion vue admin) */
    public function modifier(int $id, string $numero, string $type, string $code): void
    {
        $stmt = $this->pdo->prepare("UPDATE salles SET numero_salle = :numero, type = :type, code_ressource = :code WHERE id = :id");
        $stmt->execute(['numero' => $numero, 'type' => $type, 'code' => $code, 'id' => $id]);
    }

    /** Supprime une salle (CRUD onglet gestion vue admin) */
    public function supprimer(int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            // Détacher la salle des demandes sans les supprimer
            $this->pdo->prepare("UPDATE demandes SET salle_demandee = NULL WHERE salle_demandee = :id")->execute(['id' => $id]);
            $this->pdo->prepare("UPDATE demandes SET salle_actuelle = NULL WHERE salle_actuelle = :id")->execute(['id' => $id]);
            $this->pdo->prepare("DELETE FROM salles WHERE id = :id")->execute(['id' => $id]);
            $this->pdo->commit();
        } catch (\PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}