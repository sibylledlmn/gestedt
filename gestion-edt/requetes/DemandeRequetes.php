<?php

namespace App;

use PDO;

class DemandeRequetes
{
    public function __construct(private PDO $pdo) {}

    /** Retourne le nombre de demandes en attente de traitement (avec le statut nouvelle ou en attente) */
    public function compterEnAttente(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM demandes WHERE statut IN ('nouvelle', 'en attente')")->fetchColumn();
    }

    /** Retourne une demande avec le numéro de salle jointé */
    public function findById(int $id): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT d.*, s.numero_salle
            FROM demandes d
            LEFT JOIN salles s ON d.salle_demandee = s.id
            WHERE d.id = :id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Retourne toutes les demandes d'un ticket avec le numéro de salle jointé */
    public function findByTicket(int $id_ticket): array
    {
        $stmt = $this->pdo->prepare("
            SELECT d.*, s_dem.numero_salle, s_act.numero_salle AS numero_salle_actuelle
            FROM demandes d
            LEFT JOIN salles s_dem ON d.salle_demandee = s_dem.id
            LEFT JOIN salles s_act ON d.salle_actuelle = s_act.id
            WHERE d.id_ticket = :id
        ");
        $stmt->execute(['id' => $id_ticket]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Insère une nouvelle demande en BDD et retourne son id */
    public function inserer(
    int     $id_ticket,
    string  $type_changement,
    ?string $precisions,
    string  $nom_cours,
    string  $date,
    string  $heure_debut,
    string  $heure_fin,
    ?string $nouvelle_date,
    ?string $nouvelle_heure_debut,
    ?string $nouvelle_heure_fin,
    ?int    $salle_demandee,
    ?string $type_salle_demandee,
    ?int    $salle_actuelle
): int {
    $stmt = $this->pdo->prepare("
        INSERT INTO demandes
            (id_ticket, type_changement, precisions, nom_cours, date, heure_debut, heure_fin,
             nouvelle_date, nouvelle_heure_debut, nouvelle_heure_fin,
             salle_demandee, type_salle_demandee, salle_actuelle, statut)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'nouvelle')
    ");
    $stmt->execute([
        $id_ticket, $type_changement, $precisions, $nom_cours,
        $date, $heure_debut, $heure_fin,
        $nouvelle_date, $nouvelle_heure_debut, $nouvelle_heure_fin,
        $salle_demandee, $type_salle_demandee, $salle_actuelle,
    ]);
    return (int) $this->pdo->lastInsertId();
}

    /** Met à jour les champs modifiables d'une demande (enseignant qui modifie demande via lien de suivi)*/
//    TODO
//     est-ce qu'on autorise à modifier les précisions d'une demande de type Modification??
//     A voir ultérieurement si on a le temps

    public function modifier(
        int     $id,
        string  $date,
        string  $heure_debut,
        string  $heure_fin,
        ?string $nouvelle_date,
        ?string $nouvelle_heure_debut,
        ?string $nouvelle_heure_fin,
        ?int    $salle_demandee,
        ?string $type_salle_demandee
    ): void {
        $stmt = $this->pdo->prepare("
            UPDATE demandes
            SET date = :date, heure_debut = :heure_debut, heure_fin = :heure_fin,
                nouvelle_date = :nouvelle_date,
                nouvelle_heure_debut = :nouvelle_heure_debut,
                nouvelle_heure_fin = :nouvelle_heure_fin,
                salle_demandee = :salle_demandee,
                type_salle_demandee = :type_salle_demandee
            WHERE id = :id
        ");
        $stmt->execute([
            'date'                 => $date,
            'heure_debut'          => $heure_debut,
            'heure_fin'            => $heure_fin,
            'nouvelle_date'        => $nouvelle_date,
            'nouvelle_heure_debut' => $nouvelle_heure_debut,
            'nouvelle_heure_fin'   => $nouvelle_heure_fin,
            'salle_demandee'       => $salle_demandee,
            'type_salle_demandee'  => $type_salle_demandee,
            'id'                   => $id,
        ]);
    }

    /** Retourne toutes les demandes en attente avec nom et prénom du demandeur (pour le tableau admin) */
    public function getEnAttenteAvecEnseignant(): array
    {
        return $this->pdo->query("
            SELECT d.*, ed.nom, ed.prenom
            FROM demandes d
            JOIN tickets t ON d.id_ticket = t.id
            JOIN enseignants ed ON t.id_enseignant_demandeur = ed.id
            WHERE d.statut IN ('nouvelle', 'en attente')
            ORDER BY t.date_creation DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Met à jour le statut et le commentaire admin d'une demande */
    public function mettreAJourStatut(int $id, string $statut, ?string $commentaire = null): void
    {
        $stmt = $this->pdo->prepare("UPDATE demandes SET statut = :statut, commentaire_admin = :commentaire WHERE id = :id");
        $stmt->execute(['statut' => $statut, 'commentaire' => $commentaire, 'id' => $id]);
    }

    /** Supprime une demande (enseignant qui la supprime via la page de suivi de demandes)*/
    public function supprimer(int $id): void
    {
        $this->pdo->prepare("DELETE FROM demandes_groupes WHERE id_demande = :id")->execute(['id' => $id]);
        $this->pdo->prepare("DELETE FROM demandes_enseignants WHERE id_demande = :id")->execute(['id' => $id]);
        $this->pdo->prepare("DELETE FROM demandes WHERE id = :id")->execute(['id' => $id]);
    }

    /** Retourne les ids de tickets distincts associés à une liste de demandes */
    public function getIdTickets(array $ids): array
    {
        if (empty($ids)) return [];
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT id_ticket FROM demandes WHERE id IN ("
            . implode(',', array_fill(0, count($ids), '?'))
            . ")"
        );
        $stmt->execute(array_values($ids));
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // ---- Groupes liés ----

    /** Insère un groupe lié à une demande */
    public function insererGroupe(int $id_modification, int $id_groupe): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO demandes_groupes (id_demande, id_groupe) VALUES (?, ?)");
        $stmt->execute([$id_modification, $id_groupe]);
    }

    /** Remplace tous les groupes d'une demande par la nouvelle sélection */
    public function remplacerGroupes(int $id_modification, array $ids_groupes): void
    {
        $this->pdo->prepare("DELETE FROM demandes_groupes WHERE id_demande = :id")->execute(['id' => $id_modification]);
        foreach ($ids_groupes as $id_groupe) {
            $this->insererGroupe($id_modification, (int) $id_groupe);
        }
    }

    // ---- Enseignants liés ----

    /** Insère un enseignant lié à une demande */
    public function insererEnseignant(int $id_modification, int $id_enseignant): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO demandes_enseignants (id_demande, id_enseignant) VALUES (?, ?)");
        $stmt->execute([$id_modification, $id_enseignant]);
    }

    /** Remplace tous les enseignants d'une demande par la nouvelle sélection */
    public function remplacerEnseignants(int $id_modification, array $ids_enseignants): void
    {
        $this->pdo->prepare("DELETE FROM demandes_enseignants WHERE id_demande = :id")->execute(['id' => $id_modification]);
        foreach ($ids_enseignants as $id_enseignant) {
            $this->insererEnseignant($id_modification, (int) $id_enseignant);
        }
    }

    /** Retourne tous les détails d'une demande pour affichage admin */
    public function findDetailComplet(int $id): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT d.*, s.numero_salle, e.nom, e.prenom
            FROM demandes d
            LEFT JOIN salles s ON d.salle_demandee = s.id
            JOIN demandes_enseignants de ON d.id = de.id_demande
            JOIN enseignants e ON de.id_enseignant = e.id
            WHERE d.id = :id
        ");
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Retourne les enseignants d'une demande avec leurs codes ADE */
    public function getEnseignantsAvecCodes(int $id_modification): array
    {
        $stmt = $this->pdo->prepare("
            SELECT e.nom, e.prenom, e.code_ressource_ade
            FROM demandes_enseignants de
            JOIN enseignants e ON de.id_enseignant = e.id
            WHERE de.id_demande = :id
        ");
        $stmt->execute(['id' => $id_modification]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne les groupes d'une demande avec leurs codes ADE */
    public function getGroupesAvecCodes(int $id_modification): array
    {
        $stmt = $this->pdo->prepare("
            SELECT g.nom, g.code_ressource_ade
            FROM demandes_groupes dg
            JOIN groupes g ON dg.id_groupe = g.id
            WHERE dg.id_demande = :id
        ");
        $stmt->execute(['id' => $id_modification]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Retourne les codes ADE effectifs des groupes d'une demande :
     *  le code du groupe lui-même s'il en a un, sinon les codes de ses sous-groupes */
    public function getCodesAdeEffectifsGroupes(int $id_modification): array
    {
        $stmt = $this->pdo->prepare("
            SELECT g.code_ressource_ade
            FROM demandes_groupes dg
            JOIN groupes g ON dg.id_groupe = g.id
            WHERE dg.id_demande = :id AND g.code_ressource_ade IS NOT NULL
            UNION
            SELECT sous_groupe.code_ressource_ade
            FROM demandes_groupes dg
            JOIN groupes g ON dg.id_groupe = g.id
            JOIN groupes sous_groupe ON sous_groupe.groupe_parent_id = g.id
            WHERE dg.id_demande = :id AND sous_groupe.code_ressource_ade IS NOT NULL
        ");
        $stmt->execute(['id' => $id_modification]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}