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

La configuration de l'agent IA (`solicode-lms`), ses règles et ses compétences sont documentées dans [README.ia.md](README.ia.md).

```powershell
# Synchronisation du workspace IA :
node .base-agents/skills/agent-dev/scripts/sync-agent.cjs
```
