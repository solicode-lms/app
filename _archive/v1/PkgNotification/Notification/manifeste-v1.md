# Manifeste Archive V1 — `PkgNotification::Notification`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `full_crud`
- **Ticket :** `T-050`

## Fichiers archivés
- `Models/Notification.php` : `$casts` (`data => array`, `sent_at => datetime`).
- `Services/NotificationService.php` : `$fieldsSearchable` (exclut `data`), `dataCalcul`, `sendNotification`, `sendNotificationToReadData`, `markAsRead`, `markAllAsReadForUser`, `getUnreadNotifications`, `countUnreadNotifications`.
- `Controllers/NotificationController.php` : `markAllAsRead` (`@DynamicPermissionIgnore`), `getUserNotifications` (`@DynamicPermissionIgnore`).
- `Routes/NotificationRoute.custom.php` : `notifications.getUserNotifications` (et route `notifications.markAllAsRead` présente dans `NotificationRoute.php` V1).
- `views/_dropdown.blade.php` : partial dropdown utilisé par `layouts.notifications` et `getUserNotifications()`.
- `views/custom/actions/show.blade.php` : lien vers `$entity->data['lien']` s'il existe, sinon modale Détail.
- `lang/notification.php` : libellés FR personnalisés.
