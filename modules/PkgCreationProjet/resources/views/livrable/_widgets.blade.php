{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'livrable';
@endphp

@section('livrable-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['livrable-widgets']);
        }, $__env, $__env))();
    }
@endphp
