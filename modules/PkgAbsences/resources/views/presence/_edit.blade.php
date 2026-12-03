{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'presence',
        contextKey: 'presence.edit_{{ $itemPresence->id}}',
        cardTabSelector: '#card-tab-presence', 
        formSelector: '#presenceForm',
        editUrl: '{{ route('presences.edit',  ['presence' => ':id']) }}',
        indexUrl: '{{ route('presences.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::presence.singular") }} - {{ $itemPresence }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemPresence }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-presence" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-presence-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-user-check"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="presence-hasmany-tabs-home-tab" data-toggle="pill" href="#presence-hasmany-tabs-home" role="tab" aria-controls="presence-hasmany-tabs-home" aria-selected="true">{{__('PkgAbsences::presence.singular')}}</a>
                        </li>

                         @if($itemPresence->presenceTacheAbsences?->count() > 0 || auth()->user()?->can('create-presenceTacheAbsence'))
                        <li class="nav-item">
                            <a class="nav-link" id="presence-hasmany-tabs-presenceTacheAbsence-tab" data-toggle="pill" href="#presence-hasmany-tabs-presenceTacheAbsence" role="tab" aria-controls="presence-hasmany-tabs-presenceTacheAbsence" aria-selected="false">
                                <i class="nav-icon fas fa-table"></i>
                                {{ucfirst(__('PkgAbsences::presenceTacheAbsence.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-presence-tabContent">
                            <div class="tab-pane fade show active" id="presence-hasmany-tabs-home" role="tabpanel" aria-labelledby="presence-hasmany-tabs-home-tab">
                                @include('PkgAbsences::presence._fields')
                            </div>

                            @if($itemPresence->presenceTacheAbsences?->count() > 0 || auth()->user()?->can('create-presenceTacheAbsence'))
                            <div class="tab-pane fade" id="presence-hasmany-tabs-presenceTacheAbsence" role="tabpanel" aria-labelledby="presence-hasmany-tabs-presenceTacheAbsence-tab">
                                @include('PkgAbsences::presenceTacheAbsence._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'presence.edit_' . $itemPresence->id])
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
