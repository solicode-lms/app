# Workspace IA : `solicode-lms`

**Rôle :** Ingénieur Développement Laravel & Gapp pour Solicode LMS
**Phase :** Développement Applicatif
**Fiche de Poste :** `.agents/fiche-poste/01-agent-solicode-lms.yml`

---

## 1. Mission Principale
Développe, maintient et fait évoluer l'application **Solicode LMS** (architecture modulaire 3-tiers Laravel, migrations BDD, CRUD Gapp V1/V3, `gapp-ui` Alpine.js et tests PHPUnit/Dusk par package et par modèle) tout en préservant les classes `Base/` et les vues verrouillées.

---

## 2. Synchronisation du Poste (`agent-dev`)
Cet espace est connecté au Hub projet `ai-lms-workbench` (`.agents/`), au socle `ai-base-workbench` (`.base-agents/`) et aux Data-Hubs partagés (`data-ia-context/`, `data-realisation/` et `data-projets/`).

```powershell
# Synchroniser les règles, ressources, skills et sous-modules :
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
- `10-gouvernance-app-solicode-lms.md` : Contexte `data-ia-context/`, lecture `data-realisation/`, suivi `data-projets/`, migrations, sécurité Spatie et `issues/`

---

## 4. Compétences Activées
- **Socle (`.base-agents/skills/`) :** `agent-dev`, `skills-dev`, `daily-meetting` (chargés via `.agents/skills.json`)
- **Projet (`.agents/skills/`) :** `ia-context-dev`, `plan-dev`, `dev`, `db-migration`, `back-end`, `front-end`, `gapp-crud-v1`, `gapp-ui-core`, `gapp-v1-to-v3`, `test`, `gapp-prototype`
- **Data-Hub (`data-ia-context/`) :** Monté en mode complet direct (`Pkg*/IA_Context.md`, `database.md`, `use-cases.md`, `cadres/`, `resources/`).
- **Data-Hub (`data-realisation/`) :** Monté en mode complet direct en lecture (`<Domaine>/packages/<Pkg>/iteration-<N>/todo.md`, UML prêt à coder).
- **Data-Hub (`data-projets/`) :** Monté en mode complet direct (`roadmap/`, `sprints/`, `daily-meetings/`, `livrables/`).
