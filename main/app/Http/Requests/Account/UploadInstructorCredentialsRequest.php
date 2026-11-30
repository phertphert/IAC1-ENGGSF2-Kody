<?php

namespace App\Http\Requests\Account;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class UploadInstructorCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->account_role === Role::Instructor;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'record_version' => ['required', 'integer', 'min:0'],
            'institution_name' => ['required', 'string', 'max:100', 'not_regex:/\x00/'],
            'specialization' => ['required', 'string', 'max:100', 'not_regex:/\x00/'],
            'credential_document' => [
                'required',
                'file',
                'extensions:pdf,jpg,jpeg,png',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:'.config('account.credentials.max_kilobytes'),
            ],
            'confirmed' => ['required', 'accepted'],
            'user_id' => ['prohibited'],
            'account_role' => ['prohibited'],
            'verification_status' => ['prohibited'],
            'credential_path' => ['prohibited'],
        ];
    }
}
