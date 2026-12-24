# Contexte IA : `PkgFormation`

## 1. Mission & Périmètre
Socle du référentiel académique et du corps enseignant de Solicode LMS :
- Structure de formation (`Filiere`, `Module`, `AnneeFormation`, `Specialite`).
- Gestion des profils `Formateur` (création synchronisée du `User` et affectations groupes/spécialités).

## 2. Entités & Liens Inter-Packages
- **`Formateur`** (`formateurs`) : Profil enseignant (➔ `PkgAutorisation::User`, `PkgApprenants::Groupe`, `PkgEvaluateurs::Evaluateur`, `PkgCompetences::Chapitre`, `PkgCreationProjet::Projet`).
- **`Filiere`** (`filieres`) : Filière de formation (➔ `PkgApprenants::Groupe`, `PkgCreationProjet::Projet`, `PkgSessions::SessionFormation`).
- **`Module`** (`modules`) : Module d'enseignement (`isHaveUa`, `masse_horaire` ; ➔ `PkgCompetences::Competence`, `PkgApprentissage::RealisationModule`, `PkgTableauBord::BordereauxOfficiel`).
- **`AnneeFormation`** (`annee_formations`) : Millésime scolaire `YYYY-YYYY+1` (➔ `PkgApprenants::Groupe`, `PkgRealisationProjets::AffectationProjet`).
- **`Specialite`** (`specialites`) : Spécialité technique liée aux formateurs.

## 3. Cadre Suivi & Mécanismes Réutilisables
- **Cadres :** [gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Services réutilisables :**
  - `FormateurService` : `create()` (crée `User` rôle `FORMATEUR_ROLE`, email `@ofppt-edu.ma`), `initPassword()`, `getApprenants($formateur_id)`.
  - `AnneeFormationService` : `getOrCreateFromDateInscription(Carbon $date)` (seuil septembre `01/09`–`31/08`), `getCurrentAnneeFormation()`.
  - `ModuleService`, `SpecialiteService`, `FiliereService`.

## 4. Sous-Fichiers du Package
- **Structure BDD :** [database.md](./database.md)
- **Cas d'utilisation :** [use-cases.md](./use-cases.md)
- **UI & Paramétrage :** [ui-et-parametrage.md](./ui-et-parametrage.md)
