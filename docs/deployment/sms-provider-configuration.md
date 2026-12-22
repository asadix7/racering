# IPPanel deployment

Before deploying this change, revoke the previously committed API credential and issue a replacement through the provider. Store the replacement in the hosting platform's secret environment, never in the repository or a command line.

Required production environment variables:

```dotenv
IPPANEL_API_KEY=
APP_DEBUG=false
```

Keep the existing team SMS pattern configuration. Clear configuration cache after deployment (`php artisan optimize:clear`) and restart queue workers (`php artisan queue:restart`). Verify configuration without printing the secret:

```sh
php artisan tinker --execute="dump(filled(config('app.IPPanel_sms_key')), config('app.debug'));"
```

Expected: `true`, `false`. Test actual registration, resend, recovery and team transfer SMS with authorized test accounts. The patch removes the balance preflight from OTP issuance, not the administrative balance method. A provider outage must produce a generic Persian error instead of exposing the provider response. Verify provider connectivity and IP restrictions independently; this code change cannot restore an unavailable provider. The previous credential remains in Git history, so rotation is mandatory.
