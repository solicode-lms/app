{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'categorie',
        contextKey: 'categorie.edit_{{ $itemCategorie->id}}',
        cardTabSelector: '#card-tab-categorie', 
        formSelector: '#categorieForm',
        editUrl: '{{ route('categories.edit',  ['categorie' => ':id']) }}',
        indexUrl: '{{ route('categories.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgBlog::categorie.singular") }} - {{ $itemCategorie }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemCategorie }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-categorie" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-categorie-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-table"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="categorie-hasmany-tabs-home-tab" data-toggle="pill" href="#categorie-hasmany-tabs-home" role="tab" aria-controls="categorie-hasmany-tabs-home" aria-selected="true">{{__('PkgBlog::categorie.singular')}}</a>
                        </li>

                         @if($itemCategorie->articles?->count() > 0 || auth()->user()?->can('create-article'))
                        <li class="nav-item">
                            <a class="nav-link" id="categorie-hasmany-tabs-article-tab" data-toggle="pill" href="#categorie-hasmany-tabs-article" role="tab" aria-controls="categorie-hasmany-tabs-article" aria-selected="false">
                                <i class="nav-icon fas fa-table"></i>
                                {{ucfirst(__('PkgBlog::article.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-categorie-tabContent">
                            <div class="tab-pane fade show active" id="categorie-hasmany-tabs-home" role="tabpanel" aria-labelledby="categorie-hasmany-tabs-home-tab">
                                @include('PkgBlog::categorie._fields')
                            </div>

                            @if($itemCategorie->articles?->count() > 0 || auth()->user()?->can('create-article'))
                            <div class="tab-pane fade" id="categorie-hasmany-tabs-article" role="tabpanel" aria-labelledby="categorie-hasmany-tabs-article-tab">
                                @include('PkgBlog::article._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'categorie.edit_' . $itemCategorie->id])
                            </div>
                            @endif

                           
                        </div>
                    </div>
                    <!-- /.card-body -->
                </div>
                </div>
            </div>
        </div>
    </section>
@show
