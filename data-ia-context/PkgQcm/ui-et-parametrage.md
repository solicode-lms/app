# `PkgQcm` — UI & Paramétrage ActiveUI (`V3`)

## 1. Vues `custom/` ActiveUI (`0` Bootstrap / `0` jQuery / `0` CDN)
- **`question/custom/_table.blade.php` :** badge `type_label` (`QuestionTypeEnum`) et compteur `proposition_reponses_count` chargés via `withCount` sans N+1.
- **`question/custom/_fields.blade.php` :** sélecteur `<select>` sur `QuestionTypeEnum::cases()` (`Choix unique`, `Choix multiple`, `Vrai/Faux`) + onglets `EditHasMany` vers `propositionReponses` et `reponseQcms`.
- **`realisationQcm/custom/_table.blade.php` & `custom/_show.blade.php` :** affichage `apprenant_nom_complet` (`nom prénom`), contexte `affectation_label` (`Projet — Groupe`), note enrichie `note_obtenu` (`note / note_bareme` ou badge neutre `Historique` si `note_bareme = 0` + auto-calcul `Prototype` / `Projet` sans N+1), bouton `Passer le QCM` et action `Initialiser le QCM` (`initQcm`).
- **`affectationQcmProjet/_fields.blade.php` (natif Gapp V3) :** métadonnée `scopeDataInEditContext` activée sur `affectation_projet_id` (`data-scope-edit-source-field="qcm_id"`, `data-scope-edit-api-url="{{ route('affectationProjets.getData') }}"`, `data-scope-edit-filter="qcm_id"`), consommant `AffectationProjetService::getData('qcm_id', $value)` pour restreindre la liste au formateur du QCM (y compris pour `root`).
- **`affectationQcmProjet/custom/_table.blade.php` & `custom/_index.blade.php` :** bouton secondaire `Générer un prompt IA` déclenchant `pkgqcm-open-ia-prompt` pour ouvrir la modale ActiveUI empilée `ia-prompt-modal` (`_ia_prompt_modal.blade.php` + composant global `iaPromptWorkspace`), disponible depuis `/admin/PkgQcm/affectationQcmProjets` et `Edit QCM`, sans quitter la page.
- **`affectationQcmProjet/custom/_ia_questions_preview_modal.blade.php` :** modale empilée `ia-questions-preview` affichant toutes les questions déjà posées par JSON ou enregistrées en base (`All` / `Dernier import JSON`, propositions + bonne réponse).
- **`affectationQcmProjet/prompt.blade.php` :** page de secours réutilisant le partiel partagé `_ia_prompt_workspace.blade.php` et `ia-questions-preview`.

## 2. Routes Custom, MenuRegistry & Parents V3
- **`AffectationQcmProjetRoute.custom.php` :** `affectationQcmProjets.prompt`, `affectationQcmProjets.promptData`, `affectationQcmProjets.questions`, `affectationQcmProjets.importIaProcess`, `affectationQcmProjets.getQuestionsCount`.
- **`MenuRegistry.php` :** ajout du groupe `Évaluations & QCM` (`qcms.index`, `questions.index`, `realisationQcms.index`) pour `formateur` et `Mes QCMs` (`realisationQcms.index`) pour `apprenant`.
- **Parents régénérés en V3 :** `Apprenant`, `AffectationProjet`, `Formateur`, `UniteApprentissage`.
