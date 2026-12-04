{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.edit') . ' ' . __('PkgBlog::categorie.singular'))
@section('content')
    @include('PkgBlog::categorie._edit')
@endsection
