{{-- resources/views/dashboard/visits/print.blade.php --}}
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>طباعة زيارة #{{ $visit->id }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <style>
        :root{
            --border:#e5e7eb;
            --muted:#6b7280;
            --dark:#111827;
        }
        *{ box-sizing:border-box; }
        body{
            margin:0;
            font-family: "Cairo", Tahoma, Arial, sans-serif;
            background:#f6f7fb;
            color:var(--dark);
        }

        .page{
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            background:#fff;
            border:1px solid var(--border);
            border-radius:12px;
            padding:16mm 14mm;
        }

        .topbar{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            margin-bottom:16px;
        }

        .clinic{
            display:flex;
            align-items:center;
            gap:12px;
        }
        .logo{
            width:56px;height:56px;border-radius:14px;
            border:1px solid var(--border);
            display:flex;align-items:center;justify-content:center;
            overflow:hidden;
        }
        .logo img{ width:100%; height:100%; object-fit:cover; }
        .clinic h1{ margin:0; font-size:18px; font-weight:900; }
        .clinic .sub{ color:var(--muted); font-size:12px; font-weight:700; margin-top:4px; }

        .actions{ display:flex; gap:8px; }
        .btn{
            appearance:none;
            border:1px solid var(--border);
            background:#fff;
            padding:8px 10px;
            border-radius:10px;
            font-weight:900;
            cursor:pointer;
            font-size:12px;
        }
        .btn-primary{
            background:#2563eb;
            border-color:#2563eb;
            color:#fff;
        }

        .title{
            display:flex;
            align-items:center;
            justify-content:space-between;
            border:1px dashed var(--border);
            background:#f9fafb;
            padding:10px 12px;
            border-radius:12px;
            margin-bottom:12px;
        }
        .title .t{ font-size:16px; font-weight:900; margin:0; }
        .title .meta{ color:var(--muted); font-size:12px; font-weight:800; }

        .grid{
            display:grid;
            grid-template-columns: 1fr 1fr;
            gap:10px;
            margin-bottom:12px;
        }
        .card{
            border:1px solid var(--border);
            border-radius:12px;
            padding:10px 12px;
        }
        .card h3{
            margin:0 0 8px 0;
            font-size:13px;
            font-weight:900;
        }
        .kv{
            display:flex;
            gap:10px;
            margin-bottom:6px;
            font-size:12px;
        }
        .kv .k{ min-width:110px; color:var(--muted); font-weight:900; }
        .kv .v{ font-weight:900; }

        .table{
            width:100%;
            border-collapse:collapse;
            font-size:12px;
            margin-top:8px;
        }
        .table th, .table td{
            border:1px solid var(--border);
            padding:8px;
            text-align:center;
            vertical-align:middle;
        }
        .table th{
            background:#f3f4f6;
            font-weight:900;
        }

        .note{
            border:1px solid var(--border);
            background:#fcfcff;
            border-radius:12px;
            padding:10px 12px;
            margin-top:10px;
            font-size:12px;
            line-height:1.8;
        }
        .muted{ color:var(--muted); font-weight:800; }

        .photos{
            margin-top:10px;
        }
        .photos-grid{
            display:flex;
            flex-wrap:wrap;
            gap:10px;
            margin-top:8px;
        }
        .photo{
            width:160px;
            border:1px solid var(--border);
            border-radius:12px;
            padding:8px;
        }
        .photo img{
            width:100%;
            height:110px;
            object-fit:cover;
            border-radius:10px;
            display:block;
        }
        .photo .cap{
            margin-top:6px;
            font-size:11px;
            color:var(--muted);
            font-weight:800;
            line-height:1.5;
        }

        .footer{
            margin-top:14px;
            display:flex;
            justify-content:space-between;
            font-size:11px;
            color:var(--muted);
            font-weight:800;
        }

        @media print {
            body{ background:#fff; }
            .page{
                margin:0;
                border:none;
                border-radius:0;
                width:auto;
                min-height:auto;
                padding: 12mm 10mm;
            }
            .actions{ display:none !important; }
            a[href]:after{ content:""; } /* ما يطبعش روابط */
        }
    </style>
</head>

<body>
    <div class="page">

        <div class="topbar">
            <div class="clinic">
                <div class="logo">
                    <img src="{{ asset('assets/images/logo.jpg') }}" alt="logo" onerror="this.style.display='none'">
                </div>
                <div>
                    <h1>{{ config('app.name','عيادة اليقين لطب وجراحة الاسنان') }}</h1>
                    <div class="sub">تقرير زيارة / Visit Report</div>
                </div>
            </div>

            <div class="actions">
                <button class="btn" onclick="window.close()">إغلاق</button>
                <button class="btn btn-primary" onclick="window.print()">طباعة / حفظ PDF</button>
            </div>
        </div>

        <div class="title">
            <div class="t">زيارة رقم #{{ $visit->id }}</div>
            <div class="meta">تاريخ الطباعة: {{ now()->format('Y-m-d H:i') }}</div>
        </div>

        <div class="grid">
            <div class="card">
                <h3>بيانات المريض</h3>
                <div class="kv"><div class="k">الاسم</div><div class="v">{{ $visit->patient->full_name ?? '—' }}</div></div>
                <div class="kv"><div class="k">الهاتف</div><div class="v">{{ $visit->patient->phone ?? '—' }}</div></div>
                <div class="kv"><div class="k">الرقم/ID</div><div class="v">{{ $visit->patient_id }}</div></div>
            </div>

            <div class="card">
                <h3>بيانات الزيارة</h3>
                <div class="kv"><div class="k">الطبيب</div><div class="v">{{ $visit->doctor->full_name ?? '—' }}</div></div>
                <div class="kv"><div class="k">الحالة</div><div class="v">{{ $visit->status_label ?? $visit->status }}</div></div>
                <div class="kv"><div class="k">بدأت</div><div class="v">{{ optional($visit->started_at)->format('Y-m-d H:i') ?: '—' }}</div></div>
                <div class="kv"><div class="k">انتهت</div><div class="v">{{ optional($visit->ended_at)->format('Y-m-d H:i') ?: '—' }}</div></div>
            </div>
        </div>

        <div class="card">
            <h3>السجلات الطبية داخل الزيارة</h3>

            @if(($visit->medicalRecords ?? collect())->isEmpty())
                <div class="muted">لا توجد سجلات طبية لهذه الزيارة.</div>
            @else
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>النوع</th>
                            <th>الشكوى</th>
                            <th>التشخيص</th>
                            <th>الخطة</th>
                            <th>التاريخ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($visit->medicalRecords as $i => $rec)
                            <tr>
                                <td>{{ $i+1 }}</td>
                                <td>{{ $rec->record_type ?? '—' }}</td>
                                <td>{{ $rec->chief_complaint ?? '—' }}</td>
                                <td>{{ $rec->diagnosis ?? '—' }}</td>
                                <td>{{ $rec->treatment_plan ?? '—' }}</td>
                                <td>{{ optional($rec->created_at)->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="note">
            <div style="font-weight:900;margin-bottom:6px;">ملاحظات الزيارة</div>
            <div>{{ $visit->notes ?: '—' }}</div>

            @if($visit->status === 'cancelled' && $visit->cancel_reason)
                <hr style="border:none;border-top:1px solid var(--border);margin:10px 0;">
                <div style="font-weight:900;margin-bottom:6px;">سبب الإلغاء</div>
                <div>{{ $visit->cancel_reason }}</div>
            @endif
        </div>

        {{-- ✅ صور قبل/بعد --}}
        @php $photos = $visit->procedurePhotos ?? collect(); @endphp
        @if($photos->count())
            <div class="card photos">
                <h3>الصور (قبل/بعد/أشعة...)</h3>
                <div class="photos-grid">
                    @foreach($photos as $p)
                        <div class="photo">
                            <div class="muted" style="margin-bottom:6px;">
                                {{ $p->type === 'before' ? 'قبل' : ($p->type === 'after' ? 'بعد' : ($p->type === 'xray' ? 'أشعة' : ($p->type === 'report' ? 'تقرير' : 'أخرى'))) }}
                            </div>
                            <img src="{{ asset('storage/'.$p->file_path) }}" alt="photo">
                            @if($p->caption)
                                <div class="cap">{{ $p->caption }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="footer">
            <div>© {{ now()->year }} {{ config('app.name') }}</div>
            <div class="muted">ملاحظة: هذا التقرير للاستخدام الطبي الداخلي.</div>
        </div>

    </div>
</body>
</html>
