<x-modern.public.card data-team-rankings>
    <x-modern.ui.section-heading title="جدول امتیاز" description="برد ۳ امتیاز، تساوی ۱ امتیاز، باخت صفر؛ تساوی امتیاز بر اساس تعداد برد و شناسه پایدار مرتب می‌شود." />
    @if($rows && $rows->count())
        <div class="tw:overflow-x-auto">
            <table class="tw:w-full tw:text-start">
                <thead><tr>@foreach(['ردیف','تیم','بازی','برد','تساوی','باخت','امتیاز'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $rows->firstItem()+$loop->index }}</td>
                            <th scope="row"><a href="{{ route('teams.public.show',$row->public_id) }}"><bdi>{{ $row->name }}</bdi></a></th>
                            <td>{{ $row->played }}</td><td>{{ $row->wins }}</td><td>{{ $row->draws }}</td><td>{{ $row->losses }}</td><td>{{ $row->points }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-modern.navigation.pagination :paginator="$rows" />
    @else
        <x-modern.feedback.empty-state title="هنوز نتیجه عمومی برای رتبه‌بندی وجود ندارد." />
    @endif
</x-modern.public.card>
