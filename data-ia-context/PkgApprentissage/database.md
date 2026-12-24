# `PkgApprentissage` — Structure Base de Données

- **5 paliers de réalisation :** `RealisationModule`, `RealisationCompetence`, `RealisationChapitre`, `RealisationUa` (`RealisationUaProjet`, `RealisationUaPrototype`), `RealisationMicroCompetence`.
- **Nomenclature d'états :** `EtatRealisation...` associée à chaque palier.
- **Relations :** Propagation ascendante depuis `PkgRealisationTache` et les épreuves pratiques vers les compétences (`PkgCompetences`) et modules (`PkgFormation`).
