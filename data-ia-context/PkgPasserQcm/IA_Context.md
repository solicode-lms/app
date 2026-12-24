# `PkgPasserQcm` — Contexte IA

## 1. Mission & Périmètre
Interface et workflow interactif côté apprenant pour le déroulement des examens QCM en ligne (s'appuie sur les modèles de `PkgQcm`) :
1. Démarrage et contrôle du timer (timestamp début, temps restant).
2. Navigation pas-à-pas avec sauvegarde AJAX des brouillons.
3. Clôture et soumission finale avec calcul de note.

## 2. Entités & Liens Inter-Packages
- Aucun modèle propre dans `PkgPasserQcm` ; consomme `Qcm`, `Question`, `PropositionReponse`, `RealisationQcm` et `ReponseQcm` *(PkgQcm)*.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre :** Interface applicative dédiée (hors CRUD Gapp standard) — utilise le contrôleur et la couche Service de `PkgQcm` / `PkgPasserQcm`.

## 4. Détails à la Demande
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Particularités UI : [ui-et-parametrage.md](./ui-et-parametrage.md)
