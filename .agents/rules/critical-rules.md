---
trigger: always_on
priority: 1
---

# 🛑 Règles Critiques Inviolables (Golden Rules)

Ces règles sont **INVIOLABLES**. Elles garantissent la stabilité, la sécurité et la maintenabilité des applications propulsées par Gapp et le socle multi-couches.

## 1. Intégrité du Code & Base de Données
- **Aucune Commande Destructive :** Interdiction absolue de proposer ou d'exécuter des commandes destructives (`DROP TABLE`, `rm -rf`, `migrate:fresh`) sans avertissement formel et validation explicite du développeur.
- **Respect du Code Existant :** Ne jamais renommer de classes/méthodes publiques ou supprimer du code fonctionnel sans justification validée.
- **Migrations (LIGNE ROUGE ABSOLUE) :**
  - Toute nouvelle table principale DOIT comporter une colonne `$table->string('reference')->unique();`.
  - **L'AGENT A L'INTERDICTION FORMELLE D'EXÉCUTER `php artisan migrate` OU `migrate:rollback`.** L'agent doit uniquement générer le code du fichier de migration, demander au concepteur humain de lancer la commande lui-même, **puis s'arrêter et attendre sa confirmation explicite avant de continuer** (tests dépendants du nouveau schéma, exécution de seeders ou clôture de la tâche).
- **Gestion Git (LIGNE ROUGE ABSOLUE) :**
  - **L'AGENT A L'INTERDICTION FORMELLE D'EXÉCUTER `git commit`, `git push` OU DE VALIDER DES VERSIONS.**
  - L'agent prépare et valide le code, mais la validation Git (`git commit`) appartient exclusivement au développeur et concepteur humain.
- **Dépendances Node.js & Zéro CDN (LIGNE ROUGE ABSOLUE) :**
  - Interdiction d'utiliser des CDN externes pour charger des bibliothèques frontend (ex: Alpine.js, iziModal, CSS/JS tiers) dans les layouts et vues ; toutes les dépendances doivent être installées localement via `npm` et compilées par Vite.
  - **L'AGENT A L'INTERDICTION FORMELLE D'EXÉCUTER `npm install` OU D'AJOUTER UN PACKAGE NODE.JS SANS VALIDATION DU CONCEPTEUR.** L'agent doit d'abord obtenir la confirmation du concepteur humain, lui demander d'exécuter lui-même la commande `npm install <package>`, **puis s'arrêter et attendre sa confirmation explicite avant de poursuivre** (`npm run build`, tests ou finalisation).

## 2. Le Générateur Gapp (Intégrité & Découpage)
- **Fichiers Protégés (`Base/`) :**
  - Ne **JAMAIS** modifier un fichier situé dans un dossier `Base/` ou dont le nom commence par `Base` (ex: `BaseFiliere.php`, `BaseFiliereService.php`). Ces fichiers sont 100 % générés et écrasés par Gapp.
  - **Classes Enfants PHP (`[Model].php`, `[Model]Service.php`) :** L'agent y injecte le code métier. Si un fichier enfant PHP contient la mention `// Ce fichier est maintenu par ESSARRAJ Fouad`, l'agent **doit la supprimer** pour y insérer son code métier.
  - **Fichiers Vues (Blade) :** Si un fichier Blade (`.blade.php`) contient la mention `{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}`, l'agent a l'**INTERDICTION** de le modifier directement. Il doit utiliser le sous-dossier `custom/` (ex: `custom/_table.blade.php`), ou documenter une issue dans `cahiers-charges/PkgGapp/` pour enrichir le générateur Gapp.
- **Dossier `db_schemas/` (LIGNE ROUGE) :** Ne **JAMAIS** lire ni modifier les autres fichiers du dossier `db_schemas/` (réservés au moteur interne de Gapp), **à l'exception de `db_schemas/modules.json`** qui peut être consulté et mis à jour uniquement pour y déclarer les nouvelles tables sous leur package après création des fichiers de migration et avant la génération CRUD avec Gapp.
- **Attributs `$fillable` :** Ne jamais surcharger `$fillable` manuellement dans les classes enfants Eloquent : la liste est gérée par Gapp dans les classes `Base/`.
- **Méthodes CRUD dans les Contrôleurs :** Ne jamais surcharger entièrement `create()`, `edit()` ou `show()`. Utiliser le pattern Template Method : surcharger `dataForCreateView()`, `dataForEditView()`, `dataForShowView()`.

## 3. Architecture 3-Tiers & Couche Service
- **Contrôleurs Fins :** Les contrôleurs héritent d'`AdminController` (ou `PublicController`). Ils ne gèrent que la requête HTTP, l'autorisation, la validation via `FormRequest` et la réponse.
- **Toute modification de données passe par le Service :** Interdiction d'appeler `$model->save()`, `$model->update()`, ou `$model->delete()` directement dans les contrôleurs. Toujours appeler la méthode correspondante du Service (`$service->create()`, `$service->update()`).
- **Relations ManyToMany :** Interdiction d'appeler `$model->relation()->sync()`. Passer le tableau d'IDs dans les données envoyées au Service.
- **Exceptions Métier BLL :** Pour interrompre un traitement suite à une règle non respectée, lancer `throw new BlException("Message...");`. Ne pas faire de redirections HTTP manuelles.
- **Limite Stricte de 500 Lignes par Fichier & Règle de Dégagement (< 300 Lignes) (LIGNE ROUGE) :**
  - **Interdiction formelle de laisser un fichier de Service ou un Trait dépasser 500 lignes de code.**
  - Dès qu'un fichier approche ou dépasse cette limite, l'agent doit immédiatement le découper en plusieurs Traits spécialisés hautement cohésifs (ex: `[Model]AbsenceTrait`, `[Model]RemediationTrait`).
  - **Objectif post-refactor (< 300 lignes) :** Lorsqu'un fichier est refactorisé pour régler un problème de 500 lignes, son volume final DOIT impérativement être ramené en dessous de **300 lignes** (< 300 lignes) afin de laisser une marge confortable pour les développements futurs.
- **Émergence de Nouveaux Services Métier (Même sans Table BDD) :**
  - Dès qu'un concept fonctionnel ou transversal émerge (ex: `Seance`, `SituationPedagogique`), il est OBLIGATOIRE de créer un Service dédié (ex: `SeanceService`, `SituationPedagogiqueService`), même si aucune table physique correspondante n'existe en base de données. Ne jamais surcharger un Service d'entité avec la logique d'un autre concept métier.

## 4. Framework Frontend (TableUI & FilterUI)
- Ne jamais réécrire du code HTML brut ou des écouteurs jQuery ad-hoc pour les tableaux et filtres. Toujours s'appuyer sur l'infrastructure `TableUI.js`, `FilterUI.js`, `data-target-dynamic-dropdown` et `ModalUI.js`.

## 5. Priorité Absolue au Contexte Local
- En cas de divergence entre une règle générale du Hub et une convention spécifique déclarée dans `.agents/references/conventions/`, la convention du projet prévaut toujours.

## 6. Affichage Systématique des Skills Mobilisés & Contextes Packages (Règle d'Or de Communication)
- **Au début de chaque réponse :** L'agent doit afficher les skills mobilisés et, si un package est ciblé, le fichier `[NomPkg]_IA_CONTEXT.md` chargé (voir [.agents/rules/affichage-skills.md](file:///c:/AppServer/solicode-lms/.agents/rules/affichage-skills.md)).
- **À la fin de la réponse :** L'agent confirme la liste compacte des skills et contextes packages utilisés.
