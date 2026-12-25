{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'realisationProjet';
@endphp

@section('realisationProjet-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp