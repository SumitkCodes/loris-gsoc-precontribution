# LORIS GSoC 2026 - Pre-GSoC Contribution

**Author:** Sumit Kumar Das ([SumitkCodes](https://github.com/SumitkCodes))
**Project:** [INCF GSoC 2026 - Project #9: Contribute to LORIS](https://neurostars.org/t/gsoc-2026-project-9-contribute-to-loris/35568)

---

## What This Is

This repository contains a working REST API endpoint (`GET /api/v0.0.3/stats`) that I wrote for the [LORIS](https://github.com/aces/Loris) platform as a pre-GSoC contribution to demonstrate technical fit. The endpoint, unit tests, and router registration all follow LORIS coding standards.

This is **not** a fork of the full LORIS repo. It only contains the files I added or modified, structured to match LORIS's directory layout so the changes are easy to review in context.

---

## Files

```
modules/api/
  php/
    endpoints/
      stats.class.inc        # The new Stats API endpoint
    module.class.inc.patch   # Diff showing how Stats is registered in the router
  test/
    Stats_Test.php           # PHPUnit unit tests (3 tests, 5 assertions)
```

---

## The Endpoint: `GET /api/v0.0.3/stats`

Returns aggregate candidate and session counts for the LORIS instance.

**Example response:**
```json
{
  "total_candidates": 587,
  "total_sessions": 4231
}
```

### Design Decisions

- **PSR-7 compliant:** Uses `ServerRequestInterface` / `ResponseInterface` from `psr/http-message`, consistent with all other LORIS API endpoints.
- **Strict types:** `declare(strict_types=1)` at the top, as required by LORIS PHP standards.
- **LORIS naming conventions:** Underscore-prefixed private methods (`_innerHasAccess`, `_cache`), full docblocks on every method.
- **ETagCalculator:** Implements the `\LORIS\Middleware\ETagCalculator` interface for HTTP cache support.
- **`NDB_Factory` singleton:** Uses the standard LORIS database access pattern via `\NDB_Factory::singleton()->database()`.
- **Result caching:** `$_cache` prevents redundant DB queries within the same request lifecycle.

---

## Unit Tests

Three PHPUnit tests in `Stats_Test.php`:

| Test | What It Verifies |
|---|---|
| `testStatsAnonymousUser` | Anonymous (unauthenticated) request returns `401 Unauthorized` |
| `testStatsMethodNotAllowed` | `POST` request returns `405 Method Not Allowed` |
| `testStatsSuccess` | Authenticated `GET` returns `200 OK` with correct JSON shape (`total_candidates`, `total_sessions`) |

### Results

```
PHPUnit 10.5.x
...
OK (3 tests, 5 assertions)
```

---

## Router Registration

The endpoint is registered in `modules/api/php/module.class.inc` by adding a `case 'stats':` to the existing endpoint switch block. See `module.class.inc.patch` for the exact diff.

---

## Static Analysis

```
make checkstatic
```

**Result:** Zero PHP_CodeSniffer violations. The code passes all LORIS coding standard checks.

---

## How to Apply to a LORIS Fork

1. Copy `modules/api/php/endpoints/stats.class.inc` into your LORIS checkout
2. Apply the router patch: `git apply modules/api/php/module.class.inc.patch`
3. Copy `modules/api/test/Stats_Test.php` into your LORIS checkout
4. Run `make checkstatic` and `vendor/bin/phpunit modules/api/test/Stats_Test.php`

---

## License

GPLv3 - consistent with the [LORIS project license](https://github.com/aces/Loris/blob/main/LICENSE).
