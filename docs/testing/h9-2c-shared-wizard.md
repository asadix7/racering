# H.9.2c — Shared wizard

Refs #344; stacked on #346. Extend the existing Alpine/Blade wizard (no new form or endpoint).

- Existing slots, initial step, native form validation, optional steps and no-JS rendering remain. Skip validates entered values and retains inputs; skipped and completed are separate states. Edits invalidate completion from the edited step onward.
- Opt-in conditionalSteps declares eligible indices; excludedSteps sets initial branch; dispatch atorit:wizard:branch on the wizard root with detail.excluded (integer indices). Final step cannot be excluded. Excluded controls are disabled and omitted from native FormData, then restored to their prior disabled state when branch returns. Existing values are retained in DOM memory only. No sensitive client persistence. Consumers must enforce branch eligibility and validation on server; no-JS users see all panels, and server must validate applicable fields.
- Navigation/submit interception honors existing async busy/unknown markers. Backend errors reveal the appropriate enabled field and focus it. Existing team creation and preflight contracts unchanged. OTP/financial flows remain on their native endpoints; integrating a particular flow is out of scope.
- Gallery browser tests exercise branch navigation, FormData exclusion, value restoration, busy guard and existing invalid/error paths. Blade render test checks opt-in markup and no-JS fallback. CI must run before merge.
