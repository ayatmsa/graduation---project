@extends('layouts.dashboard_app')
@section('title','تفاصيل رسالة اتصل بنا')

@section('content')
<style>
    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        white-space: nowrap;
    }
    table th, table td {
        vertical-align: middle !important;
        text-align: center;
    }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">
        <div class="box-content">
            <h3><i class="ico fa fa-envelope-open"></i> @yield('title')</h3>
            <br>

            <a class="btn btn-default" href="{{ route('contact_messages.index') }}">
                <i class="fa fa-arrow-right"></i> رجوع
            </a>

            <br><br>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <tr>
                        <th style="width:180px">الاسم</th>
                        <td>{{ $message->name }}</td>
                    </tr>
                    <tr>
                        <th>الهاتف</th>
                        <td>{{ $message->phone ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>الإيميل</th>
                        <td>{{ $message->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>الموضوع</th>
                        <td>{{ $message->subject }}</td>
                    </tr>
                    <tr>
                        <th>الرسالة</th>
                        <td style="white-space:normal;text-align:right;">{!! nl2br(e($message->message)) !!}</td>
                    </tr>
                    <tr>
                        <th>الحالة</th>
                        <td>
                            @if($message->status === 'new')
                                <span class="badge bg-info">جديدة</span>
                            @elseif($message->status === 'in_progress')
                                <span class="badge bg-warning">قيد المعالجة</span>
                            @else
                                <span class="badge bg-success">مغلقة</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>تاريخ الإرسال</th>
                        <td>{{ $message->created_at?->format('Y-m-d H:i') }}</td>
                    </tr>
                    <tr>
                        <th>آخر معالجة بواسطة</th>
                        <td>
                            {{ $message->handler?->username ?? '-' }}
                            @if($message->handled_at)
                                <br>
                                <small class="text-muted">{{ $message->handled_at->format('Y-m-d H:i') }}</small>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>

            <hr>

            @can('support-edit')
            <form action="{{ route('contact_messages.update', encrypt($message->id)) }}" method="POST" class="update-form">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-4">
                        <label>الحالة</label>
                        <select name="status" class="form-control" required>
                            <option value="new"         {{ $message->status=='new' ? 'selected' : '' }}>جديدة</option>
                            <option value="in_progress" {{ $message->status=='in_progress' ? 'selected' : '' }}>قيد المعالجة</option>
                            <option value="closed"      {{ $message->status=='closed' ? 'selected' : '' }}>مغلقة</option>
                        </select>
                        @error('status')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-8">
                        <label>ملاحظة داخلية</label>
                        <textarea name="internal_note" class="form-control" rows="3"
                                  placeholder="اكتب ملاحظة للموظفين...">{{ old('internal_note', $message->internal_note) }}</textarea>
                        @error('internal_note')
                            <small class="text-danger">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <br>

                <button type="button" class="btn btn-primary save-btn">
                    <i class="fa fa-save"></i> حفظ التغييرات
                </button>
            </form>
            @endcan

            <br>

            @can('support-delete')
            <form action="{{ route('contact_messages.destroy', encrypt($message->id)) }}" method="POST" class="delete-form">
                @csrf
                @method('DELETE')
                <button type="button" class="btn btn-danger delete-btn" data-name="{{ $message->name }}" data-subject="{{ $message->subject }}">
                    <i class="fa fa-trash"></i> حذف الرسالة
                </button>
            </form>
            @endcan

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // حفظ التحديث
    const saveBtn = document.querySelector('.save-btn');
    if(saveBtn){
        saveBtn.addEventListener('click', function(e){
            e.preventDefault();
            const form = document.querySelector('.update-form');

            Swal.fire({
                title: 'تأكيد الحفظ',
                text: 'هل تريد حفظ التغييرات على الرسالة؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، حفظ',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#aaa',
                reverseButtons: true
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    }

    // حذف
    const deleteBtn = document.querySelector('.delete-btn');
    if(deleteBtn){
        deleteBtn.addEventListener('click', function(e){
            e.preventDefault();
            const form = document.querySelector('.delete-form');
            const name = deleteBtn.dataset.name;
            const subject = deleteBtn.dataset.subject;

            Swal.fire({
                title: 'تأكيد الحذف',
                text: `هل أنت متأكد من حذف رسالة (${name}) - (${subject})؟`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'نعم، حذف',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                reverseButtons: true
            }).then(r => { if (r.isConfirmed) form.submit(); });
        });
    }

});
</script>
@endsection
