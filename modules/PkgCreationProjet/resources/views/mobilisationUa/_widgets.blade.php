{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'mobilisationUa';
@endphp

@section('mobilisationUa-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['mobilisationUa-widgets']);
        }, $__env, $__env))();
    }
@endphp
