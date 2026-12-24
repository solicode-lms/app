/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `affectation_projet_evaluateur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `affectation_projet_evaluateur` (
  `affectation_projet_id` bigint unsigned NOT NULL,
  `evaluateur_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `affectation_projet_evaluateur_affectation_projet_id_foreign` (`affectation_projet_id`),
  KEY `affectation_projet_evaluateur_evaluateur_id_foreign` (`evaluateur_id`),
  CONSTRAINT `affectation_projet_evaluateur_affectation_projet_id_foreign` FOREIGN KEY (`affectation_projet_id`) REFERENCES `affectation_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `affectation_projet_evaluateur_evaluateur_id_foreign` FOREIGN KEY (`evaluateur_id`) REFERENCES `evaluateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `affectation_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `affectation_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime DEFAULT NULL,
  `cache_date_lancement` datetime DEFAULT NULL,
  `date_fin_live_coding_collectif` timestamp NULL DEFAULT NULL,
  `seuil_blocage_minutes` int unsigned NOT NULL DEFAULT '10',
  `seuil_live_coding` smallint unsigned NOT NULL DEFAULT '50' COMMENT 'Seuil par défaut de pourcentage de réalisation pour déclencher le Live Coding',
  `annee_formation_id` bigint unsigned NOT NULL,
  `groupe_id` bigint unsigned DEFAULT NULL,
  `sous_groupe_id` bigint unsigned DEFAULT NULL,
  `projet_id` bigint unsigned NOT NULL,
  `is_formateur_evaluateur` tinyint(1) NOT NULL DEFAULT '1',
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `echelle_note_cible` int unsigned DEFAULT NULL COMMENT 'Échelle cible (ex: 50) pour recalculer la note brute',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `affectation_projets_reference_unique` (`reference`),
  KEY `affectation_projets_annee_formation_id_foreign` (`annee_formation_id`),
  KEY `affectation_projets_groupe_id_foreign` (`groupe_id`),
  KEY `affectation_projets_projet_id_foreign` (`projet_id`),
  KEY `affectation_projets_sous_groupe_id_foreign` (`sous_groupe_id`),
  KEY `affectation_projets_cache_date_lancement_index` (`cache_date_lancement`),
  CONSTRAINT `affectation_projets_annee_formation_id_foreign` FOREIGN KEY (`annee_formation_id`) REFERENCES `annee_formations` (`id`),
  CONSTRAINT `affectation_projets_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`),
  CONSTRAINT `affectation_projets_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `affectation_projets_sous_groupe_id_foreign` FOREIGN KEY (`sous_groupe_id`) REFERENCES `sous_groupes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `affectation_qcm_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `affectation_qcm_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `qcm_id` bigint unsigned NOT NULL,
  `affectation_projet_id` bigint unsigned NOT NULL,
  `date_affectation` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `saise_automatique_note_qcm` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `affectation_qcm_projets_reference_unique` (`reference`),
  KEY `affectation_qcm_projets_qcm_id_foreign` (`qcm_id`),
  KEY `affectation_qcm_projets_affectation_projet_id_foreign` (`affectation_projet_id`),
  CONSTRAINT `affectation_qcm_projets_affectation_projet_id_foreign` FOREIGN KEY (`affectation_projet_id`) REFERENCES `affectation_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `affectation_qcm_projets_qcm_id_foreign` FOREIGN KEY (`qcm_id`) REFERENCES `qcms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `alignement_uas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `alignement_uas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int NOT NULL DEFAULT '0',
  `unite_apprentissage_id` bigint unsigned NOT NULL,
  `session_formation_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alignement_uas_reference_unique` (`reference`),
  KEY `alignement_uas_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  KEY `alignement_uas_session_formation_id_foreign` (`session_formation_id`),
  CONSTRAINT `alignement_uas_session_formation_id_foreign` FOREIGN KEY (`session_formation_id`) REFERENCES `session_formations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alignement_uas_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `annee_formations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `annee_formations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `annee_formations_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `apprenant_equipe_projet`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apprenant_equipe_projet` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `equipe_projet_id` bigint unsigned NOT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  KEY `apprenant_equipe_projet_equipe_projet_id_foreign` (`equipe_projet_id`),
  KEY `apprenant_equipe_projet_apprenant_id_foreign` (`apprenant_id`),
  CONSTRAINT `apprenant_equipe_projet_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `apprenant_equipe_projet_equipe_projet_id_foreign` FOREIGN KEY (`equipe_projet_id`) REFERENCES `equipe_projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `apprenant_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apprenant_groupe` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `groupe_id` bigint unsigned NOT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  KEY `apprenant_groupe_groupe_id_foreign` (`groupe_id`),
  KEY `apprenant_groupe_apprenant_id_foreign` (`apprenant_id`),
  CONSTRAINT `apprenant_groupe_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`),
  CONSTRAINT `apprenant_groupe_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `apprenant_konosies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apprenant_konosies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MatriculeEtudiant` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Prenom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Sexe` char(1) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `EtudiantActif` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Diplome` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Principale` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `LibelleLong` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `CodeDiplome` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DateNaissance` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DateInscription` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `LieuNaissance` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `CIN` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NTelephone` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Adresse` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `Nationalite` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Nom_Arabe` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Prenom_Arabe` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NiveauScolaire` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `apprenant_konosies_matriculeetudiant_unique` (`MatriculeEtudiant`),
  UNIQUE KEY `apprenant_konosies_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `apprenant_sous_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apprenant_sous_groupe` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `sous_groupe_id` bigint unsigned NOT NULL,
  KEY `apprenant_sous_groupe_apprenant_id_foreign` (`apprenant_id`),
  KEY `apprenant_sous_groupe_sous_groupe_id_foreign` (`sous_groupe_id`),
  CONSTRAINT `apprenant_sous_groupe_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `apprenant_sous_groupe_sous_groupe_id_foreign` FOREIGN KEY (`sous_groupe_id`) REFERENCES `sous_groupes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `apprenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `apprenants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom_arab` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_arab` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tele_num` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `matricule` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sexe` char(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `diplome` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `date_inscription` date DEFAULT NULL,
  `lieu_naissance` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cin` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `niveaux_scolaire_id` bigint unsigned DEFAULT NULL,
  `nationalite_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `apprenants_matricule_unique` (`matricule`),
  UNIQUE KEY `apprenants_reference_unique` (`reference`),
  KEY `apprenants_niveaux_scolaire_id_foreign` (`niveaux_scolaire_id`),
  KEY `apprenants_nationalite_id_foreign` (`nationalite_id`),
  KEY `apprenants_user_id_foreign` (`user_id`),
  CONSTRAINT `apprenants_nationalite_id_foreign` FOREIGN KEY (`nationalite_id`) REFERENCES `nationalites` (`id`),
  CONSTRAINT `apprenants_niveaux_scolaire_id_foreign` FOREIGN KEY (`niveaux_scolaire_id`) REFERENCES `niveaux_scolaires` (`id`),
  CONSTRAINT `apprenants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `article_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_tag` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `article_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  UNIQUE KEY `article_tag_article_id_tag_id_unique` (`article_id`,`tag_id`),
  KEY `article_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `article_tag_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `articles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `article_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `articles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `articles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contenu` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `est_publie` tinyint(1) NOT NULL DEFAULT '0',
  `date_publication` timestamp NULL DEFAULT NULL,
  `categorie_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `articles_reference_unique` (`reference`),
  KEY `articles_categorie_id_foreign` (`categorie_id`),
  CONSTRAINT `articles_categorie_id_foreign` FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `bordereaux_officiels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bordereaux_officiels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `module_id` bigint unsigned NOT NULL,
  `groupe_id` bigint unsigned NOT NULL,
  `annee_formation_id` bigint unsigned DEFAULT NULL,
  `nb_apprenants` int unsigned NOT NULL DEFAULT '0',
  `taux_conformite_calcul` decimal(5,2) NOT NULL DEFAULT '100.00',
  `statut` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'VALIDE_SANS_ANOMALIE',
  `date_scellement` timestamp NULL DEFAULT NULL,
  `hash_signature` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `genere_par_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bordereaux_officiels_reference_unique` (`reference`),
  KEY `bordereaux_officiels_module_id_foreign` (`module_id`),
  KEY `bordereaux_officiels_groupe_id_foreign` (`groupe_id`),
  KEY `bordereaux_officiels_annee_formation_id_foreign` (`annee_formation_id`),
  KEY `bordereaux_officiels_genere_par_user_id_foreign` (`genere_par_user_id`),
  CONSTRAINT `bordereaux_officiels_annee_formation_id_foreign` FOREIGN KEY (`annee_formation_id`) REFERENCES `annee_formations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bordereaux_officiels_genere_par_user_id_foreign` FOREIGN KEY (`genere_par_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bordereaux_officiels_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bordereaux_officiels_module_id_foreign` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `chapitres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chapitres` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `duree_en_heure` double NOT NULL DEFAULT '0',
  `ordre` int unsigned NOT NULL DEFAULT '0',
  `etape` int unsigned DEFAULT NULL,
  `type_chapitre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tuto-isole',
  `isOfficiel` tinyint(1) NOT NULL DEFAULT '1',
  `unite_apprentissage_id` bigint unsigned NOT NULL,
  `formateur_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_imitation_ua` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `chapitres_reference_unique` (`reference`),
  UNIQUE KEY `chapitres_code_unique` (`code`),
  KEY `chapitres_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  KEY `chapitres_formateur_id_foreign` (`formateur_id`),
  CONSTRAINT `chapitres_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chapitres_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `commentaire_realisation_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commentaire_realisation_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `commentaire` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dateCommentaire` datetime NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `formateur_id` bigint unsigned DEFAULT NULL,
  `apprenant_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `commentaire_realisation_taches_reference_unique` (`reference`),
  KEY `commentaire_realisation_taches_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `commentaire_realisation_taches_formateur_id_foreign` (`formateur_id`),
  KEY `commentaire_realisation_taches_apprenant_id_foreign` (`apprenant_id`),
  CONSTRAINT `commentaire_realisation_taches_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE SET NULL,
  CONSTRAINT `commentaire_realisation_taches_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `commentaire_realisation_taches_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mini_code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `module_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `competences_reference_unique` (`reference`),
  KEY `competences_module_id_foreign` (`module_id`),
  CONSTRAINT `competences_module_id_foreign` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `critere_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `critere_evaluations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `intitule` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `bareme` double NOT NULL DEFAULT '1',
  `ordre` int NOT NULL DEFAULT '0',
  `phase_evaluation_id` bigint unsigned NOT NULL,
  `unite_apprentissage_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `critere_evaluations_reference_unique` (`reference`),
  KEY `critere_evaluations_phase_evaluation_id_foreign` (`phase_evaluation_id`),
  KEY `critere_evaluations_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  CONSTRAINT `critere_evaluations_phase_evaluation_id_foreign` FOREIGN KEY (`phase_evaluation_id`) REFERENCES `phase_evaluations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `critere_evaluations_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_data_fields`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_data_fields` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `column_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_order` int NOT NULL,
  `db_nullable` tinyint(1) NOT NULL,
  `db_primaryKey` tinyint(1) NOT NULL,
  `db_unique` tinyint(1) NOT NULL,
  `calculable` tinyint(1) NOT NULL DEFAULT '0',
  `calculable_sql` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `default_value` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `e_model_id` bigint unsigned NOT NULL,
  `e_relationship_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_data_fields_reference_unique` (`reference`),
  KEY `e_data_fields_e_model_id_foreign` (`e_model_id`),
  KEY `e_data_fields_e_relationship_id_foreign` (`e_relationship_id`),
  CONSTRAINT `e_data_fields_e_model_id_foreign` FOREIGN KEY (`e_model_id`) REFERENCES `e_models` (`id`) ON DELETE CASCADE,
  CONSTRAINT `e_data_fields_e_relationship_id_foreign` FOREIGN KEY (`e_relationship_id`) REFERENCES `e_relationships` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_metadata`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_metadata` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value_boolean` tinyint(1) DEFAULT NULL,
  `value_string` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value_integer` int DEFAULT NULL,
  `value_float` double DEFAULT NULL,
  `value_date` date DEFAULT NULL,
  `value_datetime` datetime DEFAULT NULL,
  `value_enum` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `value_json` json DEFAULT NULL,
  `value_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `e_model_id` bigint unsigned DEFAULT NULL,
  `e_data_field_id` bigint unsigned DEFAULT NULL,
  `e_metadata_definition_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_metadata_reference_unique` (`reference`),
  KEY `e_metadata_e_model_id_foreign` (`e_model_id`),
  KEY `e_metadata_e_data_field_id_foreign` (`e_data_field_id`),
  KEY `e_metadata_e_metadata_definition_id_foreign` (`e_metadata_definition_id`),
  CONSTRAINT `e_metadata_e_data_field_id_foreign` FOREIGN KEY (`e_data_field_id`) REFERENCES `e_data_fields` (`id`) ON DELETE CASCADE,
  CONSTRAINT `e_metadata_e_metadata_definition_id_foreign` FOREIGN KEY (`e_metadata_definition_id`) REFERENCES `e_metadata_definitions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `e_metadata_e_model_id_foreign` FOREIGN KEY (`e_model_id`) REFERENCES `e_models` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_metadata_definitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_metadata_definitions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `groupe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `default_value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_metadata_definitions_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_models`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_models` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `table_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_pivot_table` tinyint(1) NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `e_package_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_models_reference_unique` (`reference`),
  KEY `e_models_e_package_id_foreign` (`e_package_id`),
  CONSTRAINT `e_models_e_package_id_foreign` FOREIGN KEY (`e_package_id`) REFERENCES `e_packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_packages_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `e_relationships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `e_relationships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_e_model_id` bigint unsigned NOT NULL,
  `target_e_model_id` bigint unsigned NOT NULL,
  `cascade_on_delete` tinyint(1) NOT NULL DEFAULT '0',
  `is_cascade` tinyint(1) NOT NULL DEFAULT '0',
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `column_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referenced_table` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referenced_column` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `through` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `with_column` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `morph_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `e_relationships_reference_unique` (`reference`),
  KEY `e_relationships_source_e_model_id_foreign` (`source_e_model_id`),
  KEY `e_relationships_target_e_model_id_foreign` (`target_e_model_id`),
  CONSTRAINT `e_relationships_source_e_model_id_foreign` FOREIGN KEY (`source_e_model_id`) REFERENCES `e_models` (`id`) ON DELETE CASCADE,
  CONSTRAINT `e_relationships_target_e_model_id_foreign` FOREIGN KEY (`target_e_model_id`) REFERENCES `e_models` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `emploi_temps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `emploi_temps` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `formateur_id` bigint unsigned NOT NULL,
  `annee_formation_id` bigint unsigned DEFAULT NULL,
  `remarque` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `est_actif` tinyint(1) NOT NULL DEFAULT '1',
  `gestion_automatique_absence` tinyint(1) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `emploi_temps_reference_unique` (`reference`),
  KEY `emploi_temps_annee_formation_id_foreign` (`annee_formation_id`),
  KEY `emploi_temps_formateur_id_date_debut_date_fin_index` (`formateur_id`,`date_debut`,`date_fin`),
  CONSTRAINT `emploi_temps_annee_formation_id_foreign` FOREIGN KEY (`annee_formation_id`) REFERENCES `annee_formations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `emploi_temps_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `equipe_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `equipe_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `projet_id` bigint unsigned NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `equipe_projets_reference_unique` (`reference`),
  KEY `equipe_projets_projet_id_foreign` (`projet_id`),
  KEY `equipe_projets_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `equipe_projets_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `equipe_projets_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_evaluation_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_evaluation_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_evaluation_projets_reference_unique` (`reference`),
  KEY `etat_evaluation_projets_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_evaluation_projets_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_chapitres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_chapitres` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int NOT NULL DEFAULT '0',
  `is_editable_only_by_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_chapitres_reference_unique` (`reference`),
  UNIQUE KEY `etat_realisation_chapitres_code_unique` (`code`),
  KEY `etat_realisation_chapitres_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_chapitres_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_competences_reference_unique` (`reference`),
  UNIQUE KEY `etat_realisation_competences_code_unique` (`code`),
  KEY `etat_realisation_competences_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_competences_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_micro_competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_micro_competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int NOT NULL DEFAULT '0',
  `is_editable_only_by_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_micro_competences_reference_unique` (`reference`),
  UNIQUE KEY `etat_realisation_micro_competences_code_unique` (`code`),
  KEY `etat_realisation_micro_competences_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_micro_competences_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_modules_reference_unique` (`reference`),
  UNIQUE KEY `etat_realisation_modules_code_unique` (`code`),
  KEY `etat_realisation_modules_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_modules_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_qcms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_qcms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_editable_by_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_qcms_reference_unique` (`reference`),
  KEY `etat_realisation_qcms_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_qcms_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_editable_only_by_formateur` tinyint(1) DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `formateur_id` bigint unsigned NOT NULL,
  `sys_color_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `workflow_tache_id` bigint unsigned NOT NULL,
  `ordre` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_taches_reference_unique` (`reference`),
  KEY `etat_realisation_taches_formateur_id_foreign` (`formateur_id`),
  KEY `etat_realisation_taches_sys_color_id_foreign` (`sys_color_id`),
  KEY `etat_realisation_taches_workflow_tache_id_foreign` (`workflow_tache_id`),
  CONSTRAINT `etat_realisation_taches_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `etat_realisation_taches_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`),
  CONSTRAINT `etat_realisation_taches_workflow_tache_id_foreign` FOREIGN KEY (`workflow_tache_id`) REFERENCES `workflow_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etat_realisation_uas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etat_realisation_uas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int NOT NULL DEFAULT '0',
  `is_editable_only_by_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etat_realisation_uas_reference_unique` (`reference`),
  UNIQUE KEY `etat_realisation_uas_code_unique` (`code`),
  KEY `etat_realisation_uas_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etat_realisation_uas_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `etats_realisation_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `etats_realisation_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ordre` int NOT NULL DEFAULT '0',
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `is_editable_by_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `etats_realisation_projets_reference_unique` (`reference`),
  UNIQUE KEY `etats_realisation_projets_code_unique` (`code`),
  KEY `etats_realisation_projets_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `etats_realisation_projets_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluateurs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organism` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluateurs_email_unique` (`email`),
  UNIQUE KEY `evaluateurs_reference_unique` (`reference`),
  KEY `evaluateurs_user_id_foreign` (`user_id`),
  CONSTRAINT `evaluateurs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_realisation_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_realisation_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `date_evaluation` date NOT NULL,
  `remarques` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `realisation_projet_id` bigint unsigned NOT NULL,
  `evaluateur_id` bigint unsigned NOT NULL,
  `etat_evaluation_projet_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_realisation_projets_reference_unique` (`reference`),
  KEY `evaluation_realisation_projets_realisation_projet_id_foreign` (`realisation_projet_id`),
  KEY `evaluation_realisation_projets_evaluateur_id_foreign` (`evaluateur_id`),
  KEY `evaluation_realisation_projets_etat_evaluation_projet_id_foreign` (`etat_evaluation_projet_id`),
  CONSTRAINT `evaluation_realisation_projets_etat_evaluation_projet_id_foreign` FOREIGN KEY (`etat_evaluation_projet_id`) REFERENCES `etat_evaluation_projets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `evaluation_realisation_projets_evaluateur_id_foreign` FOREIGN KEY (`evaluateur_id`) REFERENCES `evaluateurs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `evaluation_realisation_projets_realisation_projet_id_foreign` FOREIGN KEY (`realisation_projet_id`) REFERENCES `realisation_projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `evaluation_realisation_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evaluation_realisation_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `evaluation_realisation_projet_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` float DEFAULT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `evaluateur_id` bigint unsigned NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `evaluation_realisation_taches_reference_unique` (`reference`),
  KEY `evaluation_realisation_taches_evaluateur_id_foreign` (`evaluateur_id`),
  KEY `evaluation_realisation_taches_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `fk_evaltache_evalprojet` (`evaluation_realisation_projet_id`),
  CONSTRAINT `evaluation_realisation_taches_evaluateur_id_foreign` FOREIGN KEY (`evaluateur_id`) REFERENCES `evaluateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `evaluation_realisation_taches_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_evaltache_evalprojet` FOREIGN KEY (`evaluation_realisation_projet_id`) REFERENCES `evaluation_realisation_projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `feature_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feature_domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sys_module_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `feature_domains_name_unique` (`name`),
  UNIQUE KEY `feature_domains_slug_unique` (`slug`),
  UNIQUE KEY `feature_domains_reference_unique` (`reference`),
  KEY `feature_domains_sys_module_id_foreign` (`sys_module_id`),
  CONSTRAINT `feature_domains_sys_module_id_foreign` FOREIGN KEY (`sys_module_id`) REFERENCES `sys_modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `feature_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `feature_permission` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `feature_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `feature_permission_feature_id_foreign` (`feature_id`),
  KEY `feature_permission_permission_id_foreign` (`permission_id`),
  CONSTRAINT `feature_permission_feature_id_foreign` FOREIGN KEY (`feature_id`) REFERENCES `features` (`id`) ON DELETE CASCADE,
  CONSTRAINT `feature_permission_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `feature_domain_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `features_name_unique` (`name`),
  UNIQUE KEY `features_reference_unique` (`reference`),
  KEY `features_feature_domain_id_foreign` (`feature_domain_id`),
  CONSTRAINT `features_feature_domain_id_foreign` FOREIGN KEY (`feature_domain_id`) REFERENCES `feature_domains` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `filieres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `filieres` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `filieres_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `formateur_groupe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formateur_groupe` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `groupe_id` bigint unsigned NOT NULL,
  `formateur_id` bigint unsigned NOT NULL,
  KEY `formateur_groupe_groupe_id_foreign` (`groupe_id`),
  KEY `formateur_groupe_formateur_id_foreign` (`formateur_id`),
  CONSTRAINT `formateur_groupe_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`),
  CONSTRAINT `formateur_groupe_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `formateur_specialite`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formateur_specialite` (
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `specialite_id` bigint unsigned NOT NULL,
  `formateur_id` bigint unsigned NOT NULL,
  KEY `formateur_specialite_specialite_id_foreign` (`specialite_id`),
  KEY `formateur_specialite_formateur_id_foreign` (`formateur_id`),
  CONSTRAINT `formateur_specialite_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`),
  CONSTRAINT `formateur_specialite_specialite_id_foreign` FOREIGN KEY (`specialite_id`) REFERENCES `specialites` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `formateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `formateurs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `matricule` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom_arab` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom_arab` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tele_num` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diplome` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `echelle` int DEFAULT NULL,
  `echelon` int DEFAULT NULL,
  `profile_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `formateurs_matricule_unique` (`matricule`),
  UNIQUE KEY `formateurs_reference_unique` (`reference`),
  KEY `formateurs_user_id_foreign` (`user_id`),
  CONSTRAINT `formateurs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `groupes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `groupes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `filiere_id` bigint unsigned DEFAULT NULL,
  `annee_formation_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `groupes_reference_unique` (`reference`),
  KEY `groupes_filiere_id_foreign` (`filiere_id`),
  KEY `groupes_annee_formation_id_foreign` (`annee_formation_id`),
  CONSTRAINT `groupes_annee_formation_id_foreign` FOREIGN KEY (`annee_formation_id`) REFERENCES `annee_formations` (`id`),
  CONSTRAINT `groupes_filiere_id_foreign` FOREIGN KEY (`filiere_id`) REFERENCES `filieres` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `historique_realisation_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historique_realisation_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dateModification` datetime NOT NULL,
  `changement` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `isFeedback` tinyint(1) NOT NULL DEFAULT '0',
  `realisation_tache_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `historique_realisation_taches_reference_unique` (`reference`),
  KEY `historique_realisation_taches_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `historique_realisation_taches_user_id_foreign` (`user_id`),
  CONSTRAINT `historique_realisation_taches_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historique_realisation_taches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `live_codings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `live_codings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `tentative` int NOT NULL DEFAULT '1',
  `est_valide` tinyint(1) NOT NULL DEFAULT '0',
  `date_passage` datetime NOT NULL,
  `commentaire` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_codings_reference_unique` (`reference`),
  KEY `live_codings_realisation_tache_id_tentative_index` (`realisation_tache_id`,`tentative`),
  KEY `live_codings_est_valide_index` (`est_valide`),
  KEY `live_codings_date_passage_index` (`date_passage`),
  CONSTRAINT `live_codings_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `livrable_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `livrable_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int NOT NULL DEFAULT '0',
  `session_formation_id` bigint unsigned NOT NULL,
  `nature_livrable_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `livrable_sessions_reference_unique` (`reference`),
  KEY `livrable_sessions_session_formation_id_foreign` (`session_formation_id`),
  KEY `livrable_sessions_nature_livrable_id_foreign` (`nature_livrable_id`),
  CONSTRAINT `livrable_sessions_nature_livrable_id_foreign` FOREIGN KEY (`nature_livrable_id`) REFERENCES `nature_livrables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `livrable_sessions_session_formation_id_foreign` FOREIGN KEY (`session_formation_id`) REFERENCES `session_formations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `livrable_tache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `livrable_tache` (
  `tache_id` bigint unsigned NOT NULL,
  `livrable_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `livrable_tache_tache_id_foreign` (`tache_id`),
  KEY `livrable_tache_livrable_id_foreign` (`livrable_id`),
  CONSTRAINT `livrable_tache_livrable_id_foreign` FOREIGN KEY (`livrable_id`) REFERENCES `livrables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `livrable_tache_tache_id_foreign` FOREIGN KEY (`tache_id`) REFERENCES `taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `livrables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `livrables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nature_livrable_id` bigint unsigned NOT NULL,
  `projet_id` bigint unsigned NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_affichable_seulement_par_formateur` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `livrables_reference_unique` (`reference`),
  KEY `livrables_nature_livrable_id_foreign` (`nature_livrable_id`),
  KEY `livrables_projet_id_foreign` (`projet_id`),
  CONSTRAINT `livrables_nature_livrable_id_foreign` FOREIGN KEY (`nature_livrable_id`) REFERENCES `nature_livrables` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `livrables_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `livrables_realisations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `livrables_realisations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `lien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `livrable_id` bigint unsigned NOT NULL,
  `realisation_projet_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `livrables_realisations_reference_unique` (`reference`),
  KEY `livrables_realisations_livrable_id_foreign` (`livrable_id`),
  KEY `livrables_realisations_realisation_projet_id_foreign` (`realisation_projet_id`),
  CONSTRAINT `livrables_realisations_livrable_id_foreign` FOREIGN KEY (`livrable_id`) REFERENCES `livrables` (`id`),
  CONSTRAINT `livrables_realisations_realisation_projet_id_foreign` FOREIGN KEY (`realisation_projet_id`) REFERENCES `realisation_projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `log_activite_formateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_activite_formateurs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `formateur_id` bigint unsigned NOT NULL,
  `type_activite` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `duree_secondes` int unsigned NOT NULL DEFAULT '0',
  `date_activite` date NOT NULL,
  `semaine_annee` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `log_activite_formateurs_reference_unique` (`reference`),
  KEY `log_activite_formateurs_formateur_id_semaine_annee_index` (`formateur_id`,`semaine_annee`),
  KEY `log_activite_formateurs_formateur_id_date_activite_index` (`formateur_id`,`date_activite`),
  KEY `log_activite_formateurs_type_activite_index` (`type_activite`),
  CONSTRAINT `log_activite_formateurs_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `menu_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `menu_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `role_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `sys_module_id` bigint unsigned DEFAULT NULL,
  `label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fas fa-circle',
  `route_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route_params` json DEFAULT NULL,
  `url_pattern` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `permission_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ordre` int NOT NULL DEFAULT '100',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_custom` tinyint(1) NOT NULL DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `menu_items_reference_unique` (`reference`),
  KEY `menu_items_parent_id_foreign` (`parent_id`),
  KEY `menu_items_sys_module_id_foreign` (`sys_module_id`),
  KEY `menu_items_role_id_is_active_ordre_index` (`role_id`,`is_active`,`ordre`),
  CONSTRAINT `menu_items_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `menu_items_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `menu_items_sys_module_id_foreign` FOREIGN KEY (`sys_module_id`) REFERENCES `sys_modules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `micro_competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `micro_competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sous_titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int unsigned NOT NULL DEFAULT '0',
  `competence_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `micro_competences_reference_unique` (`reference`),
  UNIQUE KEY `micro_competences_code_unique` (`code`),
  KEY `micro_competences_competence_id_foreign` (`competence_id`),
  CONSTRAINT `micro_competences_competence_id_foreign` FOREIGN KEY (`competence_id`) REFERENCES `competences` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `mobilisation_uas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mobilisation_uas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `criteres_evaluation_prototype` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `criteres_evaluation_projet` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `bareme_evaluation_prototype` double DEFAULT NULL,
  `bareme_evaluation_projet` double DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `projet_id` bigint unsigned NOT NULL,
  `unite_apprentissage_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mobilisation_uas_reference_unique` (`reference`),
  KEY `mobilisation_uas_projet_id_foreign` (`projet_id`),
  KEY `mobilisation_uas_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  CONSTRAINT `mobilisation_uas_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mobilisation_uas_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `masse_horaire` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `isHaveUa` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `filiere_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `modules_reference_unique` (`reference`),
  KEY `modules_filiere_id_foreign` (`filiere_id`),
  CONSTRAINT `modules_filiere_id_foreign` FOREIGN KEY (`filiere_id`) REFERENCES `filieres` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nationalites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nationalites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nationalites_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `nature_livrables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nature_livrables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nature_livrables_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `niveaux_scolaires`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `niveaux_scolaires` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `niveaux_scolaires_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `data` json DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `controller_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`),
  UNIQUE KEY `permissions_reference_unique` (`reference`),
  KEY `permissions_controller_id_foreign` (`controller_id`),
  CONSTRAINT `permissions_controller_id_foreign` FOREIGN KEY (`controller_id`) REFERENCES `sys_controllers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `phase_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phase_evaluations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `coefficient` double NOT NULL DEFAULT '1',
  `ordre` int NOT NULL DEFAULT '0',
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phase_evaluations_reference_unique` (`reference`),
  UNIQUE KEY `phase_evaluations_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `phase_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phase_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ordre` int NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `presence_tache_absences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presence_tache_absences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `presence_id` bigint unsigned NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `ancien_etat_realisation_tache_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presence_tache_absence` (`presence_id`,`realisation_tache_id`),
  UNIQUE KEY `presence_tache_absences_reference_unique` (`reference`),
  KEY `presence_tache_absences_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `presence_tache_absences_ancien_etat_realisation_tache_id_foreign` (`ancien_etat_realisation_tache_id`),
  CONSTRAINT `presence_tache_absences_ancien_etat_realisation_tache_id_foreign` FOREIGN KEY (`ancien_etat_realisation_tache_id`) REFERENCES `etat_realisation_taches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `presence_tache_absences_presence_id_foreign` FOREIGN KEY (`presence_id`) REFERENCES `presences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presence_tache_absences_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `presences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `seance_formation_id` bigint unsigned NOT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `confirme_apprenant_at` timestamp NULL DEFAULT NULL,
  `est_present` tinyint(1) DEFAULT NULL,
  `remarque` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_presence_seance_apprenant` (`seance_formation_id`,`apprenant_id`),
  UNIQUE KEY `presences_reference_unique` (`reference`),
  KEY `presences_apprenant_id_foreign` (`apprenant_id`),
  CONSTRAINT `presences_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presences_seance_formation_id_foreign` FOREIGN KEY (`seance_formation_id`) REFERENCES `seance_formations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `phone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_picture` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `profiles_user_id_foreign` (`user_id`),
  CONSTRAINT `profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `groupe_id` bigint unsigned NOT NULL,
  `travail_a_faire` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `critere_de_travail` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `formateur_id` bigint unsigned NOT NULL,
  `filiere_id` bigint unsigned NOT NULL,
  `session_formation_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_auto_insert_chapitres` tinyint(1) NOT NULL DEFAULT '0',
  `is_auto_calcule_note_realisation` tinyint(1) NOT NULL DEFAULT '0',
  `is_session_formation` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `projets_reference_unique` (`reference`),
  KEY `projets_formateur_id_foreign` (`formateur_id`),
  KEY `projets_filiere_id_foreign` (`filiere_id`),
  KEY `projets_session_formation_id_foreign` (`session_formation_id`),
  KEY `projets_groupe_id_foreign` (`groupe_id`),
  CONSTRAINT `projets_filiere_id_foreign` FOREIGN KEY (`filiere_id`) REFERENCES `filieres` (`id`) ON DELETE CASCADE,
  CONSTRAINT `projets_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `projets_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`),
  CONSTRAINT `projets_session_formation_id_foreign` FOREIGN KEY (`session_formation_id`) REFERENCES `session_formations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `proposition_reponse_reponse_qcm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proposition_reponse_reponse_qcm` (
  `proposition_reponse_id` bigint unsigned NOT NULL,
  `reponse_qcm_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `prrq_proposition_reponse_fk` (`proposition_reponse_id`),
  KEY `prrq_reponse_qcm_fk` (`reponse_qcm_id`),
  CONSTRAINT `prrq_proposition_reponse_fk` FOREIGN KEY (`proposition_reponse_id`) REFERENCES `proposition_reponses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prrq_reponse_qcm_fk` FOREIGN KEY (`reponse_qcm_id`) REFERENCES `reponse_qcms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `proposition_reponses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proposition_reponses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `libelle` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_correcte` tinyint(1) NOT NULL DEFAULT '0',
  `ordre` int DEFAULT NULL,
  `question_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `proposition_reponses_reference_unique` (`reference`),
  KEY `proposition_reponses_question_id_foreign` (`question_id`),
  CONSTRAINT `proposition_reponses_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `qcms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qcms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `duree_minutes` int DEFAULT NULL,
  `is_duree_limitee` tinyint(1) NOT NULL DEFAULT '0',
  `is_publie` tinyint(1) NOT NULL DEFAULT '0',
  `formateur_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `qcms_reference_unique` (`reference`),
  KEY `qcms_formateur_id_foreign` (`formateur_id`),
  CONSTRAINT `qcms_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `enonce` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `explication` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_actif` tinyint(1) NOT NULL DEFAULT '1',
  `ordre` int DEFAULT NULL,
  `bareme` double DEFAULT NULL,
  `qcm_id` bigint unsigned DEFAULT NULL,
  `unite_apprentissage_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `questions_reference_unique` (`reference`),
  KEY `questions_qcm_id_foreign` (`qcm_id`),
  KEY `questions_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  CONSTRAINT `questions_qcm_id_foreign` FOREIGN KEY (`qcm_id`) REFERENCES `qcms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `questions_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_chapitres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_chapitres` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `commentaire_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dernier_update` datetime DEFAULT NULL,
  `realisation_ua_id` bigint unsigned NOT NULL,
  `realisation_tache_id` bigint unsigned DEFAULT NULL,
  `chapitre_id` bigint unsigned NOT NULL,
  `etat_realisation_chapitre_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_chapitres_reference_unique` (`reference`),
  KEY `realisation_chapitres_realisation_ua_id_foreign` (`realisation_ua_id`),
  KEY `realisation_chapitres_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `realisation_chapitres_chapitre_id_foreign` (`chapitre_id`),
  KEY `fk_rchap_etat` (`etat_realisation_chapitre_id`),
  CONSTRAINT `fk_rchap_etat` FOREIGN KEY (`etat_realisation_chapitre_id`) REFERENCES `etat_realisation_chapitres` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_chapitres_chapitre_id_foreign` FOREIGN KEY (`chapitre_id`) REFERENCES `chapitres` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_chapitres_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_chapitres_realisation_ua_id_foreign` FOREIGN KEY (`realisation_ua_id`) REFERENCES `realisation_uas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `progression_cache` double NOT NULL DEFAULT '0',
  `note_cache` double DEFAULT NULL,
  `bareme_cache` double DEFAULT NULL,
  `bareme_non_evalue_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `commentaire_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dernier_update` datetime DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `realisation_module_id` bigint unsigned NOT NULL,
  `competence_id` bigint unsigned NOT NULL,
  `etat_realisation_competence_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `progression_ideal_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `taux_rythme_cache` decimal(5,2) DEFAULT NULL,
  `pourcentage_non_valide_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_competences_reference_unique` (`reference`),
  KEY `realisation_competences_apprenant_id_foreign` (`apprenant_id`),
  KEY `realisation_competences_competence_id_foreign` (`competence_id`),
  KEY `realisation_competences_etat_realisation_competence_id_foreign` (`etat_realisation_competence_id`),
  KEY `realisation_competences_realisation_module_id_foreign` (`realisation_module_id`),
  CONSTRAINT `realisation_competences_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_competences_competence_id_foreign` FOREIGN KEY (`competence_id`) REFERENCES `competences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_competences_etat_realisation_competence_id_foreign` FOREIGN KEY (`etat_realisation_competence_id`) REFERENCES `etat_realisation_competences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_competences_realisation_module_id_foreign` FOREIGN KEY (`realisation_module_id`) REFERENCES `realisation_modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_micro_competences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_micro_competences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `progression_cache` double NOT NULL DEFAULT '0',
  `note_cache` double DEFAULT NULL,
  `bareme_cache` double DEFAULT NULL,
  `bareme_non_evalue_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `commentaire_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dernier_update` datetime DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `realisation_competence_id` bigint unsigned NOT NULL,
  `micro_competence_id` bigint unsigned NOT NULL,
  `etat_realisation_micro_competence_id` bigint unsigned DEFAULT NULL,
  `lien_livrable` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Lien vers le livrable de la micro-compétence',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `progression_ideal_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `taux_rythme_cache` decimal(5,2) DEFAULT NULL,
  `pourcentage_non_valide_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_micro_competences_reference_unique` (`reference`),
  KEY `realisation_micro_competences_apprenant_id_foreign` (`apprenant_id`),
  KEY `realisation_micro_competences_micro_competence_id_foreign` (`micro_competence_id`),
  KEY `fk_rmcomp_etat` (`etat_realisation_micro_competence_id`),
  KEY `realisation_micro_competences_realisation_competence_id_foreign` (`realisation_competence_id`),
  KEY `idx_rmc_appr_etat` (`apprenant_id`,`etat_realisation_micro_competence_id`),
  KEY `idx_rmc_mc_etat` (`micro_competence_id`,`etat_realisation_micro_competence_id`),
  CONSTRAINT `fk_rmcomp_etat` FOREIGN KEY (`etat_realisation_micro_competence_id`) REFERENCES `etat_realisation_micro_competences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_micro_competences_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_micro_competences_micro_competence_id_foreign` FOREIGN KEY (`micro_competence_id`) REFERENCES `micro_competences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_micro_competences_realisation_competence_id_foreign` FOREIGN KEY (`realisation_competence_id`) REFERENCES `realisation_competences` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `progression_cache` double NOT NULL DEFAULT '0',
  `note_cache` double DEFAULT NULL,
  `bareme_cache` double DEFAULT NULL,
  `bareme_non_evalue_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `note_cc_officielle` decimal(4,2) DEFAULT NULL,
  `note_efm_officielle` decimal(4,2) DEFAULT NULL,
  `statut_docimologique` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_cours',
  `commentaire_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dernier_update` datetime DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `module_id` bigint unsigned NOT NULL,
  `etat_realisation_module_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `progression_ideal_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `taux_rythme_cache` decimal(5,2) DEFAULT NULL,
  `pourcentage_non_valide_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_modules_reference_unique` (`reference`),
  KEY `realisation_modules_apprenant_id_foreign` (`apprenant_id`),
  KEY `realisation_modules_module_id_foreign` (`module_id`),
  KEY `realisation_modules_etat_realisation_module_id_foreign` (`etat_realisation_module_id`),
  CONSTRAINT `realisation_modules_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_modules_etat_realisation_module_id_foreign` FOREIGN KEY (`etat_realisation_module_id`) REFERENCES `etat_realisation_modules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_modules_module_id_foreign` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `cache_date_premiere_soumission` datetime DEFAULT NULL,
  `cache_date_lancement` datetime DEFAULT NULL,
  `cache_nombre_tentatives_prototype` smallint unsigned NOT NULL DEFAULT '0',
  `cache_est_valide_prototype_premier_essai` tinyint(1) DEFAULT NULL,
  `cache_date_validation_prototype` datetime DEFAULT NULL,
  `rapport` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `etats_realisation_projet_id` bigint unsigned DEFAULT NULL,
  `note_cache` double DEFAULT NULL,
  `bareme_cache` double DEFAULT NULL,
  `progression_execution_cache` double DEFAULT NULL,
  `progression_validation_cache` double DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `affectation_projet_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_projets_reference_unique` (`reference`),
  KEY `realisation_projets_etats_realisation_projet_id_foreign` (`etats_realisation_projet_id`),
  KEY `realisation_projets_apprenant_id_foreign` (`apprenant_id`),
  KEY `realisation_projets_affectation_projet_id_foreign` (`affectation_projet_id`),
  KEY `realisation_projets_cache_date_premiere_soumission_index` (`cache_date_premiere_soumission`),
  KEY `realisation_projets_cache_date_lancement_index` (`cache_date_lancement`),
  KEY `idx_rp_gating_premier_essai` (`cache_est_valide_prototype_premier_essai`),
  CONSTRAINT `realisation_projets_affectation_projet_id_foreign` FOREIGN KEY (`affectation_projet_id`) REFERENCES `affectation_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_projets_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`),
  CONSTRAINT `realisation_projets_etats_realisation_projet_id_foreign` FOREIGN KEY (`etats_realisation_projet_id`) REFERENCES `etats_realisation_projets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_qcms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_qcms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `affectation_qcm_projet_id` bigint unsigned DEFAULT NULL,
  `qcm_id` bigint unsigned DEFAULT NULL,
  `apprenant_id` bigint unsigned NOT NULL,
  `etat_realisation_qcm_id` bigint unsigned DEFAULT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `date_soumission` datetime DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `note_obtenu` double DEFAULT NULL,
  `statut` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_qcms_reference_unique` (`reference`),
  KEY `realisation_qcms_affectation_qcm_projet_id_foreign` (`affectation_qcm_projet_id`),
  KEY `realisation_qcms_qcm_id_foreign` (`qcm_id`),
  KEY `realisation_qcms_apprenant_id_foreign` (`apprenant_id`),
  KEY `realisation_qcms_etat_realisation_qcm_id_foreign` (`etat_realisation_qcm_id`),
  CONSTRAINT `realisation_qcms_affectation_qcm_projet_id_foreign` FOREIGN KEY (`affectation_qcm_projet_id`) REFERENCES `affectation_qcm_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_qcms_apprenant_id_foreign` FOREIGN KEY (`apprenant_id`) REFERENCES `apprenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_qcms_etat_realisation_qcm_id_foreign` FOREIGN KEY (`etat_realisation_qcm_id`) REFERENCES `etat_realisation_qcms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_qcms_qcm_id_foreign` FOREIGN KEY (`qcm_id`) REFERENCES `qcms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dateDebut` datetime DEFAULT NULL,
  `dateFin` datetime DEFAULT NULL,
  `is_live_coding` tinyint(1) NOT NULL DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tache_id` bigint unsigned NOT NULL,
  `note` double DEFAULT NULL,
  `remarque_evaluateur` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `realisation_projet_id` bigint unsigned NOT NULL,
  `etat_realisation_tache_id` bigint unsigned NOT NULL,
  `cache_nombre_revisions` int unsigned NOT NULL DEFAULT '0',
  `cache_date_entree_file` timestamp NULL DEFAULT NULL,
  `cache_date_debut_live_coding` timestamp NULL DEFAULT NULL,
  `cache_delai_attente_minutes` int unsigned DEFAULT NULL,
  `cache_session_live_coding_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarques_formateur` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `remarques_apprenant` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `tache_affectation_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_taches_reference_unique` (`reference`),
  KEY `realisation_taches_tache_id_foreign` (`tache_id`),
  KEY `realisation_taches_realisation_projet_id_foreign` (`realisation_projet_id`),
  KEY `realisation_taches_etat_realisation_tache_id_foreign` (`etat_realisation_tache_id`),
  KEY `realisation_taches_tache_affectation_id_foreign` (`tache_affectation_id`),
  KEY `realisation_taches_cache_date_entree_file_index` (`cache_date_entree_file`),
  KEY `realisation_taches_cache_session_live_coding_id_index` (`cache_session_live_coding_id`),
  CONSTRAINT `realisation_taches_etat_realisation_tache_id_foreign` FOREIGN KEY (`etat_realisation_tache_id`) REFERENCES `etat_realisation_taches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `realisation_taches_realisation_projet_id_foreign` FOREIGN KEY (`realisation_projet_id`) REFERENCES `realisation_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_taches_tache_affectation_id_foreign` FOREIGN KEY (`tache_affectation_id`) REFERENCES `tache_affectations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_taches_tache_id_foreign` FOREIGN KEY (`tache_id`) REFERENCES `taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_ua_projets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_ua_projets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` double DEFAULT NULL,
  `bareme` double NOT NULL DEFAULT '0',
  `remarque_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `realisation_ua_id` bigint unsigned NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_ua_projets_reference_unique` (`reference`),
  KEY `realisation_ua_projets_realisation_ua_id_foreign` (`realisation_ua_id`),
  KEY `realisation_ua_projets_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `idx_ruproj_ua_note` (`realisation_ua_id`,`note`),
  CONSTRAINT `realisation_ua_projets_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_ua_projets_realisation_ua_id_foreign` FOREIGN KEY (`realisation_ua_id`) REFERENCES `realisation_uas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_ua_prototype_reponse_qcm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_ua_prototype_reponse_qcm` (
  `realisation_ua_prototype_id` bigint unsigned NOT NULL,
  `reponse_qcm_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `ruptrq_realisation_ua_prototype_fk` (`realisation_ua_prototype_id`),
  KEY `ruptrq_reponse_qcm_fk` (`reponse_qcm_id`),
  CONSTRAINT `ruptrq_realisation_ua_prototype_fk` FOREIGN KEY (`realisation_ua_prototype_id`) REFERENCES `realisation_ua_prototypes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ruptrq_reponse_qcm_fk` FOREIGN KEY (`reponse_qcm_id`) REFERENCES `reponse_qcms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_ua_prototypes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_ua_prototypes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` double DEFAULT NULL,
  `bareme` double NOT NULL DEFAULT '0',
  `remarque_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `realisation_ua_id` bigint unsigned NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `note_qcm` double DEFAULT NULL,
  `barem_qcm` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_ua_prototypes_reference_unique` (`reference`),
  KEY `realisation_ua_prototypes_realisation_ua_id_foreign` (`realisation_ua_id`),
  KEY `realisation_ua_prototypes_realisation_tache_id_foreign` (`realisation_tache_id`),
  KEY `idx_rup_ua_note` (`realisation_ua_id`,`note`),
  CONSTRAINT `realisation_ua_prototypes_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_ua_prototypes_realisation_ua_id_foreign` FOREIGN KEY (`realisation_ua_id`) REFERENCES `realisation_uas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `realisation_uas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `realisation_uas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `progression_cache` double NOT NULL DEFAULT '0',
  `note_cache` double DEFAULT NULL,
  `bareme_cache` double DEFAULT NULL,
  `bareme_non_evalue_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `note_cc_cache` double DEFAULT NULL,
  `bareme_cc_cache` double DEFAULT NULL,
  `commentaire_formateur` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dernier_update` datetime DEFAULT NULL,
  `realisation_micro_competence_id` bigint unsigned NOT NULL,
  `unite_apprentissage_id` bigint unsigned NOT NULL,
  `etat_realisation_ua_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `progression_ideal_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  `taux_rythme_cache` decimal(5,2) DEFAULT NULL,
  `pourcentage_non_valide_cache` decimal(5,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `realisation_uas_reference_unique` (`reference`),
  KEY `realisation_uas_realisation_micro_competence_id_foreign` (`realisation_micro_competence_id`),
  KEY `realisation_uas_unite_apprentissage_id_foreign` (`unite_apprentissage_id`),
  KEY `fk_rua_etat` (`etat_realisation_ua_id`),
  CONSTRAINT `fk_rua_etat` FOREIGN KEY (`etat_realisation_ua_id`) REFERENCES `etat_realisation_uas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `realisation_uas_realisation_micro_competence_id_foreign` FOREIGN KEY (`realisation_micro_competence_id`) REFERENCES `realisation_micro_competences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `realisation_uas_unite_apprentissage_id_foreign` FOREIGN KEY (`unite_apprentissage_id`) REFERENCES `unite_apprentissages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `remediations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `remediations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `formateur_id` bigint unsigned NOT NULL,
  `type_remediation` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INDIVIDUELLE',
  `diagnostic` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `est_resolu` tinyint(1) NOT NULL DEFAULT '0',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remediations_reference_unique` (`reference`),
  KEY `remediations_realisation_tache_id_index` (`realisation_tache_id`),
  KEY `remediations_formateur_id_index` (`formateur_id`),
  KEY `remediations_type_remediation_index` (`type_remediation`),
  CONSTRAINT `remediations_formateur_id_foreign` FOREIGN KEY (`formateur_id`) REFERENCES `formateurs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `remediations_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `reponse_qcms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reponse_qcms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `realisation_qcm_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `date_reponse` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reponse_qcms_reference_unique` (`reference`),
  KEY `reponse_qcms_realisation_qcm_id_foreign` (`realisation_qcm_id`),
  KEY `reponse_qcms_question_id_foreign` (`question_id`),
  CONSTRAINT `reponse_qcms_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reponse_qcms_realisation_qcm_id_foreign` FOREIGN KEY (`realisation_qcm_id`) REFERENCES `realisation_qcms` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `resources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `projet_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resources_reference_unique` (`reference`),
  KEY `resources_projet_id_foreign` (`projet_id`),
  CONSTRAINT `resources_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `revision_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `revision_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `realisation_tache_id` bigint unsigned NOT NULL,
  `tentative` int NOT NULL DEFAULT '1',
  `date_demande` datetime NOT NULL,
  `message_formateur` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `date_soumission` datetime DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `est_valide` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `revision_taches_reference_unique` (`reference`),
  KEY `revision_taches_realisation_tache_id_tentative_index` (`realisation_tache_id`,`tentative`),
  KEY `revision_taches_date_demande_index` (`date_demande`),
  KEY `revision_taches_est_valide_index` (`est_valide`),
  CONSTRAINT `revision_taches_realisation_tache_id_foreign` FOREIGN KEY (`realisation_tache_id`) REFERENCES `realisation_taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_widget`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_widget` (
  `role_id` bigint unsigned NOT NULL,
  `widget_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `role_widget_role_id_foreign` (`role_id`),
  KEY `role_widget_widget_id_foreign` (`widget_id`),
  CONSTRAINT `role_widget_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_widget_widget_id_foreign` FOREIGN KEY (`widget_id`) REFERENCES `widgets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`),
  UNIQUE KEY `roles_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `seance_formations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seance_formations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `seance_planning_id` bigint unsigned NOT NULL,
  `date_seance` date NOT NULL,
  `remarque` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `est_cloturee` tinyint(1) NOT NULL DEFAULT '0',
  `forcer_confirmation_apprenant` tinyint(1) NOT NULL DEFAULT '0',
  `est_creee_automatiquement` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seance_planning_date` (`seance_planning_id`,`date_seance`),
  UNIQUE KEY `seance_formations_reference_unique` (`reference`),
  KEY `seance_formations_date_seance_index` (`date_seance`),
  CONSTRAINT `seance_formations_seance_planning_id_foreign` FOREIGN KEY (`seance_planning_id`) REFERENCES `seance_plannings` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `seance_plannings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seance_plannings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `emploi_temps_id` bigint unsigned NOT NULL,
  `groupe_id` bigint unsigned NOT NULL,
  `jour_semaine` tinyint unsigned NOT NULL,
  `code_seance` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `est_confirmee` tinyint(1) NOT NULL DEFAULT '0',
  `remarque` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_planning_et_jour_code_groupe` (`emploi_temps_id`,`jour_semaine`,`code_seance`,`groupe_id`),
  UNIQUE KEY `seance_plannings_reference_unique` (`reference`),
  KEY `seance_plannings_groupe_id_jour_semaine_code_seance_index` (`groupe_id`,`jour_semaine`,`code_seance`),
  CONSTRAINT `seance_plannings_emploi_temps_id_foreign` FOREIGN KEY (`emploi_temps_id`) REFERENCES `emploi_temps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `seance_plannings_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `session_formations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `session_formations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `jour_feries_vacances` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `thematique` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `objectifs_pedagogique` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remarques` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `titre_prototype` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description_prototype` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contraintes_prototype` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `titre_projet` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description_projet` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contraintes_projet` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `filiere_id` bigint unsigned DEFAULT NULL,
  `annee_formation_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `session_formations_reference_unique` (`reference`),
  KEY `session_formations_filiere_id_foreign` (`filiere_id`),
  KEY `session_formations_annee_formation_id_foreign` (`annee_formation_id`),
  CONSTRAINT `session_formations_annee_formation_id_foreign` FOREIGN KEY (`annee_formation_id`) REFERENCES `annee_formations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `session_formations_filiere_id_foreign` FOREIGN KEY (`filiere_id`) REFERENCES `filieres` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sous_groupes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sous_groupes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `groupe_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sous_groupes_reference_unique` (`reference`),
  KEY `sous_groupes_groupe_id_foreign` (`groupe_id`),
  CONSTRAINT `sous_groupes_groupe_id_foreign` FOREIGN KEY (`groupe_id`) REFERENCES `groupes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `specialites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `specialites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `specialites_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sys_colors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sys_colors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `hex` varchar(7) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sys_colors_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sys_controllers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sys_controllers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sys_module_id` bigint unsigned NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sys_controllers_name_unique` (`name`),
  UNIQUE KEY `sys_controllers_slug_unique` (`slug`),
  UNIQUE KEY `sys_controllers_reference_unique` (`reference`),
  KEY `sys_controllers_sys_module_id_foreign` (`sys_module_id`),
  CONSTRAINT `sys_controllers_sys_module_id_foreign` FOREIGN KEY (`sys_module_id`) REFERENCES `sys_modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sys_models`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sys_models` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `sys_module_id` bigint unsigned NOT NULL,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `icone` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sys_models_reference_unique` (`reference`),
  KEY `sys_models_sys_module_id_foreign` (`sys_module_id`),
  KEY `sys_models_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `sys_models_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sys_models_sys_module_id_foreign` FOREIGN KEY (`sys_module_id`) REFERENCES `sys_modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sys_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sys_modules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_active` int NOT NULL,
  `ordre` int NOT NULL,
  `version` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sys_color_id` bigint unsigned NOT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sys_modules_reference_unique` (`reference`),
  KEY `sys_modules_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `sys_modules_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tache_affectations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tache_affectations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tache_id` bigint unsigned NOT NULL,
  `affectation_projet_id` bigint unsigned NOT NULL,
  `pourcentage_realisation_cache` double NOT NULL DEFAULT '0',
  `seuil_live_coding` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `apprenant_live_coding_cache` json DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tache_affectations_tache_id_affectation_projet_id_unique` (`tache_id`,`affectation_projet_id`),
  UNIQUE KEY `tache_affectations_reference_unique` (`reference`),
  KEY `tache_affectations_affectation_projet_id_foreign` (`affectation_projet_id`),
  CONSTRAINT `tache_affectations_affectation_projet_id_foreign` FOREIGN KEY (`affectation_projet_id`) REFERENCES `affectation_projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tache_affectations_tache_id_foreign` FOREIGN KEY (`tache_id`) REFERENCES `taches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `dateDebut` datetime DEFAULT NULL,
  `dateFin` datetime DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int DEFAULT NULL,
  `priorite` int DEFAULT NULL COMMENT 'Niveau de priorité de la tâche, peut être NULL',
  `projet_id` bigint unsigned NOT NULL,
  `equipe_projet_id` bigint unsigned DEFAULT NULL,
  `phase_projet_id` bigint unsigned DEFAULT NULL,
  `note` double DEFAULT NULL,
  `is_live_coding_task` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'Indique si la tâche fait partie du live coding des apprenants',
  `seuil_live_coding` smallint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phase_evaluation_id` bigint unsigned DEFAULT NULL,
  `chapitre_id` bigint unsigned DEFAULT NULL,
  `mobilisation_ua_id` bigint unsigned DEFAULT NULL,
  `projet_origine_note_id` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `taches_reference_unique` (`reference`),
  KEY `taches_projet_id_foreign` (`projet_id`),
  KEY `taches_phase_evaluation_id_foreign` (`phase_evaluation_id`),
  KEY `taches_chapitre_id_foreign` (`chapitre_id`),
  KEY `taches_phase_projet_id_foreign` (`phase_projet_id`),
  KEY `taches_mobilisation_ua_id_foreign` (`mobilisation_ua_id`),
  KEY `taches_projet_origine_note_id_foreign` (`projet_origine_note_id`),
  KEY `taches_equipe_projet_id_foreign` (`equipe_projet_id`),
  CONSTRAINT `taches_chapitre_id_foreign` FOREIGN KEY (`chapitre_id`) REFERENCES `chapitres` (`id`) ON DELETE SET NULL,
  CONSTRAINT `taches_equipe_projet_id_foreign` FOREIGN KEY (`equipe_projet_id`) REFERENCES `equipe_projets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `taches_mobilisation_ua_id_foreign` FOREIGN KEY (`mobilisation_ua_id`) REFERENCES `mobilisation_uas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `taches_phase_evaluation_id_foreign` FOREIGN KEY (`phase_evaluation_id`) REFERENCES `phase_evaluations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `taches_phase_projet_id_foreign` FOREIGN KEY (`phase_projet_id`) REFERENCES `phase_projets` (`id`) ON DELETE SET NULL,
  CONSTRAINT `taches_projet_id_foreign` FOREIGN KEY (`projet_id`) REFERENCES `projets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `taches_projet_origine_note_id_foreign` FOREIGN KEY (`projet_origine_note_id`) REFERENCES `projets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `unite_apprentissages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `unite_apprentissages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type_ua` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ua-tuto',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordre` int unsigned NOT NULL DEFAULT '0',
  `micro_competence_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unite_apprentissages_reference_unique` (`reference`),
  UNIQUE KEY `unite_apprentissages_code_unique` (`code`),
  KEY `unite_apprentissages_micro_competence_id_foreign` (`micro_competence_id`),
  CONSTRAINT `unite_apprentissages_micro_competence_id_foreign` FOREIGN KEY (`micro_competence_id`) REFERENCES `micro_competences` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_model_filters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_model_filters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `model_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `context_key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `filters` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_model_filters_user_id_model_name_context_key_unique` (`user_id`,`model_name`,`context_key`),
  CONSTRAINT `user_model_filters_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_package_parametres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_package_parametres` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `package` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `parametres` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_package_parametres_user_pkg_unique` (`user_id`,`package`),
  CONSTRAINT `user_package_parametres_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_reference_unique` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `widget_utilisateurs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `widget_utilisateurs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `widget_id` bigint unsigned NOT NULL,
  `ordre` int NOT NULL DEFAULT '0',
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sous_titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `is_expanded` tinyint(1) NOT NULL DEFAULT '0',
  `parametres` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `widget_utilisateurs_user_id_foreign` (`user_id`),
  KEY `widget_utilisateurs_widget_id_foreign` (`widget_id`),
  CONSTRAINT `widget_utilisateurs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `widget_utilisateurs_widget_id_foreign` FOREIGN KEY (`widget_id`) REFERENCES `widgets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `widgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `widgets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `color` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `icon` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `definition_metier` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `formule_label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'card',
  `section` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default_visible` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int DEFAULT NULL,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `widgets_reference_unique` (`reference`),
  KEY `widgets_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `widgets_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `workflow_taches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workflow_taches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `titre` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `is_editable_only_by_formateur` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Indique si cet état est modifiable uniquement par le formateur',
  `reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ordre` int DEFAULT NULL,
  `sys_color_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workflow_taches_code_unique` (`code`),
  UNIQUE KEY `workflow_taches_titre_unique` (`titre`),
  UNIQUE KEY `workflow_taches_reference_unique` (`reference`),
  KEY `workflow_taches_sys_color_id_foreign` (`sys_color_id`),
  CONSTRAINT `workflow_taches_sys_color_id_foreign` FOREIGN KEY (`sys_color_id`) REFERENCES `sys_colors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'0001_01_02_000000_create_roles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'0001_01_03_000000_create_permissions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'0001_01_05_000000_create_role_user_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'0001_01_06_000000_create_permission_role_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'0002_01_01_000000_create_sys_colors_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'0002_01_01_000002_create_sys_modules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'0002_01_10_000000_create_sys_controllers_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'0002_01_20_105344_create_feature_domains_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'0002_01_30_105641_create_features_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'0002_01_31_000000_create_feature_permission_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'0002_01_32_000000_create_sys_models_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'0003_01_03_000003_create_feature_permission_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'0003_90_90_000000_create_apprenant_konosies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'0004_01_01_000000_create_filieres_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'0004_01_02_000000_create_modules_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'0004_01_04_000000_create_competences_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'0005_01_01_000000_create_niveaux_scolaires_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'0005_01_03_000000_create_nationalites_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'0005_01_03_000010_create_annee_formations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'0005_01_04_000000_create_groupes_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'0005_01_05_000000_create_apprenants_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'0005_01_07_000000_create_specialites_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'0005_01_08_000000_create_formateurs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'0005_01_09_000000_create_formateur_groupe_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'0005_01_10_000000_create_apprenant_groupe_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'0005_01_10_000000_create_formateur_specialite_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'0010_01_01_000000_create_widget_types_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'0010_01_02_000000_create_widget_operations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'0010_01_03_000000_create_widgets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2024_12_26_122739_create_nature_livrables_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2024_12_26_123348_create_projets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2024_12_26_123533_create_resources_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2024_12_26_123819_create_livrables_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2025_01_09_174213_create_e_metadata_definitions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2025_01_09_194546_create_e_packages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2025_01_09_195045_create_e_models_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2025_01_09_195912_create_e_relationships_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2025_01_09_195913_create_e_data_fields_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2025_01_09_195914_create_e_metadata_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2025_01_29_185601_create_etats_realisation_projets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2025_01_29_185602_create_affectation_projets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2025_01_30_150714_create_formateur_groupe_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2025_01_30_185358_create_realisation_projets_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2025_01_30_191645_create_livrables_realisations_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2025_02_16_085233_create_profiles_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2025_03_01_111510_create_etat_realisation_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2025_03_01_112813_create_priorite_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2025_03_01_112941_create_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2025_03_01_114121_create_realisation_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2025_03_01_114437_create_historique_realisation_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2025_03_01_114542_create_commentaire_realisation_taches_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2025_03_03_124351_update_realisation_taches_date_fields',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2025_03_03_130424_create_livrable_tache_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2025_03_03_132140_create_livrable_tache_table',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2025_03_04_171210_create_widget_utilisateurs_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2025_03_06_081943_create_workflow_taches_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2025_03_06_082519_add_workflow_tache_to_etat_realisation_taches_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2025_03_07_080906_add_remarques_to_realisation_taches_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2025_03_09_104844_add_calculable_to_e_data_fields_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (82,'2025_03_10_090419_add_calculable_sql_to_e_data_field',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (93,'2025_04_03_203624_create_role_widget_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (94,'2025_04_03_204114_create_role_widget_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (95,'2025_04_04_164020_add_sys_color_to_widgets_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (96,'2025_04_04_164246_add_icone_to_sys_models_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (97,'2025_04_04_184236_add_ordre_to_widgets_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (98,'2025_04_09_204251_add_is_affichable_column_to_livrables_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (99,'2025_04_12_114212_alter_default_value_column_in_e_metadata_definitions',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (100,'2025_04_13_074238_create_section_widgets_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (101,'2025_04_13_074404_add_section_widget_id_to_widgets_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (105,'2025_04_13_200545_add_sys_color_to_workflow_taches_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (106,'2025_04_16_170325_create_user_model_filters_table',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (107,'2025_04_19_115140_add_ordre_to_workflow_taches_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (108,'2025_04_19_115422_add_ordre_to_workflow_projets_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (109,'2025_04_19_115621_add_ordre_to_taches_table',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (110,'2025_04_26_191545_alter_affectation_projets_change_date_columns',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (111,'2025_04_29_080818_alter_realisation_taches_change_date_to_datetime',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (112,'2025_05_01_094340_add_user_id_is_feedback_to_historique_realisation_taches_table',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (113,'2025_05_01_103554_create_notifications_table',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (114,'2025_05_17_105706_add_note_to_taches_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (115,'2025_05_17_105814_add_note_to_realisation_taches_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (116,'2025_05_17_105946_add_is_formateur_evaluateur_to_affectation_projets_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (117,'2025_05_17_110438_create_evaluateurs_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (118,'2025_05_17_111522_create_evaluation_realisation_taches_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (119,'2025_05_17_111726_create_affectation_projet_evaluateur_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (120,'2025_05_17_112841_add_unique_formateur_id_to_evaluateurs_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (121,'2025_05_17_123338_create_affectationProjet_evaluateur_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (122,'2025_05_17_123340_create_affectationProjet_evaluateur_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (123,'2025_05_17_141618_add_reference_to_evaluateurs_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (124,'2025_05_17_141708_add_reference_to_evaluation_realisation_taches_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (125,'2025_05_17_143457_add_user_id_to_evaluateurs_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (126,'2025_05_17_205019_make_evaluateurs_user_id_nullable',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (127,'2025_05_18_162324_add_remarque_evaluateur_to_realisation_taches_table',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (128,'2025_06_03_111601_create_etat_evaluation_projets_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (129,'2025_06_03_111845_create_evaluation_realisation_projets_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (130,'2025_06_03_175648_add_evaluation_projet_foreign_to_realisation_taches_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (131,'2025_06_03_185702_add_note_to_evaluation_realisation_taches_table',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (132,'2025_06_13_095006_delete_evaluation_realisation_taches_without_projet_id',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (133,'2025_06_18_081751_create_sous_groupes_table',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (134,'2025_06_18_082224_create_apprenant_sous_groupe_table',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (135,'2025_06_18_083412_update_affectation_projets_add_sous_groupe_id',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (136,'2025_06_18_094700_create_apprenant_sousGroupe_table',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (137,'2025_06_21_120321_add_echelle_note_cible_to_affectation_projets_table',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (139,'2025_07_12_125922_create_livrable_tache_table',25);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (140,'2025_07_14_101307_create_micro_competences_table',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (141,'2025_07_14_101815_create_unite_apprentissages_table',27);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (142,'2025_07_14_102022_create_chapitres_table',28);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (143,'2025_07_19_144700_add_code_to_unite_apprentissages_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (144,'2025_07_19_150339_add_code_and_duree_to_chapitres_table',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (145,'2025_07_23_183609_create_phase_evaluations_table',31);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (146,'2025_07_23_183911_create_critere_evaluations_table',32);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (147,'2025_07_23_192910_add_unite_apprentissage_id_to_critere_evaluations_table',33);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (148,'2025_07_24_085112_create_etat_realisation_micro_competences_table',34);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (149,'2025_07_24_085304_create_etat_realisation_uas_table',35);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (151,'2025_07_24_085404_create_etat_realisation_chapitres_table',36);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (152,'2025_07_24_085625_create_realisation_micro_competences_table',37);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (153,'2025_07_24_090114_create_realisation_uas_table',38);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (155,'2025_07_24_090212_create_realisation_chapitres_table',39);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (156,'2025_07_24_090256_create_realisation_ua_prototypes_table',39);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (157,'2025_07_24_091203_create_realisation_ua_projets_table',40);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (158,'2025_07_24_095527_add_ordre_to_etat_realisation_micro_competences_table',41);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (159,'2025_07_24_095605_add_ordre_to_etat_realisation_chapitres_table',41);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (160,'2025_07_24_095656_add_ordre_to_etat_realisation_uas_table',41);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (162,'2025_07_25_130046_create_session_formations_table',42);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (163,'2025_07_25_131005_create_alignement_uas_table',42);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (164,'2025_07_25_131313_create_livrable_sessions_table',43);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (165,'2025_07_26_100252_update_projets_table',44);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (167,'2025_07_26_100429_create_mobilisation_uas_table',45);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (168,'2025_07_26_125311_add_phase_evaluation_and_chapitre_to_taches_table',46);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (169,'2025_07_26_130806_add_priorite_to_taches_table',47);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (170,'2025_07_28_173221_add_is_editable_only_by_formateur_to_workflow_taches_table',48);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (171,'2025_07_30_102459_update_etats_realisation_projets_table',49);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (172,'2025_07_30_123128_rename_order_to_ordre_in_sys_modules_table',50);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (173,'2025_07_30_161840_add_context_key_to_user_model_filter_table',51);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (174,'2025_07_30_162549_update_unique_key_on_user_model_filters_table',52);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (175,'2025_08_03_205207_alter_note_nullable_in_realisation_ua_tables',53);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (176,'2025_08_04_105012_update_realisation_uas_and_micro_competences_nullable_note',54);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (177,'2025_08_07_081245_create_tache_affectations_table',55);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (178,'2025_08_07_082723_add_is_live_coding_to_realisation_taches_table',56);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (179,'2025_08_07_110622_update_etat_realisation_tache_id_not_null_in_realisation_taches',57);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (180,'2025_08_07_112847_add_cache_fields_to_realisation_projets',58);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (181,'2025_08_07_114627_add_execution_and_validation_cache_to_realisation_projets',59);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (182,'2025_08_11_121010_create_etat_realisation_modules_table',60);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (183,'2025_08_11_121229_create_etat_realisation_competences_table',61);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (184,'2025_08_11_121519_create_realisation_modules_table',62);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (185,'2025_08_11_121605_create_realisation_competences_table',63);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (186,'2025_08_11_133637_add_realisation_competence_id_to_realisation_micro_competences_table',64);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (187,'2025_08_11_133827_add_realisation_module_id_to_realisation_competences_table',65);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (188,'2025_08_11_150213_add_code_to_etat_realisation_tables',66);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (189,'2025_08_13_213441_add_livrable_id_to_realisation_micro_competences_table',67);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (190,'2025_08_14_120622_drop_priorite_taches_with_fk_from_taches_table',68);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (191,'2025_08_16_171309_add_apprenant_live_coding_cache_to_tache_affectations_table',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (192,'2025_08_19_111852_add_progression_ideal_to_realisations_tables',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (193,'2025_08_19_113527_modifier_taux_rythme_cache_nullable_in_realisations_tables',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (194,'2025_08_23_205553_add_dernier_update_to_realisation_uas_and_chapitres_table',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (195,'2025_08_26_204946_update_mobilisation_uas_nullable_fields',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (196,'2025_08_29_173500_add_code_to_session_formations_table',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (197,'2025_08_29_190826_update_code_nullable_in_session_formations_table',69);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (198,'2025_10_06_075803_add_is_live_coding_task_to_taches_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (199,'2026_01_13_113749_create_phase_projets_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (200,'2026_01_13_113750_add_phase_projet_id_to_taches_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (201,'2026_01_18_115234_add_live_coding_phase_to_phase_projets',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (202,'2026_01_19_142000_add_mobilisation_ua_id_to_taches_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (203,'2026_03_30_113000_add_pourcentage_non_valide_to_realisations_tables',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (204,'2026_03_30_121500_add_bareme_non_evalue_to_realisation_tables',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (205,'2026_03_31_093800_add_note_cc_bareme_cc_to_realisation_uas_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (206,'2026_04_01_000000_add_is_have_ua_to_modules_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (207,'2026_04_06_080244_add_is_auto_insert_chapitres_to_projets_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (208,'2026_04_06_092654_add_is_imitation_ua_to_chapitres_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (209,'2026_04_20_135027_add_is_auto_calcule_note_realisation_to_projets_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (210,'2026_04_24_103643_create_label_projets_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (211,'2026_04_27_113951_create_labelProjet_realisationTache_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (212,'2026_04_27_113951_create_labelProjet_tache_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (213,'2026_04_27_113952_create_labelProjet_realisationTache_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (214,'2026_04_27_113952_create_labelProjet_tache_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (215,'2026_06_08_080250_add_projet_origine_note_id_to_taches_table',70);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (216,'2026_09_22_000001_create_etat_realisation_qcms_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (217,'2026_09_22_000002_create_qcms_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (218,'2026_09_22_000003_create_questions_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (219,'2026_09_22_000004_create_proposition_reponses_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (220,'2026_09_22_000006_create_affectation_qcm_projets_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (221,'2026_09_22_000007_create_realisation_qcms_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (222,'2026_09_22_200712_create_reponse_qcms_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (223,'2026_09_22_200919_create_proposition_reponse_reponse_qcm_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (224,'2026_09_22_201054_create_realisation_ua_prototype_reponse_qcm_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (225,'2026_09_23_215943_create_realisationUaPrototype_reponseQcm_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (226,'2026_09_23_215945_create_propositionReponse_reponseQcm_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (227,'2026_09_23_215945_create_realisationUaPrototype_reponseQcm_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (228,'2026_09_24_090615_add_qcm_notes_to_realisation_ua_prototypes_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (229,'2026_09_24_090626_add_saisie_auto_to_affectation_qcm_projets_table',71);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (230,'2026_10_04_091527_add_groupe_id_to_projets_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (231,'2026_10_04_092050_make_groupe_id_not_nullable_in_projets_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (232,'2026_10_04_092134_create_equipe_projets_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (233,'2026_10_04_092329_create_apprenant_equipe_projet_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (234,'2026_10_04_092953_create_apprenant_equipeProjet_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (235,'2026_10_04_092955_create_apprenant_equipeProjet_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (236,'2026_10_04_094923_add_equipe_projet_id_to_taches_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (237,'2026_10_04_121740_add_couleur_description_to_equipe_projets_table',72);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (238,'2026_10_13_120000_add_cache_date_lancement_to_affectation_projets_table',73);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (239,'2026_10_13_120100_add_cache_dashboard_columns_to_realisation_projets_table',73);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (240,'2026_10_13_130000_add_cache_gating_columns_to_realisation_projets_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (241,'2026_10_13_150000_add_is_session_formation_to_projets_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (242,'2026_10_13_160000_add_cache_nombre_revisions_to_realisation_taches_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (243,'2026_10_13_170000_create_log_activite_formateurs_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (244,'2026_10_13_180000_add_file_attente_columns_to_realisation_taches_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (245,'2026_10_13_190000_add_remediation_columns_to_affectation_projets',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (246,'2026_10_13_190100_create_remediations_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (247,'2026_10_13_200000_add_performance_indexes_for_pearson_to_realisation_uas',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (248,'2026_10_13_210000_add_performance_indexes_for_icp_to_realisation_micro_competences',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (249,'2026_10_13_220000_add_docimologie_columns_to_realisation_modules_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (250,'2026_10_13_220100_create_bordereaux_officiels_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (251,'2026_10_14_170000_create_live_codings_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (252,'2026_10_14_170100_add_en_remediation_workflow_and_etat_tache',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (253,'2026_10_14_170200_create_revision_taches_table',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (254,'2026_10_14_221500_add_a_valider_live_coding_workflow_and_etat_tache',74);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (255,'2026_10_26_130000_add_valide_intermediaire_and_absent_workflow_and_etat_tache',75);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (256,'2026_10_26_140000_update_absent_and_remediation_is_editable_only_by_formateur',76);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (257,'2026_11_19_140000_add_seuil_live_coding_to_affectation_projets_table',77);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (258,'2026_11_19_140000_add_seuil_live_coding_to_tache_affectations_table',77);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (259,'2026_11_19_140000_add_seuil_live_coding_to_taches_table',77);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (260,'2026_11_19_153000_make_seuil_live_coding_nullable_in_tache_affectations_table',78);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (261,'2026_11_19_153000_make_seuil_live_coding_nullable_in_taches_table',78);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (262,'2026_11_23_000000_add_etape_to_chapitres_table',79);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (263,'2026_11_30_084700_add_ordre_to_projets_table',80);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (264,'2026_12_02_000001_create_emploi_temps_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (265,'2026_12_02_000002_create_seance_plannings_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (266,'2026_12_02_000003_create_seance_formations_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (267,'2026_12_02_000004_create_presences_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (268,'2026_12_03_000001_add_forcer_confirmation_apprenant_to_seance_formations_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (269,'2026_12_03_000002_update_seance_planning_fk_on_seance_formations_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (270,'2026_12_03_000003_create_presence_tache_absences_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (271,'2026_12_04_000001_add_gestion_automatique_absence_to_emploi_temps_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (272,'2026_12_04_000002_add_est_creee_automatiquement_to_seance_formations_table',81);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (273,'2026_12_04_000001_create_categories_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (274,'2026_12_04_000002_create_tags_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (275,'2026_12_04_000003_create_articles_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (276,'2026_12_04_000004_create_article_tag_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (277,'2026_12_05_000001_refactor_pkg_widgets_v3_tables',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (278,'2026_12_07_000001_add_data_literacy_columns_to_widgets_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (279,'2026_12_07_000002_add_en_evaluation_workflow_tache',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (280,'2026_12_07_000003_add_surveillant_general_role_and_permissions',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (281,'2026_12_07_000004_drop_model_id_from_widgets_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (282,'2026_12_08_000001_create_snapshot_indicateur_recherches_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (283,'2026_12_08_000002_drop_snapshot_indicateur_recherches_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (284,'2026_12_13_000001_add_type_chapitre_to_chapitres_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (285,'2026_12_13_000002_add_type_ua_to_unite_apprentissages_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (286,'2026_12_13_000003_add_is_active_to_widgets_table',82);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (287,'2026_12_14_000001_rename_taches_actives_widget',83);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (288,'2026_12_14_000002_add_is_expanded_to_widget_utilisateurs_table',83);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (289,'2026_12_15_000001_add_parametres_to_widget_utilisateurs_table',84);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (290,'2026_12_15_000002_create_user_package_parametres_table',85);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (291,'2026_12_18_000001_rename_debut_seance_widget_to_activite_groupe_seance',86);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (292,'2026_12_22_000001_add_apprenant_role_to_absents_jour_widget',87);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (293,'2026_12_22_100001_create_menu_items_table',87);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (294,'2026_12_23_122313_drop_label_projets_table',88);
