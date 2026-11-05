@extends('frontend.dashboard.layouts.master')
@section('title','پشتیبانی')
@section('content')
    <div class="support-card" id="support-card" data-ajax-url="{{ route('dashboard.tickets.ajax') }}" data-ticket-url="{{ route('dashboard.tickets') }}" data-open-modal="{{ $openModal ? 1 : 0 }}">
        <div class="support-card__head">
            <h1 class="support-card__title">پشتیبانی</h1>
            <div class="support-card__tools">
                <button type="button" class="support-card__create" id="support-create-btn">
                    <span class="support-card__create-label">ایجاد تیکت</span>
                    <span class="support-card__create-icon" aria-hidden="true"></span>
                </button>
                <form class="support-search" id="support-search-form" action="{{ route('dashboard.tickets') }}" method="GET">
                    <input type="text" name="s" class="support-search__input" id="support-search-input" placeholder="جستجو" autocomplete="off" value="{{ request('s') }}">
                    <button type="submit" class="support-search__btn" aria-label="جستجو"></button>
                </form>
            </div>
        </div>
        <div class="support-table" id="support-table">
            <div class="support-table__header">
                <div class="support-table__cell support-table__cell--subject">موضوع</div>
                <div class="support-table__cell support-table__cell--department">دپارتمان</div>
                <div class="support-table__cell support-table__cell--competition">مسابقه</div>
                <div class="support-table__cell support-table__cell--date">تاریخ ثبت</div>
                <div class="support-table__cell support-table__cell--status">وضعیت</div>
                <div class="support-table__cell support-table__cell--actions">عملیات</div>
            </div>
            <div class="support-table__body" id="support-table-body"></div>
        </div>
        <div class="support-pagination" id="support-pagination"></div>
    </div>

    {{-- New ticket: modal on desktop, bottom sheet on mobile --}}
    <div class="support-modal-overlay" id="support-modal" aria-hidden="true">
        <div class="support-modal" role="dialog" aria-modal="true" aria-labelledby="support-modal-title">
            <span class="support-modal__handle" aria-hidden="true"></span>
            <div class="support-modal__header">
                <h2 class="support-modal__title" id="support-modal-title">{{ $complaint ? 'ثبت اعتراض' : 'ایجاد تیکت جدید' }}</h2>
                <button type="button" class="support-modal__close" id="support-modal-close" aria-label="بستن"></button>
            </div>
            <form class="support-modal__body" id="support-form" method="POST" action="{{ route('dashboard.tickets.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="mid" value="{{ request('mid') ?? 0 }}">
                <input type="hidden" name="mty" value="{{ request('mty') ?? 0 }}">
                <input type="hidden" name="subject" id="support-subject" value="{{ $complaint ? ($complaint['topic']->name ?? $complaint['department']->name ?? '') : old('subject') }}">

                @if($errors->any())
                    <div class="support-modal__errors">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if($complaint)
                    {{-- complaint: department, topic and competition code are fixed --}}
                    <input type="hidden" name="department_id" value="{{ $complaint['topic']->id ?? '' }}">
                    <input type="hidden" name="competition_id" value="{{ $complaint['competition_id'] }}">
                    <div class="support-form__row">
                        <label class="support-field">
                            <span class="support-field__label">دپارتمان</span>
                            <span class="support-field__control support-field__control--locked">
                                <input type="text" class="support-field__select" value="{{ $complaint['department']->name ?? '' }}" readonly>
                            </span>
                        </label>
                        <label class="support-field">
                            <span class="support-field__label">موضوع</span>
                            <span class="support-field__control support-field__control--locked">
                                <input type="text" class="support-field__select" value="{{ $complaint['topic']->name ?? '' }}" readonly>
                            </span>
                        </label>
                    </div>
                    <div class="support-form__row support-form__row--single">
                        <label class="support-field">
                            <span class="support-field__label">مسابقه</span>
                            <span class="support-field__control support-field__control--locked">
                                <input type="text" class="support-field__select" value="AT{{ $complaint['competition_id'] }}" readonly>
                            </span>
                        </label>
                    </div>
                @else
                <div class="support-form__row">
                    <label class="support-field">
                        <span class="support-field__label">دپارتمان</span>
                        <span class="support-field__control">
                            <select id="support-parent" class="support-field__select">
                                <option value="" disabled selected>انتخاب دپارتمان</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                                @endforeach
                            </select>
                        </span>
                    </label>
                    <label class="support-field">
                        <span class="support-field__label">موضوع</span>
                        <span class="support-field__control">
                            <select name="department_id" id="support-topic" class="support-field__select" required>
                                <option value="" disabled selected>انتخاب موضوع</option>
                                @foreach($parents as $parent)
                                    @foreach($parent->children as $child)
                                        <option value="{{ $child->id }}" data-parent="{{ $parent->id }}" {{ old('department_id') == $child->id ? 'selected' : '' }}>{{ $child->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                        </span>
                    </label>
                </div>

                <div class="support-form__row support-form__row--single">
                    <label class="support-field">
                        <span class="support-field__label">مسابقه</span>
                        <span class="support-field__control">
                            <select name="competition_id" id="support-competition" class="support-field__select">
                                <option value="" selected>در صورت نیاز کد مسابقه را وارد نمایید</option>
                                @php $selectedCompetition = request('cid') ?? old('competition_id') ?? 0; @endphp
                                @foreach($competitions as $competition_id)
                                    <option value="{{ $competition_id }}" {{ $selectedCompetition == $competition_id ? 'selected' : '' }}>AT{{ $competition_id }}</option>
                                @endforeach
                            </select>
                        </span>
                    </label>
                </div>

                @endif

                <textarea name="message" class="support-form__message" placeholder="پیام خود را اینجا وارد کنید" required>{{ old('message') }}</textarea>

                <hr class="support-form__divider">

                <div class="support-attach">
                    <p class="support-attach__title">اگر فایل خاصی دارید جهت راهنمایی بیشتر ضمیمه کنید</p>
                    <button type="button" class="support-attach__drop" id="support-attach-drop">
                        <span class="support-attach__drop-label">انتخاب فایل ضمیمه</span>
                        <span class="support-attach__drop-types">png . jpg . pdf . doc . docx . zip . rar . 7z . mp3</span>
                        <span class="support-attach__drop-limit">(حداکثر 10 مگابایت)</span>
                    </button>
                    <input type="file" name="attachments[]" id="support-attach-input" class="support-attach__input" multiple accept=".png,.jpg,.jpeg,.pdf,.doc,.docx,.zip,.rar,.7z,.mp3">
                    <ul class="support-attach__files" id="support-attach-files"></ul>
                </div>

                <button type="submit" class="support-form__submit">{{ $complaint ? 'ثبت اعتراض' : 'ایجاد تیکت' }}</button>
            </form>
        </div>
    </div>
@endsection
@section('script')
    <script>
        window.supportTickets = {
            competitionParam: @json(request('competition_id')),
            reportType: @json(request('type') === 'report'),
            hasErrors: @json($errors->any())
        };
    </script>
@endsection
