{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'chapitre';
@endphp

@section('chapitre-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['chapitre-widgets']);
        }, $__env, $__env))();
    }
@endphp
