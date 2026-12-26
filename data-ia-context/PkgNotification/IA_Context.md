# `PkgNotification` — Contexte IA

## 1. Mission & Périmètre
Gestion des notifications utilisateurs et des alertes applicatives au sein d'Active LMS / SoliLMS (`100 %` V3 `ActiveUI`).

## 2. Entités & Liens Inter-Packages
- **`Notification`** (`notifications`, `full_crud` V3 `ActiveUI`) : Lié à `User` *(PkgAutorisation)*, `OwnedByUser` (`formateur`, `apprenant` sur `user`). Casts : `data => array`, `sent_at => datetime`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Actions métier (`NotificationController` & `NotificationRoute.custom.php`) :**
  - `markAllAsRead` (`GET notifications/markAllAsRead`, `@DynamicPermissionIgnore`) : action secondaire `.aui-crud-subbar` générée via `indexActions`, supporte JSON et redirection.
  - `getUserNotifications` (`GET notifications/getUserNotifications`, `@DynamicPermissionIgnore`) : alimente `_dropdown.blade.php` pour le menu de notifications.
- **Service (`NotificationService` sur `Base3Service`) :** `sendNotification()`, `sendNotificationToReadData()`, `markAsRead()`, `markAllAsReadForUser()`, `getUnreadNotifications()`, `countUnreadNotifications()`, `serializeItem()` (expose `data_lien` et `sent_at_human` pour `custom/_table.blade.php`).
- **Prérequis prêt :** Socle V3 prêt pour `T-015` (notifications sonores et préférence `Mute`).
