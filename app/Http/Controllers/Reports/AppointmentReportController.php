<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AppointmentReportController extends Controller
{
    
    public function __construct()
    {
        $this->middleware('permission:report-appointments', ['only' => ['csv','excel']]);
    }
        public function excel(Request $r)
    {
        $r->validate([
            'from'      => ['nullable','date'],
            'to'        => ['nullable','date'],
            'doctor_id' => ['nullable','exists:doctors,id'],
            'status'    => ['nullable','in:scheduled,completed,cancelled,no_show'],
        ]);

        $from      = $r->filled('from') ? Carbon::parse($r->from)->startOfDay() : null;
        $to        = $r->filled('to') ? Carbon::parse($r->to)->endOfDay() : null;

        $q = Appointment::with(['patient','doctor','service'])
            ->when($from && $to, fn($qq)=>$qq->whereBetween('scheduled_at', [$from,$to]))
            ->when($from && !$to, fn($qq)=>$qq->where('scheduled_at','>=',$from))
            ->when(!$from && $to, fn($qq)=>$qq->where('scheduled_at','<=',$to))
            ->when($r->doctor_id, fn($qq)=>$qq->where('doctor_id',$r->doctor_id))
            ->when($r->status, fn($qq)=>$qq->where('status',$r->status))
            ->orderBy('scheduled_at','asc');

        $rows = $q->get();

        $statusMap = [
            'scheduled'=>'محجوز',
            'completed'=>'مكتمل',
            'cancelled'=>'ملغى',
            'no_show'=>'لم يحضر'
        ];

        $filename = 'appointments_'.($from?$from->format('Ymd'):'ALL').'_to_'.($to?$to->format('Ymd'):'ALL').'.xls';

        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<table border="1" dir="rtl" style="border-collapse:collapse;font-family:Tahoma;">';
        $html .= '
            <tr style="background:#eef5ff;font-weight:bold">
                <th>رقم</th><th>التاريخ</th><th>من</th><th>إلى</th>
                <th>الحالة</th><th>المريض</th><th>الهاتف</th>
                <th>الطبيب</th><th>الخدمة</th><th>ملاحظات</th>
            </tr>';

        foreach ($rows as $a){
            $start = Carbon::parse($a->scheduled_at);
            $end = $start->copy()->addMinutes($a->duration_minutes ?? 30);

            $html .= '<tr>'.
                '<td>'.$a->id.'</td>'.
                '<td>'.$start->format('Y-m-d').'</td>'.
                '<td>'.$start->format('H:i').'</td>'.
                '<td>'.$end->format('H:i').'</td>'.
                '<td>'.$statusMap[$a->status].'</td>'.
                '<td>'.($a->patient->full_name ?? '-').'</td>'.
                '<td>'.($a->patient->phone ?? '-').'</td>'.
                '<td>'.($a->doctor->full_name ?? '-').'</td>'.
                '<td>'.($a->service->name ?? '-').'</td>'.
                '<td>'.e(preg_replace('/\s+/',' ',$a->notes ?? '')).'</td>'.
            '</tr>';
        }

        $html .= '</table></body></html>';

        return response("\xEF\xBB\xBF".$html, 200, [
            'Content-Type'=>'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition'=>'attachment; filename="'.$filename.'"'
        ]);
    }
    public function csv(Request $r)
{
    // خلّينا from/to "اختياري" ونضبطهم لاحقًا
    $r->validate([
        'from'      => ['nullable','date'],
        'to'        => ['nullable','date'],
        'doctor_id' => ['nullable','exists:doctors,id'],
        'status'    => ['nullable','in:scheduled,completed,cancelled,no_show'],
        'enc'       => ['nullable','in:utf8bom,utf16le'],
        'del'       => ['nullable','string','max:2'],
    ]);

    // افتراض: الشهر الحالي بتوقيت العيادة
    $tz   = config('app.timezone', 'Africa/Tripoli');
    $now  = Carbon::now($tz);
    $from = $r->filled('from') ? Carbon::parse($r->get('from'), $tz)->startOfDay()
                               : $now->copy()->startOfMonth();
    $to   = $r->filled('to')   ? Carbon::parse($r->get('to'), $tz)->endOfDay()
                               : $now->copy()->endOfMonth();

    $doctorId = $r->get('doctor_id');
    $status   = $r->get('status');
    $enc      = $r->get('enc', 'utf16le');  // افتراضي: utf16le
    $del      = $r->get('del', ';');        // افتراضي: ;

    $headersRow = ['رقم','التاريخ','الوقت (من)','الوقت (إلى)','الحالة','المريض','الهاتف','الطبيب','الخدمة','ملاحظات'];

    $rows = Appointment::with(['patient','doctor','service'])
        ->whereBetween('scheduled_at', [$from, $to])
        ->when($doctorId, fn($q)=>$q->where('doctor_id', $doctorId))
        ->when($status,   fn($q)=>$q->where('status', $status))
        ->orderBy('scheduled_at')
        ->get()
        ->map(function ($a) use ($tz) {
            $start = $a->scheduled_at ? Carbon::parse($a->scheduled_at, $tz) : null;
            $end   = $start ? (clone $start)->addMinutes($a->duration_minutes ?: 30) : null;

            $statusMap = [
                'scheduled' => 'محجوز',
                'completed' => 'مكتمل',
                'cancelled' => 'ملغى',
                'no_show'   => 'لم يحضر',
            ];

            return [
                $a->id,
                $start?->format('Y-m-d'),
                $start?->format('H:i'),
                $end?->format('H:i'),
                $statusMap[$a->status] ?? $a->status,
                $a->patient?->full_name ?? '-',
                $a->patient?->phone ?? '-',
                $a->doctor?->full_name ?? '-',
                $a->service?->name ?? '-',
                $a->notes ? preg_replace('/\s+/', ' ', $a->notes) : '',
            ];
        });

    $filename = 'appointments_'.$from->format('Ymd').'_to_'.$to->format('Ymd').'.csv';

    return response()->streamDownload(function () use ($headersRow, $rows, $enc, $del) {

        $writeCsvLine = function(array $fields) use ($del) {
            $tmp = fopen('php://temp', 'r+');
            fputcsv($tmp, $fields, $del);
            rewind($tmp);
            $line = stream_get_contents($tmp);
            fclose($tmp);
            if (!str_ends_with($line, "\r\n")) $line = rtrim($line, "\r\n")."\r\n";
            return $line;
        };

        if ($enc === 'utf16le') {
            echo "\xFF\xFE"; // BOM
            echo iconv('UTF-8','UTF-16LE//TRANSLIT',$writeCsvLine($headersRow));
            foreach ($rows as $row) echo iconv('UTF-8','UTF-16LE//TRANSLIT',$writeCsvLine($row));
        } else {
            echo "\xEF\xBB\xBF"; // UTF-8 BOM
            $out = fopen('php://output', 'w');
            fputcsv($out, $headersRow, $del);
            foreach ($rows as $row) fputcsv($out, $row, $del);
            fflush($out); fclose($out);
        }

    }, $filename, [
        'Content-Type'        => 'text/csv; charset='.($enc==='utf16le'?'UTF-16LE':'UTF-8'),
        'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        'Pragma'              => 'no-cache',
        'Expires'             => '0',
    ]);
}

}
