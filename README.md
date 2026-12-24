# Solicode LMS

## Installation 

````bash
npm install
composer install
php artisan migrate
php artisan db:seed
php artisan key:generate
php artisan serve
````

## Comptes 

### Admin 

- login : admin@solicode.co
- password : admin

---

## Assistant IA & Workbench

La configuration IA (`solicode-lms`, `gapp`), les règles et les skills sont portés par le Hub `ai-lms-workbench` via le workspace multi-racine `ai-lms-workbench.code-workspace` (voir [README.ia.md](README.ia.md)).
Le dossier `data-ia-context/` est suivi directement comme sous-dossier de ce dépôt.

---

## Git : Merger la branche actuelle dans `main`

Pour intégrer la branche de travail courante (ex. `feat/crud-v3-creation-projet`) dans `main` :

```bash
# 1. Vérifier que le dépôt courant est propre et commiter les derniers changements
git status

# 2. Basculer sur main et récupérer les dernières mises à jour distantes
git checkout main
git pull origin main

# 3. Merger la branche actuelle dans main (remplacer <branche-actuelle> si besoin)
git merge --no-ff feat/crud-v3-creation-projet

# 4. Vérifier et pousser main vers origin
git push origin main

# 5. (Optionnel) Supprimer l'ancienne branche locale si elle n'est plus utile
git branch -d feat/crud-v3-creation-projet
```

---

## Git : `git pull` sur un autre poste (après suppression des sous-modules)

Ce dépôt ne contient désormais **aucun sous-module Git** : `data-ia-context/` est suivi comme sous-dossier natif, et `.agents`, `.base-agents`, `data-projets` et `data-realisation` ont été supprimés.

Sur un autre poste qui possède encore ces anciens sous-modules, un `git pull` normal risque d'échouer (`untracked working tree files would be overwritten` ou refus de remplacement de sous-module).

Exécutez ces commandes (PowerShell) **après avoir sauvegardé d'éventuelles modifications locales dans `data-ia-context/`** :

```powershell
# 1. Désinscrire et supprimer les anciens sous-modules locaux
foreach ($d in @('.agents', '.base-agents', 'data-ia-context', 'data-projets', 'data-realisation')) {
  git submodule deinit -f $d 2>$null
  Remove-Item -Recurse -Force $d, ".git\modules\$d" -ErrorAction SilentlyContinue
}

# 2. Récupérer la branche distante (remplacer <branche> par main ou la branche active)
git pull origin <branche>
```

---

## Tests Automatisés (PHPUnit & Laravel Dusk)

### 1. Prérequis sur un poste de développement *(et cas du serveur de production)*

- **En production :** rien à installer pour Dusk.
  - Le paquet `laravel/dusk` est uniquement dans `require-dev` de `composer.json`.
  - Déployer avec `composer install --no-dev --optimize-autoloader`.
  - De plus, `DuskServiceProvider` désactive les routes `/_dusk/*` dès que `APP_ENV=production`.
- **Sur un autre poste de développement :**
  - Installer les dépendances et compiler les assets :
    ```bash
    composer install
    npm install
    npm run build
    ```
  - Vérifier que **Google Chrome** est installé, puis installer le ChromeDriver compatible :
    ```bash
    php artisan dusk:chrome-driver --detect
    ```
  - Créer la base MySQL dédiée `solicode_2026_testing`, puis initialiser le schéma et les données :
    ```bash
    php artisan migrate:fresh --seed --env=testing
    ```
  - Si vos identifiants MySQL locaux sont différents de `root` / `admin`, adapter `DB_USERNAME` et `DB_PASSWORD` localement dans `.env.testing` et `.env.dusk.local` sans les commiter.

### 2. Rôle de `.env.dusk.local` et `DUSK_HEADLESS_DISABLED=true`

- **Isolation par échange temporaire :** lors de `php artisan dusk --env=local`, Laravel Dusk sauvegarde `.env` vers `.env.backup`, copie `.env.dusk.local` (`APP_URL=http://127.0.0.1:8000`, `DB_DATABASE=solicode_2026_testing`, `CACHE_STORE=array`), exécute les tests, puis restaure `.env`.
- **Mode headless par défaut :** la ligne `# DUSK_HEADLESS_DISABLED=true` reste commentée dans `.env.dusk.local`. Ainsi, Chrome tourne sans fenêtre visible (`--headless=new` dans `tests/DuskTestCase.php`).
- **Piège Laravel Dusk à connaître :** `hasHeadlessDisabled()` vérifie `isset` sur la variable d'environnement, donc même `DUSK_HEADLESS_DISABLED=false` ouvre Chrome. Pour garder le mode headless, il faut **commenter** la ligne (`# DUSK_HEADLESS_DISABLED=true`).
- **Afficher Chrome à la demande :** pour déboguer un test visuellement sans modifier `.env.dusk.local`, ajouter l'option `--browse` :
  ```bash
  php artisan dusk --env=local --browse tests/Browser/PkgCreationProjet/Mvp
  ```

### 3. Lancer un test Laravel Dusk (V3)

Ouvrir deux terminaux dans le dossier du projet :

- **Terminal 1 — Serveur dédié sur la base de test :**
  ```bash
  php artisan serve --env=dusk.local --host=127.0.0.1 --port=8000
  ```
  *Obligatoire : Apache sur `http://localhost` pointe sur `solicode_2026`, alors que ce serveur isole Dusk sur `solicode_2026_testing`.*

- **Terminal 2 — Exécution des tests Dusk (en headless, ou avec `--browse`) :**
  ```bash
  php artisan dusk --env=local tests/Browser/PkgCreationProjet/Mvp tests/Browser/PkgRealisationProjets/Mvp
  ```
  Exemple en mode visible pour le débogage :
  ```bash
  $env:DUSK_SLOW_MS=1000
  php artisan dusk --env=local --browse tests/Browser/PkgCreationProjet/Mvp
  ```
- À la fin des tests, arrêter le serveur du Terminal 1 avec `Ctrl + C`.

### 4. Lancer les tests Unitaires et Feature (PHPUnit)

```bash
php artisan test tests/Unit/PkgCreationProjet tests/Unit/PkgCreationTache tests/Unit/PkgRealisationProjets tests/Unit/PkgRealisationTache tests/Feature/PkgCreationProjet/Mvp tests/Feature/PkgCreationProjet/Collaboration tests/Feature/PkgCreationProjet/Confort tests/Feature/PkgCreationTache/Mvp tests/Feature/PkgRealisationTache/Mvp tests/Feature/Workflows/GestionProjet
```

