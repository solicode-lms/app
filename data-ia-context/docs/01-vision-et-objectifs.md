# Vision & Objectifs du Data-Hub `data-ia-context`

Ce dépôt partage le contexte structuré de chaque package de **Solicode LMS** entre les agents IA (`modelisation`, `solicode-lms`) et le Concepteur humain.

## Les 5 Objectifs Clés
1. **Éviter la saturation de contexte :** Avec 21 packages et plus de 100 tables, aucun agent ne doit charger toute l'application. Chaque package dispose de son propre dossier isolé.
2. **Aller droit au but :** Un agent trouve immédiatement la mission, les entités, la BDD locale et les services d'un package sans fouiller tout le code source.
3. **Empêcher la réinvention technique :** En s'appuyant sur les cadres communs (`cadres/`), l'agent réutilise `BaseService`, CRUD V1 ou CRUD V3 au lieu d'inventer une solution parallèle.
4. **Mémoire partagée Amont / Aval :** Relie la vision métier (`modelisation`) et la vision pratique (`solicode-lms`) via un langage commun.
5. **Audit Concepteur (Code réel vs Besoin & Architecture) :** Permet au Concepteur de vérifier facilement ce que fait chaque package, si le code réel répond aux besoins utilisateur (`use-cases.md`), et si l'implémentation respecte bien les cadres Gapp.
