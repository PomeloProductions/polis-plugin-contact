<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Polis\Plugin\Contact\Models\Contact;

/**
 * Validates an update-contact request. Rules are pulled from the {@see Contact}
 * model's `update` context — every field is optional on a PATCH, so `name` is
 * validated only for shape when present.
 */
class UpdateContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(Contact $contact): array
    {
        return $contact->getValidationRules(Contact::VALIDATION_RULES_UPDATE);
    }
}
