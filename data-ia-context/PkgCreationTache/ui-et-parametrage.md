# UI & Paramétrage : `PkgCreationTache`

## 1. Eager Loading & Filtres (`Tache` V3)
- `$index_with_relations = ['projet', 'equipeProjet.sysColor', 'phaseProjet', 'phaseEvaluation', 'chapitre', 'mobilisationUa.uniteApprentissage', 'projetOrigineNote', 'livrables']`.
- Filtres stateless : `equipe_projet_id`, `phase_evaluation_id`, `projet_id`, `phase_projet_id`, `mobilisation_ua_id`, `projet_origine_note_id`.
- `TacheGetterTrait::getData('equipe_projet_id', $id)` inclut les tâches communes du projet (`equipe_projet_id IS NULL`).

## 2. Particularités UI (`custom/`)
- `tache/custom/_table.blade.php` : carte `<article class="tache-card">` dans la colonne `titre` (`--equipe-color`, `chapitre_lien`, `phaseEvaluation`, extrait `description`, `priorite`, `dateDebut`/`dateFin`, `chapitre_duree_en_heure`, `note / projet_total_notes`, icône Live Coding, `mobilisationUa`, `equipeProjet`) + `note / projet_total_notes` et Drag & Drop `ordre` groupé par `projet_id`.
- `tache/custom/_fields.blade.php` : affichage conditionnel Alpine/JS du champ `seuil_live_coding` (%) piloté par `is_live_coding_task`.
- Onglets `EditHasMany` de `Tache` (`realisationTache`, `tacheAffectation`) ignorés tant que `PkgRealisationTache` reste en V1 ; onglets `Tache` réactivés dans `MobilisationUa` et `EquipeProjet` V3.
