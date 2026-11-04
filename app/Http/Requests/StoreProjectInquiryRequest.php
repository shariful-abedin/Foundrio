<?php

namespace App\Http\Requests;

use App\Enums\ContactMethod;
use App\Enums\InquiryBudget;
use App\Enums\InquiryProjectType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The public "Start a project" form. Only the fields below are read; anything
 * else in the payload, such as a type, status or handler, is discarded. Length
 * limits match the `inquiries` columns.
 */
class StoreProjectInquiryRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['nullable', 'required_if:preferred_contact_method,'.ContactMethod::Phone->value, 'string', 'max:30', 'regex:/^\+?[\d(][\d\s\-()]{4,}\d$/'],
            'company' => ['nullable', 'string', 'max:150'],
            'project_type' => ['required', Rule::enum(InquiryProjectType::class)],
            'subject' => ['required', 'string', 'max:200'],
            'project_location' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'budget' => ['required', Rule::enum(InquiryBudget::class)],
            'expected_start_date' => ['nullable', Rule::date()->format('Y-m-d')->todayOrAfter()],
            'preferred_contact_method' => ['required', Rule::enum(ContactMethod::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('full name'),
            'email' => __('email address'),
            'phone' => __('phone number'),
            'company' => __('company or organization'),
            'project_type' => __('project type'),
            'subject' => __('project title'),
            'project_location' => __('project location'),
            'message' => __('project description'),
            'budget' => __('estimated budget'),
            'expected_start_date' => __('expected start date'),
            'preferred_contact_method' => __('preferred contact method'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('Enter your full name.'),
            'email.required' => __('Enter your email address.'),
            'email.email' => __('Enter a valid email address.'),
            'phone.required_if' => __('Enter a phone number so we can call you, or choose email instead.'),
            'phone.regex' => __('Enter a valid phone number using digits, spaces, dashes or brackets.'),
            'project_type.required' => __('Choose the type of project.'),
            'subject.required' => __('Give your project a title.'),
            'project_location.required' => __('Enter where the project is, such as the site address or area.'),
            'message.required' => __('Describe your project.'),
            'budget.required' => __('Choose an estimated budget, or “Not sure yet”.'),
            'expected_start_date.date_format' => __('Enter a valid date.'),
            'expected_start_date.after_or_equal' => __('The expected start date cannot be in the past.'),
            'preferred_contact_method.required' => __('Choose how you would like us to contact you.'),
        ];
    }

    /**
     * Return to the form itself, not the top of the page, when validation fails.
     */
    protected function getRedirectUrl(): string
    {
        return route('project-inquiry.create').'#inquiry-form';
    }
}
