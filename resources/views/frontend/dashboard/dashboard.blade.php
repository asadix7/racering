@extends('frontend.dashboard.layouts.master')
@section('title','داشبورد')
@section('content')

<style>
    /* ─── Dashboard Typography & Text Colors (Figma node 14-77939) ─── */
    .create-post-card .card-title {
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .create-post-card .card-title {
        color: #181D27;
    }

    .post-title-input {
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        color: var(--text-primary, #F7F7F7);
        font-family: inherit;
    }
    .post-textarea {
        font-size: 14px;
        font-weight: 400;
        line-height: 22px;
        color: var(--text-primary, #F7F7F7);
        font-family: inherit;
    }
    body.light-mode .post-title-input,
    body.light-mode .post-textarea {
        color: #181D27;
    }

    .post-title-input::placeholder,
    .post-textarea::placeholder,
    .dash-tag-input::placeholder,
    .dash-hashtag-input::placeholder {
        font-size: 14px;
        font-weight: 400;
        color: #535862;
    }
    body.light-mode .post-title-input::placeholder,
    body.light-mode .post-textarea::placeholder,
    body.light-mode .dash-tag-input::placeholder,
    body.light-mode .dash-hashtag-input::placeholder {
        color: #717680;
    }

    .btn-submit-post {
        font-size: 14px;
        font-weight: 700;
        line-height: 20px;
    }

    .attach-btn {
        background: transparent;
        border: none;
        padding: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, opacity 0.2s ease;
    }
    .attach-btn:hover {
        transform: scale(1.08);
    }

    .dash-tag-section { position: relative; margin-top: 12px; }
    .dash-tag-input { width: 100%; border: 1px solid var(--border-color-hard); border-radius: 10px; background: var(--input-bg); color: var(--text-primary, #F7F7F7); padding: 9px 12px; font-size: 13px; font-weight: 400; line-height: 20px; outline: none; font-family: inherit; }
    body.light-mode .dash-tag-input { color: #181D27; }
    .dash-tag-input:focus { border-color: var(--accent-pink); }
    .dash-tag-list { position: absolute; right: 0; left: 0; top: calc(100% + 4px); z-index: 20; margin: 0; padding: 0; list-style: none; overflow: hidden; border: 1px solid var(--border-color-hard); border-radius: 10px; background: #1d2028; box-shadow: 0 10px 24px rgba(0,0,0,.28); }
    body.light-mode .dash-tag-list { background: #fff; box-shadow: 0 10px 24px rgba(0,0,0,.12); }
    .dash-tag-list li { display: flex; align-items: center; gap: 9px; padding: 8px 10px; cursor: pointer; border-bottom: 1px solid var(--border-color); }
    .dash-tag-list li:last-child { border-bottom: 0; }
    .dash-tag-list li:hover { background: var(--menu-item-bg); }
    .dash-tag-list img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
    .dash-tag-list .dash-tag-user { display: flex; flex-direction: column; text-align: right; }
    .dash-tag-list .dash-tag-name { color: var(--text-primary, #F7F7F7); font-size: 13px; font-weight: 700; line-height: 20px; }
    body.light-mode .dash-tag-list .dash-tag-name { color: #181D27; }
    .dash-tag-list .dash-tag-username { color: #a4a7ae; font-size: 11px; font-weight: 400; line-height: 16px; direction: ltr; }
    body.light-mode .dash-tag-list .dash-tag-username { color: #535862; }
    .dash-tagged-users { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .dash-tag-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 8px; border-radius: 7px; background: rgba(241,0,57,.12); color: var(--text-primary, #F7F7F7); font-size: 12px; font-weight: 500; line-height: 18px; }
    body.light-mode .dash-tag-chip { color: #181D27; }
    .dash-tag-chip button { border: 0; background: transparent; color: var(--accent-pink, #f10039); cursor: pointer; padding: 0; line-height: 1; }
    .dash-hashtag-section { position: relative; margin-top: 10px; }
    .dash-hashtag-input { width: 100%; border: 1px solid var(--border-color-hard); border-radius: 10px; background: var(--input-bg); color: var(--text-primary, #F7F7F7); padding: 9px 12px; font-size: 13px; font-weight: 400; line-height: 20px; outline: none; font-family: inherit; }
    body.light-mode .dash-hashtag-input { color: #181D27; }
    .dash-hashtag-input:focus { border-color: var(--accent-pink); }
    .dash-hashtag-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .dash-hashtag-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 7px; background: rgba(30,120,255,.12); color: var(--accent-blue, #1e78ff); font-size: 12px; font-weight: 500; line-height: 18px; }
    .dash-hashtag-chip button { border: 0; background: transparent; color: var(--accent-blue, #1e78ff); cursor: pointer; padding: 0; line-height: 1; }

    /* ─── Feed Post Cards Typography & Colors (Figma node 14-77939 / 14-78151 / 14-78152) ─── */
    .dash-center-col .feed-post-card .author-name {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        color: var(--text-primary, #F7F7F7);
        margin: 0;
    }
    body.light-mode .dash-center-col .feed-post-card .author-name {
        color: #181D27;
    }
    .dash-center-col .feed-post-card .post-author-info a {
        color: inherit;
        text-decoration: none;
    }

    .dash-center-col .feed-post-card .post-date {
        font-size: 12px;
        font-weight: 400;
        line-height: 19px;
        color: rgba(255, 255, 255, 0.43);
    }
    body.light-mode .dash-center-col .feed-post-card .post-date {
        color: #6b7280;
    }

    .dash-center-col .feed-post-card .post-view-count {
        font-size: 11px;
        font-weight: 400;
        line-height: 14px;
        color: rgba(255, 255, 255, 0.7);
    }
    body.light-mode .dash-center-col .feed-post-card .post-view-count {
        color: #535862;
    }

    .dash-center-col .feed-post-card .post-menu-toggle {
        font-size: 14px;
        font-weight: 400;
        line-height: 1;
        letter-spacing: 1px;
        color: rgba(255, 255, 255, 0.43);
    }
    body.light-mode .dash-center-col .feed-post-card .post-menu-toggle {
        color: #535862;
    }

    .dash-center-col .feed-post-card .repost-by-label {
        font-size: 12px;
        font-weight: 500;
        line-height: 19px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .feed-post-card .repost-by-label {
        color: #535862;
    }

    .dash-center-col .feed-post-card .feed-post-title,
    .dash-center-col .feed-post-card .feed-post-title a {
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        color: var(--text-primary, #F7F7F7);
        text-decoration: none;
        margin-bottom: 10px;
    }
    body.light-mode .dash-center-col .feed-post-card .feed-post-title,
    body.light-mode .dash-center-col .feed-post-card .feed-post-title a {
        color: #181D27;
    }

    .dash-center-col .feed-post-card .feed-post-text {
        font-size: 14px;
        font-weight: 400;
        line-height: 24px;
        color: #CECFD2;
        margin-bottom: 14px;
        white-space: pre-line;
        word-break: break-word;
    }
    body.light-mode .dash-center-col .feed-post-card .feed-post-text {
        color: #414651;
    }

    .dash-center-col .feed-post-card .stat-item {
        font-size: 13px;
        font-weight: 500;
        line-height: 20px;
        color: #9CA3AF;
    }
    body.light-mode .dash-center-col .feed-post-card .stat-item {
        color: #535862;
    }
    .dash-center-col .feed-post-card .stat-item a {
        color: inherit;
        text-decoration: none;
    }
    .dash-center-col .feed-post-card .stat-item.active,
    .dash-center-col .feed-post-card .stat-item.toggleLikeEvent.active {
        color: var(--accent-pink, #F10039);
    }

    .dash-center-col .feed-post-card .action-btn {
        font-size: 16px;
        font-weight: 400;
        line-height: 1;
        color: #9CA3AF;
    }
    body.light-mode .dash-center-col .feed-post-card .action-btn {
        color: #535862;
    }
    .dash-center-col .feed-post-card .action-btn:hover {
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .dash-center-col .feed-post-card .action-btn:hover {
        color: #181D27;
    }

    .dash-center-col .feed-post-card .action-btn.active,
    .dash-center-col .feed-post-card .savePostBtn.active,
    .dash-center-col .feed-post-card .savePostBtn.active .icon-bookmark {
        color: var(--accent-pink, #F10039);
    }

    .dash-center-col .feed-post-card .post-dropdown-menu {
        background: #161B26;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-menu {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.1);
    }
    .dash-center-col .feed-post-card .post-dropdown-item {
        font-size: 13px;
        font-weight: 500;
        line-height: 20px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-item {
        color: #414651;
    }
    .dash-center-col .feed-post-card .post-dropdown-item:hover {
        background: rgba(255, 255, 255, 0.06);
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-item:hover {
        background: rgba(0, 0, 0, 0.04);
        color: #181D27;
    }
    .dash-center-col .feed-post-card .post-dropdown-item.text-danger {
        color: var(--accent-pink, #F10039) !important;
    }

    /* ─── Empty State Text ─── */
    .dash-center-col .empty-body__main-text {
        font-size: 15px;
        font-weight: 500;
        line-height: 24px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .empty-body__main-text {
        color: #535862;
    }

    /* ─── Load More (Figma node 14-77939) ─── */
    .dash-load-more__btn {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        color: #CECFD2;
    }
    body.light-mode .dash-load-more__btn {
        color: #181D27;
    }
    .dash-load-more__btn:hover {
        color: var(--color-primary, #DD293F);
    }
</style>

<div class="dash-layout">

    {{-- ============ CENTER COLUMN ============ --}}
    <main class="dash-center-col">

        {{-- Competition Stories --}}
{{--        @if($suggestions->count() > 0)--}}
{{--        <div class="dash-stories">--}}
{{--            <div class="dash-stories__header">--}}
{{--                <span class="dash-stories__title">تورنمنت‌ها</span>--}}
{{--                <a href="{{ route('competitions') }}" class="dash-side-card__more">مشاهده بیشتر</a>--}}
{{--            </div>--}}
{{--            <div class="dash-stories__list">--}}
{{--                @foreach($suggestions as $s)--}}
{{--                    <a href="{{ $s->url() }}" class="dash-story-item">--}}
{{--                        <div class="dash-story-item__thumb">--}}
{{--                            <img src="{{ $s->thumbnail('xs-thumb') }}" alt="{{ $s->title }}" onerror="this.src='/assets/img/default.jpg'">--}}
{{--                        </div>--}}
{{--                        <span class="dash-story-item__name">{{ \Illuminate\Support\Str::limit($s->title, 20) }}</span>--}}
{{--                    </a>--}}
{{--                @endforeach--}}
{{--            </div>--}}
{{--        </div>--}}
{{--        @endif--}}

        {{-- Create Post --}}
        <div class="create-post-card" id="create-post-box">
            <div class="card-title">ایجاد پست</div>
            <form id="postForm" onsubmit="submitPost(event)" action="{{ route('users.profile.action', $user->username) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="text" name="title" id="postTitle" class="post-title-input" placeholder="عنوان پست">
                <textarea name="text" id="postText" class="post-textarea" placeholder="چیزی بنویسید..."></textarea>

                <div class="dash-tag-section" id="postTagSection">
                    <input type="text" class="dash-tag-input" id="postTagInput" placeholder="تگ کردن کاربران" autocomplete="off">
                    <div id="postTagSuggestions"></div>
                    <div class="dash-tagged-users" id="postTaggedUsers"></div>
                </div>

                <div class="dash-hashtag-section" id="postHashtagSection">
                    <input type="text" class="dash-hashtag-input" id="postHashtagInput" placeholder="افزودن هشتگ (Enter یا ویرگول برای تایید)" autocomplete="off">
                    <div class="dash-hashtag-chips" id="postHashtagChips"></div>
                </div>

                <div id="mediaPreview" class="post-media-preview" style="display:none;">
                    <div id="mediaPreviewInner"></div>
                    <button type="button" class="media-remove-btn" onclick="removeMedia()">✕ حذف</button>
                </div>

                <div class="post-actions-footer">
                    <div class="media-attachments">
                        <button type="button" class="attach-btn" title="عکس" onclick="triggerFileInput('photo')">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.059 13.716s.676-1.364 1.661-1.364 1.5 1.146 2.592 1.146c1.09 0 2.315-2.874 3.551-2.874 1.235 0 2.124 1.993 2.124 1.993" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M8.449 7.587a1.3 1.3 0 1 1-2.596.001 1.3 1.3 0 0 1 2.596-.001Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M2.292 10C2.292 15.781 4.219 17.708 10 17.708S17.708 15.781 17.708 10 15.781 2.292 10 2.292 2.292 4.219 2.292 10Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <button type="button" class="attach-btn" title="ویدیو" onclick="triggerFileInput('video')">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13.46 8.06c1.531-1.214 3.587-2.389 3.976-1.968.643.69.587 7.262 0 7.889-.357.389-2.429-.786-3.976-1.992" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path fill-rule="evenodd" clip-rule="evenodd" d="M2.095 10.031c0-4.327 1.438-5.769 5.751-5.769 4.313 0 5.75 1.442 5.75 5.769 0 4.326-1.437 5.769-5.75 5.769-4.313 0-5.75-1.443-5.75-5.769Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <button type="button" class="attach-btn" title="صدا" onclick="triggerFileInput('audio')">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M5.304 11.399A4.724 4.724 0 0 0 10.028 16.123a4.724 4.724 0 0 0 4.725-4.724" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14.753 8.686V6.807A4.725 4.725 0 0 0 10.028 2.083a4.725 4.725 0 0 0-4.724 4.724v1.879M10.028 17.917V16.123" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M4.083 11.399h11.89" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <input type="file" id="fileInputPhoto" accept="image/*" style="display:none" onchange="handleFileSelect(this,'photo')">
                        <input type="file" id="fileInputVideo" accept="video/*" style="display:none" onchange="handleFileSelect(this,'video')">
                        <input type="file" id="fileInputAudio" accept="audio/*,.m4a" style="display:none" onchange="handleFileSelect(this,'audio')">
                        <input type="hidden" name="media_id" id="mediaIdInput">
                        <input type="hidden" name="type" id="postTypeInput" value="text">
                    </div>
                    <button type="submit" class="btn-submit-post" id="postSubmitBtn">انتشار</button>
                </div>
            </form>
        </div>

        {{-- Posts Feed --}}
        @include('frontend.dashboard.partials.posts-feed')

        {{-- Load More --}}
        <div class="dash-load-more" id="loadMoreWrap">
            <button type="button" class="dash-load-more__btn" id="loadMoreBtn" onclick="loadMorePosts()">
                <span class="dash-load-more__text">مشاهده بیشتر</span>
                <span class="dash-load-more__icon">↓</span>
            </button>
        </div>

    </main>

</div>

@endsection

@section('script')
<script>
const token = $('meta[name=csrf-token]').attr('content');
const profileActionUrl = '{{ route('users.profile.action', $user->username) }}';
let postPage = 1;
const POSTS_PER_PAGE = {{ \App\Http\Controllers\Dashboard\HomeController::FEED_PER_PAGE }};

/* ── Auto-grow textarea while typing (still drag-resizable via CSS resize:vertical) ── */
function autoGrowTextarea(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 480) + 'px';
}
$(document).on('input', '.post-textarea', function () { autoGrowTextarea(this); });
$('.post-textarea').each(function () { autoGrowTextarea(this); });

let tagTimer;
$(document).on('input', '#postTagInput', function () {
    clearTimeout(tagTimer);
    const value = $(this).val().trim();
    if (value.length < 3) { $('#postTagSuggestions').empty(); return; }
    tagTimer = setTimeout(() => $.get('{{ route('api.users.search') }}', { username: value }, function (response) {
        const users = response.users || [];
        if (!users.length) { $('#postTagSuggestions').empty(); return; }
        const html = users.map(user => `<li data-user="${encodeURIComponent(JSON.stringify(user))}">
            <img src="${user.avatar}" alt="${user.displayName}" onerror="this.src='/assets/img/default.jpg'">
            <span class="dash-tag-user"><span class="dash-tag-name">${user.displayName}</span><span class="dash-tag-username">@${user.username}</span></span>
        </li>`).join('');
        $('#postTagSuggestions').html(`<ul class="dash-tag-list">${html}</ul>`);
    }), 350);
});

$(document).on('click', '#postTagSuggestions li', function () {
    const user = JSON.parse(decodeURIComponent($(this).attr('data-user')));
    if (!$(`#postTaggedUsers input[value="${user.username}"]`).length) {
        $('#postTaggedUsers').append(`<span class="dash-tag-chip"><span>${user.displayName}</span><button type="button" aria-label="حذف تگ">×</button><input type="hidden" name="user_tags[]" value="${user.username}"></span>`);
    }
    $('#postTagInput').val('').focus();
    $('#postTagSuggestions').empty();
});

$(document).on('click', '#postTaggedUsers .dash-tag-chip button', function () { $(this).closest('.dash-tag-chip').remove(); });

/* ── Hashtag input ── */
function addHashtag(raw) {
    const tag = raw.replace(/^#+/, '').replace(/\s+/g, '').toLowerCase();
    if (!tag) return;
    if ($(`#postHashtagChips input[value="${tag}"]`).length) return; // duplicate
    $('#postHashtagChips').append(
        `<span class="dash-hashtag-chip">#<span>${tag}</span>` +
        `<button type="button" aria-label="حذف هشتگ">×</button>` +
        `<input type="hidden" name="hashtags[]" value="${tag}"></span>`
    );
}
$('#postHashtagInput').on('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ',' || e.key === ' ') {
        e.preventDefault();
        addHashtag($(this).val().trim());
        $(this).val('');
    }
}).on('blur', function () {
    const v = $(this).val().trim();
    if (v) { addHashtag(v); $(this).val(''); }
});
$(document).on('click', '#postHashtagChips .dash-hashtag-chip button', function () { $(this).closest('.dash-hashtag-chip').remove(); });

/* Turn a failed XHR into something the user can act on: a bare
   "خطا در ارتباط با سرور" hid validation (422), expired sessions (419)
   and payloads rejected by the web server (413). */
function ajaxErrorMessage(xhr) {
    const body = xhr.responseJSON;
    if (body && (body.msg || body.message)) return body.msg || body.message;
    if (xhr.status === 419) return 'نشست شما منقضی شده است؛ صفحه را تازه کنید';
    if (xhr.status === 413) return 'حجم فایل ارسالی بیش از حد مجاز سرور است';
    if (xhr.status === 401 || xhr.status === 403) return 'برای این کار باید وارد حساب کاربری شوید';
    return 'خطا در ارتباط با سرور (کد ' + xhr.status + ')';
}

/* ── Media upload ── */
function triggerFileInput(type) {
    const map = { photo:'fileInputPhoto', video:'fileInputVideo', audio:'fileInputAudio' };
    document.getElementById(map[type]).click();
}

/* PHP silently discards uploads above these limits, so check before sending. */
@php
    $iniBytes = function (string $value): int {
        $unit  = strtolower(substr(trim($value), -1));
        $bytes = (int) $value;
        return match ($unit) {
            'g'     => $bytes * 1024 * 1024 * 1024,
            'm'     => $bytes * 1024 * 1024,
            'k'     => $bytes * 1024,
            default => $bytes,
        };
    };
@endphp
const MAX_UPLOAD_BYTES = {{ min($iniBytes(ini_get('upload_max_filesize')), $iniBytes(ini_get('post_max_size'))) }};

function handleFileSelect(input, type) {
    const file = input.files[0];
    if (!file) return;
    if (MAX_UPLOAD_BYTES && file.size > MAX_UPLOAD_BYTES) {
        showDashToast('error', 'حجم فایل ' + (file.size/1048576).toFixed(1) + ' مگابایت است؛ حداکثر مجاز ' + (MAX_UPLOAD_BYTES/1048576).toFixed(0) + ' مگابایت');
        input.value = '';
        return;
    }
    const fd = new FormData();
    fd.append('_token', token);
    fd.append('action', 'upload-tweet-media');
    fd.append('type', type);
    fd.append(type, file);
    showLoader();
    $.ajax({
        url: profileActionUrl, type: 'POST', data: fd, processData: false, contentType: false,
        success(res) {
            if (res.success || res.ok) {
                $('#mediaIdInput').val(res.media_id ?? res.id ?? '');
                $('#postTypeInput').val(type);
                const url = URL.createObjectURL(file);
                const html = type==='photo' ? `<img src="${url}" style="max-height:180px;border-radius:8px;max-width:100%">`
                           : type==='video' ? `<video src="${url}" controls style="max-height:180px;max-width:100%;border-radius:8px"></video>`
                           : `<audio src="${url}" controls style="width:100%"></audio>`;
                $('#mediaPreviewInner').html(html);
                $('#mediaPreview').show();
                showDashToast('success', 'فایل آپلود شد');
            } else {
                showDashToast('error', res.msg ?? 'خطا در آپلود');
            }
        },
        error(xhr) { showDashToast('error', ajaxErrorMessage(xhr)); },
        complete: closeLoader
    });
    input.value = '';
}

function removeMedia() {
    $('#mediaIdInput').val('');
    $('#postTypeInput').val('text');
    $('#mediaPreviewInner').html('');
    $('#mediaPreview').hide();
}

/* ── Submit post ── */
function submitPost(e) {
    e.preventDefault();
    const title = $('#postTitle').val().trim();
    const text  = $('#postText').val().trim();
    if (!title && !text) { showDashToast('error', 'لطفاً متن پست را وارد کنید'); return; }
    const fd = new FormData(document.getElementById('postForm'));
    fd.set('action', 'new-tweet');
    $('#postSubmitBtn').prop('disabled', true);
    showLoader();
    $.ajax({
        url: profileActionUrl, type: 'POST', data: fd, processData: false, contentType: false,
        success(res) {
            if (res.ok) {
                showDashToast('success', 'پست با موفقیت ارسال شد');
                document.getElementById('postForm').reset();
                removeMedia();
                $('#postTaggedUsers').empty();
                $('#postTagSuggestions').empty();
                $('#postHashtagChips').empty();
                setTimeout(() => location.reload(), 1200);
            } else {
                showDashToast('error', res.msg ?? 'خطا در ارسال پست');
            }
        },
        error(xhr) { showDashToast('error', ajaxErrorMessage(xhr)); },
        complete() { $('#postSubmitBtn').prop('disabled', false); closeLoader(); }
    });
}

/* ── Load more ── */
function loadMorePosts() {
    postPage++;
    $('#loadMoreBtn').text('در حال بارگذاری...').prop('disabled', true);
    $.ajax({
        url: '{{ route('dashboard') }}',
        data: { page: postPage },
        success(html) {
            const $html = $('<div>').html(html);
            const posts = $html.find('.feed-post-card');
            if (posts.length) {
                $('#postsFeedWrapper').append(posts);
                initAudioPlayers();
            } else {
                postPage--;                                  /* nothing came back */
            }
            if (posts.length < POSTS_PER_PAGE) $('#loadMoreWrap').hide();
        },
        error() { $('#loadMoreWrap').hide(); },
        complete() { $('#loadMoreBtn').text('مشاهده بیشتر').prop('disabled', false); }
    });
}

/* showDashToast / showDashPrompt / showDashConfirm come from the dashboard layout. */
</script>

@include('frontend.dashboard.partials.post-interactions-script')

{{-- Audio player: waveform fill + seek. Defines window.initAudioPlayers(),
     which loadMorePosts() calls for newly appended cards. --}}
@include('frontend.dashboard.partials.audio-player-script')
@endsection
