@extends('layouts.dashboard_app')
@section('title','تعديل سجل طبي')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        @if($medicalRecord->patient)
            <a class="btn btn-primary" href="{{ route('patients.show', encrypt($medicalRecord->patient_id)) }}">
                الرجوع لملف المريض
            </a>
        @else
            <a class="btn btn-primary" href="{{ route('medical-records.index') }}">
                الرجوع لقائمة السجلات الطبية
            </a>
        @endif
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">تعديل سجل طبي</h3>
            <div class="card-content">

                <form id="medicalRecordEditForm"
                      method="POST"
                      action="{{ route('medical-records.update', encrypt($medicalRecord->id)) }}"
                      enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    {{-- مريض / موعد --}}
                    <input type="hidden" name="patient_id" value="{{ old('patient_id', $medicalRecord->patient_id) }}">

                    @if($medicalRecord->appointment)
                        <input type="hidden" name="appointment_id"
                               value="{{ old('appointment_id', $medicalRecord->appointment_id) }}">
                    @endif

                    <div class="form-group">
                        <label>المريض</label>
                        <input type="text" class="form-control"
                               value="{{ $medicalRecord->patient?->full_name ?? '-' }}" disabled>
                        @error('patient_id')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    @if($medicalRecord->appointment)
                        <div class="form-group">
                            <label>الموعد المرتبط</label>
                            <input type="text" class="form-control"
                                   value="موعد بتاريخ {{ optional($medicalRecord->appointment->scheduled_at)->format('Y-m-d H:i') }} مع الدكتور {{ $medicalRecord->appointment->doctor?->full_name ?? '-' }}"
                                   disabled>
                        </div>
                    @endif

                    {{-- الطبيب المسؤول --}}
                    <div class="form-group">
                        <label>الطبيب المسؤول <span class="text-danger">*</span></label>
                        @php $user = auth()->user(); @endphp

                        @if($user->hasRole('doctor') && $user->doctor)
                            <input type="text" class="form-control"
                                   value="{{ $user->doctor->full_name ?? $user->name }}" disabled>
                            <input type="hidden" name="doctor_id" value="{{ $user->doctor->id }}">
                        @else
                            <select name="doctor_id" class="form-control" required>
                                <option value="">-- اختر الطبيب --</option>
                                @foreach($doctors as $doc)
                                    <option value="{{ $doc->id }}"
                                        {{ old('doctor_id', $medicalRecord->doctor_id) == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name ?? $doc->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    {{-- نوع السجل --}}
                    <div class="form-group">
                        <label>نوع السجل</label>
                        @php $type = old('record_type', $medicalRecord->record_type); @endphp
                        <select name="record_type" class="form-control">
                            <option value="dental"    {{ $type == 'dental' ? 'selected' : '' }}>سجل أسنان</option>
                            <option value="consult"   {{ $type == 'consult' ? 'selected' : '' }}>استشارة</option>
                            <option value="follow_up" {{ $type == 'follow_up' ? 'selected' : '' }}>متابعة</option>
                            <option value="emergency" {{ $type == 'emergency' ? 'selected' : '' }}>حالة طارئة</option>
                        </select>
                    </div>

                    <hr>
                    <h4 class="text-primary">ملخص الحالة</h4><br>

                    <div class="form-group">
                        <label>الشكوى الرئيسية (Chief Complaint)</label>
                        <textarea name="chief_complaint" class="form-control" rows="2"
                                  placeholder="مثال: ألم في الضرس العلوي الأيمن">{{ old('chief_complaint', $medicalRecord->chief_complaint) }}</textarea>
                        @error('chief_complaint')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>التشخيص (Diagnosis)</label>
                        <textarea name="diagnosis" class="form-control" rows="2"
                                  placeholder="مثال: تسوس عميق مع التهاب لب">{{ old('diagnosis', $medicalRecord->diagnosis) }}</textarea>
                        @error('diagnosis')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>خطة العلاج (Treatment Plan)</label>
                        <textarea name="treatment_plan" class="form-control" rows="2"
                                  placeholder="مثال: علاج عصب متبوع بحشوة دائمة">{{ old('treatment_plan', $medicalRecord->treatment_plan) }}</textarea>
                        @error('treatment_plan')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>ملاحظات إضافية</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $medicalRecord->notes) }}</textarea>
                        @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>موعد الزيارة القادمة (اختياري)</label>
                        <input type="date" name="next_visit_date" class="form-control"
                               value="{{ old('next_visit_date', $medicalRecord->next_visit_date) }}">
                        @error('next_visit_date')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <hr>
                    <h4 class="text-primary">إجراءات الأسنان (Dental Procedures)</h4><br>

                    <div class="box-content card white">
                        <div class="card-content">
                            <div class="clearfix" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="add-procedure">
                                    <i class="fa fa-plus"></i> إضافة إجراء لسن
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="procedures-table">
                                    <thead>
                                        <tr>
                                            <th>رقم السن</th>
                                            <th>سطح السن</th>
                                            <th>الخدمة</th>
                                            <th>الحالة</th>
                                            <th>السعر</th>
                                            <th>الخصم</th>
                                            <th>الضريبة %</th>
                                            <th>الإجمالي</th>
                                            <th>ملاحظات</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $oldProcedures = old('procedures', null); @endphp

                                        @if($oldProcedures)
                                            @foreach($oldProcedures as $idx => $proc)
                                                <tr>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][tooth_number]"
                                                               class="form-control"
                                                               value="{{ $proc['tooth_number'] ?? '' }}" required>
                                                    </td>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][tooth_surface]"
                                                               class="form-control"
                                                               value="{{ $proc['tooth_surface'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <select name="procedures[{{ $idx }}][service_id]" class="form-control">
                                                            <option value="">-- اختر خدمة --</option>
                                                            @foreach($services as $s)
                                                                <option value="{{ $s->id }}"
                                                                    {{ (isset($proc['service_id']) && $proc['service_id'] == $s->id) ? 'selected' : '' }}>
                                                                    {{ $s->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        @php $status = $proc['status'] ?? 'done'; @endphp
                                                        <select name="procedures[{{ $idx }}][status]" class="form-control">
                                                            <option value="done"        {{ $status == 'done' ? 'selected' : '' }}>منجز</option>
                                                            <option value="planned"     {{ $status == 'planned' ? 'selected' : '' }}>مخطط</option>
                                                            <option value="in_progress" {{ $status == 'in_progress' ? 'selected' : '' }}>جارٍ</option>
                                                            <option value="cancelled"   {{ $status == 'cancelled' ? 'selected' : '' }}>ملغى</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][amount]"
                                                               class="form-control amount-input"
                                                               value="{{ $proc['amount'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][discount]"
                                                               class="form-control discount-input"
                                                               value="{{ $proc['discount'] ?? 0 }}">
                                                    </td>
                                                    {{-- ضريبة للواجهة فقط --}}
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               class="form-control tax-input"
                                                               value="{{ $proc['tax_percent'] ?? 0 }}"
                                                               placeholder="%">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][total]"
                                                               class="form-control total-input"
                                                               value="{{ $proc['total'] ?? '' }}" readonly>
                                                    </td>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][notes]"
                                                               class="form-control"
                                                               value="{{ $proc['notes'] ?? '' }}">
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-danger remove-row">&times;</button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            @foreach($medicalRecord->procedures as $idx => $proc)
                                                <tr>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][tooth_number]"
                                                               class="form-control"
                                                               value="{{ $proc->tooth_number }}" required>
                                                    </td>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][tooth_surface]"
                                                               class="form-control"
                                                               value="{{ $proc->tooth_surface }}">
                                                    </td>
                                                    <td>
                                                        <select name="procedures[{{ $idx }}][service_id]" class="form-control">
                                                            <option value="">-- اختر خدمة --</option>
                                                            @foreach($services as $s)
                                                                <option value="{{ $s->id }}"
                                                                    {{ $proc->service_id == $s->id ? 'selected' : '' }}>
                                                                    {{ $s->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select name="procedures[{{ $idx }}][status]" class="form-control">
                                                            <option value="done"        {{ $proc->status == 'done' ? 'selected' : '' }}>منجز</option>
                                                            <option value="planned"     {{ $proc->status == 'planned' ? 'selected' : '' }}>مخطط</option>
                                                            <option value="in_progress" {{ $proc->status == 'in_progress' ? 'selected' : '' }}>جارٍ</option>
                                                            <option value="cancelled"   {{ $proc->status == 'cancelled' ? 'selected' : '' }}>ملغى</option>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][amount]"
                                                               class="form-control amount-input"
                                                               value="{{ $proc->amount }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][discount]"
                                                               class="form-control discount-input"
                                                               value="{{ $proc->discount }}">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               class="form-control tax-input"
                                                               value="0" placeholder="%">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="0.01"
                                                               name="procedures[{{ $idx }}][total]"
                                                               class="form-control total-input"
                                                               value="{{ $proc->total }}"
                                                               readonly>
                                                    </td>
                                                    <td>
                                                        <input name="procedures[{{ $idx }}][notes]"
                                                               class="form-control"
                                                               value="{{ $proc->notes }}">
                                                    </td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-danger remove-row">&times;</button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="7" class="text-right">الإجمالي الكلي</th>
                                            <th>
                                                <span id="grand-total">0.00</span>
                                                <input type="hidden" name="grand_total" id="grand-total-input" value="0">
                                            </th>
                                            <th colspan="2"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            @error('procedures.*.tooth_number')<span class="text-danger">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary">المرفقات الحالية</h4><br>

                    <div class="box-content card white">
                        <div class="card-content">
                            @if($medicalRecord->attachments->isEmpty())
                                <p class="text-muted">لا توجد مرفقات لهذا السجل.</p>
                            @else
                                <ul>
                                    @foreach($medicalRecord->attachments as $att)
                                        <li style="margin-bottom:5px;">
                                            <strong>
                                                @switch($att->type)
                                                    @case('xray') أشعة @break
                                                    @case('photo') صورة @break
                                                    @case('report') تقرير @break
                                                    @case('lab') تحاليل @break
                                                    @default أخرى
                                                @endswitch
                                            :</strong>
                                            <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank">
                                                {{ $att->original_name ?? 'عرض الملف' }}
                                            </a>
                                            @if($att->notes) - {{ $att->notes }} @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    <hr>
                    <h4 class="text-primary">إضافة مرفقات جديدة</h4><br>

                    <div class="box-content card white">
                        <div class="card-content">
                            <div class="clearfix" style="margin-bottom:10px;">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="add-attachment">
                                    <i class="fa fa-paperclip"></i> إضافة مرفق
                                </button>
                            </div>
                            <div id="attachments-wrapper"></div>
                        </div>
                    </div>

                    <br>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> حفظ التعديلات
                    </button>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('medicalRecordEditForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: 'تأكيد التعديل',
                text: 'هل تود حفظ التعديلات على هذا السجل الطبي؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، حفظ',
                cancelButtonText: 'إلغاء',
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    }

    const services = @json($services->map(fn($s) => ['id' => $s->id, 'name' => $s->name]));

    let procIndex = 0;
    @if(old('procedures'))
        procIndex = {{ count(old('procedures')) }};
    @else
        procIndex = {{ $medicalRecord->procedures->count() }};
    @endif

    function recalcRow(row) {
        const amountInput   = row.querySelector('.amount-input');
        const discountInput = row.querySelector('.discount-input');
        const taxInput      = row.querySelector('.tax-input');
        const totalInput    = row.querySelector('.total-input');

        const amount   = parseFloat(amountInput?.value)   || 0;
        const discount = parseFloat(discountInput?.value) || 0;
        const taxPct   = parseFloat(taxInput?.value)      || 0;

        let subtotal = amount - discount;
        if (subtotal < 0) subtotal = 0;

        const taxValue = subtotal * (taxPct / 100);
        const total    = subtotal + taxValue;

        if (totalInput) {
            totalInput.value = total.toFixed(2);
        }

        recalcGrandTotal();
    }

    function recalcGrandTotal() {
        let grand = 0;
        document.querySelectorAll('#procedures-table .total-input').forEach(inp => {
            const v = parseFloat(inp.value);
            if (!isNaN(v)) grand += v;
        });

        document.getElementById('grand-total').textContent = grand.toFixed(2);
        const hidden = document.getElementById('grand-total-input');
        if (hidden) hidden.value = grand.toFixed(2);
    }

    // اربط على الصفوف الموجودة أولاً
    document.querySelectorAll('#procedures-table tbody tr').forEach(tr => {
        recalcRow(tr);
    });

    // إضافة صف جديد
    document.getElementById('add-procedure').addEventListener('click', function () {
        const tbody = document.querySelector('#procedures-table tbody');
        const tr = document.createElement('tr');

        let serviceOptions = '<option value="">-- اختر خدمة --</option>';
        services.forEach(s => {
            serviceOptions += `<option value="${s.id}">${s.name}</option>`;
        });

        tr.innerHTML = `
            <td><input name="procedures[${procIndex}][tooth_number]" class="form-control" required></td>
            <td><input name="procedures[${procIndex}][tooth_surface]" class="form-control" placeholder="مثال: M,O,D"></td>
            <td>
                <select name="procedures[${procIndex}][service_id]" class="form-control">
                    ${serviceOptions}
                </select>
            </td>
            <td>
                <select name="procedures[${procIndex}][status]" class="form-control">
                    <option value="done">منجز</option>
                    <option value="planned">مخطط</option>
                    <option value="in_progress">جارٍ</option>
                    <option value="cancelled">ملغى</option>
                </select>
            </td>
            <td><input type="number" step="0.01" name="procedures[${procIndex}][amount]" class="form-control amount-input"></td>
            <td><input type="number" step="0.01" name="procedures[${procIndex}][discount]" class="form-control discount-input" value="0"></td>
            <td><input type="number" step="0.01" class="form-control tax-input" value="0" placeholder="%"></td>
            <td><input type="number" step="0.01" name="procedures[${procIndex}][total]" class="form-control total-input" readonly></td>
            <td><input name="procedures[${procIndex}][notes]" class="form-control"></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-row">&times;</button></td>
        `;
        tbody.appendChild(tr);
        procIndex++;
    });

    // Event delegation للحساب
    document.addEventListener('input', function (e) {
        if (!e.target.closest('#procedures-table')) return;

        if (e.target.classList.contains('amount-input') ||
            e.target.classList.contains('discount-input') ||
            e.target.classList.contains('tax-input')) {

            const row = e.target.closest('tr');
            if (row) recalcRow(row);
        }
    });

    // حذف صف
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-row')) {
            e.target.closest('tr').remove();
            recalcGrandTotal();
        }
    });

    // المرفقات الجديدة
    let attIndex = 0;
    document.getElementById('add-attachment').addEventListener('click', function () {
        const wrap = document.getElementById('attachments-wrapper');
        const div = document.createElement('div');
        div.classList.add('border', 'p-2', 'mb-2');
        div.innerHTML = `
            <div class="row" style="margin-bottom:5px;">
                <div class="col-md-4">
                    <label>الملف</label>
                    <input type="file" name="attachments[${attIndex}][file]" class="form-control">
                </div>
                <div class="col-md-3">
                    <label>النوع</label>
                    <select name="attachments[${attIndex}][type]" class="form-control">
                        <option value="xray">أشعة</option>
                        <option value="photo">صورة</option>
                        <option value="report">تقرير</option>
                        <option value="lab">تحاليل</option>
                        <option value="other">أخرى</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>ملاحظات</label>
                    <input type="text" name="attachments[${attIndex}][notes]" class="form-control">
                </div>
                <div class="col-md-1" style="margin-top:22px;">
                    <button type="button" class="btn btn-sm btn-danger remove-attachment">&times;</button>
                </div>
            </div>
        `;
        wrap.appendChild(div);
        attIndex++;
    });

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-attachment')) {
            e.target.closest('.border').remove();
        }
    });

    // احسب الإجمالي أول ما تفتح الصفحة
    recalcGrandTotal();
});
</script>
@endsection
