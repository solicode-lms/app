{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'evaluateur';
@endphp

@section('evaluateur-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['evaluateur-widgets']);
        }, $__env, $__env))();
    }
@endphp
