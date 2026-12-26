{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'tache';
@endphp

@section('tache-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tache-widgets']);
        }, $__env, $__env))();
    }
@endphp
