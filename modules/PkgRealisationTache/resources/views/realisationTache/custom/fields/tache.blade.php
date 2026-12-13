@php
    $realisationChapitre = $entity->realisationChapitres?->first();
    $tacheRef = $entity->tache;
    $affectationId = $entity->realisationProjet?->affectation_projet_id;
    $apprenantId   = $entity->realisationProjet?->apprenant_id;
    $chapitre      = $tacheRef?->chapitre ?? $realisationChapitre?->chapitre;
    $chapitreUrl   = $chapitre?->lien;
    $typeChapitreEnum = $chapitre
        ? (\Modules\PkgCompetences\App\Enums\TypeChapitreEnum::tryFrom((string) ($chapitre->type_chapitre ?? \Modules\PkgCompetences\App\Enums\TypeChapitreEnum::DEFAULT))
            ?? \Modules\PkgCompetences\App\Enums\TypeChapitreEnum::TUTO_ISOLE)
        : null;
    $tacheDisplayTitle = (string) $entity->tache;
    if ($typeChapitreEnum && str_contains($tacheDisplayTitle, 'Tutoriel : ')) {
        $tacheDisplayTitle = str_replace('Tutoriel : ', $typeChapitreEnum->label() . ' : ', $tacheDisplayTitle);
    }

    // Lien filtre Projet seul
    $projetFilterUrl = $affectationId
        ? route('realisationTaches.index', [
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $affectationId,
          ])
        : null;

    // Lien filtre Projet + Tâche
    $tacheFilterUrl = $affectationId && $entity->tache_id
        ? route('realisationTaches.index', [
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $affectationId,
            'filter.realisationTache.tache_id'                                => $entity->tache_id,
          ])
        : null;

    // Lien filtre Projet + Apprenant
    $apprenantFilterUrl = $affectationId && $apprenantId
        ? route('realisationTaches.index', [
            'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $affectationId,
            'filter.realisationTache.RealisationProjet.Apprenant_id'          => $apprenantId,
          ])
        : null;
        
    // Equipes de l'apprenant pour ce projet
    $equipesApprenant = $entity->getEquipesApprenant();
    $equipeApprenant = $equipesApprenant->first();

    // Equipe spécifique de la tâche ou équipe de l'apprenant pour la couleur de bordure
    $equipe = $tacheRef?->equipeProjet ?? $equipeApprenant;
    $equipeColor = $tacheRef?->equipeProjet?->sysColor?->hex ?? $equipeApprenant?->sysColor?->hex;
@endphp

<article class="tache-card {{ $equipeColor ? 'has-equipe' : '' }}" 
    @if($equipeColor) 
        style="
            --equipe-color: {{ $equipeColor }}; 
        " 
    @endif
>
    @if(isset($inactiviteMetadata[$entity->id]))
        @php
            $inact = $inactiviteMetadata[$entity->id];
        @endphp
        <div class="alert alert-{{ $inact['gravite'] }} py-1 px-2 mb-2 d-flex align-items-center justify-content-between" style="font-size: 0.82rem; border-radius: 4px;">
            <span>
                <i class="fas fa-user-clock mr-1 text-{{ $inact['gravite'] }}" style="color: white !important;"></i>
                <strong>{{ __('Inactif :') }}</strong> {{ $inact['duree_formatee'] }}
                <small class="text-muted ml-1">({{ $inact['seance_nom'] }})</small>
            </span>
            <span class="badge badge-{{ $inact['gravite'] }}" 
                  title="{{ __('Dernier changement :') }} {{ $inact['date_exacte'] ?? $inact['dernier_changement'] }}" 
                  data-toggle="tooltip">
                <i class="fas fa-history mr-1"></i> {{ $inact['dernier_changement'] }}
            </span>
        </div>
    @endif

    <header class="tache-header">

        <h2 class="tache-titre d-flex align-items-center gap-1">
            {{-- Titre = lien filtre projet+tâche --}}
            @if($tacheFilterUrl)
                <a href="{{ $tacheFilterUrl }}" class="context-state" data-toggle="tooltip" title="Filtrer par cette tâche">
                    {{ $tacheDisplayTitle }}
                </a>
            @else
                {{ $tacheDisplayTitle }}
            @endif

<!-- 
            <span>(Ordre: {{ $chapitre?->ordre ?? 'null' }}, Étape: {{ $chapitre?->etape ?? 'null' }})</span> -->

            
            {{-- Icône séparée pour consulter le chapitre --}}
            @if($chapitreUrl)
                <a href="{{ $chapitreUrl }}" target="_blank"
                   class="ml-1 text-info"
                   data-toggle="tooltip"
                   title="Consulter le chapitre"
                   style="font-size: 0.8rem; flex-shrink: 0;">
                    <i class="fas fa-external-link-alt"></i>
                </a>
            @endif
        </h2>

        @if($tacheRef && $tacheRef->phaseEvaluation)
            <small class="tache-projet text-muted">
                <i class="fas fa-layer-group"></i>
                {!!ucfirst(__('PkgCompetences::phaseEvaluation.singular'))!!} :
                <strong>{{ $tacheRef->phaseEvaluation }}</strong>
            </small>
        @endif
    </header>

    @if($tacheRef && $tacheRef->description)
        <div class="tache-description mt-2 text-muted" style="font-size: 0.9em;">
            {{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags($tacheRef->description)), 150) }}
        </div>
    @endif

    <section class="tache-infos mt-2 mb-2">
        @if($typeChapitreEnum)
            <span class="badge {{ $typeChapitreEnum->badgeClass() }} mr-1" data-toggle="tooltip" title="{{ __('PkgCompetences::chapitre.type_chapitre') }}">
                <i class="fas fa-tag mr-1"></i>{{ $typeChapitreEnum->label() }}
            </span>
        @endif
        {{-- Indicateur Live Coding de la Tâche / Tuto & Seuil de Déclenchement --}}
        @php
            $isLiveEligible = $entity->isLiveCodingEligible();
            $seuilLive = $entity->getSeuilLiveCoding();
            $progressionClasse = $entity->getProgressionCollective();
            $seuilAtteint = !is_null($progressionClasse) && $progressionClasse >= $seuilLive;
        @endphp

        @if($isLiveEligible)
            <span class="tache-badge-live" data-toggle="tooltip" 
                  title="Live Coding prévu pour cette tâche. Seuil de sélection : {{ $seuilLive }}%{{ !is_null($progressionClasse) ? ' — Progression classe actuelle : ' . round($progressionClasse) . '%' : '' }}">
                <i class="fas fa-laptop-code"></i> Live Coding : <strong>{{ $seuilLive }}%</strong>
                @if(!is_null($progressionClasse))
                    <span class="badge badge-pill {{ $seuilAtteint ? 'badge-success' : 'badge-secondary' }} ml-1" style="font-size: 0.65rem;">
                        {{ round($progressionClasse) }}%
                        @if($seuilAtteint)
                            <i class="fas fa-check ml-1"></i>
                        @endif
                    </span>
                @endif
            </span>
        @else
            <span class="badge badge-light text-muted border" data-toggle="tooltip" title="Aucun Live Coding prévu pour cette tâche">
                <i class="fas fa-video-slash text-secondary"></i> Sans Live Coding
            </span>
        @endif

        @if($entity->is_live_coding)
            <span class="badge badge-success text-white" data-toggle="tooltip" title="Cet apprenant a été sélectionné pour le Live Coding">
                <i class="fas fa-video"></i> Démonstrateur
            </span>
        @endif

        @if($tacheRef && ($tacheRef->dateDebut || $tacheRef->dateFin))
            <span class="tache-deadline" data-toggle="tooltip" title="Période (Début - Fin)">
                <i class="far fa-calendar-alt"></i> 
                @if($tacheRef->dateDebut)
                    <span>{{ \Carbon\Carbon::parse($tacheRef->dateDebut)->format('d/m') }}</span>
                @endif
                
                @if($tacheRef->dateDebut && $tacheRef->dateFin)
                    <i class="fas fa-arrow-right mx-1" style="font-size: 0.6rem;"></i>
                @endif
                
                @if($tacheRef->dateFin)
                    <x-deadline-display :value="$tacheRef->dateFin" />
                @endif
            </span>
        @endif
    </section>

    @if( !empty($entity->remarques_formateur) && trim(strip_tags($entity->remarques_formateur))  != '' )
    <section class="tache-comment" data-toggle="tooltip" title="Commentaire formateur">
        <i class="fas fa-user-tie text-info"></i> 
        {!! $entity->remarques_formateur !!}
    </section>
    @endif

    @if( !empty($entity->remarques_apprenant) && trim(strip_tags($entity->remarques_apprenant))  != '' )
    <section class="tache-comment" data-toggle="tooltip" title="Commentaire apprenant">
      <i class="fas fa-user text-info"></i> 
      {!! $entity->remarques_apprenant !!}
    </section>
    @endif

    <footer class="tache-footer flex-column align-items-start" style="gap: 0.1rem;">
        {{-- Projet --}}
        <div class="text-muted">
            <i class="fas fa-project-diagram mr-1"></i>
            <strong>Projet :</strong>
            @if($projetFilterUrl)
                <a href="{{ $projetFilterUrl }}" class="text-muted context-state" data-toggle="tooltip" title="Filtrer par ce projet">
                    {{ $entity->projet_title }}
                </a>
            @else
                {{ $entity->projet_title }}
            @endif
        </div>

        {{-- Mobilisation UA --}}
        @if($tacheRef && $tacheRef->mobilisationUa)
            <div class="text-primary mt-1"><i class="fas fa-cubes mr-1"></i> <strong>Mobilisation UA :</strong> {{ $tacheRef->mobilisationUa }}</div>
        @endif

        {{-- Tâche réservée à une équipe spécifique --}}
        @if($tacheRef && $tacheRef->equipeProjet)
            <div class="mt-1 text-muted">
                <i class="fas fa-user-tag mr-1"></i>
                <strong>Tâche d'équipe :</strong>
                <span data-toggle="tooltip" title="{{ $tacheRef->equipeProjet->description }}">
                    {{ $tacheRef->equipeProjet->nom }}
                </span>
            </div>
        @endif

        {{-- Apprenant = lien filtre projet+apprenant + Badges Équipes --}}
        <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
            <span>
                <i class="fas fa-user mr-1"></i>
                <strong>Apprenant :</strong>
                @if($apprenantFilterUrl)
                    <a href="{{ $apprenantFilterUrl }}" class="context-state" data-toggle="tooltip" title="Filtrer par cet apprenant et ce projet">
                        {{ $entity->nom_prenom_apprenant }}
                    </a>
                @else
                    {{ $entity->nom_prenom_apprenant }}
                @endif
            </span>

            @if($equipesApprenant->isNotEmpty())
                @foreach($equipesApprenant as $eqApprenant)
                    @php
                        $equipeFilterUrl = $affectationId
                            ? route('realisationTaches.index', [
                                'filter.realisationTache.RealisationProjet.Affectation_projet_id' => $affectationId,
                                'filter.realisationTache.tache.equipe_projet_id'                  => $eqApprenant->id,
                              ])
                            : null;
                        $eqColor = $eqApprenant->sysColor?->hex ?? '#6c757d';
                    @endphp
                    @if($equipeFilterUrl)
                        <a href="{{ $equipeFilterUrl }}" 
                           class="badge text-white context-state" 
                           style="background-color: {{ $eqColor }}; font-size: 0.72rem; padding: 0.2rem 0.45rem; text-decoration: none;"
                           data-toggle="tooltip" 
                           title="Équipe du projet : {{ $eqApprenant->nom }} (cliquer pour filtrer)">
                            <i class="fas fa-users mr-1"></i>{{ $eqApprenant->nom }}
                        </a>
                    @else
                        <span class="badge text-white" 
                              style="background-color: {{ $eqColor }}; font-size: 0.72rem; padding: 0.2rem 0.45rem;"
                              data-toggle="tooltip" 
                              title="Équipe du projet : {{ $eqApprenant->nom }}">
                            <i class="fas fa-users mr-1"></i>{{ $eqApprenant->nom }}
                        </span>
                    @endif
                @endforeach
            @endif
        </div>

        {{-- Labels --}}
        @if($entity->labelProjets && $entity->labelProjets->count() > 0)
            <div class="mt-2 d-flex flex-wrap gap-1">
                @foreach($entity->labelProjets as $label)
                    <x-badge 
                        :text="$label->nom" 
                        :background="$label->sysColor?->hex ?? '#6c757d'" 
                    />
                @endforeach
            </div>
        @endif
    </footer>
</article>
