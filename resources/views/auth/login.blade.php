<!DOCTYPE html>
<html lang="ar" dir="rtl" class="js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <title>تسجيل دخول</title>

    <link href="{{ asset('assets/styles/style.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/waves/waves.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/styles/style-rtl.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">
</head>

<body>
@include('sweetalert::alert')

<div id="single-wrapper">
    <div class="frm-single">
        <div class="inside">
            <form method="POST" action="{{ route('login.post') }}">
                @csrf

                <div class="title">{{ __('login.Login') }}</div>
                <div class="frm-title">{{ __('login.Login') }}</div>

                <img src="{{ asset('assets/images/anda_logo.png') }}" alt="" style="max-height: 80px;">

                <div class="frm-input">
                    <input id="username"
                           type="text"
                           class="frm-inp @error('username') is-invalid @enderror"
                           placeholder="{{ __('login.username') }}"
                           name="username"
                           value="{{ old('username') }}"
                           required
                           autocomplete="username"
                           autofocus>
                    <i class="fa fa-user frm-ico"></i>
                </div>
                @error('username')
                <div class="help-block" style="color:red">{{ $message }}</div>
                @enderror

                <div class="frm-input">
                    <input id="password"
                           type="password"
                           class="frm-inp @error('password') is-invalid @enderror"
                           placeholder="{{ __('login.password') }}"
                           name="password"
                           required
                           autocomplete="current-password">
                    <i class="fa fa-lock frm-ico"></i>
                </div>
                @error('password')
                <div class="help-block" style="color:red">{{ $message }}</div>
                @enderror

                <div class="form-group row">
                    <div class="col-md-8">
                        <div class="captcha" align="center" style="padding: 3px">
                            <span>{!! captcha_img() !!}</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <button type="button"
                                onclick="refreshcaptcha()"
                                style="background:#0c64ac"
                                class="btn btn-primary btn-block btn-signin">
                            <i class="fa fa-refresh" id="refresh"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group mg-b-50">
                    <input id="captcha"
                           type="text"
                           class="form-control @error('captcha') is-invalid @enderror"
                           placeholder="الرجاء إدخال الرمز"
                           name="captcha">
                    @error('captcha')
                    <span class="invalid-feedback" style="color:red" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                    @enderror
                </div>

                <div class="clearfix margin-bottom-20">
                    <label class="pull-left checkbox primary" style="user-select:none">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember"
                               {{ old('remember') ? 'checked' : '' }}>
                        <span>{{ __('login.Remember Me') }}</span>
                    </label>

                    {{-- لو عندك نست كلمة المرور فعّلي السطر التالي --}}
                    {{-- <div class="pull-right">
                        <a href="{{ route('password.request') }}" class="a-link">
                            <i class="fa fa-unlock-alt"></i> {{ __('login.Forgot Your Password?') }}
                        </a>
                    </div> --}}
                </div>

                <button type="submit" class="frm-submit">
                    تسجيل دخول <i class="fa fa-arrow-circle-right"></i>
                </button>

                <div class="frm-footer">الأندلس © {{ now()->year }}.</div>
            </form>
        </div>
    </div>
</div>

<script>
    function refreshcaptcha() {
        fetch('{{ route('captcha.refresh') }}')
            .then(r => r.json())
            .then(data => {
                document.querySelector('.captcha span').innerHTML = data.captcha;
            });
    }
</script>

<script src="{{ asset('assets/scripts/jquery.min.js') }}"></script>
<script src="{{ asset('assets/scripts/modernizr.min.js') }}"></script>
<script src="{{ asset('assets/plugin/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/plugin/nprogress/nprogress.js') }}"></script>
<script src="{{ asset('assets/plugin/waves/waves.min.js') }}"></script>
<script src="{{ asset('assets/scripts/main.min.js') }}"></script>
</body>
</html>
