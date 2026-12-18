<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

Broadcast::channel('iChat.{userId}', function ($user, $userId) {
    return (string) $user->id === (string) $userId;
});

// Presence channel — membership list = who's online
Broadcast::channel('online', function ($user) {
    return ['id' => $user->id];
});
