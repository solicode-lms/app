{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'uniteApprentissage';
@endphp

@section('uniteApprentissage-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['uniteApprentissage-widgets']);
        }, $__env, $__env))();
    }
@endphp
