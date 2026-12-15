<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Rules\Filtering;
use App\Rules\Username;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileWizardController extends Controller
{
    private const REQUIRED_KEY = 'profile_wizard_required';
    private const DATA_KEY = 'profile_wizard_data';

    public function show(Request $request)
    {
        if (!$request->user()->meta()->where('key', self::REQUIRED_KEY)->exists()) {
            return redirect()->route('dashboard.settings');
        }
        return view('frontend.profile-wizard', ['data' => session(self::DATA_KEY, [])]);
    }

    public function checkUsername(Request $request)
    {
        $this->ensureNewUser($request->user());
        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'min:3', 'max:255', new Username(), new Filtering()],
        ]);
        if ($validator->fails()) {
            return response()->json(['valid' => false, 'message' => $validator->errors()->first()]);
        }
        $exists = User::where('username', $request->username)->where('id', '<>', $request->user()->id)->exists();
        return response()->json(['valid' => !$exists, 'message' => $exists ? 'این نام کاربری قبلاً استفاده شده است' : 'نام کاربری آزاد است']);
    }

    public function username(Request $request)
    {
        $this->ensureNewUser($request->user());
        $data = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:255', new Username(), new Filtering(), 'unique:users,username,' . $request->user()->id],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $this->putData(['username' => $data['username'], 'password' => $data['password']]);
        return response()->json(['ok' => true]);
    }

    public function name(Request $request)
    {
        $this->ensureNewUser($request->user());
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
        ]);
        $this->putData($data);
        return response()->json(['ok' => true]);
    }

    public function avatar(Request $request)
    {
        $this->ensureNewUser($request->user());
        $request->validate(['avatar' => ['nullable', 'file', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120']]);
        if ($request->hasFile('avatar')) {
            $media = uploadMedia($request->file('avatar'), 'users');
            $this->putData(['avatar_id' => $media->id]);
        }
        return response()->json(['ok' => true]);
    }

    public function complete(Request $request)
    {
        $this->ensureNewUser($request->user());
        $user = $request->user();
        // The display name is entered only on the final wizard screen, so it
        // arrives with this request rather than the data saved by prior steps.
        $displayName = $request->validate(
            ['displayName' => ['required', 'string', 'max:255']],
            [
                'displayName.required' => 'وارد کردن نام نمایشی الزامی است.',
                'displayName.string' => 'نام نمایشی معتبر نیست.',
                'displayName.max' => 'نام نمایشی نمی‌تواند بیشتر از :max کاراکتر باشد.',
            ],
            ['displayName' => 'نام نمایشی']
        );
        $data = array_merge(session(self::DATA_KEY, []), $displayName);
        $validator = Validator::make($data, [
            'username' => ['required', 'string', 'min:3', 'max:255', new Username(), new Filtering(), 'unique:users,username,' . $user->id],
            'password' => ['required', 'string', 'min:8'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'displayName' => ['required', 'string', 'max:255'],
        ]);
        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => $validator->errors()->first()], 422);
        }
        $user->username = $data['username'];
        $user->password = Hash::make($data['password']);
        $user->fname = $data['first_name'];
        $user->lname = $data['last_name'];
        $user->displayName = $data['displayName'];
        $user->save();
        // The account now has a password chosen by the user, so settings must treat it as set.
        $user->meta()->updateOrCreate(['key' => 'AllowChangePass'], ['value' => 0]);
        if (!empty($data['avatar_id'])) {
            $user->meta()->updateOrCreate(['key' => 'avatar'], ['value' => $data['avatar_id']]);
        }
        $user->meta()->where('key', self::REQUIRED_KEY)->delete();
        $request->session()->forget(self::DATA_KEY);
        return response()->json(['ok' => true, 'redirect' => $this->redirectUrl($request)]);
    }

    public function skip(Request $request)
    {
        $this->ensureNewUser($request->user());
        return redirect()->to($this->redirectUrl($request));
    }

    private function putData(array $values): void
    {
        session([self::DATA_KEY => array_merge(session(self::DATA_KEY, []), $values)]);
    }

    private function redirectUrl(Request $request): string
    {
        $redirect = session('profile_wizard_redirect');
        $request->session()->forget('profile_wizard_redirect');
        if ($redirect && (filter_var($redirect, FILTER_VALIDATE_URL) ? parse_url($redirect, PHP_URL_HOST) === $request->getHost() : \Illuminate\Support\Facades\Route::has($redirect))) {
            return filter_var($redirect, FILTER_VALIDATE_URL) ? $redirect : route($redirect);
        }
        // The wizard sits between registration and onboarding, for both finishing and skipping it
        return route('onboarding.games');
    }

    private function ensureNewUser(User $user): void
    {
        abort_unless($user->meta()->where('key', self::REQUIRED_KEY)->exists(), 404);
    }
}
