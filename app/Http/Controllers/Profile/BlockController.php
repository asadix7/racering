<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Like;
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

        // Remove bidirectional follow relationship when blocking
        Like::where('action', 'follow')
            ->where('likeable_type', 'User')
            ->where(function ($query) use ($request, $user) {
                $query->where(function ($q) use ($request, $user) {
                    $q->where('user_id', $request->user()->id)->where('likeable_id', $user->id);
                })->orWhere(function ($q) use ($request, $user) {
                    $q->where('user_id', $user->id)->where('likeable_id', $request->user()->id);
                });
            })->delete();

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
        $lists = $user->blockedUsers()
            ->withPivot('created_at')
            ->orderByDesc('blocks.created_at')
            ->paginate(10)
            ->withQueryString();

        return view('frontend.dashboard.blockLists', compact('lists', 'user'));
    }
}
