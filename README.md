# polis-plugin-contact

An **entity-agnostic address book**, delivered as an in-process
[Polis](https://github.com/PomeloProductions/polis-laravel) plugin.

It provides owner-scoped **contact cards** (name, email, phone, company, title,
notes, free-form metadata) plus **polymorphic links** from a contact to any
host-owned record. The plugin knows nothing about the host's domain: a contact
is owned by an authenticatable entity via a polymorphic `(owner_type, owner_id)`
pair, and a link points at an arbitrary `(linkable_type, linkable_id)` the host
allow-lists.

> This repository is a **monorepo of installable bundles**. The Laravel plugin
> lives in [`backend/`](backend/) (Composer package `polis/plugin-contact`); the
> polis-react frontend lives in [`frontend/`](frontend/) (npm package
> `@polisplatform/plugin-contact`). The repository root holds only shared tooling
> (`.github/`, `renovate.json`). The rest of this document describes the backend
> bundle.

## What a contact is — and is not

- A contact is strictly an **owned record**. It uses polis-laravel's
  `IsOwnedByEntity` (the polymorphic `owner()` morph) and nothing more.
- A contact is **NOT** an entity: it does not implement `IsAnEntityContract`,
  carries no `IsEntity` trait, cannot authenticate, and owns nothing. The owner
  is always an authenticatable entity (a `User` or an `Organization`).
- A link's `linkable` is a **plain `morphTo`**, never an entity reference. The
  plugin never declares a foreign key into a host table.

## Activation

A consumer app enables the plugin by listing it in `config('plugins.enabled')`:

```php
// config/plugins.php
'enabled' => [
    \Polis\Plugin\Contact\ContactPlugin::class,
],
```

The polis-laravel `PluginManager` then applies the plugin's routes, migrations,
the override-aware repository binding, namespaced config, and the policy. No
provider hand-wiring is required. Because `polis/polis-laravel` is a public repo
(not on Packagist), the consumer also declares its VCS repository in
`composer.json` (see this package's own `composer.json`).

The consumer is responsible for two things the address book can't know on its
own:

1. **A morph map** for any alias a contact may link to
   (`Relation::morphMap(['deal' => Deal::class, ...])`).
2. **An allow-list** of those aliases:

```php
// config/plugin/contact.php
return [
    'table_prefix'   => '',            // namespace the plugin's tables if needed
    'linkable_types' => ['deal'],      // morph aliases a contact may link to
];
```

## API surface

All routes are registered under the `contact` prefix and the `api-v1` middleware
group. Owner identity is resolved by the controller's overridable
`resolveOwner()` seam: an authenticated principal by default, otherwise explicit
`owner_type` / `owner_id` request input (used standalone and in tests).

| Method & path | Purpose |
| --- | --- |
| `GET contact/contacts?search=&page=&per_page=` | Paginated, owner-scoped list (optional search) |
| `POST contact/contacts` | Create a contact |
| `GET contact/contacts/{contact}` | Show one contact (with links) |
| `PATCH contact/contacts/{contact}` | Update a contact |
| `DELETE contact/contacts/{contact}` | Soft-delete a contact |
| `POST contact/contacts/{contact}/links` | Attach a link `{linkable_type, linkable_id}` (idempotent) |
| `DELETE contact/contacts/{contact}/links` | Detach a link `{linkable_type, linkable_id}` |
| `GET contact/links?linkable_type=&linkable_id=` | Owner's contacts linked to that record |

Validation rules live on the models (`Contact`, `ContactLink`) via
polis-laravel's `HasValidationRules::buildModelValidationRules()`; the
FormRequests pull them and never hard-code a rule set.

## Testing

```bash
cd backend
composer install
composer test        # Unit (pure, no DB)
composer test:app    # Integration + Feature (dummy consumer app, in-memory sqlite)
composer pint        # formatting
composer stan        # static analysis
```

The Application suites boot a dummy consumer app (`tests/Application`) that
enables the plugin exactly as a real consumer does, supplying an owner (`User`)
and an arbitrary linkable (`Note`, allow-listed under the `note` alias).
