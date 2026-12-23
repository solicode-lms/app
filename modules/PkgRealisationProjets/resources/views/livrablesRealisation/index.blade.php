{{-- Gapp v3 --}}

@extends('layouts.admin-v3')
@section('title', curd_index_title('PkgRealisationProjets::livrablesRealisation'))
@section('content')
    @include('PkgRealisationProjets::livrablesRealisation._index')
@endsection
