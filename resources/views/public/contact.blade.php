<!DOCTYPE html>
<html lang="ar" dir="rtl" class="js">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>اتصل بنا</title>

    <link href="{{ asset('assets/styles/style.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/waves/waves.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/styles/style-rtl.min.css') }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css">

    <style>
        :root{
            --brand:#afdbf4;
            --card-bg:#fff;
            --muted:#6b7280;
            --text:#111827;
            --border:#e5e7eb;
        }
        html,body{height:100%;}
        body{
            background:#f6f7fb;
            font-family:'Cairo', system-ui, -apple-system, Segoe UI, Roboto, 'Helvetica Neue', Arial, 'Noto Sans';
            color:var(--text);
        }

        .page-wrap{
            min-height:100vh;
            display:flex;
            align-items:stretch;
        }

        /* جهة الصورة (اختياري) */
        .page-image{
            flex:1.1;
            background: url('{{ asset("assets/images/logo.jpg") }}') center/contain no-repeat #f6f7fb;
            position:relative;
        }
        .page-image::after{
            content:"";
            position:absolute;
            inset:0;
            background:rgba(255,255,255,0.25);
        }

        /* جهة الفورم */
        .page-form{
            flex:1;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:48px 32px;
            background:#fafbff;
        }

        .card{
            width:100%;
            max-width:520px;
            background:var(--card-bg);
            border-radius:20px;
            box-shadow:0 10px 30px rgba(0,0,0,0.06);
            padding:22px 22px 26px;
            position:relative;
        }

        .top-actions{
            position:absolute;
            top:14px;
            left:14px;
            display:flex;
            gap:8px;
        }
        .top-actions a{
            width:38px;height:38px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            border-radius:10px;
            background:#eef6fd;
            color:#0b5db3;
            border:1px solid var(--border);
            text-decoration:none;
        }
        .top-actions a:hover{ background:#e3f2ff; }

        .brand{
            display:flex; align-items:center; gap:12px; margin-bottom:6px;
        }
        .brand img{height:56px; width:auto; border-radius:12px;}
        .brand h1{font-size:18px; margin:0; font-weight:700;}
        .title{font-weight:700; font-size:22px; margin:10px 0 6px;}
        .sub{color:var(--muted); font-size:14px; margin-bottom:16px; line-height:1.8;}

        .grid{
            display:grid;
            grid-template-columns: 1fr 1fr;
            gap:12px;
        }

        .field{ margin-bottom:12px; }
        .label{ font-weight:700; font-size:13px; margin-bottom:6px; display:block; color:#374151; }

        .inp{
            width:100%;
            padding:12px 12px;
            border-radius:12px;
            border:1px solid var(--border);
            outline:none;
            transition:.2s;
            background:#fff;
        }
        .inp:focus{border-color:var(--brand); box-shadow:0 0 0 3px rgba(12,100,172,.08);}

        textarea.inp{ min-height:120px; resize:vertical; }

        .err{ font-size:13px; color:#d11; margin-top:6px; }

        .btn-submit{
            width:100%;
            margin-top:6px;
            background:var(--brand);
            color:#fff;
            border:none;
            padding:12px 16px;
            border-radius:12px;
            font-weight:800;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:8px;
        }

        .footer{
            margin-top:14px;
            text-align:center;
            color:var(--muted);
            font-size:13px;
            line-height:1.8;
        }

        .hint{
            background:#f3f8ff;
            border:1px dashed #cfe6ff;
            padding:10px 12px;
            border-radius:14px;
            margin-bottom:14px;
            color:#355;
            font-size:13px;
        }

        @media (max-width: 991px){
            .page-image{display:none;}
            .page-form{flex:1; padding:32px 18px;}
            .card{max-width:560px;}
            .grid{grid-template-columns:1fr;}
        }
    </style>
</head>
<body>
@include('sweetalert::alert')

<div class="page-wrap">
    <div class="page-image" aria-hidden="true"></div>

    <div class="page-form">
        <div class="card">

            <div class="top-actions">
                {{-- رجوع للّوقين --}}
                <a href="{{ route('login') }}" title="رجوع لتسجيل الدخول">
                    <i class="fa fa-arrow-right"></i>
                </a>
            </div>

            <div class="brand">
                <img src="{{ asset('assets/images/logo.jpg') }}" alt="Logo">
                <h1>{{ config('app.name','عيادة اليقين لطب وجراحة الاسنان') }}</h1>
            </div>

            <div class="title">اتصل بنا</div>
            <div class="sub">
                اكتب رسالتك وسنتواصل معك في أقرب وقت.
            </div>

            <div class="hint">
                <i class="fa fa-info-circle"></i>
                لو كانت عندك مشكلة في تسجيل الدخول، اكتب رقم هاتفك وشن المشكلة.
            </div>

            <form method="POST" action="{{ route('public.contact.store') }}">
                @csrf

                <div class="grid">
                    <div class="field">
                        <label class="label">الاسم *</label>
                        <input type="text" name="name" class="inp" value="{{ old('name') }}" placeholder="مثال: محمد أحمد" required>
                        @error('name') <div class="err">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="label">رقم الهاتف</label>
                        <input type="text" name="phone" class="inp" value="{{ old('phone') }}" placeholder="09xxxxxxxx">
                        @error('phone') <div class="err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="grid">
                    <div class="field">
                        <label class="label">البريد الإلكتروني</label>
                        <input type="email" name="email" class="inp" value="{{ old('email') }}" placeholder="example@mail.com">
                        @error('email') <div class="err">{{ $message }}</div> @enderror
                    </div>

                    <div class="field">
                        <label class="label">الموضوع *</label>
                        <input type="text" name="subject" class="inp" value="{{ old('subject') }}" placeholder="مثال: حجز موعد / استفسار" required>
                        @error('subject') <div class="err">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="field">
                    <label class="label">الرسالة *</label>
                    <textarea name="message" class="inp" placeholder="اكتب تفاصيل رسالتك هنا..." required>{{ old('message') }}</textarea>
                    @error('message') <div class="err">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn-submit">
                    <span>إرسال</span> <i class="fa fa-paper-plane"></i>
                </button>

                <div class="footer">
                    {{ config('app.name','عيادة اليقين لطب وجراحة الاسنان') }} © {{ now()->year }}<br>
                    شكراً لتواصلك معنا.
                </div>
            </form>

        </div>
    </div>
</div>

<script src="{{ asset('assets/scripts/jquery.min.js') }}"></script>
<script src="{{ asset('assets/scripts/modernizr.min.js') }}"></script>
<script src="{{ asset('assets/plugin/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/plugin/nprogress/nprogress.js') }}"></script>
<script src="{{ asset('assets/plugin/waves/waves.min.js') }}"></script>
<script src="{{ asset('assets/scripts/main.min.js') }}"></script>
</body>
</html>
