# Upgrading

## To 2.0.0 (not released yet)

2.0.0 requires PHP 8.5 and PHPUnit 13.

- `DataSanitizer`: on a nullable column only `''` and `null` become NULL. Today any falsy value does, so a posted `0` or `'0'` is stored as NULL.
- `DataSanitizer`: on a nullable `time` column, `00:00:00` (midnight) is kept; today it becomes NULL.
- `SearchTerm` splits on the first colon only: `A:B:C` gives the text `B:C` (today `B`, the rest is dropped).
- `declare(strict_types=1)` in every file, and parameter and return types everywhere.

### Under consideration

- `Paginator`, `SearchTerm`, `UniquenessChecker`, `DataSanitizer` and `FilterFormScaffold` become `final` (`Paginator` and `SearchTerm` `final readonly`); `OrderingValidator` and `FilterStateResolver` static-only and `final`. `AdminQuery` stays open: it is extended.
- `OrderingValidator::isValid()`: its 8 positional arguments replaced by a small value object, or named arguments only.
- `DataSanitizer`: a typed column-info object instead of `SHOW COLUMNS` rows, together with the jdz/database major.
