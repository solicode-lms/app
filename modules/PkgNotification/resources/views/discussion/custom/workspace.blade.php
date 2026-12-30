@extends($isEmbedded ? 'layouts.modal-fragment' : 'layouts.admin-tw')

@section('title', __('Espace Discussions'))

@section('content')
<div class="{{ $isEmbedded ? 'p-3' : 'mx-auto max-w-7xl space-y-4 p-4' }}">
    @if(!$isEmbedded)
        <x-ui.crud-header
            id="discussion-workspace-header"
            icon="fas fa-comments"
            :title="__('Espace Discussions')"
            :breadcrumbs="[
                ['label' => __('Communication'), 'url' => route('discussions.index')],
                ['label' => __('Espace Discussions')]
            ]"
        />
    @endif

    <x-ui.discussion-panel
        :initial-payload="$workspacePayload"
        :default-aspect="$defaultAspect"
        style="height: 76vh;"
    />
</div>
@endsection
