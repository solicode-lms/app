{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationChapitre';
@endphp

@section('realisationChapitre-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationChapitre-widgets']);
        }, $__env, $__env))();
    }
@endphp
