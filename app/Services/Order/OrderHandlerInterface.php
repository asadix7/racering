<?php

namespace App\Services\Order;

use App\Models\User;
use Illuminate\Http\Request;

interface OrderHandlerInterface
{
    public function handle(Request $request, User $user);

}