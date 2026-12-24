# `PkgQcm` — Contexte IA

## 1. Mission & Périmètre
Conception des questionnaires QCM, banque de questions, affectation aux projets et suivi des résultats :
1. Paramétrage de `Qcm` (durée, barème, module/projet).
2. Questions (`Question`) et choix (`PropositionReponse`).
3. Affectation (`AffectationQcmProjet`) et sessions passées (`RealisationQcm`, `ReponseQcm`).

## 2. Entités & Liens Inter-Packages
- **`Qcm`** (`qcms`) : Lié à `Question`, `AffectationQcmProjet`, `Formateur` *(PkgFormation)*.
- **`Question`** (`questions`) : Liée à `Qcm`, `PropositionReponse`, `Chapitre` *(PkgCompetences)*.
- **`PropositionReponse`** (`proposition_reponses`) : Choix avec `est_correcte` et `valeur`.
- **`RealisationQcm`** (`realisation_qcms`) : Liée à `Qcm`, `Apprenant` *(PkgApprenants)*, `EtatRealisationQcm`, `ReponseQcm`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Hors-cadre transverse utilisé :** Calcul automatique des notes et synchronisation asynchrone via Observer + `JobManager` ➔ [job-manager-polling.md](../resources/job-manager-polling.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
