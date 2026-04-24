<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Utils\Constants;
use Illuminate\Support\Facades\Log;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/admin';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }



    protected function attemptLogin(Request $request)
    {
        return Auth::attempt([
            'email' => $request->email,
            'password' => $request->password,
        ] + [
            // This closure will be used to filter user_type
            function ($query) {
                $query->whereIn('role', [
                    Constants::USER_TYPE_SUPER_ADMIN,
                    Constants::USER_TYPE_SHOP_ADMIN,
                ]);
            }
        ], $request->filled('remember'));
    }

    protected function authenticated(Request $request, $user)
    {
        // Log::info('User logged in', ['user' => $user, 'email' => $user->email]);
        if (in_array($user->role, [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ], true)) {
            return redirect()->route('dashboard.index');
        }
        Auth::logout();
        return redirect()->route('login')->withErrors(['email'=>'These credentials do not match our records.']);

    }
}
