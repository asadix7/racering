<style>
.head-to-head-page .dashboard-sidebar-left { display:none }
.head-to-head-page .wrapper > .container { width:100%; max-width:1440px; padding-inline:0 }
.head-to-head-page .panel-body { min-width:0 }
.h2h { color:#f7f7f7; background:#0b0c0e; padding-bottom:48px; font-size:14px; text-align:right }
.h2h * { box-sizing:border-box }
.h2h h1,.h2h h2,.h2h p { margin:0; color:inherit }
.h2h h1,.h2h h2 { font-size:18px; font-weight:700 }
.h2h button,.h2h select { font:inherit; color:inherit; cursor:pointer }
.h2h button { background:transparent; border:0 }
.h2h :focus-visible { outline:2px solid #ff829a; outline-offset:2px }
.h2h-heading { display:flex; align-items:center; gap:12px; height:32px; padding-inline:24px }
.h2h-heading a,.h2h-tools button { display:grid; place-items:center }
.h2h-lineup { display:flex; justify-content:center; align-items:center; padding:32px 0 64px; container-type:inline-size }
.h2h-lineup:has(> :nth-child(4)) { padding-block:8px 38px }
.h2h-player,.h2h-add { position:relative; display:flex; flex-direction:column; align-items:center; text-align:center; border-radius:28px; width:min(28.8cqw,306px); min-width:0; min-height:457px }
.h2h-player { justify-content:space-evenly; gap:4px; padding:12px 16px; border:1px solid #302431 }
.h2h .h2h-purple { background:linear-gradient(138deg,#251d26,#191219 65%,#30052e) }
.h2h .h2h-red { background:linear-gradient(138deg,#5a252c,#431a22 65%,#350f19) }
.h2h .h2h-blue { background:linear-gradient(138deg,#172c41,#112130 65%,#142741) }
.h2h-tools { position:absolute; inset:12px 12px auto; display:flex; justify-content:space-between }
.h2h-tools button { padding:4px }
.h2h-portrait { height:154px; max-width:82%; display:grid; place-items:center }
.h2h-portrait img { max-width:100%; max-height:100%; height:154px; object-fit:contain }
.h2h-player h2 img { width:16px; vertical-align:middle }
.h2h-initials { display:grid; place-items:center; width:100%; height:100%; aspect-ratio:1; border-radius:24%; background:#234968; font-weight:bold }
.h2h-rating b,.h2h-record span:nth-child(2) b { color:#ffc72c }
.h2h-facts { display:flex; width:100%; align-items:stretch; margin-block:6px }
.h2h-facts span { display:grid; flex:1; gap:3px; font-size:12px; color:#c4bfc7 }
.h2h-facts span + span { border-inline-start:1px solid #ffffff1a }
.h2h-facts b { color:white; font-size:14px }
.h2h-player p { color:#d3cdd4; line-height:1.8 }
.h2h-add { justify-content:center; gap:16px; padding:20px; background:#141416; border:1px dashed #373a41; color:#ccc }
.h2h-primary { background:linear-gradient(#f10039,#a6002a) !important; padding:10px 20px; border-radius:12px; color:white!important; font-weight:700!important }
.h2h-primary:hover { filter:brightness(1.12) }
.h2h-versus { flex:0 1 72px; width:6.7%; overflow:hidden }
.h2h-versus img { display:block; width:100%; height:207px; object-fit:cover }
.h2h-content { margin-top:20px }
.h2h-tabs { display:grid; grid-template-columns:repeat(6,1fr); gap:4px; background:#141416; border-radius:12px; padding:5px }
.h2h-tabs button { min-height:32px; border-radius:8px }
.h2h-tabs button[aria-pressed=true] { background:#f7f7f7; color:#18181b }
.h2h-empty { margin:20px auto; display:grid; justify-items:center; color:#94979c; font-size:18px }
.h2h-results { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:start; gap:24px }
.h2h-results > div { min-width:0; display:grid; gap:20px }
.h2h-box { min-width:0; background:#151517; border:1px solid #242427; border-radius:24px; padding:16px; overflow:hidden }
.h2h-box h2 { text-align:center; margin-bottom:20px }
.h2h-box p { color:#a7a7ad; margin-bottom:8px }
.h2h-box table { width:100%; border-spacing:0; table-layout:fixed; text-align:center }
.h2h-box tr { height:62px }
.h2h-box td,.h2h-box th { text-align:center; padding:4px; font-size:14px }
.h2h-box tbody tr + tr { border-top:1px solid #28282b }
.h2h-box th img { vertical-align:middle }
.h2h-box thead { background:#1d191c }
.h2h-avatar { display:inline-flex; width:48px; height:48px; border-radius:50%; overflow:hidden; vertical-align:middle }
.h2h-avatar img { width:100%; height:100%; object-fit:cover }
.h2h-record { display:flex; align-items:end; text-align:center; padding-block:8px }
.h2h-record span:not(.h2h-avatar) { display:grid; flex:1; justify-items:center; gap:4px }
.h2h-record b { font-size:24px; color:#f10039 }
.h2h-record span:last-child b { color:#369cff }
.h2h-recent,.h2h-award-head { padding:8px; border-radius:12px; display:flex; align-items:center; justify-content:space-between; gap:2px }
.h2h-recent b { border-radius:50%; width:clamp(16px,2.1vw,32px); aspect-ratio:1; display:grid; place-items:center; font:600 12px sans-serif }
.h2h .result-W { background:#00ae65 }.h2h .result-L { background:#ee0039 }.h2h .result-D { background:#566070 }
.h2h-divider { display:flex; align-items:center; gap:10px; text-align:center; color:#b4b6bb; font:600 12px sans-serif; margin:10px 0 }
.h2h-divider::before,.h2h-divider::after { content:''; flex:1; height:1px; background:#37383c }
.h2h-honors { grid-column:1/-1 }
.h2h-award-head { flex-direction:column; justify-content:center; padding:8px }
.h2h-awards { display:flex; gap:12px; overflow-x:auto; padding-block:12px }
.h2h-awards > div { flex:0 0 157px; padding:12px; text-align:center; background:#201d20; border-radius:16px }
.h2h-awards img { width:100%; aspect-ratio:1; object-fit:contain; display:block; margin-bottom:12px }
.h2h-picker { width:min(658px,96vw); max-height:90vh; margin:auto; background:#101012; border:1px solid #373a41; border-radius:24px; padding:0; color:white; text-align:right }
.h2h-picker::backdrop { background:#000a; backdrop-filter:blur(6px) }
.h2h-picker form { padding:24px; display:grid; gap:20px }
.h2h-picker header { display:flex; align-items:center; gap:12px; border-bottom:1px solid #333; padding-bottom:16px }
.h2h-picker header button { font-size:26px; color:#aaa }
.h2h-fields { display:grid; gap:8px; background:#161618; border-radius:16px; padding:16px }
.h2h-fields label { display:grid; gap:8px; padding-block:8px }
.h2h-fields select { width:100%; background:#232326; border:1px solid #434449; border-radius:12px; padding:10px }
body.light-mode .h2h {
    color-scheme:light;
    color:var(--text-primary);
    background:var(--bg-all);
}
.light-mode .h2h .h2h-purple { background:linear-gradient(138deg,#fbf9fc,#f2e7f2) }
.light-mode .h2h .h2h-red { background:linear-gradient(138deg,#fff9fa,#f8e1e6) }
.light-mode .h2h .h2h-blue { background:linear-gradient(138deg,#f8fbff,#dfeaf7) }
.light-mode .h2h-player,.light-mode .h2h-box,.light-mode .h2h-picker,
.light-mode .h2h-picker header,.light-mode .h2h-box tbody tr + tr { border-color:var(--border-color-hard) }
.light-mode .h2h-box,.light-mode .h2h-picker { color:var(--text-primary); background:var(--bg-card-front) }
.light-mode .h2h-add,.light-mode .h2h-tabs,.light-mode .h2h-fields,
.light-mode .h2h-awards > div,.light-mode .h2h-box thead { background:var(--bg-base) }
.light-mode .h2h-add { border-color:#a4a7ae }
.light-mode .h2h-add,.light-mode .h2h-empty,.light-mode .h2h-player p,.light-mode .h2h-facts span,
.light-mode .h2h-box p,.light-mode .h2h-divider,.light-mode .h2h-picker header button { color:var(--more-color) }
.light-mode .h2h-facts b { color:var(--text-primary) }
.light-mode .h2h-facts span + span { border-color:var(--glass-border) }
.light-mode .h2h :focus-visible { outline-color:var(--accent-color) }
.light-mode .h2h-tabs button[aria-pressed=true] { color:white; background:var(--text-primary) }
.light-mode .h2h-rating b,.light-mode .h2h-record span:nth-child(2) b { color:#855500 }
.light-mode .h2h-record b { color:#ba0030 }
.light-mode .h2h-record span:last-child b { color:#175da8 }
.light-mode .h2h-recent b { color:#fff }
.light-mode .h2h .result-W { background:#087844 }
.light-mode .h2h .result-L { background:#c30032 }
.light-mode .h2h-heading img,.light-mode .h2h-tools img,.light-mode .h2h-add > img,
.light-mode .h2h-box th > img { filter:brightness(0) opacity(.73) }
.light-mode .h2h-empty img { content:url("{{ asset('assets/img/empty-state-light.svg') }}") }
.light-mode .h2h-divider::before,.light-mode .h2h-divider::after,
.light-mode .h2h-picker form::before { background:#d5d7da }
.light-mode .h2h-picker::backdrop { background:rgba(24,29,39,.32) }
.light-mode .h2h-fields select,.light-mode .h2h-picker input[type=search] {
    color:var(--text-primary);
    background:var(--bg-all);
    border:1px solid #a4a7ae;
}
.light-mode .h2h-picker input::placeholder { color:var(--more-color) }
@media(max-width:767px) {
    .head-to-head-page .wrapper { margin-top:0!important }
    .head-to-head-page .wrapper > header,.head-to-head-page .dashboard-sidebar-toggle { display:none!important }
    .head-to-head-page .wrapper > .container { padding:0; max-width:none; width:100% }
    .head-to-head-page .panel-main { padding:0 }
    .h2h { padding:0 16px 24px }
    .h2h-heading { padding:0; height:36px; margin-bottom:16px }
    .h2h-lineup,.h2h-lineup:has(> :nth-child(4)) { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; padding:0 }
    .h2h-player,.h2h-add { width:100%; min-height:372px; border-radius:20px; padding:8px; font-size:12px }
    .h2h-portrait,.h2h-portrait img { height:96px }
    .h2h-player h2 { font-size:14px }
    .h2h-facts b { font-size:12px }
    .h2h-facts span { font-size:10px }
    .h2h-versus { display:none }
    .h2h-lineup:has(> :nth-child(4)) .h2h-add,.h2h-player:nth-child(5) { grid-column:1/-1 }
    .h2h-lineup:has(> :nth-child(4)) .h2h-add { min-height:109px; gap:8px }
    .h2h-lineup:has(> :nth-child(4)) .h2h-add > img { display:none }
    .h2h-tabs { grid-template-columns:repeat(3,minmax(0,1fr)); row-gap:8px }
    .h2h-tabs button:nth-child(3) { order:4 }.h2h-tabs button:nth-child(5) { order:5 }.h2h-tabs button:nth-child(6) { order:6 }
    .h2h-results { display:flex; flex-direction:column; gap:16px }
    .h2h-results > div { display:contents }
    .h2h-box { width:100%; border-radius:20px }
    .h2h-recent b { width:22px; font-size:10px }.h2h-recent .h2h-avatar { width:32px; height:32px }
    .h2h-awards { display:grid; grid-template-columns:1fr 1fr }
    .h2h-picker { width:100%; max-width:100%; margin:auto 0 0; border-radius:24px 24px 0 0 }
    .h2h-picker form { padding:16px }
    .h2h-picker form::before { content:""; width:40px; height:5px; border-radius:5px; background:#48494d; justify-self:center }
}
</style>
