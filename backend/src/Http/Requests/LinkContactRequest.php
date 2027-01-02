<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Polis\Plugin\Contact\Models\ContactLink;

/**
 * Validates an attach-/detach-link request. The base rules come from the
 * {@see ContactLink} model; the `linkable_type` allow-list is composed on here
 * because it is resolved from runtime config
 * (`config('plugin.contact.defaults.linkable_types')`) — a morph-alias allow-list
 * so a contact can never be linked to an arbitrary host model.
 */
class LinkContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(ContactLink $link): array
    {
        $rules = $link->getValidationRules();

        /** @var array<int, string> $allowed */
        $allowed = (array) config('plugin.contact.defaults.linkable_types', []);

        $rules['linkable_type'][] = Rule::in($allowed);

        return $rules;
    }
}
