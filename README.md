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
