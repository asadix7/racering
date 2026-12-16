# Installation seeders

After migrations complete on a new installation, run:

```sh
php artisan db:seed --force
php artisan optimize:clear
```

The default DatabaseSeeder adds missing options and country/province/city
reference rows, in dependency order. Existing option values and reference IDs
are preserved. Run one installation seed process at a time; the reference
datasets assume the historical ID mapping. Do not use this to reconcile a
database with unrelated geographic IDs.

No users, demo transactions, payments, competitions, plans or public pages are
created by default. Configure the initial administrator, catalog and public
content separately. Legacy demonstration seeders are not installation seeders.

New installations have blank integration credentials, disabled social login,
and no enabled competition types. Review all payment, commission, limits,
cancellation, authentication and competition settings before enabling public
operations. The zero monetary/limit values are unconfigured placeholders,
not approved business policies. Existing values (including credentials) are
not changed by this process. Rotate any credentials previously committed to
the repository if they were real.

TestBaselineSeeder remains isolated to its dedicated test/e2e databases.
Never run migrate:fresh on a database with data to preserve.
