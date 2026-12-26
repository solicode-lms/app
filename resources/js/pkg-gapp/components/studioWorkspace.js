import { HttpClient } from '../../gapp-ui/core/HttpClient';
import { Notifier } from '../../gapp-ui/core/Notifier';

/**
 * Composant Alpine Workspace central (Champs + Drag & Drop, Synthèse Modèle, Relations, Audit, Création Champ).
 */
export function studioWorkspace() {
    return {
        activeTab: 'fields',
        fieldSearch: '',
        dragFieldId: null,
        dragOverFieldId: null,
        newFieldForm: {
            name: '', column_name: '', data_type: 'String', default_value: '',
            db_nullable: true, db_unique: false, calculable: false, calculable_sql: '',
            description: '', displayInTable: true, displayInForm: true, required: false,
        },

        get filteredFields() {
            const fields = this.$store.gappStudio.workspace?.fields || [];
            const q = (this.fieldSearch || '').trim().toLowerCase();
            if (!q) return fields;
            return fields.filter((f) =>
                String(f.name || '').toLowerCase().includes(q) ||
                String(f.translated_label || '').toLowerCase().includes(q) ||
                String(f.data_type || '').toLowerCase().includes(q)
            );
        },

        openNewFieldModal() {
            this.newFieldForm = {
                name: '', column_name: '', data_type: 'String', default_value: '',
                db_nullable: true, db_unique: false, calculable: false, calculable_sql: '',
                description: '', displayInTable: true, displayInForm: true, required: false,
            };
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').openModal('gapp-studio-field-modal');
            }
        },

        closeNewFieldModal() {
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').closeModal('gapp-studio-field-modal');
            }
        },

        async createNewField() {
            const store = this.$store.gappStudio;
            if (!store.currentModel) return;
            const url = String(store.urls.createField || '').replace(':modelId', String(store.currentModel.id));
            store.savingKey = 'create-field';
            try {
                const res = await HttpClient.request(url, { method: 'POST', body: JSON.stringify(this.newFieldForm) });
                this.closeNewFieldModal();
                store.markModelDirty(store.currentModel.id, `Nouveau champ ${this.newFieldForm.name} créé`);
                await store.reloadWorkspace();
                if (res?.data?.e_data_field_id) {
                    const created = (store.workspace?.fields || []).find((f) => Number(f.id) === Number(res.data.e_data_field_id));
                    if (created) store.selectField(created);
                }
                Notifier.success(`Champ « ${this.newFieldForm.name} » ajouté.`);
            } catch (e) {
                Notifier.error(e.message || 'Impossible de créer le champ.');
            } finally {
                store.savingKey = '';
            }
        },

        onFieldDragStart(event, field) {
            this.dragFieldId = field.id;
            if (event?.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(field.id));
            }
        },

        onFieldDragOver(event, targetField) {
            if (this.dragFieldId && Number(this.dragFieldId) !== Number(targetField.id)) {
                this.dragOverFieldId = targetField.id;
            }
        },

        onFieldDragLeave(targetField) {
            if (Number(this.dragOverFieldId) === Number(targetField.id)) {
                this.dragOverFieldId = null;
            }
        },

        async onFieldDrop(event, targetField) {
            const store = this.$store.gappStudio;
            const draggedId = Number(this.dragFieldId || event?.dataTransfer?.getData('text/plain') || 0);
            this.dragOverFieldId = null;
            this.dragFieldId = null;
            if (!draggedId || draggedId === Number(targetField.id) || !store.workspace?.fields) return;

            const fields = [...store.workspace.fields];
            const fromIdx = fields.findIndex((f) => Number(f.id) === draggedId);
            const toIdx = fields.findIndex((f) => Number(f.id) === Number(targetField.id));
            if (fromIdx === -1 || toIdx === -1) return;

            const [moved] = fields.splice(fromIdx, 1);
            fields.splice(toIdx, 0, moved);
            store.workspace.fields = fields.map((f, i) => ({ ...f, display_order: i + 1 }));

            try {
                await HttpClient.request(store.urls.reorderField, {
                    method: 'POST',
                    body: JSON.stringify({ id: draggedId, ordre: toIdx + 1 }),
                });
                store.markModelDirty(store.currentModel?.id, `${store.currentModel?.name}.${moved.name}.displayOrder = ${toIdx + 1}`);
                await store.reloadWorkspace();
                Notifier.success(`Ordre mis à jour (${moved.translated_label || moved.name} #${toIdx + 1}).`);
            } catch (e) {
                await store.reloadWorkspace();
                Notifier.error(e.message || 'Erreur lors du réordonnancement.');
            }
        },

        onFieldDragEnd() {
            this.dragFieldId = null;
            this.dragOverFieldId = null;
        },
    };
}
