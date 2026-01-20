@extends('layouts.dashboard_app')
@section('title','إضافة سجل طبي جديد')

@section('content')
<div class="container-fluid">
    <div class="pull-right">
        @if($patient)
            <a class="btn btn-primary" href="{{ route('patients.show', encrypt($patient->id)) }}">
                الرجوع لملف المريض
            </a>
        @else
            <a class="btn btn-primary" href="{{ route('patients.index') }}">الرجوع لقائمة المرضى</a>
        @endif
    </div>
</div>

<br><br>

<div class="row small-spacing">
    <div class="col-lg-10 col-xs-12">
        <div class="box-content card white">
            <h3 class="box-title">سجل طبي جديد</h3>
            <div class="card-content">

                <form id="medicalRecordCreateForm"
                      method="POST"
                      action="{{ route('medical-records.store') }}"
                      enctype="multipart/form-data">
                    @csrf

                    @if($patient)
                        <input type="hidden" name="patient_id" value="{{ $patient->id }}">
                    @endif

                    @if($appointment)
                        <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
                    @endif

                    <div class="form-group">
                        <label>المريض</label>
                        <input type="text" class="form-control"
                               value="{{ $patient?->full_name ?? 'لم يتم تحديد مريض' }}" disabled>
                        @error('patient_id')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    @if($appointment)
                        <div class="form-group">
                            <label>الموعد المرتبط</label>
                            <input type="text" class="form-control"
                                   value="موعد بتاريخ {{ optional($appointment->scheduled_at)->format('Y-m-d H:i') }} مع الدكتور {{ $appointment->doctor?->full_name ?? $appointment->doctor?->name }}"
                                   disabled>
                        </div>
                    @endif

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
                                        {{ old('doctor_id', $appointment->doctor->id ?? null) == $doc->id ? 'selected' : '' }}>
                                        {{ $doc->full_name ?? $doc->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('doctor_id')<span class="text-danger">{{ $message }}</span>@enderror
                        @endif
                    </div>

                    <hr>
                    <h4 class="text-primary">ملخص الحالة</h4><br>

                    <div class="form-group">
                        <label>الشكوى الرئيسية (Chief Complaint)</label>
                        <textarea name="chief_complaint" class="form-control" rows="2"
                                  placeholder="مثال: ألم في الضرس العلوي الأيمن">{{ old('chief_complaint') }}</textarea>
                        @error('chief_complaint')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>التشخيص (Diagnosis)</label>
                        <textarea name="diagnosis" class="form-control" rows="2"
                                  placeholder="مثال: تسوس عميق مع التهاب لب">{{ old('diagnosis') }}</textarea>
                        @error('diagnosis')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>خطة العلاج (Treatment Plan)</label>
                        <textarea name="treatment_plan" class="form-control" rows="2"
                                  placeholder="مثال: علاج عصب متبوع بحشوة دائمة">{{ old('treatment_plan') }}</textarea>
                        @error('treatment_plan')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>ملاحظات إضافية</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                        @error('notes')<span class="text-danger">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label>موعد الزيارة القادمة (اختياري)</label>
                        <input type="date" name="next_visit_date" class="form-control"
                               value="{{ old('next_visit_date') }}">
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
                                    <tbody></tbody>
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
                    <h4 class="text-primary">المرفقات (أشعة / صور / تقارير)</h4><br>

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
                    <button type="submit" class="btn btn-success">
                        <i class="fa fa-check-circle"></i> حفظ السجل الطبي
                    </button>

                </form>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // ✅ Confirm save
    const form = document.getElementById('medicalRecordCreateForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if(!window.Swal){ form.submit(); return; }
            Swal.fire({
                title: 'تأكيد الحفظ',
                text: 'هل تود حفظ هذا السجل الطبي؟',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'نعم، حفظ',
                cancelButtonText: 'إلغاء',
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    }

    // ✅ services JSON comes from controller
    const services = @json($servicesJson);

    let procIndex = 0;

    function recalcRow(row) {
        const amountInput   = row.querySelector('.amount-input');
        const discountInput = row.querySelector('.discount-input');
        const taxInput      = row.querySelector('.tax-input');
        const totalInput    = row.querySelector('.total-input');

        const amount   = parseFloat(amountInput && amountInput.value ? amountInput.value : '0') || 0;
        const discount = parseFloat(discountInput && discountInput.value ? discountInput.value : '0') || 0;
        const taxPct   = parseFloat(taxInput && taxInput.value ? taxInput.value : '0') || 0;

        let subtotal = amount - discount;
        if (subtotal < 0) subtotal = 0;

        const taxValue = subtotal * (taxPct / 100);
        const total    = subtotal + taxValue;

        if (totalInput) totalInput.value = total.toFixed(2);

        recalcGrandTotal();
    }

    function recalcGrandTotal() {
        let grand = 0;
        document.querySelectorAll('#procedures-table .total-input').forEach(function(inp){
            const v = parseFloat(inp.value);
            if (!isNaN(v)) grand += v;
        });

        document.getElementById('grand-total').textContent = grand.toFixed(2);
        const hidden = document.getElementById('grand-total-input');
        if (hidden) hidden.value = grand.toFixed(2);
    }

    document.getElementById('add-procedure').addEventListener('click', function () {
        const tbody = document.querySelector('#procedures-table tbody');
        const tr = document.createElement('tr');

        let serviceOptions = '<option value="">-- اختر خدمة --</option>';
        services.forEach(function(s){
            serviceOptions += '<option value="'+s.id+'" data-price="'+s.price+'">'+s.name+'</option>';
        });

        tr.innerHTML = `
            <td><input name="procedures[${procIndex}][tooth_number]" class="form-control" required></td>
            <td><input name="procedures[${procIndex}][tooth_surface]" class="form-control" placeholder="مثال: M,O,D"></td>
            <td>
                <select name="procedures[${procIndex}][service_id]" class="form-control service-select">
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
            <td>
                <input type="number" step="0.01"
                       name="procedures[${procIndex}][amount]"
                       class="form-control amount-input"
                       placeholder="0.00">
            </td>
            <td>
                <input type="number" step="0.01"
                       name="procedures[${procIndex}][discount]"
                       class="form-control discount-input"
                       value="0">
            </td>
            <td>
                <input type="number" step="0.01"
                       class="form-control tax-input"
                       value="0" placeholder="%">
            </td>
            <td>
                <input type="number" step="0.01"
                       name="procedures[${procIndex}][total]"
                       class="form-control total-input"
                       readonly value="0.00">
            </td>
            <td><input name="procedures[${procIndex}][notes]" class="form-control"></td>
            <td><button type="button" class="btn btn-sm btn-danger remove-row">&times;</button></td>
        `;

        tbody.appendChild(tr);
        procIndex++;
    });

    // mark amount touched + recalc
    document.addEventListener('input', function (e) {
        if (!e.target.closest('#procedures-table')) return;

        if (e.target.classList.contains('amount-input')) {
            e.target.dataset.touched = '1';
        }

        if (e.target.classList.contains('amount-input') ||
            e.target.classList.contains('discount-input') ||
            e.target.classList.contains('tax-input')) {
            const row = e.target.closest('tr');
            if (row) recalcRow(row);
        }
    });

    // service change => auto fill amount
    document.addEventListener('change', function (e) {
        if (!e.target.closest('#procedures-table')) return;

        if (e.target.classList.contains('service-select')) {
            const row = e.target.closest('tr');
            const selectedOpt = e.target.options[e.target.selectedIndex];
            const price = parseFloat(selectedOpt ? (selectedOpt.getAttribute('data-price') || '0') : '0') || 0;

            const amountInput = row.querySelector('.amount-input');
            const current = parseFloat(amountInput.value || '0') || 0;

            if (!amountInput.dataset.touched || current === 0) {
                amountInput.value = price.toFixed(2);
                amountInput.dataset.touched = '';
            }

            recalcRow(row);
        }
    });

    // remove row
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-row')) {
            e.target.closest('tr').remove();
            recalcGrandTotal();
        }
    });

    // attachments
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

});
</script>
@endsection
