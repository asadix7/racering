<x-modern.public.card id="posts">
                <x-modern.ui.section-heading title="محتوای تیم" />
                @forelse ($posts as $post)
                    <article class="ui-feed-item">
                        <x-modern.ui.date-time :value="$post->created_at" />
                        <p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                    </article>
                @empty
                    <x-modern.feedback.empty-state title="هنوز محتوایی منتشر نشده است." />
                @endforelse
                <x-modern.navigation.pagination :paginator="$posts" label="صفحه‌بندی محتوا" />
            </x-modern.public.card>
