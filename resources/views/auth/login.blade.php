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

    <style>
        :root{
            --brand:#afdbf4;
            --card-bg:#fff;
            --muted:#6b7280;
        }
        html,body{height:100%;}
        body{
            background:#f6f7fb;
            font-family:'Cairo', system-ui, -apple-system, Segoe UI, Roboto, 'Helvetica Neue', Arial, 'Noto Sans', 'Apple Color Emoji','Segoe UI Emoji';
        }
        .auth-wrapper{
            min-height:100vh;
            display:flex;
            align-items:stretch;
        }
        .auth-image{
            flex:1.1;
            background: url('{{ asset("assets/images/logo.jpg") }}') center/contain no-repeat #f6f7fb;
            position:relative;
        }
        .auth-image::after{
            content:"";
            position:absolute;
            inset:0;
            background:rgba(255,255,255,0.25);
        }

        .auth-form{
            flex:1;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:48px 32px;
            background:#fafbff;
        }
        .auth-card{
            width:100%;
            max-width:440px;
            background:var(--card-bg);
            border-radius:20px;
            box-shadow:0 10px 30px rgba(0,0,0,0.06);
            padding:22px 22px 26px;
            position:relative;
        }

        /* ✅ زر اتصل بنا (أيقونة) */
        .card-actions{
            position:absolute;
            top:14px;
            left:14px; /* في RTL نخليها يسار */
            display:flex;
            gap:8px;
        }
        .card-actions a{
            width:38px;height:38px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:10px;
            background:#eef6fd;
            color:#0b5db3;
            border:1px solid #e5e7eb;
            text-decoration:none;
        }
        .card-actions a:hover{
            background:#e3f2ff;
        }

        .brand{
            display:flex; align-items:center; gap:12px; margin-bottom:8px;
        }
        .brand img{height:56px; width:auto; border-radius:12px;}
        .brand h1{font-size:20px; margin:0;}
        .frm-title{font-weight:600; font-size:22px; margin:6px 0 16px;}
        .frm-sub{color:var(--muted); font-size:14px; margin-bottom:18px;}
        .frm-input{
            position:relative; margin-bottom:14px;
        }
        .frm-input .frm-inp{
            width:100%; padding:13px 44px 13px 12px; border-radius:12px; border:1px solid #e5e7eb;
            outline:none; transition:.2s;
            background:#fff;
        }
        .frm-input .frm-inp:focus{border-color:var(--brand); box-shadow:0 0 0 3px rgba(12,100,172,.08);}
        .frm-ico{
            position:absolute; right:12px; top:50%; transform:translateY(-50%); color:#9aa3af;
        }
        .captcha-box{display:flex; align-items:center; gap:12px; margin:10px 0;}
        .captcha-box .captcha{flex:1; display:flex; justify-content:center; border-radius:12px; overflow:hidden; background:#fff; border:1px solid #e5e7eb;}
        .captcha-refresh{white-space:nowrap;}
        .btn-primary{
            background:var(--brand); border:none; padding:10px 14px; border-radius:10px;
        }
        .frm-submit{
            width:100%; margin-top:6px; background:var(--brand); color:#fff;
            border:none; padding:12px 16px; border-radius:12px; font-weight:700;
            display:inline-flex; align-items:center; justify-content:center; gap:8px;
        }
        .frm-footer{margin-top:14px; text-align:center; color:var(--muted); font-size:13px;}
        .remember-row{
            display:flex; align-items:center; justify-content:space-between; margin:8px 0 2px;
        }
        .checkbox.primary{display:flex; align-items:center; gap:8px;}
        .help-block, .invalid-feedback{font-size:13px;}

        /* Responsive */
        @media (max-width: 991px){
            .auth-image{display:none;}
            .auth-form{flex:1; padding:32px 18px;}
            .auth-card{max-width:520px;}
        }
    </style>
</head>

<body>
@include('sweetalert::alert')

<div class="auth-wrapper">
    <!-- جهة الصورة -->
    <div class="auth-image" aria-hidden="true"></div>

    <!-- جهة الفورم -->
    <div class="auth-form">
        <div class="auth-card">

            {{-- ✅ أيقونة اتصل بنا --}}
            <div class="card-actions">
                <a href="{{ route('public.contact') }}" title="اتصل بنا">
                    <i class="fa fa-envelope"></i>
                </a>
            </div>

            <div class="brand">
                <img src="{{ asset('assets/images/logo.jpg') }}" alt="Logo">
                <h1>{{ config('app.name','عيادة اليقين لطب وجراحة الاسنان') }}</h1>
            </div>

            <div class="frm-title">{{ __('login.Login') }}</div>
            <div class="frm-sub">مرحباً بك! سجِّل دخولك للمتابعة.</div>

            <form method="POST" action="{{ route('login.post') }}">
                @csrf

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

                <div class="captcha-box">
                    <div class="captcha">
                        <span>{!! captcha_img() !!}</span>
                    </div>
                    <div class="captcha-refresh">
                        <button type="button"
                                onclick="refreshcaptcha()"
                                class="btn btn-primary btn-signin">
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

                <div class="remember-row">
                    <label class="checkbox primary" style="user-select:none">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember"
                               {{ old('remember') ? 'checked' : '' }}>
                        <span>{{ __('login.Remember Me') }}</span>
                    </label>
                </div>

                <button type="submit" class="frm-submit">
                    <span>تسجيل دخول</span> <i class="fa fa-arrow-circle-right"></i>
                </button>

                {{-- ✅ لينك واضح (زيادة على الأيقونة) --}}
                <div class="frm-footer">
                    <a href="{{ route('public.contact') }}" style="color:#0b5db3; font-weight:600;">
                        <i class="fa fa-envelope"></i> اتصل بنا
                    </a>
                    <div style="margin-top:8px;">اليقين لطب وجراحة الاسنان© {{ now()->year }}.</div>
                </div>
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
