
- l'état 'EN_EVALUATION' : doit fait partie des état de tâche en validation par le foramteur et état finale, pour être compter dans le calcule de Taux de réalisation de classe et le live cofing

---


- realisationTaches

  
  - Index
    - Filtre 
      - La suppresion de filtre ne supprmer pas les filtre dans les Select 
        - Il doit vider le filtre 
    - Trie
      - il n'exit pas une façon pour supprimer le trie applique à une colonne
    - Data
      - Il donner doit être trie par ordre des Tâche 
        - Ordre des Tâche, non Ordre des RealsiaitonTache
    - Colone : état tâche 
      - badge badge-etat text-white 
      - <span class="badge badge-etat text-white" :style="'background-color: ' + (item.etat_color || '#6c757d')" x-text="item.etat_nom || '—'" style="background-color: #20c997">Validation partielle</span>
      - la couleur de Barche ne s'affiche pas
    - Formulaire - Modal
      - Modal - Titre de modal : 
        - ex : Modifier : Réalisation de Tâche : 23024, on doit pas affiche Id mais titre de tâche
      - Note 
        - Si la tâche n'pas pas de barème il ne faut pas affiche la zone de saise Note
      - le formulaire doirt être Diviser en deux partie 
        - Parte gache pour les information et les chamsp
        - Partie droti pour chate entre Aprpent et Formateur
          - chaque acteur pour modifier ou supprimer les message partge, 
          - il doit êtr avorie les meêm Pratique ett whatsapp
      - les Edit HasMany 
        - Seleement Historique des Modifcation
      - La remaque évalutateur doit être affiche si l'utilisateur est evaluateur
      - Etat de Tâche 
        - doit affiche seulement les état de foramteur ( Formateur de Projet)
    - Actions 
      - les livrable doit ête affiche dans un Modal
  - Affichage Kanban
    - les colonnes possible ( Il faut regrouper les étae en 5 groupe proche)
      - à faire ( groupe des tâche à réaliser, en pasue, absent )
      - En cours ( Groupe des tâche en cours de réalisation, en révision ne cesaire, en Live cofing,)
      - En validation (  .. )
      - Terminé ( Valide, non valide, validation parirel) : état finale
    - on doit pas avoire un scrol bar horizontal pour les colonnes,
      - Il faut divier l'écran en 4 colonnes, et chaque colonne doit avoir une hauteur de 100% de l'écran
  