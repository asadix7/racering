<!-- Main Header-->
<div class="main-header side-header sticky">
	<div class="container-fluid">
		<div class="main-header-right">
			<a class="main-header-menu-icon" href="{{route('admin.home')}}" id="mainSidebarToggle"><span></span></a>
		</div>
		<div class="main-header-center">
			<div class="responsive-logo">
				<a href="{{route('admin.home')}}"><img src="{{config('app.logo')}}" class="mobile-logo" alt="{{config('app.name')}}"></a>
				<a href="{{route('admin.home')}}"><img src="{{config('app.logo')}}" class="mobile-logo-dark light-logo" alt="{{config('app.name')}}"></a>
			</div>
			<div class="input-group">
                <form class="d-flex searchForm" method="GET" action="">
				<div class="input-group-btn search-panel">
					<select onchange="setAction(this)" class="form-control select2-no-search search-select" required>
						<option label="جستجو در ...">
						</option>
						<option value="users">
							کاربران
						</option>
                        <option value="games">
                            بازی ها
                        </option>
						<option value="competitions">
							مسابقات
						</option>
						<option value="events">
							ایونت ها
						</option>
                        <option value="blog">
                            بلاگ
                        </option>
                        <option value="withdraw">
                            درخواست های واریز
                        </option>
					</select>
				</div>
				<input type="search" name="q" class="form-control" placeholder="هر چیزی را جستجو کنید ..." required>
				<button class="btn search-btn"><i class="fe fe-search"></i></button>
                </form>
			</div>
		</div>
		<div class="main-header-right">
			<div class="dropdown d-md-flex">
				<a class="nav-link icon full-screen-link" href="#">
					<i class="fe fe-maximize fullscreen-button fullscreen header-icons"></i>
					<i class="fe fe-minimize fullscreen-button exit-fullscreen header-icons"></i>
				</a>
			</div>
            <div class="clear-cache d-md-flex">
                <a class="nav-link icon" data-placement="bottom" data-toggle="tooltip" title="بهینه سازی" onclick="clearCache()">
                    <span class="message-box">بهینه سازی انجام شد</span>
                    <i class="fe fe-zap header-icons"></i>
                </a>
            </div>

			<div class="main-header-notification">
				<a class="nav-link icon" data-placement="bottom" data-toggle="tooltip" title="اعلانات" href="{{route('admin.notifications.all')}}">
					<i class="fe fe-bell header-icons"></i>
                    @if(($count = auth()->user()->notifications()->whereIn('type',collect(config('app.admin.notifications'))->pluck('class'))->whereNull('read_at')->count()) > 0)
					    <span class="badge badge-danger nav-link-badge">{{$count}}</span>
                    @endif
				</a>
			</div>
			<div class="main-header-notification">
				<a class="nav-link icon" href="{{route('admin.tickets')}}">
					<i class="fe fe-message-square header-icons"></i>
                    @if(($count = auth()->user()->accessibleTickets()->where('status','1')->count()) > 0)
                        <span class="badge badge-success nav-link-badge">{{$count}}</span>
                    @endif
				</a>
			</div>
			<div class="dropdown main-profile-menu">
				<a class="d-flex" href="#">
                    @php($user = auth()->user())
					<span class="main-img-user"><img alt="آواتار" src="{{$user->avatar()}}" onerror="this.src='/assets/img/default.jpg'"></span>
				</a>
				<div class="dropdown-menu">
					<div class="header-navheading">
						<h6 class="main-notification-title">{{$user->displayName()}}</h6>
						<p class="main-notification-text">
                            @if($user->type == 1)
                                مدیریت
                            @elseif($user->type == 3)
                                پشتیبان
                            @endif
                        </p>
					</div>
					<a class="dropdown-item border-top" href="{{route('admin.users.edit',$user->id)}}">
						<i class="fe fe-user"></i> مشخصات من
					</a>
					<a class="dropdown-item" href="{{route('logout')}}" onclick="event.preventDefault();document.getElementById('logout-form').submit();">
						<i class="fe fe-power"></i> خروج از سیستم
					</a>
                    <form id="logout-form" action="{{route('logout')}}" method="POST" class="d-none">
                        @csrf
                    </form>
				</div>
			</div>
			<button class="navbar-toggler navresponsive-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent-4" aria-controls="navbarSupportedContent-4" aria-expanded="false" aria-label="تغییر پیمایش">
				<i class="fe fe-more-vertical header-icons navbar-toggler-icon"></i>
			</button><!-- Navresponsive closed -->
		</div>
	</div>
</div>
<!-- End Main Header-->

	<!-- Mobile-header -->
	<div class="mobile-main-header">
		<div class="mb-1 navbar navbar-expand-lg  nav nav-item  navbar-nav-right responsive-navbar navbar-dark  ">
			<div class="collapse navbar-collapse" id="navbarSupportedContent-4">
				<div class="d-flex order-lg-2 mr-auto">
					<div class="dropdown header-search">
						<a class="nav-link icon header-search">
							<i class="fe fe-search header-icons"></i>
						</a>
						<div class="dropdown-menu">
							<div class="main-form-search p-2">
                                <form class="d-flex searchForm" method="GET" action="">
                                    <div class="input-group">
                                        <div class="input-group-btn search-panel">
                                                <select onchange="setAction(this)" class="form-control select2-no-search search-select" required>
                                                    <option label="جستجو در ...">
                                                    </option>
                                                    <option value="users">
                                                        کاربران
                                                    </option>
                                                    <option value="games">
                                                        بازی ها
                                                    </option>
                                                    <option value="competitions">
                                                        مسابقات
                                                    </option>
                                                    <option value="blog">
                                                        بلاگ
                                                    </option>
                                                    <option value="withdraw">
                                                        درخواست های واریز
                                                    </option>
                                                </select>
                                        </div>
                                        <input type="search" name="q" class="form-control" placeholder="هر چیزی را جستجو کنید ..." required>
                                        <button class="btn search-btn"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-search"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></button>
                                    </div>
                                </form>
							</div>
						</div>
					</div>
					<div class="dropdown">
						<a class="nav-link icon full-screen-link">
							<i class="fe fe-maximize fullscreen-button fullscreen header-icons"></i>
							<i class="fe fe-minimize fullscreen-button exit-fullscreen header-icons"></i>
						</a>
					</div>
					<div class="dropdown main-header-notification">
						<a class="nav-link icon" href="#">
							<i class="fe fe-bell header-icons"></i>
							<span class="badge badge-danger nav-link-badge">3</span>
						</a>
					</div>
					<div class="main-header-notification mt-2">
						<a class="nav-link icon" href="chat.html">
							<i class="fe fe-message-square header-icons"></i>
							<span class="badge badge-success nav-link-badge">6</span>
						</a>
					</div>
					<div class="dropdown main-profile-menu">
						<a class="d-flex" href="#">
							<span class="main-img-user"><img alt="آواتار" src="{{asset('assets/admin/img/users/1.jpg')}}"></span>
						</a>
						<div class="dropdown-menu">
							<div class="header-navheading">
								<h6 class="main-notification-title">سونیا تیلور</h6>
								<p class="main-notification-text">طراح وب</p>
							</div>
							<a class="dropdown-item border-top" href="profile.html">
								<i class="fe fe-user"></i> پروفایل من
							</a>
							<a class="dropdown-item" href="profile.html">
								<i class="fe fe-edit"></i> ویرایش نمایه
							</a>
							<a class="dropdown-item" href="profile.html">
								<i class="fe fe-settings"></i> تنظیمات حساب
							</a>
							<a class="dropdown-item" href="profile.html">
								<i class="fe fe-settings"></i> پشتیبانی
							</a>
							<a class="dropdown-item" href="profile.html">
								<i class="fe fe-compass"></i> فعالیت
							</a>
							<a class="dropdown-item" href="signin.html">
								<i class="fe fe-power"></i> خروج از سیستم
							</a>
						</div>
					</div>
					<div class="dropdown header-settings">
						<a href="#" class="nav-link icon" data-toggle="sidebar-left" data-target=".sidebar-left">
							<i class="fe fe-align-left header-icons"></i>
						</a>
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- Mobile-header closed -->
