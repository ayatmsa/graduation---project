<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class DashboradController extends Controller
{
    public function index(Request $request)
    {
        try {
            ActivityLogger::activity('عرض لوحة التحكم');

            $from = $request->get('from') ?: now()->startOfMonth()->toDateString();
            $to   = $request->get('to')   ?: now()->toDateString();

            // ✅ sanitize filters (treat "null" and "" as null)
            $doctorId  = $request->get('doctor_id');
            $serviceId = $request->get('service_id');

            $doctorId  = ($doctorId === 'null' || $doctorId === '') ? null : $doctorId;
            $serviceId = ($serviceId === 'null' || $serviceId === '') ? null : $serviceId;

            $fromDT = Carbon::parse($from)->startOfDay();
            $toDT   = Carbon::parse($to)->endOfDay();

            $appointmentsQ = Appointment::query()
                ->whereBetween('scheduled_at', [$fromDT, $toDT])
                ->when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))
                ->when($serviceId, fn($q) => $q->where('service_id', $serviceId));

            $totalAppointments = (clone $appointmentsQ)->count();

            $completed = (clone $appointmentsQ)->where('status', 'completed')->count();
            $cancelled = (clone $appointmentsQ)->where('status', 'cancelled')->count();
            $noShow    = (clone $appointmentsQ)->where('status', 'no_show')->count();
            $scheduled = (clone $appointmentsQ)->where('status', 'scheduled')->count();

            $attendanceRate    = $totalAppointments > 0 ? round(($completed / $totalAppointments) * 100, 1) : 0;
            $cancellationRate  = $totalAppointments > 0 ? round(($cancelled / $totalAppointments) * 100, 1) : 0;
            $noShowRate        = $totalAppointments > 0 ? round(($noShow / $totalAppointments) * 100, 1) : 0;

            $newPatients = Patient::query()
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to)
                ->count();

            $topService = (clone $appointmentsQ)
                ->whereNotNull('service_id')
                ->select('service_id', DB::raw('COUNT(*) as total'))
                ->groupBy('service_id')
                ->orderByDesc('total')
                ->with('service')
                ->first();

            $topDoctor = (clone $appointmentsQ)
                ->select('doctor_id', DB::raw('COUNT(*) as total'))
                ->groupBy('doctor_id')
                ->orderByDesc('total')
                ->with('doctor')
                ->first();

            $doctors  = Doctor::where('active', 1)->orderBy('full_name')->get();
            $services = Service::where('active', 1)->orderBy('name')->get();

            $todayAppointments = Appointment::with(['doctor','patient','service'])
                ->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
                ->orderBy('scheduled_at')
                ->limit(8)
                ->get();

            $todayStart = now()->startOfDay();
            $todayEnd   = now()->endOfDay();

            $todayCount = Appointment::query()
                ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
                ->count();

            $noShowTodayCount = Appointment::query()
                ->whereBetween('scheduled_at', [$todayStart, $todayEnd])
                ->where('status', 'no_show')
                ->count();

            $newMessagesCount = ContactMessage::query()
                ->where('status', 'new')
                ->count();

            return view('dashboard.home', compact(
                'from','to','doctorId','serviceId',
                'totalAppointments','newPatients',
                'scheduled','completed','cancelled','noShow',
                'attendanceRate','cancellationRate','noShowRate',
                'topService','topDoctor',
                'doctors','services',
                'todayAppointments',
                'todayCount','noShowTodayCount','newMessagesCount'
            ));

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity('فشل عرض لوحة التحكم');
            return back();
        }
    }

    public function analytics(Request $request)
    {
        $from = $request->get('from') ?: now()->startOfMonth()->toDateString();
        $to   = $request->get('to')   ?: now()->toDateString();

        // ✅ sanitize filters here too
        $doctorId  = $request->get('doctor_id');
        $serviceId = $request->get('service_id');

        $doctorId  = ($doctorId === 'null' || $doctorId === '') ? null : $doctorId;
        $serviceId = ($serviceId === 'null' || $serviceId === '') ? null : $serviceId;

        $fromDT = Carbon::parse($from)->startOfDay();
        $toDT   = Carbon::parse($to)->endOfDay();

        $base = Appointment::query()
            ->whereBetween('scheduled_at', [$fromDT, $toDT])
            ->when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))
            ->when($serviceId, fn($q) => $q->where('service_id', $serviceId));

        $daily = (clone $base)
            ->select(DB::raw('DATE(scheduled_at) as d'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('DATE(scheduled_at)'))
            ->orderBy('d')
            ->get();

        $topServices = (clone $base)
            ->whereNotNull('service_id')
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->select('services.name as name', DB::raw('COUNT(*) as total'))
            ->groupBy('services.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $doctorActivity = (clone $base)
            ->join('doctors', 'appointments.doctor_id', '=', 'doctors.id')
            ->select('doctors.full_name as full_name', DB::raw('COUNT(*) as total'))
            ->groupBy('doctors.full_name')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $statusCounts = (clone $base)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        $statusMap = [
            'scheduled'  => 'محجوز',
            'cancelled'  => 'ملغى',
            'completed'  => 'مكتمل',
            'no_show'    => 'لم يحضر',
        ];

        $statusLabels = $statusCounts->pluck('status')->map(fn($s) => $statusMap[$s] ?? $s);
        $statusData   = $statusCounts->pluck('total');

        return response()->json([
            'daily' => [
                'labels' => $daily->pluck('d'),
                'data'   => $daily->pluck('total'),
            ],
            'top_services' => [
                'labels' => $topServices->pluck('name'),
                'data'   => $topServices->pluck('total'),
            ],
            'doctor_activity' => [
                'labels' => $doctorActivity->pluck('full_name'),
                'data'   => $doctorActivity->pluck('total'),
            ],
            'status' => [
                'labels' => $statusLabels,
                'data'   => $statusData,
            ],
        ]);
    }
}
