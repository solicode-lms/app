<?php
// Gapp v3

namespace Modules\PkgWidgets\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;

/**
 * FormRequest de base généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ordre' => 'nullable|integer',
            'user_id' => 'required|integer',
            'widget_id' => 'required|integer',
            'titre' => 'nullable|string|max:255',
            'sous_titre' => 'nullable|string|max:255',
            'visible' => 'nullable|boolean',
        ];
    }

    protected function prepareForValidation(): void
    {
        $id = $this->route('widgetUtilisateur')
            ?? $this->route('widget_utilisateur')
            ?? null;

        if (!$id) {
            return;
        }

        $model = WidgetUtilisateur::find($id);
        if (!$model) {
            return;
        }

        /** @var WidgetUtilisateurService $service */
        $service = app(WidgetUtilisateurService::class);
        $user = $this->user() ?: Auth::user();
        [$sanitized] = $service->sanitizePayloadByRoles($this->all(), $model, $user);

        $this->replace($sanitized);
    }
}
