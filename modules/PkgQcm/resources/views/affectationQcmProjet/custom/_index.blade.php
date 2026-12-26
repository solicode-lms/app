@extends('PkgQcm::affectationQcmProjet._index')

@section('affectationQcmProjet-index')
    @parent
    @once
        @include('PkgQcm::affectationQcmProjet.custom._ia_prompt_modal')
    @endonce
@endsection
