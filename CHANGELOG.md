# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6), `jdz/database ^3.0`, `jdz/form ^2.0` and `jdz/htmlrenderer ^2.0`. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x.

- `DataSanitizer` keeps a `0` on a nullable column: only `''`, null and an empty list become NULL, `false` becomes `0`. A price, a stock or a code of 0 was saved as NULL. A list whose "none" choice posts `0` must post `''` now.
- `DataSanitizer` keeps midnight (`00:00:00`) on a nullable `time` column. It was saved as NULL.
- `SearchTerm` splits on the first colon only: `A:B:C` is the code `A` and the text `B:C`. The text was `B` and the rest was dropped.
- `OrderingValidator`: a search made of a form feed only is no search on PHP 8.5 either, as on 8.6.
- `FilterFormScaffold`: the two search buttons give their icon as `icon`, and an empty `text` (jdz/htmlrenderer 2). The text held the icon's `<span>`.
- `Paginator` counts its pages with integers: the count was one off for totals beyond 2^53.
- The classes are `final`, `AdminQuery` apart; `Paginator`, `SearchTerm`, `DataSanitizer` and `UniquenessChecker` are `readonly` too. `OrderingValidator` and `FilterStateResolver` hold static methods only and cannot be instantiated.
- `strict_types` in every file. PHPUnit 13.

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
