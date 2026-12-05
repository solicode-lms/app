# Workspace IA : `solicode-lms`

**Rôle :** Ingénieur Développement Laravel & Gapp pour Solicode LMS
**Phase :** Développement Applicatif
**Fiche de Poste :** `.agents/fiche-poste/01-agent-solicode-lms.yml`

---

## 1. Mission Principale
Développe, maintient et fait évoluer l'application **Solicode LMS** (architecture modulaire 3-tiers Laravel, migrations BDD, CRUD Gapp V1/V3, `gapp-ui` Alpine.js et tests PHPUnit/Dusk par package et par modèle) tout en préservant les classes `Base/` et les vues verrouillées.

---

## 2. Synchronisation du Poste (`agent-dev`)
Cet espace est connecté au Hub projet `ai-lms-workbench` (`.agents/`) et au socle partagé `ai-base-workbench` (`.base-agents/`).

```powershell
# Synchroniser les règles, ressources et skills d'après la fiche de poste :
node .base-agents/skills/agent-dev/scripts/sync-agent.cjs

# Prévisualiser la synchronisation sans appliquer :
node .base-agents/skills/agent-dev/scripts/sync-agent.cjs --dry-run

# Valider la conformité statique des compétences :
node .base-agents/skills/skills-dev/scripts/validate-skills.cjs
```

---

## 3. Règles Actives (`.agents/rules/`)
- `01-persona-solicode-lms.md` : Identité, mission et limites du poste
- `02-interaction.md` : Dialogue, transparence des skills et interdiction de commit automatique
- `04-standards-qualite.md` : Standards qualité, encodage UTF-8 sans BOM et DoD
- `05-langue-style-a2.md` : Français niveau A2 technique
- `10-gouvernance-app-solicode-lms.md` : Contexte `[NomPkg]_IA_CONTEXT.md`, migrations, sécurité Spatie et `issues/`

---

## 4. Compétences Activées (`.agents/skills/` & `.base-agents/skills/`)
- **Socle (`.base-agents/skills/`) :** `agent-dev`, `skills-dev`
- **Projet (`.agents/skills/`) :** `ia-context-dev`, `plan-dev`, `dev`, `db-migration`, `back-end`, `front-end`, `gapp-crud-v1`, `gapp-ui-core`, `gapp-v1-to-v3`, `gapp-prototype`, `test`
- **Ressources Gapp & Contexte (`.agents/resources/`) :** `dev-with-gapp/` (3 couches) et `context/`

> [!WARNING]
> L'agent n'exécute jamais `php artisan migrate`, `npm install`, `git commit` ou `git push` de façon autonome. Seul le Concepteur humain valide et lance ces opérations.
