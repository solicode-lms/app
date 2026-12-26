{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['widgetUtilisateur-widgets']);
        }, $__env, $__env))();
    }
@endphp
