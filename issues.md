
+ Tableau de Bord 
  - Affichage 
    - augment la taille de texte ne marche pas

+ Menu - Apprennt 
  - Il affiche 
    - Gestion des QCM avec ( Réalisation QCM)
  - Il existe déja : Mes QCM

+ Menu - TOP 
  - l'apprnent ne peut pas changer l'année de formation
  - par contre les autre Acteur oui




---
- Tableau de bord 
  - Widgers - tous les widget 
    - pour affiche le temps : 
      - ex : 70h 34min (> 48h)
        - il faut le converit en jour , ne pas affiche 70h
    - Tâche #6 : Tuto Séquence : Délimiter le système avec le diagramme de contexte (Itération 1) · S1-N3— Création de la Page d'Accueil sous Laravel (DMB101)
      - La tâche et Projet n'est pas bien afifche 
        - il faux être Plus UI

  - Widget - remediation-blocage
    - Il ne doit pas afficher les apprnent déja traiter
    - Il faut afficher seuelent les apprnent à acompler
    - en footer 
      - il faut affiche le lien :Suivi des accompagnements
        - dans un Modal

  - Widget activite-groupe-seance
    - Il doit affiche par défaut si la classe à des Problème ou nom
      - le rôle de formatuer est que son groupe n'ont pas des prblème
    - le formatuer peut clicjer sur un elemnt de statisique - Header 
      - N1 · Imiter (Tuto) : 20
        - Doit être affiche : Réduite 
          - l'accordion sont être affiche femrer, puis le formatuer peutdéelopper le tto qu'il vuet voire
    - pour les autre catégorie, tu peut affiche le détalle
  - si il n'ya ausun Problème, il faut affiche : Aucune Problème

---


- Gestion de Projet  
  - la modification de l'ordre dans le formaulaire n'ajotuer pas l'ordre correct 
    - J'ai modiferu n element de "Gestion de Projet" 
      - j'ai changer dans le formaulaire jai mes l'ordre à 3
        - mais il a prés l'ordre 1 
          - je pense il a applque une règle déja existe de mettre le projet en ordre 1 
            - la règle doit être, metter la valuer dans la zone de text 
              - metter la valeur 1, en cas de saisie d'un nouveau element ( nouveau PRojet)



doit être cliquble pour filter les élémént

Ce comportement doit être dans tous les widget


- Réalisation Tâches
 - Filtre 
   - les affectation de projet doit être affiche selon l'ordre de Projet 

- Affichage Kanban
    - le scroll doit être dans la page dans dans la colonne (card) même 
    - Dans le tableau Kanban, on peut pas limite l'affichage par Page, 
    - le tablea Kanban doit être active aussi aprtés le choix de Projet pour affiche seulement les Tâches de Projet
    - Il Faut cahque le nom de l'apprenant et Projet pour donner plus d'espace dans le Tableau Lanba, le nopm de l'apprnant et nom de Proejt peut être affiche dans l'ent^te de Tableau Kanban
    - Le choix d'afficahfg de Tableau de kanban doit être enregistgre dans les paramétre dans la base de donénes, pour si un apprnent il revien à la page s'il s'affiche avec le view choisie
  




- https://192.168.1.251/admin/PkgTableauBord/suiviAccompagnements
  - il foit filter par Apprenant
---