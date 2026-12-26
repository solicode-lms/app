{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'formateur';
@endphp

@section('formateur-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['formateur-widgets']);
        }, $__env, $__env))();
    }
@endphp
