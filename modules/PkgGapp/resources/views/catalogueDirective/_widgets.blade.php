{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'catalogueDirective';
@endphp

@section('catalogueDirective-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['catalogueDirective-widgets']);
        }, $__env, $__env))();
    }
@endphp
