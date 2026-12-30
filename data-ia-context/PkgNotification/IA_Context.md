# `PkgNotification` — Contexte IA

## 1. Mission & Périmètre
Gestion des notifications utilisateurs (`Notification`) et du **socle générique de communication collaborative temps réel** (`Discussion`, `DiscussionMessage`) au sein d'Active LMS / SoliLMS (`100 %` V3 `ActiveUI`).

## 2. Entités & Liens Inter-Packages
- **`Notification`** (`notifications`, `full_crud` V3 `ActiveUI`) : Lié à `User` *(PkgAutorisation)*, `OwnedByUser` (`formateur`, `apprenant` sur `user`). Casts : `data => array`, `sent_at => datetime`.
- **`Discussion`** (`discussions`, `full_crud` V3 `ActiveUI`) : Fil polymorphique `(discussable_type, discussable_id)` avec contexte optionnel `(context_type, context_id)`, `aspect`, `titre`, `statut` (`DiscussionStatutEnum` : `ouverte`, `resolue`, `integree`, `fermee`), auteur `user_id`.
- **`DiscussionMessage`** (`discussion_messages`, `embedded_crud` V3 `ActiveUI`) : Messages rattachés à `Discussion` et `User`, édition réservée à l'auteur avec `edited_at` (badge `(modifié)`), suppression réservée à l'auteur.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Actions métier Notifications (`NotificationController` & `NotificationRoute.custom.php`) :**
  - `markAllAsRead` (`GET notifications/markAllAsRead`, `@DynamicPermissionIgnore`) : action secondaire `.aui-crud-subbar`, supporte JSON et redirection.
  - `getUserNotifications` (`GET notifications/getUserNotifications`, `@DynamicPermissionIgnore`) : alimente `_dropdown.blade.php` pour le menu de notifications.
- **Socle Générique de Communication & Gapp Native (`DiscussionService`, `DiscussionMessageService`, `DiscussionRoute.custom.php`) :**
  - Indicateur temps réel « est en train d'écrire... » partagé via `Modules\Core\Services\Concerns\HasChatTypingTrait` (cache TTL `4s`, réutilisé aussi par `CommentaireRealisationTacheService`).
  - Résolution dynamique des entités autorisées via `ALLOWED_TARGETS` (`SessionFormation`, `UniteApprentissage`, `Chapitre`, `Article`) et lecture YAML `gapp/entities/<Module>/<Entity>.yaml` pour toute entité activant `entity.discussions` ou `attribute.discussable` (directives natives `gapp3`).
  - Composants Blade ActiveUI réutilisables : `<x-ui.chat-thread>` (unifié sur `Discussion` et `RealisationTache`), `<x-ui.discussion-panel>` (workspace maître-détail), `<x-ui.discussion-modal>` (modale événementielle `gapp:open-discussions`).
- **Service (`NotificationService` sur `Base3Service`) :** `sendNotification()`, `sendNotificationToReadData()`, `markAsRead()`, `markAllAsReadForUser()`, `getUnreadNotifications()`, `countUnreadNotifications()`, `serializeItem()`.
