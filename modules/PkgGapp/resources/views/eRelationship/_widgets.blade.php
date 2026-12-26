{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'eRelationship';
@endphp

@section('eRelationship-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['eRelationship-widgets']);
        }, $__env, $__env))();
    }
@endphp
