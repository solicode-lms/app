{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'affectationProjet';
@endphp

@section('affectationProjet-widgets')
    <x-crud-widgets-v3 />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['affectationProjet-widgets']);
        }, $__env, $__env))();
    }
@endphp