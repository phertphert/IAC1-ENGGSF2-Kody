<?php

namespace App\Http\Requests\Account;

use App\Support\AccountPasswords;
use App\Support\RegistrationTerms;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoogleRegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:6', 'max:30', Rule::unique('users', 'username')],
            'email' => ['prohibited'],
            'first_name' => ['prohibited'],
            'last_name' => ['prohibited'],
            'name' => ['prohibited'],
            'password' => AccountPasswords::rules(),
            'account_type' => ['sometimes', Rule::in(['learner'])],
            'account_role' => ['prohibited'],
            'account_status' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'role' => ['prohibited'],
            'permissions' => ['prohibited'],
            'institution_name' => ['prohibited'],
            'specialization' => ['prohibited'],
            'credential_document' => ['prohibited'],
            'terms_accepted_at' => ['prohibited'],
        ] + RegistrationTerms::rules();
    }
}
