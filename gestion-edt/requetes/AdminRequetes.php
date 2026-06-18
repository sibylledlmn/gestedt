<?php

namespace App;

use PDO;

class AdminRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Retourne un administrateur par son pseudo (pour la connexion) */
    public function findByPseudo(string $pseudo): array|false
    {
        $stmt = $this->pdo->prepare("SELECT id, pseudo, mot_de_passe FROM administrateurs WHERE pseudo = ?");
        $stmt->execute([$pseudo]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
