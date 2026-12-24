# Cas d'Utilisation & Règles Métier : `PkgRealisationProjets`

## 1. Acteurs
- **Formateur :** Affecte un projet à un groupe/sous-groupe, suit la progression et recalibre les notes selon l'échelle cible.
- **Apprenant :** Consulte ses projets affectés et dépose ses livrables finaux.

## 2. Cas d'Utilisation Principaux
- **UC-RPR-01 :** Affecter un projet à un groupe en initialisant automatiquement les réalisations projets et tâches de chaque apprenant.
- **UC-RPR-02 :** Déposer les livrables finaux d'un projet.
- **UC-RPR-03 :** Recalculer la note avec mise à l'échelle (`calculerNoteAvecEchelle()`).

## 3. Règles Métier Stables
- Si `echelle_note_cible` vaut `4`, la note proportionnelle est arrondie au quart de point.
