{{-- Global Scripts Here --}}

<!-- Icon Selector -->
<div class="icons-container">
    <div class="icons"></div>
</div>
<script>
    //Icon Selector
    $(document).on('focus','input.selector-icon-input',function(){
        $('input.selector-icon-input.selected').removeClass('selected');
        let cssId = 'icon-selector';
        if (!document.getElementById(cssId)){
            let head  = document.getElementsByTagName('head')[0];
            let link  = document.createElement('link');
            link.id   = cssId;
            link.rel  = 'stylesheet';
            link.type = 'text/css';
            link.href = `{{asset('assets/icomoon/style.css')}}`;
            link.media = 'all';
            head.appendChild(link);
        }
        if(!$(this).hasClass('selected')){
            $(this).addClass('selected');
        }
        let offset = $(this).offset();
        $('.icons-container .icons').css({
            top:`${Math.round(offset.top) + Math.round($(this).outerHeight(true)) + 5}px`,
            left:`${Math.round(offset.left)}px`,
            width:`${Math.round($(this).outerWidth())}px`
        });
        if(!$('.icons-container .icons ul li').length > 0){
            $('.icons-container .icons').html(`<div class="lds-ripple"><div></div><div></div></div>`);
            $.ajax({
                url: `{{route('admin.icons')}}`,
                type: "POST",
                data:{
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response){
                    let html = ``;
                    if (Object.keys(response.icons).length > 0){
                        html += `<ul>`;
                        for (const [name, code] of Object.entries(response.icons)){
                            html += `<li data-icon="${encodeURIComponent(code)}"><i class="${name}" title="${name}"></i></li>`;
                        }
                        html += `</ul>`;
                    }else {
                        html = `<span>آیکنی یافت نشد</span>`;
                    }
                    $('.icons-container .icons').html(html);
                }
            });
        }
        $('.icons-container').show(200);
    });

    outSideClickHandler('input.selector-icon-input',function(elem){
        let selectorInput = $('input.selector-icon-input.selected');
        if($(elem).data('icon')){
            selectorInput.val(decodeURIComponent($(elem).data('icon')));
        }
        selectorInput.removeClass('selected');
        $('.icons-container').hide(200);
    });

    function outSideClickHandler(elementSelector, functionHandler) {
        $(document).mouseup(function(e){
            let container = $(elementSelector);
            // if the target of the click isn't the container nor a descendant of the container
            if (!container.is(e.target) && (container.has(e.target).length === 0)){
                functionHandler(e.target);
            }
        });
    }
</script>

<!-- Bootstrap js -->
<script src="{{asset('assets/admin/plugins/bootstrap/js/popper.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/bootstrap/js/bootstrap-rtl.js')}}"></script>

<!-- Sidemenu js -->
<script src="{{asset('assets/admin/plugins/sidemenu/sidemenu-rtl.js')}}"></script>

<!-- Sidebar js -->
<script src="{{asset('assets/admin/plugins/sidebar/sidebar-rtl.js')}}"></script>

<!-- Select2 js-->
<script src="{{asset('assets/admin/plugins/select2/js/select2.min.js')}}"></script>

<!-- Perfect Scrollbar -->
<script src="{{asset('assets/admin/plugins/perfect-scrollbar/perfect-scrollbar.min-rtl.js')}}"></script>

<!-- Sticky js -->
<script src="{{asset('assets/admin/js/sticky.js')}}"></script>

<!-- Custom js -->
<script src="{{asset('assets/admin/js/custom.js')}}"></script>

<!-- Switcher js -->
<script src="{{asset('assets/admin/switcher/js/switcher-rtl.js')}}"></script>

<!-- Date Picker -->
<script src="{{asset('assets/admin/plugins/persian-datepicker/persian-date.min.js')}}"></script>
<script src="{{asset('assets/admin/plugins/persian-datepicker/persian-datepicker.min.js')}}"></script>

<script>
    function clearCache(){
        if($('.clear-cache').hasClass('active'))
            return;
        $('.clear-cache').addClass('active');
        setTimeout(function(){
            $.ajax({
                url:"{{route('admin.optimize')}}",
                type:"POST",
                data:{
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success:function(){
                    self.caches.delete('{{config('app.url')}}');
                    $('.clear-cache .message-box').animate({width: 'toggle',opacity:'toggle'});
                    setTimeout(function(){
                        $('.clear-cache .message-box').animate({width: 'toggle',opacity:'toggle'});
                        setTimeout(function (){
                            $('.clear-cache').removeClass('active');
                        },1000);
                    }, 2000);
                }
            });
        },2000);
    }
    $(document).ready(function() {
        $(".hasDatepicker").pDatepicker({
            responsive: true,
            format: 'YYYY/M/D',
            autoClose: true,
            initialValueType: 'persian'
        });
        $(".hasDatepicker2").each(function () {
            let allowPast = $(this).hasClass('allow-past-dates');
            $(this).pDatepicker({
            initialValue: !$(this).hasClass('allow-past-dates') || $(this).val() !== '',
            format: 'YYYY-M-D',
            calendarType: 'gregorian',
            format: "HH:mm YYYY/MM/DD",
            calendarType: 'gregorian',

            formatter: function (unix) {
                $('.form-game__time input.registrationDeadlineAlt').val(parseInt(unix / 1000));
                let self = this;
                let pdate = new persianDate(unix);
                pdate.formatPersian = true;
                let formatted = pdate.format(self.format);
                return formatted;
            },
            calendarType: 'gregorian',

            toolbox: {
                calendarSwitch: {
                    enabled: true
                }
            },
            navigator: {
                scroll: {
                    enabled: false
                }
            },
            maxDate: allowPast ? null : new persianDate().add('month', 3).valueOf(),
            minDate: allowPast ? null : new persianDate().add('hour', 1).valueOf(),
            timePicker: {
                enabled: true,
                meridian: {
                    enabled: false
                },
                second: {
                    enabled: false
                }
            }
            });
        });
        // $('.pwt-btn-calendar').click();
        // $('.pwt-btn-calendar')[0].click();
        // $('.pwt-btn-calendar')[1].click();

        /*    $(".hasDatepicker2").pDatepicker({
                responsive: true,
                format: 'YYYY-M-D',
                autoClose: true,
                initialValueType: 'persian'

            });*/

    });
    function setAction(element){
        const actions = {
            'users' : '{{route('admin.users.all')}}',
            'games' : '{{route('admin.games.all')}}',
            'competitions' : '{{route('admin.competitions.all')}}',
            'blog' : '{{route('admin.blog.posts')}}',
            'withdraw' : '{{route('admin.withdraw.all')}}',
        };
        $(element).parents('form').attr('action',actions[$(element).val()]);
    }
</script>

{{-- Bridge the shared create-user action to the existing, authorized legacy modal. --}}
@if (request()->query('open') === 'create-user')
    <script>
        $(function () {
            document.querySelector('.main-sidebar [data-target="#new-user"][data-toggle="modal"]')?.click();
        });
    </script>
@endif
