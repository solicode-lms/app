{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'resource';
@endphp

@section('resource-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['resource-widgets']);
        }, $__env, $__env))();
    }
@endphp
