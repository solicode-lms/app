# `PkgQcm` — UI & Paramétrage ActiveUI (`V3`)

## 1. Vues `custom/` ActiveUI (`0` Bootstrap / `0` jQuery / `0` CDN)
- **`question/custom/_table.blade.php` :** badge `type_label` (`QuestionTypeEnum`) et compteur `proposition_reponses_count` chargés via `withCount` sans N+1.
- **`question/custom/_fields.blade.php` :** sélecteur `<select>` sur `QuestionTypeEnum::cases()` (`Choix unique`, `Choix multiple`, `Vrai/Faux`) + onglets `EditHasMany` vers `propositionReponses` et `reponseQcms`.
- **`realisationQcm/custom/_table.blade.php` & `custom/_show.blade.php` :** affichage `apprenant_nom_complet` (`nom prénom`), contexte `affectation_label` (`Projet — Groupe`), note enrichie `note_obtenu` (`note / note_bareme` ou badge neutre `Historique` si `note_bareme = 0` + auto-calcul `Prototype` / `Projet` sans N+1), bouton `Passer le QCM` et action `Initialiser le QCM` (`initQcm`).
- **`affectationQcmProjet/_fields.blade.php` (natif Gapp V3) :** métadonnée `scopeDataInEditContext` activée sur `affectation_projet_id` (`data-scope-edit-source-field="qcm_id"`, `data-scope-edit-api-url="{{ route('affectationProjets.getData') }}"`, `data-scope-edit-filter="qcm_id"`), consommant `AffectationProjetService::getData('qcm_id', $value)` pour restreindre la liste au formateur du QCM (y compris pour `root`).
- **`affectationQcmProjet/custom/_table.blade.php` :** bouton secondaire `Générer un prompt IA` vers `affectationQcmProjets.prompt`.
- **`affectationQcmProjet/prompt.blade.php` :** interface `@extends('layouts.admin-tw')` 100 % Alpine.js + ActiveUI (paramètres persistés, accordéon par UA, éditeur JSON sans CDN avec formatage au collage, modale `<x-ui.modal name="ia-questions-preview">`).

## 2. Routes Custom, MenuRegistry & Parents V3
- **`AffectationQcmProjetRoute.custom.php` :** `affectationQcmProjets.prompt`, `affectationQcmProjets.importIaProcess`, `affectationQcmProjets.getQuestionsCount`.
- **`MenuRegistry.php` :** ajout du groupe `Évaluations & QCM` (`qcms.index`, `questions.index`, `realisationQcms.index`) pour `formateur` et `Mes QCMs` (`realisationQcms.index`) pour `apprenant`.
- **Parents régénérés en V3 :** `Apprenant`, `AffectationProjet`, `Formateur`, `UniteApprentissage`.
