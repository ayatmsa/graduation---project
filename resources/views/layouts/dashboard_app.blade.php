<!doctype html>
<html dir="rtl" class="js" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name','لوحة تحكم'))</title>

    {{-- CSS --}}
    <link href="{{ asset('assets/styles/style.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/mCustomScrollbar/jquery.mCustomScrollbar.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/waves/waves.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/sweet-alert/sweetalert.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/percircle/css/percircle.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/chart/chartist/chartist.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/fullcalendar/fullcalendar.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugin/fullcalendar/fullcalendar.print.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/plugin/datatables/media/css/dataTables.bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugin/datatables/extensions/Responsive/css/responsive.bootstrap.min.css') }}">
    <link href="{{ asset('assets/styles/style-rtl.min.css') }}" rel="stylesheet">

    {{-- أي ستايلات/سكربتات خاصة بالصفحات --}}
    @stack('head')

    <style>
        /* ✅ Submenu basic toggle */
        .sub-menu { display: none; }
        .has-sub.open > .sub-menu { display: block; }
        .has-sub > a .submenu-caret { transition: transform .2s ease; }
        .has-sub.open > a .submenu-caret { transform: rotate(-90deg); }

        /* ✅ Fix z-index للمودالات */
        .modal-backdrop{ z-index: 20000 !important; }
        .modal{ z-index: 20010 !important; }
        .fixed-navbar{ z-index: 1200 !important; }
        .main-menu{ z-index: 1100 !important; }
        .main-content, .content{
            transform: none !important;
            perspective: none !important;
            filter: none !important;
        }
        #walkinModal .modal-dialog{ width: 720px; max-width: 95%; }

        /* ===============================
           🌟 MODERN DASHBOARD MENU
        ================================ */
        .main-menu{
            background: linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);
            border-left:1px solid #e5e7eb;
        }
        .main-menu .navigation{ padding:14px 12px; }

        .menu-section{
            margin:18px 10px 8px;
            font-size:11px;
            color:#94a3b8;
            font-weight:900;
            letter-spacing:.4px;
        }
        .menu-sep{
            height:1px;
            background:linear-gradient(90deg,transparent,#e5e7eb,transparent);
            margin:12px 6px;
        }

        .main-menu .menu > li{ margin:6px 0; }

        .main-menu .menu > li > a{
            display:flex;
            align-items:center;
            gap:12px;
            padding:11px 14px;
            border-radius:14px;
            transition:.2s ease;
            position:relative;
            font-weight:800;
            color:#334155;
        }

        .main-menu .menu-icon{
            width:34px;
            height:34px;
            border-radius:12px;
            display:flex;
            align-items:center;
            justify-content:center;
            background:#eef2ff;
            color:#0b5db3;
            font-size:15px;
        }

        .main-menu .menu > li > a:hover{
            background:#eef2ff;
            transform:translateX(-3px);
        }

        .main-menu .menu > li.current > a,
        .main-menu .menu > li.open.active > a{
            background:linear-gradient(90deg,#0b5db3,#2563eb);
            color:#fff;
            box-shadow:0 6px 20px rgba(37,99,235,.25);
        }

        .main-menu .menu > li.current .menu-icon,
        .main-menu .menu > li.open.active .menu-icon{
            background:rgba(255,255,255,.2);
            color:#fff;
        }

        .main-menu .menu > li.current > a:before{
            content:'';
            position:absolute;
            right:-6px;
            top:12px;
            bottom:12px;
            width:6px;
            border-radius:12px;
            background:#2563eb;
        }

        .submenu-caret{ margin-inline-start:auto; opacity:.85; }

        .main-menu .sub-menu{
            margin:8px 0 6px 0;
            padding:6px 10px;
            border-right:2px solid #e5e7eb;
        }

        .main-menu .sub-menu li a{
            display:flex;
            align-items:center;
            gap:10px;
            padding:9px 12px;
            border-radius:12px;
            font-size:13px;
            font-weight:700;
            color:#475569;
            transition:.2s;
        }

        .sub-ico{
            width:26px;
            height:26px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            background:#f1f5f9;
            color:#64748b;
            font-size:13px;
        }

        .main-menu .sub-menu li a:hover{
            background:#eef2ff;
            color:#0b5db3;
        }

        .main-menu .sub-menu li.current a{
            background:#e0e7ff;
            color:#0b5db3;
            font-weight:900;
        }
        .main-menu .sub-menu li.current .sub-ico{
            background:#0b5db3;
            color:#fff;
        }

        .menu-badge{
            margin-inline-start:auto;
            background:#fee2e2;
            color:#b91c1c;
            padding:2px 8px;
            border-radius:999px;
            font-size:11px;
            font-weight:900;
        }
    </style>

    {{-- Alpine --}}
    <script src="https://unpkg.com/alpinejs" defer></script>
</head>

<body>
@include('sweetalert::alert')

@php
    use Illuminate\Support\Facades\Request;

    $todayActive  = Request::is('appointments/today');
    $manageActive = Request::is('appointments/manage') || Request::routeIs('appointments.manageByPatient');
    $indexActive  = Request::routeIs('appointments.index') || Request::is('appointments');

    $appointmentsSectionActive =
        $todayActive || $manageActive || $indexActive ||
        Request::routeIs('appointments.show') || Request::routeIs('appointments.edit');
@endphp

{{-- ================== SIDE MENU ================== --}}
<div class="main-menu">
    <header class="header">
        <a href="{{ route('home') }}" class="logo">{{ config('app.name', 'لوحة تحكم') }}</a>
        <button type="button" class="button-close fa fa-times js__menu_close"></button>

        <div class="user">
            @php($authUser = Auth::user())
            <a href="#" class="avatar">
                <img src="{{ $authUser?->image_url ?? 'http://placehold.it/80x80' }}" alt="" style="width:80px;height:80px">
                <span class="status online"></span>
            </a>

            <h5 class="name"><a href="{{ route('home') }}">{{ $authUser?->username }}</a></h5>
            <h5 class="position">{{ $authUser?->email }}</h5>

            <div class="control-wrap js__drop_down">
                <i class="fa fa-caret-down js__drop_down_button"></i>
                <div class="control-list">
                    <div class="control-item">
                        <a href="{{ route('users.profile', encrypt($authUser->id)) }}">
                            <i class="fa fa-user"></i> الملف الشخصي
                        </a>
                    </div>
                    <div class="control-item">
                        <a href="{{ route('users.password.change') }}">
                            <i class="fa fa-gear"></i> تغيير كلمة المرور
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="content">
        <div class="navigation">
            <ul class="menu js__accordion">

                <div class="menu-section">عام</div>

                <li class="{{ Request::is('home') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('home') }}">
                        <i class="menu-icon fa fa-home"></i><span>الرئيسية</span>
                    </a>
                </li>

                <div class="menu-sep"></div>
                <div class="menu-section">إدارة النظام</div>

                @canany(['user-list','user-create','user-edit','user-delete','user-changestatus'])
                <li class="{{ Request::is('users*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('users.index') }}">
                        <i class="menu-icon fa fa-users"></i><span>المستخدمين</span>
                    </a>
                </li>
                @endcanany

                @canany(['role-list','role-create','role-edit','role-delete'])
                <li class="{{ Request::is('roles*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('roles.index') }}">
                        <i class="menu-icon fa fa-key"></i><span>الصلاحيات</span>
                    </a>
                </li>
                @endcanany

                <div class="menu-sep"></div>
                <div class="menu-section">البيانات الطبية</div>

                @canany(['specialty-list','specialty-create','specialty-edit','specialty-delete','specialty-changestatus'])
                <li class="{{ Request::is('specialties*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('specialties.index') }}">
                        <i class="menu-icon fa fa-stethoscope"></i><span>التخصصات</span>
                    </a>
                </li>
                @endcanany

                @canany(['service-list','service-create','service-edit','service-delete'])
                <li class="{{ Request::is('services*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('services.index') }}">
                        <i class="menu-icon fa fa-medkit"></i><span>الخدمات</span>
                    </a>
                </li>
                @endcanany

                @canany(['doctor-list','doctor-create','doctor-edit','doctor-delete','doctor-changestatus'])
                <li class="{{ Request::is('doctors*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('doctors.index') }}">
                        <i class="menu-icon fa fa-user-md"></i><span>الأطباء</span>
                    </a>
                </li>
                @endcanany

                @canany(['patient-list','patient-create','patient-edit','patient-delete','patient-changestatus'])
                <li class="{{ Request::is('patients*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('patients.index') }}">
                        <i class="menu-icon fa fa-user"></i><span>المرضى</span>
                    </a>
                </li>
                @endcanany

                @canany(['appointment-list','appointment-create','appointment-edit','appointment-delete'])
                <li class="has-sub {{ $appointmentsSectionActive ? 'open active' : '' }}" data-menu="appointments">
                    <a href="javascript:void(0)" class="waves-effect">
                        <i class="menu-icon fa fa-calendar"></i>
                        <span>المواعيد</span>
                        <i class="fa fa-angle-left submenu-caret"></i>
                    </a>

                    <ul class="sub-menu">
                        <li class="{{ $todayActive ? 'current' : '' }}">
                            <a class="waves-effect" href="{{ route('appointments.today') }}">
                                <span class="sub-ico"><i class="fa fa-calendar-day"></i></span>
                                <span>مواعيد اليوم</span>
                            </a>
                        </li>

                        <li class="{{ $manageActive ? 'current' : '' }}">
                            <a class="waves-effect" href="{{ route('appointments.manageByPatient') }}">
                                <span class="sub-ico"><i class="fa fa-user-md"></i></span>
                                <span>إدارة المواعيد</span>
                            </a>
                        </li>

                        <li class="{{ $indexActive ? 'current' : '' }}">
                            <a class="waves-effect" href="{{ route('appointments.index') }}">
                                <span class="sub-ico"><i class="fa fa-list"></i></span>
                                <span>قائمة المواعيد</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcanany

                @canany(['medical-record-list','medical-record-create','medical-record-edit','medical-record-delete'])
                <li class="{{ Request::is('medical-records*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('medical-records.index') }}">
                        <i class="menu-icon fa fa-file-medical"></i><span>السجلات الطبية</span>
                    </a>
                </li>
                @endcanany

                @canany(['visit-list','visit-create','visit-close'])
                <li class="{{ Request::is('visits*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('visits.index') }}">
                        <i class="menu-icon fa fa-notes-medical"></i><span>الزيارات</span>
                    </a>
                </li>
                @endcanany

                <div class="menu-sep"></div>
                <div class="menu-section">الدعم والتقارير</div>

                @canany(['support-list','support-edit','support-delete'])
                <li class="{{ Request::is('contact-messages*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('contact_messages.index') }}">
                        <i class="menu-icon fa fa-envelope"></i>
                        <span>رسائل اتصل بنا</span>
                    </a>
                </li>
                @endcanany

                @can('audit-log-list')
                <li class="{{ Request::is('audit-logs*') ? 'current' : '' }}">
                    <a class="waves-effect" href="{{ route('audit_logs.index') }}">
                        <i class="menu-icon fa fa-shield"></i><span>سجل النشاط</span>
                    </a>
                </li>
                @endcan

            </ul>
        </div>
    </div>
</div>

{{-- ================== TOP NAVBAR ================== --}}
<div class="fixed-navbar">
    <div class="pull-left">
        <button type="button" class="menu-mobile-button glyphicon glyphicon-menu-hamburger js__menu_mobile"></button>
        <h1 class="page-title">@yield('title')</h1>
    </div>
    <div class="pull-right">
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
        <a href="#" class="ico-item fa fa-power-off js__logout"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"></a>
    </div>
</div>

{{-- ================== CONTENT ================== --}}
<div id="wrapper">
    <div class="main-content">
        @yield('content')

        <footer class="footer">
            <ul class="list-inline">
                <li>{{ now()->year }} © {{ config('app.name', 'لوحة تحكم') }}</li>
            </ul>
        </footer>
    </div>
</div>

{{-- ================== JS ================== --}}
<script src="{{ asset('assets/scripts/jquery.min.js') }}"></script>
<script src="{{ asset('assets/scripts/modernizr.min.js') }}"></script>
<script src="{{ asset('assets/plugin/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/plugin/mCustomScrollbar/jquery.mCustomScrollbar.concat.min.js') }}"></script>
<script src="{{ asset('assets/plugin/nprogress/nprogress.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('assets/plugin/waves/waves.min.js') }}"></script>
<script src="{{ asset('assets/plugin/fullscreen/jquery.fullscreen-min.js') }}"></script>
<script src="{{ asset('assets/plugin/datatables/media/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('assets/plugin/datatables/media/js/dataTables.bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/plugin/datatables/extensions/Responsive/js/dataTables.responsive.min.js') }}"></script>
<script src="{{ asset('assets/plugin/datatables/extensions/Responsive/js/responsive.bootstrap.min.js') }}"></script>
<script src="{{ asset('assets/scripts/datatables.demo.min.js') }}"></script>
<script src="{{ asset('assets/plugin/moment/moment.js') }}"></script>
<script src="{{ asset('assets/plugin/fullcalendar/fullcalendar.min.js') }}"></script>
<script src="{{ asset('assets/scripts/fullcalendar.init.js') }}"></script>
<script src="{{ asset('assets/scripts/main.min.js') }}"></script>

<script>
jQuery(function ($) {
    // toggle submenu
    $(document).on('click', '.main-menu li.has-sub > a', function (e) {
        e.preventDefault(); e.stopImmediatePropagation();

        const $parent  = $(this).parent('li.has-sub');
        const $submenu = $parent.children('.sub-menu');

        // close others
        $parent.siblings('.has-sub.open')
            .removeClass('open active')
            .children('.sub-menu').stop().slideUp(180);

        // toggle current
        $parent.toggleClass('open active');
        $submenu.stop().slideToggle(180);
    });

    // show opened on load
    $('li.has-sub.open > .sub-menu').show();
});
</script>

{{-- سكربتات الصفحة --}}
@stack('scripts')

{{-- مودالات الصفحة (دايمًا داخل body) --}}
@stack('modals')

</body>
</html>
