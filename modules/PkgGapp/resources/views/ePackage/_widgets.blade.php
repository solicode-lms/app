{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'ePackage';
@endphp

@section('ePackage-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['ePackage-widgets']);
        }, $__env, $__env))();
    }
@endphp
