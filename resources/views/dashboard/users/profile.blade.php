{{-- resources/views/dashboard/users/profile.blade.php --}}
@extends('layouts.dashboard_app')
@section('title', 'الملف الشخصي')

@push('head')
<style>
  .p-wrap{padding:6px 0}
  .p-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
  .p-actions{display:flex;gap:8px;flex-wrap:wrap}

  .cardx{background:#fff;border:1px solid #e9ecef;border-radius:14px;overflow:hidden;margin-bottom:12px}
  .cardx-h{padding:12px 14px;border-bottom:1px solid #eef2f7;display:flex;align-items:center;justify-content:space-between;gap:10px}
  .cardx-b{padding:14px}

  .muted{color:#64748b;font-size:12px;font-weight:700}
  .pill{display:inline-block;padding:3px 10px;border-radius:999px;border:1px solid #e9ecef;background:#f8fafc;font-weight:900;font-size:12px}
  .pill-ok{background:#eafaf0;border-color:#c9efd7;color:#10783e}
  .pill-no{background:#feeeee;border-color:#f8c9c9;color:#b91c1c}

  .profile-box{display:flex;gap:14px;align-items:center}
  .avatar{
    width:82px;height:82px;border-radius:18px;
    background:linear-gradient(135deg,#0b5db3,#2563eb);
    color:#fff;display:flex;align-items:center;justify-content:center;
    font-weight:900;font-size:22px;box-shadow:0 10px 24px rgba(37,99,235,.25);
    overflow:hidden;
  }
  .avatar img{width:100%;height:100%;object-fit:cover;display:block}
  .p-name{font-weight:900;font-size:18px;margin:0}
  .p-sub{margin-top:4px}

  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  @media(max-width:991px){ .grid2{grid-template-columns:1fr} }

  .kv{display:flex;gap:10px;margin-bottom:10px}
  .kv .k{width:140px;color:#64748b;font-weight:900}
  .kv .v{font-weight:800;color:#0f172a}

  .tabs-wrap{position:sticky;top:64px;z-index:5;background:#fff;border:1px solid #e9ecef;border-radius:12px;padding:6px}
  .nav-tabs{border-bottom:none;display:flex;gap:6px;flex-wrap:wrap;margin:0}
  .nav-tabs>li>a{border:1px solid #e9ecef;border-radius:10px;padding:8px 12px;color:#334155;font-weight:800}
  .nav-tabs>li.active>a,.nav-tabs>li>a:hover{background:#0b5db3;color:#fff;border-color:#0b5db3}

  .table-shell{border:1px solid #e9ecef;border-radius:14px;overflow:hidden}
  thead th{background:linear-gradient(0deg,#0b5db3 0%,#0b67c5 100%);color:#fff}
  table th,table td{text-align:center;vertical-align:middle!important}
  .table-responsive{overflow-x:auto;white-space:nowrap}

  .up-form{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px}
  .up-form input{min-width:240px}

  .btn{border-radius:10px}
  .help{font-size:12px;color:#6b7280;margin-top:6px;font-weight:700}
</style>
@endpush

@section('content')
<div class="container-fluid p-wrap">

  {{-- Header --}}
  <div class="p-head">
    <div>
      <h3 style="margin:0"><i class="fa fa-id-card-o"></i> @yield('title')</h3>
      <div class="muted">عرض معلومات المستخدم + بيانات الطبيب (لو موجودة)</div>
    </div>
    <div class="p-actions">
      <a class="btn btn-default" href="{{ url()->previous() }}"><i class="fa fa-arrow-right"></i> رجوع</a>
      <a class="btn btn-info" href="{{ route('users.password.change') }}"><i class="fa fa-key"></i> تغيير كلمة المرور</a>
    </div>
  </div>

  <div class="grid2">

    {{-- Left: Profile card --}}
    <div>
      <div class="cardx">
        <div class="cardx-h">
          <div style="font-weight:900"><i class="fa fa-user"></i> الحساب</div>
          <div>
            @if($user->active)
              <span class="pill pill-ok">مفعّل</span>
            @else
              <span class="pill pill-no">معطّل</span>
            @endif
          </div>
        </div>

        <div class="cardx-b">
          <div class="profile-box">
            <div class="avatar">
              @if($user->image_url)
                <img src="{{ $user->image_url }}" alt="avatar">
              @else
                {{ $user->avatar_letters ?? 'U' }}
              @endif
            </div>
            <div style="flex:1">
              <p class="p-name">{{ $user->username }}</p>
              <div class="p-sub muted">{{ $user->email }}</div>
              <div style="margin-top:8px">
                @foreach($user->getRoleNames() as $r)
                  <span class="pill" style="margin:2px 0;display:inline-block">{{ $r }}</span>
                @endforeach
              </div>
            </div>
          </div>

          {{-- Upload Image --}}
          <form action="{{ route('users.uploadPersonImage') }}" method="POST" enctype="multipart/form-data" id="upload-image-form" class="up-form">
            @csrf
            <input type="file" id="personal_image" name="personal_image" class="form-control" accept="image/*">
            <button type="submit" class="btn btn-primary">
              <i class="fa fa-upload"></i> رفع الصورة
            </button>
            @error('personal_image')
              <div class="text-danger" style="width:100%"><strong>{{ $message }}</strong></div>
            @enderror
            <div class="help" style="width:100%">يفضل صورة مربعة 1:1 وحجم أقل من 2MB.</div>
          </form>

        </div>
      </div>

      {{-- Doctor Summary Card (يظهر فقط لو عنده ملف طبيب) --}}
      @if($user->doctor)
        <div class="cardx">
          <div class="cardx-h">
            <div style="font-weight:900"><i class="fa fa-user-md"></i> ملخص الطبيب</div>
            <div>
              @if($user->doctor->active) <span class="pill pill-ok">مفعّل</span>
              @else <span class="pill pill-no">معطّل</span> @endif
            </div>
          </div>
          <div class="cardx-b">
            <div class="kv"><div class="k">الاسم</div><div class="v">{{ $user->doctor->full_name ?? '—' }}</div></div>
            <div class="kv"><div class="k">التخصص</div><div class="v">{{ $user->doctor->specialty?->name ?? '—' }}</div></div>
            <div class="kv"><div class="k">رقم الرخصة</div><div class="v">{{ $user->doctor->license_number ?? '—' }}</div></div>
            <div class="kv"><div class="k">الهاتف</div><div class="v">{{ $user->doctor->phone ?? '—' }}</div></div>
          </div>
        </div>
      @endif
    </div>

    {{-- Right: Tabs --}}
    <div>
      <div class="tabs-wrap">
        <ul class="nav nav-tabs" role="tablist">
          <li class="active"><a href="#tab-basic" role="tab" data-toggle="tab">معلومات</a></li>

          {{-- ✅ لو المستخدم طبيب نظهر تبويبات الطبيب --}}
          @if($user->doctor)
            <li><a href="#tab-doctor" role="tab" data-toggle="tab">بيانات الطبيب</a></li>
            <li><a href="#tab-appointments" role="tab" data-toggle="tab">آخر المواعيد</a></li>
          @endif
        </ul>
      </div>

      <div class="cardx" style="margin-top:12px">
        <div class="cardx-b">
          <div class="tab-content">

            {{-- Basic --}}
            <div role="tabpanel" class="tab-pane fade in active" id="tab-basic">
              <div class="kv"><div class="k">اسم المستخدم</div><div class="v">{{ $user->username }}</div></div>
              <div class="kv"><div class="k">البريد</div><div class="v">{{ $user->email }}</div></div>
              <div class="kv"><div class="k">الحالة</div>
                <div class="v">
                  @if($user->active) <span class="pill pill-ok">Active</span>
                  @else <span class="pill pill-no">Inactive</span> @endif
                </div>
              </div>
              <div class="kv"><div class="k">تاريخ الإنشاء</div><div class="v">{{ optional($user->created_at)->format('Y-m-d H:i') }}</div></div>
              @if($user->updated_at)
                <div class="kv"><div class="k">آخر تحديث</div><div class="v">{{ optional($user->updated_at)->format('Y-m-d H:i') }}</div></div>
              @endif
            </div>

            @if($user->doctor)
              {{-- Doctor --}}
              <div role="tabpanel" class="tab-pane fade" id="tab-doctor">
                <div class="kv"><div class="k">الاسم الكامل</div><div class="v">{{ $user->doctor->full_name ?? '—' }}</div></div>
                <div class="kv"><div class="k">التخصص</div><div class="v">{{ $user->doctor->specialty?->name ?? '—' }}</div></div>
                <div class="kv"><div class="k">رقم الرخصة</div><div class="v">{{ $user->doctor->license_number ?? '—' }}</div></div>
                <div class="kv"><div class="k">الهاتف</div><div class="v">{{ $user->doctor->phone ?? '—' }}</div></div>
                <div class="kv"><div class="k">الحالة</div>
                  <div class="v">
                    @if($user->doctor->active) <span class="pill pill-ok">مفعّل</span>
                    @else <span class="pill pill-no">معطّل</span> @endif
                  </div>
                </div>

                <hr>

                <div class="grid2">
                  <div class="cardx" style="margin:0">
                    <div class="cardx-h"><b>ساعات العمل</b></div>
                    <div class="cardx-b">
                      @if(($user->doctor->workingHours ?? collect())->isEmpty())
                        <div class="muted">لا توجد ساعات عمل مسجلة.</div>
                      @else
                        @foreach($user->doctor->workingHours as $wh)
                          <div class="kv" style="margin-bottom:6px">
                            <div class="k" style="width:120px">اليوم</div>
                            <div class="v">{{ $wh->day ?? '—' }} — {{ $wh->start_time ?? '—' }} → {{ $wh->end_time ?? '—' }}</div>
                          </div>
                        @endforeach
                      @endif
                    </div>
                  </div>

                  <div class="cardx" style="margin:0">
                    <div class="cardx-h"><b>الإجازات</b></div>
                    <div class="cardx-b">
                      @if(($user->doctor->dayOffs ?? collect())->isEmpty())
                        <div class="muted">لا توجد إجازات.</div>
                      @else
                        @foreach($user->doctor->dayOffs as $d)
                          <div class="kv" style="margin-bottom:6px">
                            <div class="k" style="width:120px">تاريخ</div>
                            <div class="v">{{ $d->date ?? '—' }}
                              <span class="muted">{{ $d->reason ? "— ".$d->reason : '' }}</span>
                            </div>
                          </div>
                        @endforeach
                      @endif
                    </div>
                  </div>
                </div>
              </div>

              {{-- Appointments --}}
              <div role="tabpanel" class="tab-pane fade" id="tab-appointments">
                <div class="table-shell">
                  @if(($doctorAppointments ?? collect())->isEmpty())
                    <div class="text-center text-muted" style="padding:14px">لا توجد مواعيد.</div>
                  @else
                    <div class="table-responsive">
                      <table class="table table-bordered m-0">
                        <thead>
                          <tr>
                            <th>#</th>
                            <th>المريض</th>
                            <th>الخدمة</th>
                            <th>التاريخ</th>
                            <th>الوقت</th>
                            <th>الحالة</th>
                          </tr>
                        </thead>
                        <tbody>
                          @foreach($doctorAppointments as $i => $a)
                            @php
                              $statusText = [
                                'scheduled'=>'محجوز',
                                'cancelled'=>'ملغى',
                                'completed'=>'مكتمل',
                                'no_show'=>'لم يحضر'
                              ][$a->status] ?? $a->status;
                            @endphp
                            <tr>
                              <td>{{ $i+1 }}</td>
                              <td>
                                {{ $a->patient?->full_name ?? '—' }}
                                <div class="muted">{{ $a->patient?->phone }}</div>
                              </td>
                              <td>{{ $a->service?->name ?? '—' }}</td>
                              <td>{{ optional($a->scheduled_at)->format('Y-m-d') }}</td>
                              <td>{{ optional($a->scheduled_at)->format('H:i') }}</td>
                              <td><span class="pill">{{ $statusText }}</span></td>
                            </tr>
                          @endforeach
                        </tbody>
                      </table>
                    </div>
                  @endif
                </div>
              </div>
            @endif

          </div>
        </div>
      </div>

    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('upload-image-form');
  if(!form) return;

  form.addEventListener('submit', function(e){
    e.preventDefault();
    const fileInput = form.querySelector('#personal_image');

    if (!fileInput || !fileInput.value) {
      Swal.fire('تنبيه', 'الرجاء اختيار صورة أولاً.', 'info');
      return;
    }

    Swal.fire({
      title: 'تأكيد رفع الصورة',
      text: 'هل تريد تحميل الصورة الشخصية الجديدة؟',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'نعم، تحميل',
      cancelButtonText: 'إلغاء'
    }).then(result => {
      if (result.isConfirmed) form.submit();
    });
  });
});
</script>
@endpush
