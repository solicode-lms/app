{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'reponseQcm';
@endphp

@section('reponseQcm-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['reponseQcm-widgets']);
        }, $__env, $__env))();
    }
@endphp
