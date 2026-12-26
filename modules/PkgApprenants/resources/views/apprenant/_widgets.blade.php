{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'apprenant';
@endphp

@section('apprenant-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['apprenant-widgets']);
        }, $__env, $__env))();
    }
@endphp
