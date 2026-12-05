{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgRealisationTache::etatRealisationTache'))
@section('content')
    @include('PkgRealisationTache::etatRealisationTache._index')
@endsection
