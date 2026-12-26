{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'affectationQcmProjet';
@endphp

@section('affectationQcmProjet-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['affectationQcmProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp
