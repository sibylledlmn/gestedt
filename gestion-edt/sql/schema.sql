-- Schéma de la base de données sae_edt
-- Version du serveur : MariaDB 10.4+

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table `administrateurs`
-- --------------------------------------------------------

CREATE TABLE `administrateurs` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `pseudo`      VARCHAR(50)  NOT NULL UNIQUE,
  `mot_de_passe` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `enseignants`
-- --------------------------------------------------------

CREATE TABLE `enseignants` (
  `id`                 INT(11)      NOT NULL AUTO_INCREMENT,
  `nom`                VARCHAR(100) NOT NULL,
  `prenom`             VARCHAR(100) NOT NULL,
  `email`              VARCHAR(255) NOT NULL,
  `code_ressource_ade` INT(11)      NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `code_ressource_ade` (`code_ressource_ade`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `groupes`
-- --------------------------------------------------------

CREATE TABLE `groupes` (
  `id`                 INT(11)     NOT NULL AUTO_INCREMENT,
  `nom`                VARCHAR(20) NOT NULL,
  `code_ressource_ade` INT(11)     DEFAULT NULL,
  `groupe_parent_id`   INT(11)     DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nom` (`nom`),
  KEY `groupe_parent_id` (`groupe_parent_id`),
  CONSTRAINT `groupes_ibfk_1` FOREIGN KEY (`groupe_parent_id`) REFERENCES `groupes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `salles`
-- --------------------------------------------------------

CREATE TABLE `salles` (
  `id`             INT(11)     NOT NULL AUTO_INCREMENT,
  `numero_salle`   VARCHAR(3)  NOT NULL,
  `type`           VARCHAR(50) NOT NULL,
  `code_ressource` INT(11)     NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `tickets`
-- --------------------------------------------------------

CREATE TABLE `tickets` (
  `id`                      INT(11)     NOT NULL AUTO_INCREMENT,
  `id_enseignant_demandeur` INT(11)     NOT NULL,
  `date_creation`           DATETIME    NOT NULL DEFAULT current_timestamp(),
  `token_suivi`             VARCHAR(64) NOT NULL,
  `statut_global`           VARCHAR(20) NOT NULL DEFAULT 'nouvelle',
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_suivi` (`token_suivi`),
  KEY `id_enseignant_demandeur` (`id_enseignant_demandeur`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`id_enseignant_demandeur`) REFERENCES `enseignants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `demandes`
-- --------------------------------------------------------

CREATE TABLE `demandes` (
  `id`                  INT(11)      NOT NULL AUTO_INCREMENT,
  `id_ticket`           INT(11)      NOT NULL,
  `type_changement`     VARCHAR(20)  NOT NULL,
  `precisions`          VARCHAR(100) DEFAULT NULL,
  `nom_cours`           VARCHAR(100) NOT NULL,
  `date`                DATE         NOT NULL,
  `heure_debut`         TIME         NOT NULL,
  `heure_fin`           TIME         NOT NULL,
  `nouvelle_date`       DATE         DEFAULT NULL,
  `nouvelle_heure_debut` TIME        DEFAULT NULL,
  `nouvelle_heure_fin`  TIME         DEFAULT NULL,
  `salle_demandee`      INT(11)      DEFAULT NULL,
  `type_salle_demandee` VARCHAR(20)  DEFAULT NULL,
  `statut`              VARCHAR(20)  NOT NULL DEFAULT 'nouvelle',
  `commentaire_admin`   TEXT         DEFAULT NULL,
  `salle_actuelle`      INT(11)      DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_ticket` (`id_ticket`),
  KEY `salle_demandee` (`salle_demandee`),
  CONSTRAINT `demandes_ibfk_1` FOREIGN KEY (`id_ticket`)      REFERENCES `tickets` (`id`),
  CONSTRAINT `demandes_ibfk_3` FOREIGN KEY (`salle_demandee`) REFERENCES `salles`  (`id`),
  CONSTRAINT `demandes_ibfk_4` FOREIGN KEY (`salle_actuelle`) REFERENCES `salles`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `demandes_enseignants`
-- --------------------------------------------------------

CREATE TABLE `demandes_enseignants` (
  `id_demande`    INT(11) NOT NULL,
  `id_enseignant` INT(11) NOT NULL,
  PRIMARY KEY (`id_demande`, `id_enseignant`),
  KEY `id_enseignant` (`id_enseignant`),
  CONSTRAINT `demandes_enseignants_ibfk_1` FOREIGN KEY (`id_demande`)    REFERENCES `demandes`    (`id`),
  CONSTRAINT `demandes_enseignants_ibfk_2` FOREIGN KEY (`id_enseignant`) REFERENCES `enseignants` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table `demandes_groupes`
-- --------------------------------------------------------

CREATE TABLE `demandes_groupes` (
  `id_demande` INT(11) NOT NULL,
  `id_groupe`  INT(11) NOT NULL,
  PRIMARY KEY (`id_demande`, `id_groupe`),
  KEY `id_groupe` (`id_groupe`),
  CONSTRAINT `demandes_groupes_ibfk_1` FOREIGN KEY (`id_demande`) REFERENCES `demandes` (`id`),
  CONSTRAINT `demandes_groupes_ibfk_2` FOREIGN KEY (`id_groupe`)  REFERENCES `groupes`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;