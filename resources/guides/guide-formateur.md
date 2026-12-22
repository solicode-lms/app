# Guide Utilisateur : Formateur (`Solicode LMS`)

> **Rôle cible :** `formateur` *(publié dans SoliLMS — bouton `? Aide` contextuel par étape)*

## Étape 1 — Créer et Affecter un Projet {#affectation-projet-groupe}
- Créez d'abord votre **Projet** (titre, description, `UA`, tâches, ressources, livrables) sans vous soucier du groupe.
- Affectez ensuite ce Projet à **un seul `Groupe`** pour lancer la réalisation des apprenants.
- Si vous travaillez par équipes, créez les **équipes (`EquipeProjet`) à l'intérieur du groupe pendant la réalisation** pour assigner des tâches d'équipe ou suivre leur avancement.
- Vous pouvez laisser plusieurs projets ouverts en parallèle et choisir librement ceux à suivre au Tableau de bord.

## Étape 2 — Suivi de Salle & `Suivi d'Accompagnement` {#suivi-accompagnement-vs-besoin-aide}
- En début de séance, vérifiez d'abord les **absents** (`W-01`) puis les tâches actives (`1` tâche `En cours` par apprenant présent).
- Lorsqu'un apprenant passe sa tâche à **`Besoin d'aide` (`BESOIN_AIDE`)**, un **`Suivi d'Accompagnement`** s'ouvre dans votre file (`À accompagner`).
- Même si l'apprenant repasse ensuite sa tâche à `En cours` ou `Pause`, votre suivi reste ouvert car son changement d'état ne garantit pas que le blocage est résolu.
- Dès que vous l'avez accompagné, cliquez sur **`Marquer accompagné / Traité`** pour clôturer le suivi.

## Étape 3 — `Live Coding N1` & Validation des Pairs {#validation-pairs-n1}
- La bascule en **`Live Coding N1`** (Peer-Learning) s'active quand la classe atteint le seuil paramétrable (`50 %` par défaut, hors absents).
- La validation des pairs n'est jamais automatique : lorsque vous validez la tâche du présentateur (Tableau de bord ou Tableau Kanban), le système vous **propose de valider les pairs** soumis (`Validation Partielle`), que vous confirmez en `1` clic.

## Étape 4 — Règle Stricte sur `Non valide` (`NOT_VALIDATED`) sur Tutoriel {#regle-non-valide-tutoriel}
- **Règle impérative :** Vous ne devez **jamais attribuer l'état `Non valide` (`NOT_VALIDATED`)** à un Tutoriel au motif que l'apprenant n'a pas compris.
- Utilisez `Non valide` uniquement pour les deux écarts de procédure en `Live Coding N1` :
  - un présentateur qui avait faussement marqué sa tâche terminée ;
  - un apprenant en cours qui ne suit pas la séance de Peer-Learning.
- En cas d'incompréhension pédagogique, privilégiez l'accompagnement (`Suivi d'Accompagnement`) ou une révision constructive via votre `Catalogue de feedbacks`.

## Étape 5 — Éthique d'Usage du `Taux d'Engagement` & Labs Préparatoires {#usage-ethique-engagement}
- **Information éthique :** Le **Taux d'Engagement** est exclusivement un outil d'aide à l'accompagnement et à l'orientation des **Labs préparatoires** (cible : `4` apprenants validant chaque technique du stack).
- Ne l'utilisez **jamais** comme outil de sanction, de notation punitive ni de classement public entre apprenants.
- Si un apprenant suggéré n'est pas suffisamment engagé, choisissez simplement un autre apprenant engagé pour le Lab.
