<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>سجل طبي - {{ $record->patient?->full_name }}</title>
    <style>
        body {
            font-family: "dejavu sans", sans-serif;
            direction: rtl;
            text-align: right;
            font-size: 12px;
            margin: 20px;
        }
        .header, .footer {
            width: 100%;
            text-align: center;
            margin-bottom: 10px;
        }
        .clinic-name {
            font-size: 18px;
            font-weight: bold;
        }
        .clinic-info {
            font-size: 11px;
            color: #555;
        }
        hr {
            border: none;
            border-top: 1px solid #999;
            margin: 10px 0 15px;
        }
        .section-title {
            background: #f0f0f0;
            padding: 6px 8px;
            margin-top: 15px;
            font-weight: bold;
            border-right: 4px solid #0b5db3;
            font-size: 13px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        table th, table td {
            border: 1px solid #aaa;
            padding: 4px 6px;
        }
        table.no-border th, table.no-border td {
            border: none;
            padding: 2px 4px;
        }
        .small {
            font-size: 11px;
        }
        .mt-10 { margin-top: 10px; }
        .mt-20 { margin-top: 20px; }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .signature-box {
            height: 60px;
            border: 1px dashed #999;
            margin-top: 5px;
        }

        /* إخفاء زر الطباعة في النسخة المطبوعة */
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

{{-- زر طباعة (يظهر في الشاشة فقط) --}}
<div class="no-print" style="text-align:left; margin-bottom:10px;">
    <button onclick="window.print()" style="padding:6px 12px; font-size:12px;">
        طباعة / حفظ PDF
    </button>
</div>

{{-- الهيدر (اسم العيادة + بيانات بسيطة) --}}
<div class="header">
    <div class="clinic-name">
        عيادة الأسنان النموذجية
    </div>
    <div class="clinic-info">
        طرابلس - ليبيا | هاتف: 000000000 | بريد: clinic@example.com
    </div>
    <div class="small">
        تاريخ استخراج التقرير: {{ now()->format('Y-m-d H:i') }}
    </div>
</div>

<hr>

{{-- عنوان التقرير --}}
<div class="text-center" style="margin-bottom:10px;">
    <strong>تقرير السجل الطبي للمريض</strong>
</div>

{{-- بيانات عامة عن المريض والسجل --}}
<div class="section-title">البيانات الأساسية</div>

<table class="no-border">
    <tr>
        <td style="width:50%;">
            <strong>المريض:</strong>
            {{ $record->patient?->full_name ?? '-' }}
        </td>
        <td style="width:50%;">
            <strong>رقم المريض:</strong>
            {{ $record->patient?->id ?? '-' }}
        </td>
    </tr>
    <tr>
        <td>
            <strong>الطبيب المعالج:</strong>
            {{ $record->doctor?->full_name ?? '-' }}
        </td>
        <td>
            <strong>نوع السجل:</strong>
            @php
                $typeText = [
                    'dental'      => 'سجل أسنان',
                    'consult'     => 'استشارة',
                    'follow_up'   => 'متابعة',
                    'emergency'   => 'حالة طارئة',
                ][$record->record_type] ?? $record->record_type;
            @endphp
            {{ $typeText }}
        </td>
    </tr>
    <tr>
        <td>
            <strong>تاريخ إنشاء السجل:</strong>
            {{ $record->created_at?->format('Y-m-d H:i') }}
        </td>
        <td>
            <strong>آخر تحديث:</strong>
            {{ $record->updated_at?->format('Y-m-d H:i') ?? '-' }}
        </td>
    </tr>
    <tr>
        <td>
            <strong>موعد مرتبط:</strong>
            @if($record->appointment)
                {{ optional($record->appointment->scheduled_at)->format('Y-m-d H:i') }}
                ({{ $record->appointment->service?->name ?? '-' }})
            @else
                لا يوجد
            @endif
        </td>
        <td>
            <strong>زيارة المتابعة القادمة:</strong>
            {{ $record->next_visit_date ?? 'غير محددة' }}
        </td>
    </tr>
</table>

{{-- ملخص الحالة --}}
<div class="section-title">ملخص الحالة</div>

<table>
    <tr>
        <th style="width:25%;">الشكوى الرئيسية</th>
        <td>{{ $record->chief_complaint ?: 'لا توجد بيانات مسجّلة.' }}</td>
    </tr>
    <tr>
        <th>التشخيص</th>
        <td>{{ $record->diagnosis ?: 'لا يوجد تشخيص مسجّل.' }}</td>
    </tr>
    <tr>
        <th>خطة العلاج</th>
        <td>{{ $record->treatment_plan ?: 'لا توجد خطة علاج مسجّلة.' }}</td>
    </tr>
    <tr>
        <th>ملاحظات إضافية</th>
        <td>{{ $record->notes ?: 'لا توجد ملاحظات.' }}</td>
    </tr>
</table>

{{-- جدول إجراءات الأسنان --}}
<div class="section-title">إجراءات الأسنان</div>

@if($record->procedures->isEmpty())
    <p class="small">لا توجد إجراءات أسنان مسجّلة في هذا السجل.</p>
@else
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>رقم السن</th>
                <th>السطح</th>
                <th>الخدمة / الإجراء</th>
                <th>الحالة</th>
                <th>المبلغ</th>
                <th>الخصم</th>
                <th>الإجمالي</th>
            </tr>
        </thead>
        <tbody>
        @php
            $totalAmount = 0;
            $totalDiscount = 0;
            $totalNet = 0;
        @endphp
        @foreach($record->procedures as $index => $proc)
            @php
                $statusText = [
                    'planned'      => 'مخطط',
                    'in_progress'  => 'قيد التنفيذ',
                    'done'         => 'منفّذ',
                    'cancelled'    => 'ملغى',
                ][$proc->status] ?? $proc->status;

                $amount   = $proc->amount   ?? 0;
                $discount = $proc->discount ?? 0;
                $net      = $proc->total    ?? ($amount - $discount);

                $totalAmount   += $amount;
                $totalDiscount += $discount;
                $totalNet      += $net;
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $proc->tooth_number }}</td>
                <td>{{ $proc->tooth_surface ?? '-' }}</td>
                <td>{{ $proc->service?->name ?? '-' }}</td>
                <td>{{ $statusText ?? '-' }}</td>
                <td>{{ $amount ? number_format($amount, 2) : '-' }}</td>
                <td>{{ $discount ? number_format($discount, 2) : '-' }}</td>
                <td>{{ $net ? number_format($net, 2) : '-' }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" style="text-align:left;">الإجماليات:</th>
                <th>{{ $totalAmount ? number_format($totalAmount, 2) : '-' }}</th>
                <th>{{ $totalDiscount ? number_format($totalDiscount, 2) : '-' }}</th>
                <th>{{ $totalNet ? number_format($totalNet, 2) : '-' }}</th>
            </tr>
        </tfoot>
    </table>
@endif

{{-- ملخص مالي بسيط (اختياري) --}}
@if(!$record->procedures->isEmpty())
    <div class="mt-10 small">
        <strong>ملخص مالي:</strong>
        إجمالي الإجراءات: {{ number_format($totalAmount, 2) }}
        | إجمالي الخصوم: {{ number_format($totalDiscount, 2) }}
        | صافي المستحق: {{ number_format($totalNet, 2) }}
    </div>
@endif

{{-- توقيع الطبيب وتوقيع المريض --}}
<div class="mt-20">
    <table class="no-border">
        <tr>
            <td style="width:50%;">
                <strong>توقيع الطبيب:</strong>
                <div class="signature-box"></div>
            </td>
            <td style="width:50%;">
                <strong>توقيع المريض / ولي الأمر:</strong>
                <div class="signature-box"></div>
            </td>
        </tr>
    </table>
</div>

{{-- فوتر --}}
<div class="footer mt-20 small">
    هذا السجل تم استخراجه من النظام الإلكتروني للعيادة، ولا يُعتد به إلا إذا كان مطابقاً لبيانات الملف الطبي المعتمد.
</div>

</body>
</html>
