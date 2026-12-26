{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eMetadataDefinition';
@endphp

@section('eMetadataDefinition-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eMetadataDefinition-widgets']);
        }, $__env, $__env))();
    }
@endphp
