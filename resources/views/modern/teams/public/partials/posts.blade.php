<x-modern.ui.journal id="posts" title="محتوای تیم" :paginator="$posts">
    @foreach ($posts as $post)
        <x-modern.ui.journal-entry :date="$post->created_at" :body="$post->body" :author="$team->name" />
    @endforeach
</x-modern.ui.journal>
