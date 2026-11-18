{{-- Competition admins (max 3): invited like players, each with a chosen set of permissions.
     Rows and buttons reuse the participants/invites table; the modal is #add-admin in edit-tournament. --}}
@php
    $mgtAdmins      = $competition->competitionAdmins()->occupying()->with('user')->oldest()->get();
    $mgtCanManage   = $competition->canManageAdmins();
    $mgtCanAdmins   = $competition->canUseAdminFeature();
    $mgtAdminsFull  = $mgtAdmins->count() >= \App\Enums\CompetitionAdminPermission::MAX_ADMINS;
@endphp

@if($mgtCanManage || $mgtAdmins->isNotEmpty())
    <section class="mgt-box mgt-players mgt-admins{{ $mgtCanManage && !$mgtCanAdmins ? ' mgt-admins--locked' : '' }}">
        <div class="mgt-box__head">
            <h2 class="mgt-box__title">
                ادمین‌ها
                <span class="mgt-admins__count">({{ convert2persian($mgtAdmins->count()) }}/{{ convert2persian(\App\Enums\CompetitionAdminPermission::MAX_ADMINS) }})</span>
            </h2>
            @if($mgtCanAdmins)
                <button type="button" class="mgt-text-btn mgt-admins__add" data-mgt-admin-open
                        {{ $mgtAdminsFull ? 'disabled' : '' }} title="{{ $mgtAdminsFull ? 'حداکثر ۳ ادمین برای هر مسابقه' : '' }}">
                    افزودن ادمین
                    <span class="dl-ico" style="--s:16px;--ico:url('{{ $ico('mgt-add.svg') }}')"></span>
                </button>
            @elseif($mgtCanManage)
                <a class="mgt-admins__upgrade" href="{{ route('dashboard.pro') }}" title="فعال‌سازی با حساب پرو">
                    <img src="{{ $ico('mgt-crown.svg') }}" alt="" width="18" height="18">
                    ویژه کاربران پرو
                </a>
            @endif
        </div>
        @if($mgtCanManage && !$mgtCanAdmins)
            <div class="mgt-admins__locked-note">
                <span>برای افزودن حداکثر ۳ ادمین و تعیین دسترسی‌های آن‌ها، حساب خود را به پرو ارتقا دهید.</span>
                <a href="{{ route('dashboard.pro') }}">مشاهده پلن‌های پرو</a>
            </div>
        @endif
        @if($mgtAdmins->isNotEmpty())
            <div class="mgt-table">
                <div class="mgt-table__head">
                    <span class="mgt-col--rank">ردیف</span>
                    <span class="mgt-col--name">ادمین</span>
                    <span class="mgt-col--perms">دسترسی‌ها</span>
                    <span class="mgt-col--status">وضعیت</span>
                    <span class="mgt-col--actions">عملیات</span>
                </div>
                <div class="mgt-table__body">
                    @foreach($mgtAdmins as $admin)
                        <div class="mgt-table__row admin-item" data-id="{{ $admin->id }}">
                            <span class="mgt-col--rank">{{ $loop->iteration }}</span>
                            <div class="mgt-col--name mgt-player">
                                <img class="mgt-player__avatar" src="{{ $admin->user->avatar('xs') }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                                <div class="mgt-player__text">
                                    <a class="mgt-player__name" href="{{ $admin->user->url() }}">{{ $admin->user->displayName() }}</a>
                                    <span class="mgt-player__user" dir="ltr">{{ '@' . $admin->user->username }}</span>
                                </div>
                            </div>
                            <ul class="mgt-col--perms mgt-perm-chips">
                                @foreach($admin->permissionLabels() as $label)
                                    <li class="mgt-perm-chip">{{ $label }}</li>
                                @endforeach
                            </ul>
                            <span class="mgt-col--status">{{ $admin->statusText() }}</span>
                            <div class="mgt-col--actions">
                                @if($mgtCanAdmins && $admin->user_id != auth()->id())
                                    <button type="button" class="mgt-text-btn" data-mgt-admin-edit
                                            data-id="{{ $admin->id }}"
                                            data-name="{{ $admin->user->displayName() }}"
                                            data-permissions="{{ json_encode($admin->permissions ?? []) }}">ویرایش دسترسی</button>
                                    @if($admin->isPending())
                                        <button type="button" class="mgt-text-btn mgt-text-btn--danger" data-id="{{ $admin->id }}" data-action="cancel-admin-invite" onclick="actions(this)">لغو دعوتنامه</button>
                                    @else
                                        <button type="button" class="mgt-text-btn mgt-text-btn--danger" data-id="{{ $admin->id }}" data-action="remove-admin" onclick="actions(this)">حذف ادمین</button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="mgt-empty">ادمینی برای این مسابقه تعیین نشده است</p>
        @endif
    </section>
@endif
