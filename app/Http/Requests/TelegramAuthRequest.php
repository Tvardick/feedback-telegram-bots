<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TelegramAuthRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => 'required|string|min:6|max:64',
            'login' => 'required|string|min:3|max:8',
            'password' => 'required|string|min:4|max:16',
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'Authentication token is required',
            'token.min' => 'Invalid token format',
            'token.max' => 'Invalid token format',
            'login.required' => 'Login is required',
            'login.min' => 'Login must be at least 3 characters',
            'login.max' => 'Login cannot exceed 8 characters',
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 4 characters',
            'password.max' => 'Password cannot exceed 16 characters',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }

    public function prepareForValidation()
    {
        $this->merge([
            'login' => trim($this->input('login', '')),
            'password' => trim($this->input('password', '')),
        ]);
    }
}
