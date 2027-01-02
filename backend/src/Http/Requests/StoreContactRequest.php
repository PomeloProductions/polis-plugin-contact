<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Polis\Plugin\Contact\Models\Contact;

/**
 * Validates a create-contact request. Rules are pulled from the {@see Contact}
 * model's `create` context (which promotes `name` to required) — the request
 * never hard-codes a rule set of its own.
 */
class StoreContactRequest extends FormRequest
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
        return $contact->getValidationRules(Contact::VALIDATION_RULES_CREATE);
    }
}
