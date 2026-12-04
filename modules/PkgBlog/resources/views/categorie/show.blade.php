{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@extends('layouts.admin')
@section('title', __('Core::msg.show') . ' ' . __('PkgBlog::categorie.singular'))
 
@section('content')
    <div class="content-header">
    </div>
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="card card-info crud-show">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-table"></i>
                                 {{__("Core::msg.show") . " : " . __("PkgBlog::categorie.singular") }} - {{ $itemCategorie }}
                            </h3>
                        </div>
                        <!-- Inclure le formulaire -->
                        @include('PkgBlog::categorie._show')
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

