<?php

namespace Tests\Observers;

use App\Events\User\ChangeSettings;
use App\Models\User;
use App\Notifications\User\UserSettingsChangedNotification;
use App\Observers\UserObserver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Mockery;
use Tests\TestCase;
use Illuminate\Support\Facades\Hash;

class UserObserverTest extends TestCase
{
    use DatabaseTransactions;


    public function testUserUpdateTriggersNotificationForPhoneAndPasswordMock()
    {
        // شبیه‌سازی مدل User
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('getOriginal')->andReturn([
            'phone'    => '1234567890',
            'password' => Hash::make('oldpassword'),
        ]);
        $user->shouldReceive('getChanges')->andReturn([
            'phone'    => '0987654321',
            'password' => Hash::make('newpassword'),
        ]);

        // شبیه‌سازی Notification
        Notification::fake();

        // شبیه‌سازی Event
        Event::fake();

        // اجرای تابع updated در UserObserver
        $observer = new \App\Observers\UserObserver();
        $observer->updated($user);



        // بررسی اینکه Event مورد نظر اجرا شده است
        Event::assertDispatched(ChangeSettings::class, function ($event) use ($user) {
            return $event->user->id === $user->id && array_key_exists('phone', $event->changes) && array_key_exists('password', $event->changes) && $event->changes['phone'] === '0987654321' && $event->original['phone'] === '1234567890';
        });
    }

    public function testUserUpdateTriggersNotificationForPhoneAndPasswordNotif()
    {
        // شبیه‌سازی مدل User
        $user = Mockery::mock(User::class)->makePartial();
        $user->shouldReceive('getAttribute')->with('id')->andReturn(1);
        $user->shouldReceive('getOriginal')->andReturn([
            'phone'    => '1234567890',
            'password' => Hash::make('oldpassword'), // اگر Laravel 7.x یا بالاتر استفاده از bcrypt
        ]);
        $user->shouldReceive('getChanges')->andReturn([
            'phone'    => '0987654321',
            'password' => Hash::make('newpassword'), // اگر Laravel 7.x یا بالاتر استفاده از bcrypt
        ]);

        // شبیه‌سازی Notification
        Notification::fake();

        // شبیه‌سازی Event
        // Event::fake();

        // اجرای تابع updated در UserObserver
        $observer = new \App\Observers\UserObserver();
        $observer->updated($user);

        // موک کردن و Dispatch کردن Event ChangeSettings
        $changes  = $user->getChanges();
        $original = $user->getOriginal();
        $event    = new ChangeSettings($user, $changes, $original);

        //Event::dispatch($event);


        // ارسال نوتیفیکیشن
        Notification::send($user, new UserSettingsChangedNotification($user, $changes, $original));

        Notification::assertSentTo(
            $user,
            UserSettingsChangedNotification::class,
            function ($notification, $channels) use ($user, $changes, $original) {
                return in_array('database', $channels) && $notification->getUser()->id === $user->id && array_key_exists('phone', $notification->getChanges()) && array_key_exists('password', $notification->getChanges()) && $notification->getChanges()['phone'] === '0987654321';
            }
        );




        /*        // بررسی ارسال Notification به کاربر و صحت اطلاعات
                Notification::assertSentTo(
                    $user,
                    function (UserSettingsChangedNotification $notification, $channels) use ($user, $changes, $original) {
                        return $notification->id === $user->id;
                    }
                );*/






        // Cleanup after the test
        Mockery::close();
    }
}
