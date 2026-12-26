{{-- Gapp v3 --}}

@php
    $channelSlug = $channelSlug ?? 'question';
@endphp

@section('question-widgets')
    <x-ui.crud-widgets />
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['question-widgets']);
        }, $__env, $__env))();
    }
@endphp
