# `PkgQcm` — Contexte IA

## 1. Mission & Périmètre (`100 % V3 ActiveUI`)
Conception des questionnaires QCM, banque de questions, affectation aux projets, assistant IA par UA et suivi des résultats :
1. **`Qcm` (`full_crud` V3)** : paramétrage (durée, publication par défaut bloquée si `0` question active, formateur propriétaire, suppression bloquée si passations existantes).
2. **`Question` (`full_crud` V3)** : énoncé, type `QuestionTypeEnum` (`Choix unique`, `Choix multiple`, `Vrai/Faux`), ordre automatique, barème, UA (`PkgCompetences`), compteur `proposition_reponses_count`, scope formateur `qcm.formateur.user` et suppression bloquée si réponses existantes.
3. **`PropositionReponse` (`embedded_crud` V3)** & **`ReponseQcm` (`embedded_crud` V3)** : sous-CRUDs embarqués (`EditHasMany` dans `Question` et `RealisationQcm`) ; `PropositionReponse` scopé `question.qcm.formateur.user` (suppression bloquée si liée à une réponse) et `ReponseQcm` scopé `OwnedByUser` (`realisationQcm.qcm.formateur.user`, `realisationQcm.apprenant.user`).
4. **`AffectationQcmProjet` (`embedded_crud` V3)** : affectation projet (`Qcm` / `AffectationProjet`), scope `qcm.formateur.user`, filtrage contextuel natif `scopeDataInEditContext` sur `affectation_projet_id` par formateur du QCM + garde serveur `BlException` (`AffectationQcmProjetService`), création automatique des `RealisationQcm` `A_FAIRE` et assistant IA 100 % en modales empilées (`ia-prompt-modal` via `promptData` / `importIaProcess` + modale `ia-questions-preview` via `questions`).
5. **`RealisationQcm` (`full_crud` V3)** : suivi des passages (`apprenant_nom_complet`, `affectation_label`), réinitialisation `initQcm`, scope `apprenant` (`is_publie = true`, `date_affectation <= now()`), intégration `PkgPasserQcm`.
6. **`EtatRealisationQcm` (`business_only`)** : référentiel d'états sans contrôleur/route CRUD (`--keep-business`), lié à `SysColor`.
7. **Pivots (`none`)** : `PropositionReponseReponseQcm`, `RealisationUaPrototypeReponseQcm`.

## 2. Architecture 3-Tiers & Services (`Base3Service`)
- **`RealisationQcmService`** : découpage en `RealisationQcmPassationTrait` (`initQcm`, `verifierEtatSoumission`, `calculerTempsRestant`, `demarrerQcm`, `sauvegarderReponses`, `soumettreQcm`) et `RealisationQcmScoringTrait` (`evaluerUaPrototypes`, `calculerNoteUa`, `beforeUpdateRules`, `update`, `updatedObserverJob`).
- **`QuestionService`** : filtres stateless (`qcm_id`, `unite_apprentissage_id`) et `importFromJson()`.
- **Hors-cadre transverse utilisé :** `RealisationQcmObserver` ➔ `JobManager` (`updatedObserverJob`) ➔ `RealisationUaPrototype` / `RealisationUa` (`calculerProgression`).

## 3. Détails à la Demande
- UI, routes custom & MenuRegistry : [ui-et-parametrage.md](./ui-et-parametrage.md)
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
