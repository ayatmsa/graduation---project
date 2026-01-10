@extends('layouts.dashboard_app')
@section('title', 'تعديل بيانات صلاحية')

@push('head')
<style>
  .boxx{background:#fff;border:1px solid #e9ecef;border-radius:14px;padding:16px}
  .headx{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px}
  .muted{color:#64748b;font-size:12px;font-weight:700}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
  @media(max-width:991px){.grid2{grid-template-columns:1fr}}
  .perm-wrap{border:1px solid #e9ecef;border-radius:12px;overflow:hidden;margin-top:12px}
  .perm-top{padding:10px 12px;border-bottom:1px solid #eef2f7;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
  .perm-body{padding:10px 12px;max-height:420px;overflow:auto}
  .perm-item{display:flex;align-items:flex-start;gap:10px;padding:8px 10px;border:1px solid #eef2f7;border-radius:10px;margin-bottom:8px}
  .perm-item:hover{background:#f8fafc}
  .pill{display:inline-block;padding:2px 10px;border-radius:999px;border:1px solid #e9ecef;background:#f8fafc;font-weight:900;font-size:12px}
  .btn{border-radius:10px}
  .perm-en{font-weight:900}
  .perm-ar{display:block;color:#64748b;font-size:12px;margin-top:2px}
</style>
@endpush

@section('content')
<div class="container-fluid">

  <div class="headx">
    <div>
      <h3 style="margin:0"><i class="fa fa-pencil"></i> @yield('title')</h3>
      <div class="muted">عدّلي الاسم أو الأذونات ببحث عربي أو إنجليزي</div>
    </div>
    <div>
      <a class="btn btn-default" href="{{ route('roles.index') }}"><i class="fa fa-arrow-right"></i> الرجوع</a>
    </div>
  </div>

  <div class="boxx">
    <form method="POST" action="{{ route('roles.update', encrypt($role->id)) }}" id="roleForm">
      @csrf
      @method('PUT')

      <div class="grid2">
        <div>
          <label style="font-weight:800">اسم الصلاحية (Role Name)</label>
          <input type="text" class="form-control" name="name" value="{{ old('name', $role->name) }}" placeholder="الاسم">
          @error('name')<div class="text-danger"><strong>{{ $message }}</strong></div>@enderror
        </div>

        <div>
          <label style="font-weight:800">بحث في الأذونات (عربي/إنجليزي)</label>
          <input id="permSearch" type="text" class="form-control" placeholder="مثال: زيارة / مريض / visit / patient ...">
          <div class="muted" style="margin-top:6px">فلتر داخل الصفحة فقط.</div>
        </div>
      </div>

      <div class="perm-wrap">
        <div class="perm-top">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            <b>الأذونات</b>
            <span class="pill" id="permCount">0 محددة</span>
          </div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" class="btn btn-default btn-sm" id="selectAllPerms">
              <i class="fa fa-check-square-o"></i> تحديد الكل
            </button>
            <button type="button" class="btn btn-default btn-sm" id="clearAllPerms">
              <i class="fa fa-square-o"></i> إلغاء الكل
            </button>
          </div>
        </div>

        <div class="perm-body" id="permList">
          @foreach($permission as $p)
            @php
              $ar = __('permissions.'.$p->name);
              $arText = ($ar !== 'permissions.'.$p->name) ? $ar : '';
              $searchText = strtolower(trim($p->name.' '.$arText));
              $isChecked = in_array($p->id, $rolePermissions);
            @endphp

            <label class="perm-item perm-row" data-text="{{ $searchText }}">
              <input type="checkbox"
                     name="permission[]"
                     value="{{ $p->id }}"
                     {{ $isChecked ? 'checked' : '' }}>
              <div>
                <span class="perm-en">{{ $p->name }}</span>
                @if($arText)
                  <span class="perm-ar">{{ $arText }}</span>
                @endif
              </div>
            </label>
          @endforeach

          @error('permission')<div class="text-danger"><strong>{{ $message }}</strong></div>@enderror
        </div>
      </div>

      <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary">
          <i class="fa fa-check"></i> حفظ التعديلات
        </button>
        <a class="btn btn-default" href="{{ route('roles.index') }}">إلغاء</a>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  const search = document.getElementById('permSearch');
  const rows   = Array.from(document.querySelectorAll('.perm-row'));
  const count  = document.getElementById('permCount');

  function updateCount(){
    const checked = document.querySelectorAll('input[name="permission[]"]:checked').length;
    count.textContent = checked + ' محددة';
  }

  function applyFilter(){
    const q = (search.value || '').toLowerCase().trim();
    rows.forEach(r => {
      const t = (r.getAttribute('data-text') || '');
      r.style.display = (!q || t.includes(q)) ? '' : 'none';
    });
  }

  document.getElementById('selectAllPerms').addEventListener('click', () => {
    document.querySelectorAll('input[name="permission[]"]').forEach(cb => cb.checked = true);
    updateCount();
  });

  document.getElementById('clearAllPerms').addEventListener('click', () => {
    document.querySelectorAll('input[name="permission[]"]').forEach(cb => cb.checked = false);
    updateCount();
  });

  document.addEventListener('change', (e) => {
    if(e.target && e.target.name === 'permission[]') updateCount();
  });

  search.addEventListener('input', applyFilter);

  updateCount();
})();
</script>
@endpush
