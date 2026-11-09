<style>
    .rules-directory { margin-top: 7rem; }
    .rules-directory summary { list-style: none; }
    .rules-directory summary::-webkit-details-marker { display: none; }
    .rules-directory details[open] .faq-directory__card-toggle { transform: rotate(-90deg); }
    .rules-directory .faq-directory__answer { overflow-wrap: anywhere; }
    .rules-directory .faq-directory__answer { line-height: 26px; }
    .rules-directory .faq-directory__answer ol,
    .rules-directory .faq-directory__answer ul { margin-bottom: 0; }
    .rules-directory .faq-directory__answer li { margin-bottom: 12px; }
    .rules-directory .faq-directory__answer li:last-child { margin-bottom: 0; }
    .rules-directory .faq-directory__answer p { margin-bottom: 12px; }
    .rules-directory .faq-directory__action { display: inline-block; margin-top: 16px; }
    .rules-directory .faq-directory__answer img { max-width: 100%; height: auto; }
    .rules-directory .faq-directory__answer a { color: #f10039; }
    .rules-directory .faq-directory__show-more button {
        background: transparent; border: 0; color: inherit; cursor: pointer;
    }
    .rules-directory .faq-directory__mobile-toggle { display: none; }
    @media (max-width: 991px) {
        .rules-directory > .container { padding: 0 16px; }
        .rules-directory .faq-directory__breadcrumb { display: none; }
        .rules-directory .faq-directory__hero { justify-content: center; margin-bottom: 20px; }
        .rules-directory .faq-directory__title { font-size: 16px; line-height: 24px; text-align: center; }
        .rules-directory .faq-directory__hero .faq-directory__ask { display: none; }
        .rules-directory .faq-directory__layout { flex-direction: column-reverse; gap: 20px; }
        .rules-directory .faq-directory__main { padding: 0; width: 100%; }
        .rules-directory .faq-directory__sidebar { flex: auto; max-width: none; width: 100%; }
        .rules-directory .faq-directory__surface { padding: 0; border: 0; background: transparent; }
        .rules-directory .faq-directory__search { margin-bottom: 20px; }
        .rules-directory .faq-directory__mobile-toggle { display: flex; }
        .rules-directory .faq-directory__sidebar-list { display: none; margin-top: 12px; }
        .rules-directory .faq-directory__sidebar-list.is-open { display: flex; }
    }
</style>
