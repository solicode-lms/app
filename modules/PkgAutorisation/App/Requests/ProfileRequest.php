<?php

namespace Modules\PkgAutorisation\App\Requests;

use Modules\PkgAutorisation\App\Requests\Base\BaseProfileRequest;

class ProfileRequest extends BaseProfileRequest
{
    public function rules(): array
    {
        $userIdRule = $this->isMethod('post')
            ? 'required|exists:users,id'
            : 'sometimes|required|exists:users,id';

        return [
            'user_id' => $userIdRule,
            'phone' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'profile_picture' => 'nullable|string|max:255',
            'bio' => 'nullable|string',
            'old_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => __('validation.required', ['attribute' => __('PkgAutorisation::profile.user_id')]),
            'phone.max' => __('validation.max.string', ['attribute' => __('PkgAutorisation::profile.phone'), 'max' => 255]),
            'address.max' => __('validation.max.string', ['attribute' => __('PkgAutorisation::profile.address'), 'max' => 255]),
            'profile_picture.max' => __('validation.max.string', ['attribute' => __('PkgAutorisation::profile.profile_picture'), 'max' => 255]),
            'bio.string' => __('validation.string', ['attribute' => __('PkgAutorisation::profile.bio')]),
            'password.min' => __('validation.min.string', ['attribute' => __('PkgAutorisation::profile.password'), 'min' => 8]),
            'password.confirmed' => __('validation.confirmed', ['attribute' => __('PkgAutorisation::profile.password')]),
        ];
    }
}
