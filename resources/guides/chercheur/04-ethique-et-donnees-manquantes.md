# Étape 4 — Appliquer les Règles Éthiques & Lire les Données Manquantes {#ethique-et-donnees-manquantes}

> **Rôle cible :** `chercheur` · **Publication :** SoliLMS (aide contextuelle `?`)

## Lire les états explicites sans jamais croire à un faux `0`
- Chaque widget de recherche lit directement les données réelles actuelles de la base de données.
- Lorsqu'une donnée n'existe pas encore ou reste incomplète, SoliLMS affiche un état explicite (par exemple *Aucun enregistrement* ou *Non calculable*) et **n'affiche jamais `0`** par défaut.
- Vérifiez toujours l'horodatage de dernière mise à jour et les règles affichées dans l'aide `?` de chaque widget avant d'interpréter un chiffre.

## Respecter l'éthique d'analyse anonymisée
- Vos pages de détail sont anonymisées : vous analysez des résultats agrégés par **Filière**, **Cohorte (`Groupe`)** ou **Session (`Projet`)**.
- Utilisez ces indicateurs uniquement pour évaluer l'efficacité scientifique de la méthode `APC`, jamais pour noter, sanctionner ou classer des personnes.
