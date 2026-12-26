{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'propositionReponse';
@endphp

@section('propositionReponse-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['propositionReponse-widgets']);
        }, $__env, $__env))();
    }
@endphp
