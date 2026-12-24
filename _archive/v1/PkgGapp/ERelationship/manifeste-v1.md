# Manifeste d'Archive V1 : `PkgGapp / ERelationship`

- **Date d'archivage :** `2026-12-24 18:08`
- **Entité cible :** `modules/PkgGapp/Models/ERelationship.php`
- **Archive :** `_archive/v1/PkgGapp/ERelationship/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/ERelationship.php` (`$allowReferenceUpdate = false`, `$with = ['sourceEModel', 'targetEModel']`)
  - `resources/lang/fr/eRelationship.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue `custom/` spécifique.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - `Controllers/Base/BaseERelationshipController.php` (marqueur `// Ce fichier est maintenu par ESSARRAJ Fouad` absent ; ancien contrôleur V1 avec double affectation `$this->eModelService = $eModelService;` et `compact('itemERelationship', 'eModels', 'eModels')` sans personnalisation métier critique au-delà du V1 standard)

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et le tri sur `Base3Service`.
- **Statistiques & Vues :** Restaurer `resources/lang/fr/eRelationship.php`.
- **Relations `EditHasMany` / Parents :** Enfant `EDataField` déjà en V3 (`EditHasMany` présent dans `_fields.blade.php`).
- **Champs inline, `dataCalcul` & modales :** Porter `$allowReferenceUpdate = false` et `$with` dans `Models/ERelationship.php` ; contrôler que `BaseERelationshipController` V3 couvre bien tous les besoins sans régression.
