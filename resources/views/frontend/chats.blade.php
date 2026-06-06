<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<section class="chat-main " style="align-items: unset">
    <div class="container" style="margin-top: 4rem;">
        <div class="chat-main__header">
            <div class="chat-main__header-right">
                <i class="icon-message2 chat-icon"></i>
                <i class="icon-atorit logo"></i>
                <span class="description">چت و گفتگو کاربران</span>
            </div>
            <div class="chat-main__header-left">
                <a href="{{url("")}}" class="btn-back">بازگشت<i class="icon-arr-l-no-l"></i></a>
            </div>
        </div>
        <div class="chat-main__body">
            <div class="chat-history">
                <div class="chat-history__header">
                    <div class="btn-more">
                        <i class="icon-points"></i>
                        <ul class="popup-items">
                            <li class="item"><span class="item-content" data-event="addToArchive">آرشیو
                                        چت</span></li>
                        </ul>
                    </div>
                    <div class="user-info">
                        <span class="btn-menu d-lg-none"><i class="icon-list"></i></span>

                        <img src="" alt="">
                        <div>
                            <h2>لطفا یکی از کاربران را انتخاب کنید</h2>
                            <span>
                                    <em></em>
                                    <em></em>
                                </span>
                        </div>
                    </div>
                </div>
                <div class="chat-history__body">

                </div>
                <div class="chat-history__form">
                    <form autocomplete="off" action="" id="send-message-form" enctype="multipart/form-data">
                        @csrf
                        <button data-tippy-content="ارسال پیام" type="submit"><i class="icon-help-arr-t-r"></i></button>

                        <span data-tippy-content="ارسال فایل ضمیمه" class="btn-attach"><i class="icon-attach"></i></span>

                        <div>

                                <textarea style="background: #eeeeee87;border-radius: 5px;
  padding: 10px;" autocomplete="off" id="input-message-text" class="input-message" type="text"
                                          placeholder="پیام خود را بنویسید ..." rows="1" ></textarea>
                            <div class="attach-container">
                                <label for="file">
                                        <span class="choose-file" data-type="photo"
                                              data-tippy-content="انتخاب تصویر"><i class="icon-camera"></i></span>
                                    <span class="choose-file" data-type="video"
                                          data-tippy-content="انتخاب ویدئو"><i class="icon-video-pl"></i></span>
                                    <span class="choose-file" data-type="audio"
                                          data-tippy-content="انتخاب صوت"><i class="icon-head-phone"></i></span>
                                    <span class="choose-file" data-type="document"
                                          data-tippy-content="انتخاب فایل"><i class="icon-blank-file"></i></span>
                                    <input id="file" class="input-attach input-attach-file" type="file">
                                </label>
                                <span id="file-name-selected">لطفا یک فایل انتخاب کنید...</span>
                            </div>
                        </div>
                        <span class="emoji-panel" style="padding-top: 5px;">☺️</span>

                    </form>
                </div>
            </div>
            <div class="sidebar active">
                <div class="sidebar__top position-relative">
                    <input id="chat-search" type="search" placeholder="جستجو پیام و مخاطب ...">
                    <div id="chat-search-box" style="


                        "></div>

                </div>
                <div class="user-list" data-tabindex="users">
                    <div class="tab-title ">
                        <div class="tab-title__item active" data-tab="all" data-parent="users">
                            <span><em id="all-user-count">5</em>همه</span>
                            <span>All</span>
                        </div>
                        <div class="tab-title__item btn-show-contacts" data-tab="contacts" data-parent="users" id="tab-contacts" >
                            <span><em id="contacts-count">0</em>مخاطبان</span>
                            <span>Contacts</span>
                        </div>
                        <div class="tab-title__item" data-tab="archive" data-parent="users">
                            <span><em id="archive-user-count">5</em>پیام های آرشیو</span>
                            <span>ArchiveChats</span>
                        </div>
                    </div>
                    <div class="tab-content">
                        <div data-tabc="all" data-parent="users">
                            <ul class="user-all">
                            </ul>
                        </div>
                        <div class="user-archive-container" data-tabc="archive" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                        <div class="user-contacts-list" data-tabc="contacts" data-parent="users">
                            <ul class="user-archive">
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<input type="hidden" name="_me" value="{{ auth()->id() }}">
{{-- Request Loader Screen --}}
<div class="request-loader">
    <div class="loader-screen">
        <div class="loader-animation">
            {{--<img src="{{ asset('assets/img/loader.gif') }}" alt="لطفا منتظر بمانید ...">--}}
            <div class="loader-circle"></div>

        </div>
    </div>
</div>
<script src="https://js.pusher.com/7.0/pusher.min.js"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
