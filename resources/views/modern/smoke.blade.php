{{-- Internal test fixture; deliberately not exposed through a route. --}}
<x-modern.layout title="آزمون رابط مدرن">
    <main class="tw:mx-auto tw:max-w-xl tw:p-6" x-data="{ open: false }">
        <h1 class="tw:text-xl tw:font-bold">نمونه رابط تیم‌ها</h1>
        <button type="button" class="tw:bg-emerald-600 tw:text-white tw:rounded-lg tw:px-4 tw:py-2"
                @click="open = !open" :aria-expanded="open">جزئیات</button>
        <p x-cloak x-show="open">آزمایش تعامل</p>
    </main>
</x-modern.layout>
