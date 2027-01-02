<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Polis\Contracts\Models\HasValidationRulesContract;
use Polis\Models\Traits\HasValidationRules;
use Polis\Plugin\Contact\Http\Requests\LinkContactRequest;
use Polis\Plugin\Contact\Support\ContactTables;

/**
 * A link from a {@see Contact} to an arbitrary host-owned record.
 *
 * The linked side is a PLAIN polymorphic relation (`morphTo('linkable')`) — NOT
 * an entity. `linkable_type` stores a morph alias the consumer has registered
 * (and allow-listed in `config('plugin.contact.defaults.linkable_types')`), so
 * the plugin never couples to a host table.
 *
 * Validation rules for attaching/detaching a link live on this model via
 * {@see buildModelValidationRules()}; {@see LinkContactRequest}
 * pulls them. The `linkable_type` allow-list is applied there (it depends on
 * runtime config, so it is composed onto the base rule in the request).
 *
 * @property int $id
 * @property int $contact_id
 * @property string $linkable_type
 * @property int $linkable_id
 * @property-read Contact $contact
 * @property-read Model $linkable
 */
class ContactLink extends Model implements HasValidationRulesContract
{
    use HasValidationRules;

    protected $guarded = ['id'];

    protected $casts = [
        'contact_id' => 'integer',
        'linkable_id' => 'integer',
    ];

    public function getTable(): string
    {
        return ContactTables::contactLinks();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Base validation rules for a link payload. The `linkable_type` allow-list
     * (a runtime-config morph-alias list) is appended in the FormRequest, which
     * is the only place the config is resolved.
     *
     * @param  mixed  ...$params
     * @return array<string, mixed>
     */
    public function buildModelValidationRules(...$params): array
    {
        return [
            static::VALIDATION_RULES_BASE => [
                'linkable_type' => [
                    'required',
                    'string',
                ],
                'linkable_id' => [
                    'required',
                    'integer',
                    'min:1',
                ],
            ],
        ];
    }
}
