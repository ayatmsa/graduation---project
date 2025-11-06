<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    /**
     * بعد تسجيل الدخول أين يذهب المستخدم.
     */
    protected $redirectTo = RouteServiceProvider::HOME; // '/home'

    /**
     * ميدلوير الضيف باستثناء logout.
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    /**
     * تجديد صورة الكابتشا عبر AJAX.
     */
    public function refreshCaptcha()
    {
        return response()->json(['captcha' => captcha_img()]);
    }

    /**
     * صفحة نموذج الدخول.
     */
    public function showLoginForm()
    {
        return view('auth.login');
    }

    /**
     * فاليديشن مخصص للدخول (اسم المستخدم + كلمة المرور + كابتشا).
     */
    protected function validateLogin(Request $request)
    {
        $messages = [
            'captcha.required' => 'الرجاء ادخل الرمز',
            'captcha.captcha'  => 'الرجاء ادخال الرمز الظاهر أمامك بطريقة صحيحة',
        ];

        $request->validate([
            $this->username() => ['required'],
            'password'        => ['required','string'],
            'captcha'         => ['required','captcha'],
        ], $messages);
    }

    /**
     * نعتمد اسم الحقل username بدل email.
     */
    public function username()
    {
        return 'username';
    }

    /**
     * تنفيذ الدخول مع التحقق من كون المستخدم مفعّل.
     */
    public function login(Request $request)
    {
        $this->validateLogin($request);

        // throttle (من التrait)
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }

        // نتأكد أن بيانات الاعتماد صحيحة أولاً
        if ($this->guard()->validate($this->credentials($request))) {
            $user = $this->guard()->getLastAttempted();

            // لازم الحساب يكون مفعّل
            if ($user->active && $this->attemptLogin($request)) {
                ActivityLogger::activity('تسجيل دخول بنجاح');
                return $this->sendLoginResponse($request);
            }

            // حساب غير مفعّل
            ActivityLogger::activity('فشل تسجيل دخول - حساب معطّل');
            $this->incrementLoginAttempts($request);

            return back()
                ->withInput($request->only($this->username(), 'remember'))
                ->withErrors([$this->username() => 'حسابك معطل، تواصل مع مدير النظام.']);
        }

        // بيانات غير صحيحة
        $this->incrementLoginAttempts($request);
        return $this->sendFailedLoginResponse($request);
    }

    /**
     * تسجيل الخروج وإبطال الجلسة ثم إعادة التوجيه لصفحة الدخول.
     */
    public function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->loggedOut($request) ?: redirect()->route('login');
    }
}
