# KongsiBill back end

The Laravel API behind KongsiBill. The [main README](../README.md) explains the project and how to run it.

| Where | What it does |
|---|---|
| `app/Services/BillSplitter.php` | Splits a bill equally or by item, exact to the sen |
| `app/Services/ReconciliationService.php` | Matches payments to people and ignores repeated notifications |
| `app/Http/Controllers` | Bills, sign-in, the shared bill page and the bank webhook |
| `app/Jobs/SendPaymentNotification.php` | Simulated payment message, sent in the background |
| `tests` | Splitting, permissions, payments and the share link |

Run the tests with `php artisan test`.
