<?php

namespace Modules\PkgAutorisation\App\Requests;

use Illuminate\Validation\Rule;
use Modules\PkgAutorisation\App\Requests\Base\BaseUserRequest;

class UserRequest extends BaseUserRequest
{
    /**
     * Adapte les règles V3 pour User :
     * - password requis en création, optionnel/nullable en édition
     * - unicité de l'e-mail en ignorant l'utilisateur courant
     */
    public function rules(): array
    {
        $routeUser = $this->route('user');
        $userId = is_object($routeUser) ? $routeUser->getKey() : $routeUser;
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch') || !empty($userId);

        return array_merge(parent::rules(), [
            'email' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => $isUpdate ? 'nullable|string|max:255' : 'required|string|max:255',
            'roles' => 'nullable|array',
        ]);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (($this->isMethod('put') || $this->isMethod('patch')) && $this->input('password') === '') {
            $this->merge(['password' => null]);
        }
    }

    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        if (
            is_array($validated)
            && ($this->isMethod('put') || $this->isMethod('patch') || $this->route('user'))
            && array_key_exists('password', $validated)
            && ($validated['password'] === null || $validated['password'] === '')
        ) {
            unset($validated['password']);
        }

        return $validated;
    }
}
