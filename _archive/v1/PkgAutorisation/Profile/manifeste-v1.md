# Manifeste d'Archive V1 : `PkgAutorisation / Profile`

- **Date d'archivage :** `2026-12-25 15:12`
- **Entité cible :** `modules/PkgAutorisation/Models/Profile.php`
- **Archive :** `_archive/v1/PkgAutorisation/Profile/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/Profile.php` (`__toString()` via `$this->user->email`, `generateReference()` via `$this->user->reference`).
  - `Services/ProfileService.php` (`update()` : vérifie `old_password` via `Hash::check`, interdit `"12345678"`, interdit mot de passe identique, met à jour `$user->password` et `$user->must_change_password = false`).
  - `Controllers/ProfileController.php` (`index()` : flash `warning` si `Auth::user()->must_change_password`).
  - `App/Requests/ProfileRequest.php` (`rules()` incluant `password` `nullable|min:8|confirmed` et `old_password` `nullable`, plus `messages()`).
  - `resources/lang/fr/profile.php` (libellés FR incluant `old_password`, `password`, `confirm_password`).
- **Vues `custom/` & vues de base contenant `inputFields` V1 :**
  - `resources/views/profile/_fields.blade.php` (contient les champs virtuels V1 générés via `inputFields` : `old_password`, `password`, `password_confirmation`, plus `editableFieldsByRoles` sur `user_id` réservé à `root`).
  - `resources/views/profile/custom/_fields.blade.php` (`146` lignes : ancienne surcharge `@section('profile-form2')` désactivée).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (les `8` fichiers PHP `Base/` + `ProfileRoute.php` et `9` vues de base portaient le lock `ESSARRAJ Fouad` ; `profile/_fields.blade.php` est archivé à cause des champs `inputFields` non câblés en V3).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Champs mot de passe (`old_password`, `password`, `password_confirmation`) :** `gapp3` ne consomme plus `inputFields` en V3. Porter la section changement de mot de passe dans `resources/views/profile/custom/_fields.blade.php` (sans `<form>` imbriqué, compatible `entityFormModal` / Alpine V3), et conserver `ProfileRequest` + `ProfileService::update()`.
- **Redirection `MenuRegistry` (`profiles.index?action=edit&id={auth_id}`) :** Préserver l'ouverture automatique de la modale d'édition du profil via les paramètres d'URL `action=edit&id=...` en V3 (`_index.blade.php` / `dataGrid` / `UrlQuerySync`) ainsi que le flash `must_change_password` dans `ProfileController::index()`.
- **Scope `ownedByUser` & `editableFieldsByRoles` :** Vérifier `ownedByUser` (`formateur`, `apprenant` sur `user`) et l'édition de `user_id` restreinte à `root` dans `BaseProfileService` / `BaseProfileController` V3.
- **Cohabitation V1/V3 :** Activer `V1CompatibilityTrait` dans `ProfileService` si des vues ou contrôleurs V1 appellent encore `ProfileService`.
- **Langue (`resources/lang/fr/profile.php`) :** Restaurer `old_password`, `password`, `confirm_password` et les libellés FR après `-i`.
