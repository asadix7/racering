<?php

namespace App\Http\Controllers;

use App\Models\ShortLink;
use Illuminate\Support\Facades\Redirect;

class ShortLinkController extends Controller
{
    public function index($code)
    {
        $shortLink = ShortLink::firstWhere('code', $code);
        if (is_null($shortLink)) {
            abort(404);
        } else {
            return Redirect::to($shortLink->link);
        }
    }
}
