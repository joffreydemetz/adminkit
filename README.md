# JDZ AdminKit

Framework-agnostic primitives for building admin list/edit screens. No HTTP,
session, view or ORM coupling — you feed each helper plain values from whatever
framework you run (Slim, Symfony, …) and get back a computed result.

Built on [`jdz/database`](https://jdz.joffreydemetz.com/database) (query building)
and [`jdz/form`](https://jdz.joffreydemetz.com/form) (form data).

## Installation

```bash
composer require jdz/adminkit
```

## Requirements

- PHP >= 8.2, tested on 8.2 to 8.6 (2.0.0 will require 8.5: see [UPGRADE.md](UPGRADE.md))
- [`jdz/database`](https://jdz.joffreydemetz.com/database) ^2.1
- [`jdz/form`](https://jdz.joffreydemetz.com/form) ^1.3
- [`jdz/htmlrenderer`](https://jdz.joffreydemetz.com/htmlrenderer) ^1.0.5 (`Button::setTag()`, used by the filterbar)

## What's in the box

| Class | Purpose |
|---|---|
| `List\Paginator` | Clamp a requested page against a total and derive the SQL offset |
| `List\FilterStateResolver` | Merge defaults < stored < request < forced filter state; inject token/page/ordering |
| `List\OrderingValidator` | Decide whether drag-and-drop reordering is allowed for the current list |
| `List\SearchTerm` | Split a `CODE:text` search string |
| `List\FilterFormScaffold` | Build the standard filterbar on a `jdz/form` form: hidden carriers, `searchbox` / `sorting` / `filters` fieldsets; labels through an injected `fn(string $key): string` translator |
| `Query\AdminQuery` | `SelectQuery` with category / version / keyword select+filter helpers |
| `Item\UniquenessChecker` | "is this column value already taken" against a `DatabaseInterface` |
| `Item\DataSanitizer` | Coerce posted form values to match their column definitions before save |

## Examples

### Paginator

```php
use JDZ\AdminKit\List\Paginator;

$p = new Paginator(total: 128, page: 3, limit: 20);
$p->start;    // 40   (SQL offset)
$p->nbPages;  // 7
$p->page;     // 3

(new Paginator(total: 128, page: 9, limit: 20))->page;  // 7: a page past the last one is pulled back
(new Paginator(total: 0, page: 3, limit: 20))->start;   // 0: never below page 1
```

### Filter state and reordering

```php
use JDZ\AdminKit\List\FilterStateResolver;
use JDZ\AdminKit\List\OrderingValidator;
use JDZ\AdminKit\List\SearchTerm;

// ?f_search=EMAIL:foo@bar.com&page=2 → ['search' => 'EMAIL:foo@bar.com']
$params = FilterStateResolver::extractFilterParams($_GET);

// later layers win: defaults < stored (session) < request < forced
$state = FilterStateResolver::resolve(
    defaults: ['limit' => 20, 'published' => ''],
    stored: $storedFilters,
    queryParams: $params,
    force: [],
    token: $csrfToken,
    queryPage: $_GET['page'] ?? null,   // null keeps the stored page, else 1
    defaultOrderBy: 'a.ordering ASC',   // used when no orderBy is set
);

$search = new SearchTerm($state['search'] ?? '');
$search->code;  // 'EMAIL'
$search->text;  // 'foo@bar.com'

// drag-and-drop only on the default ordering, without a search, with 2 rows or more,
// and (when the component publishes) on the published state given last
$canReorder = OrderingValidator::isValid(
    canOrder: true,
    total: $total,
    search: $state['search'] ?? '',
    defaultOrderBy: 'a.ordering ASC',
    orderBy: $state['orderBy'],
    canPublish: true,
    published: $state['published'],
    validOrderingPublishedState: 'Y',
);
```

### Filterbar

```php
use JDZ\AdminKit\List\FilterFormScaffold;
use JDZ\Form\SelectFieldOption;

$scaffold = (new FilterFormScaffold($form, 'fiForm', fn(string $key): string => $translator->trans($key)))
    ->build()                // first: the other methods throw a LogicException before it
    ->addTitleSortOptions()
    ->addPublishedFilter();

$scaffold->getOrderByField()->addOption(new SelectFieldOption('a.ordering ASC', 'Ordering'));
```

### Query, uniqueness, sanitizing

```php
use JDZ\AdminKit\Item\DataSanitizer;
use JDZ\AdminKit\Item\UniquenessChecker;
use JDZ\AdminKit\Query\AdminQuery;

$query = (new AdminQuery())
    ->select('a.id, a.title')
    ->from('#__formation AS a')
    ->selectCategory($db->quote('-'))  // the label of "no category": an SQL literal, already quoted
    ->filterPublished(1)                // 1 or 0; any other value adds nothing
    ->filterCategory(-1);               // -1 = without a category (IS NULL), > 0 = that category, 0 = all

// table and column names come from your code, never from the request
(new UniquenessChecker($db, '#__formation'))->isTaken('slug', $slug, excludeId: $id);

(new DataSanitizer($db->getTableColumns('#__formation'), $db->getNullDate(), $db->getNullDate(false)))
    ->sanitize($formData);
// nullable column: an empty value becomes NULL (2.0.0: only '' and null, see UPGRADE.md)
// NOT NULL column: an empty integer becomes 0, an empty decimal / float / double / numeric / real 0.0,
// an empty time 00:00:00, an empty date or datetime the driver's null date
```

## Scope

Orchestration only — data access, HTTP, view rendering and the admin UI value
objects ([`jdz/adminui`](https://jdz.joffreydemetz.com/adminui)) stay in the
consuming framework. Row assembly and view-payload building are intentionally
NOT part of this package: they are tightly coupled to per-app rendering hooks
and belong with the consumer.

## Tests

```
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md); what 2.0.0 changes is in [UPGRADE.md](UPGRADE.md).

## License

MIT — see [LICENSE](LICENSE).
