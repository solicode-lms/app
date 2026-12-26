@extends('layouts.admin-tw')

@section('title', 'Insertion des Questions par IA : ' . ($affectation->qcm->titre ?? 'QCM'))

@section('content')
<div x-data="iaPromptWorkspace(@js($promptPayload))" class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider" style="color: var(--aui-brand);">
                <i class="fas fa-robot"></i>
                <span>{{ __('Assistant IA · Génération QCM') }}</span>
            </div>
            <h1 class="mt-1 text-xl font-bold" style="color: var(--aui-text);">
                {{ $affectation->qcm->titre ?? 'QCM' }}
            </h1>
        </div>

        <a href="{{ route('qcms.index', ['modal' => 'edit', 'id' => $affectation->qcm_id]) }}"
           class="aui-btn aui-btn-secondary">
            <i class="fas fa-arrow-left"></i>
            <span>{{ __('Retour aux QCM') }}</span>
        </a>
    </div>

    @include('PkgQcm::affectationQcmProjet.custom._ia_prompt_workspace')

    <div class="flex justify-center pt-2">
        <a href="{{ route('qcms.index', ['modal' => 'edit', 'id' => $affectation->qcm_id]) }}"
           class="aui-btn aui-btn-primary">
            <i class="fas fa-check-circle"></i>
            <span>{{ __('Terminer') }}</span>
        </a>
    </div>

    @include('PkgQcm::affectationQcmProjet.custom._ia_questions_preview_modal')
</div>
@endsection
