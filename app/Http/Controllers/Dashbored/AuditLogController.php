<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use jeremykenedy\LaravelLogger\App\Models\Activity;
use RealRashid\SweetAlert\Facades\Alert;
use Throwable;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        try {
            $q = Activity::query();

            // فلترة نص (description / route / ip / userAgent)
            if ($r->filled('q')) {
                $term = trim($r->q);
                $q->where(function ($qq) use ($term) {
                    $qq->where('description', 'like', "%{$term}%")
                       ->orWhere('route', 'like', "%{$term}%")
                       ->orWhere('ipAddress', 'like', "%{$term}%")
                       ->orWhere('userAgent', 'like', "%{$term}%");
                });
            }

            // فلترة method
            if ($r->filled('methodType')) {
                $q->where('methodType', $r->methodType);
            }

            // فلترة userId
            if ($r->filled('userId')) {
                $q->where('userId', (int)$r->userId);
            }

            // فلترة تاريخ (من - إلى)
            if ($r->filled('from')) {
                $q->whereDate('created_at', '>=', $r->from);
            }
            if ($r->filled('to')) {
                $q->whereDate('created_at', '<=', $r->to);
            }

            // Soft deleted؟
            if ($r->boolean('trashed')) {
                $q->onlyTrashed();
            }

            $logs = $q->latest('id')->paginate(25)->withQueryString();

            return view('dashboard.audit_logs.index', compact('logs'));

        } catch (Throwable $e) {
            report($e);
            Alert::warning('تعذّر تحميل سجل النشاط: '.$e->getMessage());
            return back();
        }
    }
}
