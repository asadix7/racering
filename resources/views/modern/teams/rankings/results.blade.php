<x-modern.public.card data-team-rankings>
    <x-modern.ui.section-heading title="جدول امتیاز" description="برد ۳ امتیاز، تساوی ۱ امتیاز، باخت صفر؛ تساوی امتیاز بر اساس تعداد برد و شناسه پایدار مرتب می‌شود." />
    @if($rows && $rows->count())
        <x-modern.ui.table label="رتبه‌بندی تیم‌ها">
                <x-slot:head><tr>@foreach(['رتبه','تیم','بازی','برد','تساوی','باخت','امتیاز'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></x-slot:head>
                    @foreach($rows as $row)
                        <tr>
                            <td><x-modern.ui.badge>{{ $rows->firstItem()+$loop->index }}</x-modern.ui.badge></td>
                            <th scope="row"><a class="ui-ranking-team" href="{{ route('teams.public.show',$row->public_id) }}">
                                @if($row->avatar_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->avatar_path) }}" alt="" loading="lazy">@else<x-modern.ui.avatar :name="$row->name" />@endif
                                <bdi>{{ $row->name }}</bdi>
                            </a></th>
                            <td>{{ $row->played }}</td><td>{{ $row->wins }}</td><td>{{ $row->draws }}</td><td>{{ $row->losses }}</td><td><strong class="ui-ranking-points">{{ $row->points }}</strong></td>
                        </tr>
                    @endforeach
        </x-modern.ui.table>
        <x-modern.navigation.pagination :paginator="$rows" />
    @else
        <x-modern.feedback.empty-state title="هنوز نتیجه عمومی برای رتبه‌بندی وجود ندارد." />
    @endif
</x-modern.public.card>
