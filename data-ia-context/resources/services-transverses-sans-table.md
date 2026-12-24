# Mécanisme Transverse : Services Métier sans Table BDD

Lorsqu'un concept métier transversal n'a pas de table physique dédiée, créer un Service autonome dans `modules/Pkg[Nom]/Services/` au lieu de surcharger un Service d'entité.

- **Exemples réels :**
  - `SeanceService` (`PkgRealisationTache`) : découpage horaire des séances (`S1`, `S2`, `S3`).
  - `SituationPedagogiqueService` & `InactivitePedagogiqueService` (`PkgRealisationTache`) : macro-situations pédagogiques et calcul d'inactivité.
- **Consommation :** Résoudre via `app(NomService::class)` (jamais de requête directe sur un autre Model).
