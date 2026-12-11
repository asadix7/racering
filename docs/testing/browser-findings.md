# Browser findings

Defects seen while building the browser tests (`tests/e2e/`). None of them is fixed.
Environment: seeded test data, internal Docker network with no outside services.
The full per-page list is in `tests/__snapshots__/console.json`.

## Confirmed

| # | Feature | Problem | Where |
|---|---|---|---|
| 1 | SUP-01 | Support ticket attachments can be downloaded by anyone who has the link, without logging in (checked: 200 with no session). The ticket page itself is protected. | `app/Services/Ticket/TicketService.php:70` stores them on the `public` disk. |
| 2 | PUB-03 | The tournament embed page `/t/AT{id}/iframe` returns 500: `Undefined variable $bracketTabView`. | `CompetitionController::iframe` does not pass what `frontend/layouts/tournament.blade.php:2787` reads. |
| 3 | COM-01 | Every user without an avatar gets a broken image URL, `/assets/img/default.jpg&s=200` (404, 112 pages). | `app/Models/User.php:764` appends `&s=` without a `?`. |
| 4 | DASH-01 | `/assets/js/persian-date.min.js` does not exist (404 on 44 dashboard and chat pages). | `frontend/dashboard/layouts/master.blade.php:299`, `frontend/chats.blade.php:480` |
| 5 | DASH-01 | `/assets/img/icons/message-edit.svg` does not exist (404 on 53 pages). | |
| 6 | DASH-01 | `/dashboard/tournament` shows broken placeholder images (`ee.jpg`, `1.jpg` and others) and throws `Cannot read properties of null (reading 'classList')`. | `frontend/dashboard/tournament.blade.php` |
| 7 | TRN-04 | `/tournament/{id}/participate` returns 500 (also in `baseline.md`). | |
| 8 | ADM-01 | `/admin/visits` returns 500 without a Google Analytics property (also in `baseline.md`). | |
| 9 | ADM-02 | `/admin/users` and `/admin/identify` throw `$(...).selectize is not a function`. | |
| 10 | ADM-06 | Several admin list pages (`/admin/tournaments`, `/admin/financial`, `/admin/frozenAssets` and others) throw `e is not defined`. | |
| 11 | ADM-10 | `/admin/tickets/1` (staff) throws `Cannot read properties of undefined (reading 'creator')`. | |
| 12 | ADM-11 | The TinyMCE editor requests plugins that do not exist (404) on page, FAQ and blog edit screens: several plugin names are passed as one string, and `paste`, `print`, `imagetools` are missing. | `/assets/js/tinymce/plugins/` |
| 13 | TRN-09 | A delegate opening `/dashboard/tournaments/AT3` gets `Cannot read properties of null (reading 'innerHTML')`. | |
| 14 | PAY-11 | `/dashboard/competitionCoupon/add` throws `Cannot read properties of undefined (reading 'selectize')`. | |
| 15 | ADM-06 | Some admin pages scroll sideways at 390 px width (see `console.json`). | |

## May depend on the test data

| Feature | Problem | Where |
|---|---|---|
| TRN-01 | Managing a league or group tournament returns 500 (`Attempt to read property "value" on null`) when it has no `winnerRules` meta row. The seeded ones have none; check whether any real tournament lacks it. | `frontend/dashboard/CompetitionsTypes/allow_to_next_tournament.blade.php:14` |

## Not covered by browser tests

| Journey | Why |
|---|---|
| Gateway payment (PAY-03, PAY-04) | Needs the gateway stub route from the plan, which is application code. Wallet payment is covered instead. |
| Result submit and confirm, disputes (MAT-03, MAT-04, MAT-05) | A result can only be entered after the agreed match time, which must be at least an hour ahead. Needs a controllable server clock or a seeded match with a past time. Time proposal and acceptance are covered. |
| Creating a tournament through the wizard (TRN-01) | Long multi-step form with uploads; not made reliable here. Admin approval of a seeded pending tournament is covered. |
| Live updates and chat delivery | Pusher is not reachable on the test network; its errors are left out of the console comparison. |
