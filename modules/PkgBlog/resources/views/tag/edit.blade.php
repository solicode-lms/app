{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgBlog::tag.singular'))
@section('content')
    @include('PkgBlog::tag._edit')
@endsection
