# Changelog

## 1.2.0 — 2026-12-21

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Fixed** — `DataSanitizer` casts an empty value on a NOT NULL `int`, `float` or `double` column (to `0` / `0.0`); it was left as `''`, an error in strict SQL mode. Only the small integer types and `decimal` were listed.
- **Fixed** — `DataSanitizer` reads a column type by its first word: MySQL 8's `int unsigned` (jdz/database cuts the type at `(` only) matched no case. A column without `Null` (PostgreSQL's short listing) is left as posted instead of raising an undefined-property warning.
- **Fixed** — `UniquenessChecker::isTaken()` is true when the found row's key is not numeric (a slug or code key): it was cast to 0 and the value reported free. So that such a table can leave out the row being edited, `$excludeId` takes its key as a string too (`int|string`; `''` excludes nothing).
- **Fixed** — `FilterFormScaffold`: `getOrderByField()`, `getCodeField()`, `addTitleSortOptions()` and `addPublishedFilter()` before `build()` throw a `LogicException` saying so (an `Error` on an uninitialised property, or a call on a null fieldset).
- **Fixed** — `AdminQuery::filterKeywords()` called again joins as `pk2`, `pk3` … with its own placeholder (a second keyword joined `pk` twice, which MySQL refuses, and overwrote the first value); `filterCategory()` called again binds its own value too. The first call keeps its SQL.
- **Fixed** — `FilterFormScaffold::build()` runs once: a second call made new selects the form never received, so the options added through `getOrderByField()` were lost.
- **Fixed** — `FilterStateResolver::resolve()` replaces an int key (from `f_1`) like any other: `array_merge()` renumbered it and kept both values.
- **Fixed** — `DataSanitizer`: an empty value on a NOT NULL `time` becomes `00:00:00`, on `numeric` / `real` `0.0` (`''` reached the database). A NOT NULL `timestamp` is still left as posted: the null datetime is outside its range.
- `OrderingValidator::isValid()` reads the search as its trimmed text: a search for `0` blocks reordering like any other (it read as none), spaces only do not (they blocked it).
- `SearchTerm` trims the code as well as the text: ` EMAIL :foo` gives the code `EMAIL`.
- `SearchTerm` trims with the explicit list, the form feed included, so PHP 8.6 (whose `trim()` strips it) and 8.2–8.5 give the same text.
- `FilterStateResolver::extractFilterParams()` reads a numeric query key as a string (ready for `strict_types`).
- Requires `jdz/form ^1.3`, whose carbon floor leaves out the releases with known advisories, and `jdz/htmlrenderer ^1.0.5`: `FilterFormScaffold` calls `Button::setTag()`, which 1.0.4 (allowed through jdz/form) does not have.
- Docs: an example for every class in the README; the changelog moved here. PHPUnit fails on a deprecation.

## 1.1.1

- `List\Paginator` never goes below page 1: an empty result (0 pages) or a page 0 or below asked for gave a negative offset.

## 1.1.0

- `List\FilterFormScaffold` (standard admin filterbar builder).

## 1.0.0

- Initial release.
