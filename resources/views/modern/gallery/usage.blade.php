<details class="gallery-usage">
    <summary>کد مصرف و قرارداد کامپوننت‌ها</summary>
    <div class="gallery-usage-list">
        @foreach ($gallerySnippets[$groupId] ?? [] as [$name,$contract,$snippet])
            <article class="gallery-code" x-data="{ copied: false, failed: false, async copy() { this.copied = false; this.failed = false; try { await navigator.clipboard.writeText(this.$refs.code.textContent); this.copied = true; } catch { this.failed = true; } } }">
                <div class="gallery-code-head"><bdi>{{ $name }}</bdi><x-modern.ui.button variant="ghost" @click="copy()" aria-label="کپی کد {{ $name }}">کپی کد</x-modern.ui.button></div>
                <p class="ui-muted">{{ $contract }}</p>
                <pre dir="ltr"><code x-ref="code">{{ $snippet }}</code></pre>
                <span role="status" x-show="copied" x-cloak>کپی شد.</span>
                <span role="status" x-show="failed" x-cloak>کپی خودکار ممکن نیست؛ متن کد را انتخاب کنید.</span>
            </article>
        @endforeach
    </div>
</details>
