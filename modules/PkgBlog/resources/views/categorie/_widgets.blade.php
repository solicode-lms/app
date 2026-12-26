{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'categorie';
@endphp

@section('categorie-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['categorie-widgets']);
        }, $__env, $__env))();
    }
@endphp
