# Guide Utilisateur : Surveillant Général (`Solicode LMS`)

> **Rôle cible :** `surveillant-general` *(publié dans SoliLMS — bouton `? Aide` contextuel par étape)*

## Étape 1 — Importer les Apprenants depuis Konosys par `Groupe` {#import-konosys-groupes}
- À la rentrée ou en cours d'année, importez les apprenants par fichier **CSV** exporté depuis **Konosys**.
- Contrôlez le rattachement de chaque apprenant à son **`Groupe`** officiel (les sous-groupes n'existent plus dans SoliLMS).
- Vérifiez qu'aucun apprenant importé ne reste sans groupe, afin que chacun voie son groupe dès sa connexion.

## Étape 2 — Suivre l'Assiduité en Temps Réel par `Groupe` et Créneau {#assiduite-et-seances}
- Consultez en temps réel la liste des **absents du jour** filtrée par **`Groupe`** et par créneau (`S1`, `S2`, `S3`).
- Transmettez ces absences à l'administration du centre : le suivi administratif officiel relève de votre poste, non du formateur en salle.
- Surveillez aussi les statistiques hebdomadaires d'absence par groupe pour alerter l'administration en cas de dérive.

## Étape 3 — Repérer et Clôturer les Séances Oubliées {#cloture-seances-oubliees}
- Repérez immédiatement les **séances non clôturées** par les formateurs grâce à leur mise en évidence en couleur.
- Ouvrez la séance restée ouverte, saisissez ou vérifiez les absences constatées, puis cliquez pour la **clôturer** directement.
- Contrôlez chaque semaine le taux de séances clôturées à l'heure afin d'éviter les oublis en fin de journée.

## Étape 4 — Suivre le Statut de Liaison avec l'Application du Centre {#liaison-api-centre}
- Surveillez le **statut de liaison API** entre SoliLMS et l'application officielle d'absence du centre.
- Tant que l'envoi automatique API n'est pas actif sur votre environnement, vérifiez les absents relevés par les formateurs depuis leur widget `W-01` pour éviter tout écart entre les deux outils.
- Dès que la liaison API est active, surveillez les erreurs de transmission et relancez les envois en échec pour supprimer toute double saisie.
