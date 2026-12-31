<x-modern.ui.profile-hero variant="compact" :title="$team->name" subtitle="مدیریت عضویت تیم" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null" class="tw:mb-3" />
@if ($tariff !== null && $tariffLimits !== null)
    <x-modern.team-panel.membership-tariff :team="$team" :tariff="$tariff" :limits="$tariffLimits" class="tw:mb-3" />
@endif
@if ($renewal !== null)
    <x-modern.team-panel.membership-validity :team="$team" :renewal="$renewal" />
@endif
@can('update', $team)
    <x-modern.team-panel.membership-refunds :team="$team" :periods="$refundPeriods" />
@endcan
<x-modern.ui.card id="manage" data-glass="dense">
        <x-modern.ui.section-heading title="اعضا و تنظیمات عضویت" />
        <p class="ui-muted"><bdi dir="ltr">{{ $team->username }}</bdi></p>
        @can('update', $team)
            <x-modern.feedback.disclosure title="تنظیمات عضویت" :open="$errors->any()">
            <form data-async-form method="POST" action="{{ route('dashboard.teams.membership.configure') }}" class="tw:my-4 tw:grid tw:gap-3">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <x-modern.forms.select name="mode" label="شیوه عضویت">
                        @foreach (['open' => 'آزاد', 'approval' => 'با تأیید', 'invite' => 'فقط دعوت'] as $mode => $label)
                            <option value="{{ $mode }}" @selected(old('mode', $team->membership_mode) === $mode)>{{ $label }}</option>
                        @endforeach
                </x-modern.forms.select>
                <p class="tw:text-sm">شرایط اختیاری؛ فیلد خالی یعنی بدون محدودیت اضافی تیم.</p>
                <div class="tw:grid tw:grid-cols-1 tw:gap-3 tw:sm:grid-cols-2">
                    @foreach (['min_age' => 'حداقل سن', 'max_age' => 'حداکثر سن', 'min_rank' => 'حداقل رتبه', 'max_rank' => 'حداکثر رتبه'] as $field => $label)
                        <label class="tw:text-sm">{{ $label }}
                            <input type="number" min="0" @if (str_ends_with($field, '_age')) max="120" @endif step="1" name="conditions[{{ $field }}]" value="{{ is_scalar(old('conditions.'.$field, $conditions[$field] ?? '')) ? old('conditions.'.$field, $conditions[$field] ?? '') : '' }}" class="ui-control">
                        </label>
                    @endforeach
                    @foreach (['min_level' => 'حداقل سطح', 'max_level' => 'حداکثر سطح'] as $field => $label)
                        <label class="tw:text-sm">{{ $label }}
                            <select name="conditions[{{ $field }}]" class="ui-control">
                                <option value="">بدون محدودیت</option>
                                @php($currentLevel = is_scalar(old('conditions.'.$field, $conditions[$field] ?? '')) ? old('conditions.'.$field, $conditions[$field] ?? '') : '')
                                @if ($currentLevel !== '' && $currentLevel !== null && !in_array((int) $currentLevel, array_column($levels, 'ordinal'), true))
                                    <option value="{{ $currentLevel }}" selected>سطح نامعتبر فعلی — نیازمند اصلاح</option>
                                @endif
                                @foreach ($levels as $level)
                                    <option value="{{ $level['ordinal'] }}" @selected((string) $currentLevel === (string) $level['ordinal'])>{{ $level['name'] }} (رتبه {{ $level['threshold'] }})</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    @if ($levelsUnavailable)
                        <p role="alert" class="tw:col-span-full tw:text-sm tw:text-red-700">تنظیمات سطح در دسترس نیست؛ فقط حذف محدودیت سطح یا اصلاح تنظیمات سیستم امکان‌پذیر است.</p>
                    @endif
                    <label class="tw:text-sm">کشور
                        <select name="conditions[country_id]" class="ui-control">
                            <option value="">بدون محدودیت</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected((string) (is_scalar(old('conditions.country_id', $conditions['country_id'] ?? '')) ? old('conditions.country_id', $conditions['country_id'] ?? '') : '') === (string) $country->id)>{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="tw:text-sm">استان
                        <select name="conditions[province_id]" class="ui-control">
                            <option value="">بدون محدودیت</option>
                            @foreach ($countries as $country)
                                <optgroup label="{{ $country->name }}">
                                    @foreach ($provinces->where('country_id', $country->id) as $province)
                                        <option value="{{ $province->id }}" @selected((string) (is_scalar(old('conditions.province_id', $conditions['province_id'] ?? '')) ? old('conditions.province_id', $conditions['province_id'] ?? '') : '') === (string) $province->id)>{{ $province->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>
                    <label class="tw:text-sm">جنسیت
                        <select name="conditions[gender]" class="ui-control">
                            <option value="">بدون محدودیت</option>
                            @foreach (config('app.genders') as $id => $gender)
                                @if (in_array((int) $id, [1, 2], true))
                                    <option value="{{ $id }}" @selected((string) (is_scalar(old('conditions.gender', $conditions['gender'] ?? '')) ? old('conditions.gender', $conditions['gender'] ?? '') : '') === (string) $id)>{{ $gender['name'] }}</option>
                                @endif
                            @endforeach
                        </select>
                    </label>
                </div>
                <x-modern.ui.button type="submit" variant="primary">ذخیره شرایط عضویت</x-modern.ui.button>
            </form>
            </x-modern.feedback.disclosure>
        @endcan
        @if ($canManage)
            <x-modern.ui.button data-ui-kit-open="invite-member" aria-controls="invite-member" aria-haspopup="dialog" class="tw:my-3"><x-modern.ui.icon name="users" />دعوت عضو جدید</x-modern.ui.button>
            <x-modern.feedback.dialog id="invite-member" title="دعوت عضو جدید" presentation="responsive" size="sm" :open="$inviteRetry">
            <form data-async-form data-clear-field-errors method="POST" action="{{ route('dashboard.teams.membership.invite') }}" class="tw:my-4 tw:grid tw:gap-2">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <x-modern.forms.input name="username" id="invite-username" label="نام کاربری عضو پیشنهادی" required maxlength="255" dir="ltr" :value="old('team') === $team->public_id ? old('username') : null" :error="old('team') === $team->public_id ? $errors->first('username') : null" hint="نام کاربری دقیق گیرنده را وارد کنید. دعوت در پنل او نمایش داده می‌شود." />
                <x-modern.ui.button type="submit" variant="primary">ارسال دعوت‌نامه</x-modern.ui.button>
            </form>
            </x-modern.feedback.dialog>
            <h3 class="tw:mt-4 tw:font-semibold">مدیریت اعضا</h3>
            @include('modern.teams.partials.roster-filters', ['filterAction'=>route('dashboard.teams.membership.index'),'filterSection'=>$membershipSection])
            @if ($members->isEmpty())<x-modern.feedback.empty-state title="عضوی مطابق فیلترها یافت نشد." />@endif
            @foreach ($members as $member)
                <x-modern.ui.member-card :name="$member->username" class="tw:my-2">
                    @if ((int) $member->id !== (int) $team->owner_id && (int) $member->id !== (int) $actor->id && ($isMember || $rosterTotal > 1))
                        <x-modern.ui.button variant="danger" :data-ui-kit-open="'remove-member-'.$member->id" :aria-controls="'remove-member-'.$member->id" aria-haspopup="dialog">حذف عضو</x-modern.ui.button>
                        <x-modern.feedback.dialog :id="'remove-member-'.$member->id" title="حذف عضو" presentation="responsive" size="sm">
                        <x-modern.feedback.confirm-panel :title="$member->username" description="این عملیات عضویت فرد در تیم را پایان می‌دهد." />
                        <form data-async-form data-clear-field-errors method="POST" action="{{ route('dashboard.teams.membership.kick') }}" class="tw:grid tw:gap-3">
                            @csrf
                            <input type="hidden" name="team" value="{{ $team->public_id }}">
                            <input type="hidden" name="member_id" value="{{ $member->id }}">
                            <x-modern.forms.checkbox label="تأیید حذف عضو" required />
                            <x-modern.ui.button type="submit" variant="danger">حذف</x-modern.ui.button>
                        </form>
                        </x-modern.feedback.dialog>
                    @endif
                </x-modern.ui.member-card>
            @endforeach
            {{ $members->links('modern.teams.pagination') }}
        @endif
        @if ($lastMember)
            <div class="tw:mt-4 tw:grid tw:gap-3" data-team-last-member>
                <x-modern.feedback.notice tone="warning">
                    شما آخرین عضو این تیم هستید. خروج شما تا تعیین تکلیف وضعیت تیم امکان‌پذیر نیست.
                    @if ($canManage)
                        ابتدا عضو دیگری را دعوت کنید و منتظر عضویت او بمانید.
                    @else
                        از مالک تیم بخواهید عضو دیگری اضافه کند یا وضعیت انحلال تیم را بررسی کند.
                    @endif
                </x-modern.feedback.notice>
                <div class="ui-kit-actions">
                    @if ($canManage)
                        <x-modern.ui.button variant="secondary" data-ui-kit-open="invite-member" aria-controls="invite-member" aria-haspopup="dialog">دعوت عضو جدید</x-modern.ui.button>
                    @endif
                    @if ((int) $team->owner_id === (int) $actor->id && $team->lifecycle_status !== 'dissolved')
                        @can('dissolve', $team)
                            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index',['team'=>$team->public_id,'theme'=>$theme,'section'=>'settings']).'#team-dissolution'">بررسی شرایط انحلال تیم</x-modern.ui.button>
                        @endcan
                    @endif
                </div>
                @if ((int) $team->owner_id === (int) $actor->id)
                    <p class="ui-muted">انحلال تنها پس از تعیین تکلیف مسابقات، موجودی کیف پول و تعهدات مالی مجاز است.</p>
                @endif
            </div>
        @elseif ($isMember)
            <x-modern.ui.button variant="danger" data-ui-kit-open="leave-team" aria-controls="leave-team" aria-haspopup="dialog" class="tw:mt-4">خروج از تیم</x-modern.ui.button>
            <x-modern.feedback.dialog id="leave-team" title="تأیید خروج از تیم" presentation="responsive" size="sm">
            <x-modern.feedback.confirm-panel :title="$team->name" :description="(int) $team->owner_id === (int) $actor->id ? 'با خروج، عضویت شما پایان می‌یابد اما مالکیت تیم حفظ می‌شود.' : 'با خروج، عضویت شما در این تیم پایان می‌یابد.'" />
            <form data-async-form data-clear-field-errors method="POST" action="{{ route('dashboard.teams.membership.leave') }}" class="tw:mt-4 tw:grid tw:gap-2">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <x-modern.forms.checkbox label="خروج از عضویت را تأیید می‌کنم." required />
                <x-modern.ui.button type="submit" variant="danger">خروج از تیم</x-modern.ui.button>
            </form>
            </x-modern.feedback.dialog>
        @endif
    </x-modern.ui.card>
