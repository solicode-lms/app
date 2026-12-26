{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eDataField';
@endphp

@section('eDataField-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eDataField-widgets']);
        }, $__env, $__env))();
    }
@endphp
