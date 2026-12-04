{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgBlog::article.singular'))
@section('content')
    @include('PkgBlog::article._edit')
@endsection
