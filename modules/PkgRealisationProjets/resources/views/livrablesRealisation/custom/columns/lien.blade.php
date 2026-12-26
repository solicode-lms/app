<div class="inline-flex flex-wrap items-center gap-1.5">
    <template x-if="item.lien">
        <a :href="item.lien" target="_blank" rel="noopener" class="aui-btn aui-btn-ghost aui-btn-icon-sm" :title="item.lien">
            <i class="fas fa-link"></i>
        </a>
    </template>
    <template x-if="item.github_dev_url">
        <a :href="item.github_dev_url"
           target="_blank"
           rel="noopener"
           class="aui-btn aui-btn-secondary aui-btn-xs"
           title="Ouvrir le code dans l'éditeur web VS Code (.dev)">
            <i class="fas fa-code"></i>
            <span>.dev</span>
        </a>
    </template>
    <template x-if="!item.lien">
        <span style="color: var(--aui-text-muted);">—</span>
    </template>
</div>
