# Upgrading

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.2` branch.

No signature changed. What to check is what your forms post.

### Requirements

- PHP 8.5 or later.
- `jdz/database` 3, `jdz/form` 2 and `jdz/htmlrenderer` 2: see their upgrade guides ([database](https://github.com/joffreydemetz/database/blob/master/UPGRADE.md), [form](https://github.com/joffreydemetz/form/blob/master/UPGRADE.md), [htmlrenderer](https://github.com/joffreydemetz/htmlrenderer/blob/master/UPGRADE.md)).

### `DataSanitizer`: a zero is a value

On a nullable column:

| Posted | Stored by 1.x | Stored by 2.0.0 |
|---|---|---|
| `''`, null, `[]` | NULL | NULL |
| `0`, `'0'`, `0.0` | NULL | as posted |
| `false` | NULL | `0` |
| `'00:00:00'` on a `time` column | NULL | as posted |
| `0` or `'0'` on a date or time column | NULL | NULL |
| the null date of the driver, on a date column | NULL | NULL |

**Look for lists whose "none" choice has the value `0`** and give it `''`:

```php
new SelectFieldOption('', 'None')   // not new SelectFieldOption('0', 'None')
```

With `0`, a nullable foreign key is now sent as `0`, which the database refuses. The same goes for a hidden field or a default of `0` that meant "none". NOT NULL columns behave as before.

Rows already saved are not touched: a 0 that 1.x stored as NULL stays NULL until it is saved again.

### `SearchTerm`: the first colon separates

`EMAIL:a:b` gives the text `a:b` (it was `a`).

### The filter bar

The search and reset buttons of `FilterFormScaffold` give their icon apart (`icon`), and `text` is empty. A template that prints `button.text|raw` shows two empty buttons: print the icon itself.

### Classes that can no longer be extended

`Paginator`, `SearchTerm`, `OrderingValidator`, `FilterStateResolver`, `FilterFormScaffold`, `DataSanitizer` and `UniquenessChecker` are `final`. `AdminQuery` can still be extended. `new OrderingValidator()` and `new FilterStateResolver()` are errors: call their static methods.
