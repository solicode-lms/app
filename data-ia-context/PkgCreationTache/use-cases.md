# Cas d'Utilisation & Règles Métier : `PkgCreationTache`

## 1. Acteurs
- **Formateur :** Crée, ordonne et configure les tâches d'un projet, associe les livrables et paramètres de Live Coding.

## 2. Cas d'Utilisation Principaux
- **UC-CTA-01 :** Créer ou générer automatiquement des tâches à partir des unités d'apprentissage d'un projet.
- **UC-CTA-02 :** Réordonner les tâches au sein d'un projet (`ordre` groupé par `projet_id`).
- **UC-CTA-03 :** Marquer une tâche en épreuve prototype (`N2`) ou Live Coding avec seuil configurable.

## 3. Règles Métier Stables
- Si `seuil_live_coding` n'est pas défini, le seuil par défaut est `50 %`.
