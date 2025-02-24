<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\User;
use Illuminate\Http\Request;

class BlockController extends Controller
{
    public function block(Request $request, User $user)
    {
        if ($request->user()->id == $user->id) {
            return back();
        }
        $admins = User::where('type', 1)->pluck('id')->toArray();
        if (in_array($user->id, $admins)) {
            return back();
        }
        Block::firstOrCreate([
            'blocked_id' => $user->id,
            'blocker_id' => $request->user()->id,
        ]);
        return back();
    }

    public function unblock(Request $request, User $user)
    {
        $block = Block::where('blocker_id', $request->user()->id)->where('blocked_id', $user->id)->first();
        if (!$block) {
            return back();
        }

        $block->delete();
        return back();
    }

    public function myBlockList(Request $request)
    {
        $user  = $request->user();
        $lists = $user->blockedUsers;

        return view('frontend.dashboard.blockLists', compact('lists', 'user'));
    }
}
