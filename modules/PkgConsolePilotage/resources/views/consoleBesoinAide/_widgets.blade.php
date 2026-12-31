{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'consoleBesoinAide';
@endphp

@section('consoleBesoinAide-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['consoleBesoinAide-widgets']);
        }, $__env, $__env))();
    }
@endphp
