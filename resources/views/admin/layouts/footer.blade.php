	<!-- Main Footer-->
	<div class="main-footer text-center">
		<div class="container">
			<div class="row row-sm">
				<div class="col-md-12">
					<span class="text-muted">Powered by <a href="https://atorit.com">atorit</a></span>
				</div>
			</div>
		</div>
	</div>
	<!--End Footer-->

    <!-- New User Modal -->
    <div class="modal" id="new-user">
        <div class="modal-dialog wd-xl-400" role="document">
            <div class="modal-content">
                <div class="modal-body pd-20 pd-sm-40">
                    <button aria-label="بستن" class="close pos-absolute t-15 r-20 tx-26" data-dismiss="modal" type="button"><span aria-hidden="true">×</span></button>
                    <h5 class="modal-title mb-4 text-center">ایجاد حساب جدید</h5>
                    <form class="new-user-form" autocomplete="off" onsubmit="return newUser()" action="{{route('admin.users.create')}}" method="POST">
                    <div class="form-group">
                        <label class="form-label tx-12">نام کاربری <span class="text-danger tx-10">(ضروری)</span></label>
                        <input class="form-control" placeholder="نام کاربری" name="username" onkeyup="$(this).val() !== ''?$(this).addClass('ltr'):$(this).removeClass('ltr')" type="text" required>
                    </div>
                        <div class="form-group">
                            <label class="form-label tx-12">نام نمایشی <span class="text-danger tx-10">(ضروری)</span></label>
                            <input class="form-control" name="displayName" placeholder="نام نمایشی" type="text" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label tx-12">نام <span class="text-danger tx-10"></span></label>
                            <input class="form-control" name="fname" placeholder="نام" type="text">
                        </div>
                    <div class="form-group">
                        <label class="form-label tx-12">نام خانوادگی</label>
                        <input class="form-control" name="lname" placeholder="نام خانوادگی" type="text">
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">ایمیل <span class="text-danger tx-10">(ضروری)</span></label>
                        <input class="form-control" name="email" onkeyup="$(this).val() !== ''?$(this).addClass('ltr'):$(this).removeClass('ltr')" placeholder="ایمیل" type="email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">شماره تلفن <span class="text-danger tx-10">(ضروری)</span></label>
                        <input class="form-control" name="phone" onkeyup="$(this).val() !== ''?$(this).addClass('ltr'):$(this).removeClass('ltr')" placeholder="شماره تلفن" type="tel" required>
                    </div>
                        <label class="form-label tx-12">تاریخ تولد</label>
                    <div class="input-group form-group">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">
                                        <i class="fe fe-calendar lh--9 op-6"></i>
                                    </div>
                                </div>
                                <input name="birthday" class="form-control ltr hasDatepicker pwt-datepicker-input-element" placeholder="تاریخ تولد" type="text">
                    </div>
                    <div class="form-group">
                        <label class="form-label tx-12">جنسیت</label>
                        <select name="gender" class="form-control">
                            <option value="0" selected>نامشخص</option>
                            <option value="1">آقا</option>
                            <option value="2">خانم</option>
                        </select>
                    </div>
                        <div class="form-group">
                            <label class="form-label tx-12">رمز عبور <span class="text-danger tx-10">(ضروری)</span></label>
                            <input class="form-control" name="password" placeholder="رمز عبور" type="password" required>
                        </div>
                    <input type="submit" class="btn ripple btn-primary btn-block" value="ایجاد حساب">
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- New User Modal -->
    <!--Selectize Js-->
    <script src="{{asset('assets/admin/plugins/selectize/selectize.js')}}"></script>
    <!--Select2 Js-->
    <script src="{{asset('assets/admin/plugins/select2/js/select2.min.js')}}"></script>
    <script src="{{asset('assets/admin/js/select2.js')}}"></script>

<script>
    function newUser(){
        event.preventDefault();
        let _token = $('meta[name="csrf-token"]').attr('content');
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: false,
            background: '#f3f4f8',
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        $.ajax({
            url:"{{route('admin.users.create')}}",
            type:"POST",
            data:{
                _token: _token,
                username: $('.new-user-form input[name=username]').val(),
                displayName: $('.new-user-form input[name=displayName]').val(),
                fname: $('.new-user-form input[name=fname]').val(),
                lname: $('.new-user-form input[name=lname]').val(),
                email: $('.new-user-form input[name=email]').val(),
                phone: $('.new-user-form input[name=phone]').val(),
                birthday: $('.new-user-form input[name=birthday]').val(),
                gender: $('.new-user-form select[name=gender]').val(),
                password: $('.new-user-form input[name=password]').val()
            },
            success:function(response) {
                if (response.ok){
                    Toast.fire({
                        icon: 'success',
                        title: 'اکانت با موفقیت ایجاد شد',
                        text: 'در حال انتقال به صفحه ویرایش کاربر ...'
                    });
                    $('.new-user-form')[0].reset();
                        setTimeout(function(){
                            let pathSplit = window.location.pathname.split('/');
                            if(pathSplit[pathSplit.length-1] === 'edit' && !confirm("آیا از ترک این صفحه اطمینان دارید ؟"))
                                return false;
                            window.location.href = response.url;
                        }, 1500);
                }else {
                    Toast.fire({
                        icon: 'error',
                        title: "مشکلی در ایجاد کاربر رخ داد",
                    });
                }
            },
            error:function(xhr){
                let response = xhr.responseJSON;
                var errorMessage = response.errors[Object.keys(response.errors)[0]][0];
                if (errorMessage === undefined) {
                    errorMessage = "مشکلی در ایجاد کاربر رخ داد";
                }
                Toast.fire({
                    icon: 'error',
                    title: errorMessage,
                });
            }
        });
    }
</script>
