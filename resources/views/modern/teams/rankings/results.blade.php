<x-modern.public.card data-team-rankings>
    <x-modern.ui.section-heading title="جدول امتیاز" description="۳ امتیاز برای برد، ۱ برای تساوی و صفر برای باخت" />
    @if($rows && $rows->count())
        <x-modern.ui.table label="رتبه‌بندی تیم‌ها" class="ui-public-ranking-table">
                <x-slot:head><tr>@foreach(['رتبه','تیم','بازی','برد','تساوی','باخت','امتیاز'] as $label)<th scope="col">{{ $label }}</th>@endforeach</tr></x-slot:head>
                    @foreach($rows as $row)
                        <tr>
                            <td><span class="ui-ranking-position" data-top-rank="{{ $rows->firstItem()+$loop->index <= 3 ? $rows->firstItem()+$loop->index : 0 }}">{{ $rows->firstItem()+$loop->index }}</span></td>
                            <th scope="row"><a class="ui-ranking-team" href="{{ route('teams.public.show',$row->public_id) }}">
                                @if($row->avatar_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($row->avatar_path) }}" alt="" loading="lazy">@else<x-modern.ui.avatar :name="$row->name" />@endif
                                <bdi>{{ $row->name }}</bdi>
                            </a></th>
                            <td>{{ $row->played }}</td><td>{{ $row->wins }}</td><td>{{ $row->draws }}</td><td>{{ $row->losses }}</td><td><strong class="ui-ranking-points">{{ $row->points }}</strong></td>
                        </tr>
                    @endforeach
        </x-modern.ui.table>
        <p class="ui-muted tw:text-sm">در امتیاز برابر، تعداد برد و سپس شناسه پایدار تعیین‌کننده است.</p>
        <x-modern.navigation.pagination :paginator="$rows" />
    @else
        <x-modern.feedback.empty-state title="هنوز نتیجه عمومی برای رتبه‌بندی وجود ندارد." />
    @endif
</x-modern.public.card>
