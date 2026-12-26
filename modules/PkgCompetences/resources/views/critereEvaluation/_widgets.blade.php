{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'critereEvaluation';
@endphp

@section('critereEvaluation-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['critereEvaluation-widgets']);
        }, $__env, $__env))();
    }
@endphp
