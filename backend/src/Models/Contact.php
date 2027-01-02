<?php

declare(strict_types=1);

namespace Polis\Plugin\Contact\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Polis\Contracts\Models\HasValidationRulesContract;
use Polis\Models\Traits\HasValidationRules;
use Polis\Models\Traits\IsOwnedByEntity;
use Polis\Plugin\Contact\Support\ContactTables;

/**
 * A single address-book contact card — the GENERIC core.
 *
 * A contact is strictly an OWNED record: it is owned by an authenticatable
 * entity (User / Organization) via the polymorphic `owner_type` / `owner_id`
 * pair supplied by {@see IsOwnedByEntity}. It is NOT itself an entity — it
 * implements no entity contract and carries no `IsEntity` trait — so it can
 * neither authenticate nor own anything; it is just a record the owner manages.
 *
 * Validation rules live HERE on the model via {@see buildModelValidationRules()}
 * (the polis-laravel {@see HasValidationRules} pattern); the plugin's
 * FormRequests pull them with {@see getValidationRules()} and never hard-code a
 * rule set of their own.
 *
 * @property int $id
 * @property string $owner_type
 * @property int $owner_id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $company
 * @property string|null $title
 * @property string|null $notes
 * @property array<string, mixed>|null $metadata
 * @property-read Collection<int, ContactLink> $links
 */
class Contact extends Model implements HasValidationRulesContract
{
    use HasValidationRules;
    use IsOwnedByEntity;
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'owner_id' => 'integer',
        'metadata' => 'array',
    ];

    public function getTable(): string
    {
        return ContactTables::contacts();
    }

    /**
     * The contact's polymorphic links to arbitrary host-owned records.
     */
    public function links(): HasMany
    {
        return $this->hasMany(ContactLink::class, 'contact_id');
    }

    /**
     * Validation rules for the contact card, keyed by context. The base set is
     * shared; the `create` context promotes `name` to required. FormRequests
     * read these via {@see getValidationRules()}.
     *
     * @param  mixed  ...$params
     * @return array<string, mixed>
     */
    public function buildModelValidationRules(...$params): array
    {
        return [
            static::VALIDATION_RULES_BASE => [
                'name' => [
                    'string',
                    'max:255',
                ],
                'email' => [
                    'nullable',
                    'email',
                    'max:255',
                ],
                'phone' => [
                    'nullable',
                    'string',
                    'max:64',
                ],
                'company' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'title' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
                'notes' => [
                    'nullable',
                    'string',
                ],
                'metadata' => [
                    'nullable',
                    'array',
                ],
            ],
            static::VALIDATION_RULES_CREATE => [
                static::VALIDATION_PREPEND_REQUIRED => [
                    'name',
                ],
            ],
        ];
    }
}
