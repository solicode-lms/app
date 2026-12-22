# Guide Utilisateur : Pilotage, Responsable de Formation & Administration (`Solicode LMS`)

> **Rôle cible :** `admin` *(Responsable de Formation / Administration — publié dans SoliLMS — bouton `? Aide` contextuel par étape)*

## Étape 1 — Lire le Pilotage Macro par Filière, `Groupe` & `UA` {#pilotage-macro-filiere-ua}
- Consultez dans votre Tableau de bord de Pilotage la **couverture des `UA` existantes** par filière, module et **`Groupe`** (`Cohorte = Groupe`), sans entrer dans le détail des tutoriels.
- Considérez la **`masse_horaire`** des modules comme une **donnée indicative uniquement** : la durée réelle d'une `Session` (`Projet`) varie selon les groupes et les semaines de rattrapage.
- Vérifiez que chaque `Groupe` dispose d'un formateur actif, suit le calendrier annuel du **`Live Coding N2`** et que **tous les apprenants mènent des tâches actives** (cible : `0` apprenant sans tâche active).
- Rappel de périmètre : ce suivi reste autonome, sans gestion RH des formateurs et sans relation hiérarchique avec l'`Admin-Formateur`.

## Étape 2 — Vérifier les Preuves d'Audit Hors IA & Générer les `PV d'EFM` {#pilotage-audit-pv}
- Préparez vos audits externes à partir des preuves d'évaluation **hors IA** : temps d'attente moyen au Live Coding Discord, taux de rattrapage, taux de remédiation et trace transparente des notes (`QCM 65 % + Fil Rouge 35 % − sanctions`).
- Les formateurs paramètrent librement leurs pourcentages et barèmes de sanction, tant que la règle reste logique et justifiable en audit.
- Avant l'export de fin de module, lancez le **contrôle de complétude** : si une `UA`, une note ou une épreuve manque, la génération reste bloquée avec une alerte explicite.
- Dès que le module est complet, déclenchez la génération automatique des notes et des **`PV d'EFM`**.

## Étape 3 — Gérer les Comptes, Accès et Menus {#gestion-acces-menus}
- Créez les comptes utilisateurs (`User`), contrôlez le changement du mot de passe provisoire (`must_change_password`), puis rattachez chaque formateur à ses spécialités et ses `Groupe`.
- Attribuez les rôles officiels et configurez les permissions d'accès aux écrans et menus par domaine fonctionnel (`FeatureDomain` / `Feature`), plutôt que permission par permission.
- Lorsqu'un utilisateur possède plusieurs rôles (ex. `admin-formateur` et `formateur`), indiquez-lui qu'il peut filtrer son menu et ses widgets sur un seul rôle actif grâce au sélecteur de rôle.

## Étape 4 — Consulter et Diffuser les Guides Utilisateurs {#consultation-guides}
- Consultez à tout moment les `6` guides Markdown par rôle (`formateur`, `apprenant`, `admin-formateur`, `surveillant-general`, `chercheur`, `admin`) depuis les boutons **`? Aide`** contextuels de l'interface.
- Appuyez-vous sur ces guides pour harmoniser les pratiques de salle sur les règles sensibles : cycle de présence, `Live Coding N1` et `N2`, éthique des indicateurs et complétude avant `PV d'EFM`.
