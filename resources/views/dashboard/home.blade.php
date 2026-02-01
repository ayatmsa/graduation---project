@extends('layouts.dashboard_app')
@section('title','لوحة التحكم')

@section('content')
<style>
    .kpi-grid{
        display:grid;
        grid-template-columns: repeat(9, minmax(0, 1fr)); /* ✅ was 6 */
        gap:12px;
        margin-bottom:14px;
    }
    @media (max-width:1200px){ .kpi-grid{ grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width:768px){ .kpi-grid{ grid-template-columns: repeat(2, minmax(0, 1fr)); } }

    .kpi-card{
        background:#fff;
        border-radius:14px;
        border:1px solid #eef0f4;
        padding:12px;
        box-shadow:0 6px 18px rgba(0,0,0,.04);
        min-height:92px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:10px;
    }
    .kpi-title{ font-size:13px; color:#6b7280; font-weight:800; margin:0 0 6px; }
    .kpi-val{ font-size:22px; font-weight:900; margin:0; }
    .kpi-sub{ font-size:12px; color:#9aa3af; margin-top:2px; font-weight:700; }
    .kpi-ico{
        width:46px;height:46px;border-radius:14px;
        display:flex;align-items:center;justify-content:center;
        background:#f3f8ff;border:1px solid #e8f2ff;
        font-size:18px;
    }

    .filters{
        background:#fff;
        border-radius:14px;
        border:1px solid #eef0f4;
        padding:12px;
        box-shadow:0 6px 18px rgba(0,0,0,.04);
        margin-bottom:14px;
    }
    .filters-row{
        display:flex;
        flex-wrap:wrap;
        gap:10px;
        align-items:end;
    }
    .filters .form-control{ min-width: 180px; }
    .filters label{ font-weight:900; font-size:12px; color:#6b7280; margin-bottom:6px; display:block; }

    .charts-grid{
        display:grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap:12px;
        margin-top:12px;
    }
    @media (max-width:991px){ .charts-grid{ grid-template-columns: 1fr; } }

    .chart-card{
        background:#fff;
        border-radius:14px;
        border:1px solid #eef0f4;
        padding:12px 12px 8px;
        box-shadow:0 6px 18px rgba(0,0,0,.04);
    }
    .chart-title{
        display:flex;align-items:center;justify-content:space-between;
        margin-bottom:8px;
    }
    .chart-title h4{
        margin:0;
        font-size:14px;
        font-weight:900;
        color:#111827;
    }
    .chart-hint{ color:#9aa3af; font-size:12px; font-weight:800; }

    .chart-wrap{ position:relative; min-height:260px; }
    .chart-wrap canvas{ width:100% !important; height:260px !important; }

    .loading-cover{
        display:none;
        position:absolute;
        inset:0;
        background:rgba(255,255,255,.7);
        border-radius:14px;
        align-items:center;
        justify-content:center;
        font-weight:900;
        color:#374151;
        z-index:5;
    }

    .today-card{
        background:#fff;border:1px solid #eef0f4;border-radius:14px;
        padding:12px; box-shadow:0 6px 18px rgba(0,0,0,.04);
        margin-top:12px;
    }
    .table-responsive { display:block; width:100%; overflow-x:auto; white-space:nowrap; }
    table th, table td { vertical-align: middle !important; text-align:center; }
</style>

<div class="row small-spacing">
    <div class="col-xs-12">

        {{-- Filters --}}
        <div class="filters">
            <form method="GET" action="{{ route('home') }}">
                <div class="filters-row">
                    <div>
                        <label>من</label>
                        <input type="date" name="from" class="form-control" value="{{ $from }}">
                    </div>

                    <div>
                        <label>إلى</label>
                        <input type="date" name="to" class="form-control" value="{{ $to }}">
                    </div>

                    <div>
                        <label>الطبيب</label>
                        <select name="doctor_id" class="form-control">
                            <option value="">كل الأطباء</option>
                            @foreach($doctors as $d)
                                <option value="{{ $d->id }}" {{ (string)$doctorId === (string)$d->id ? 'selected' : '' }}>
                                    {{ $d->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label>الخدمة</label>
                        <select name="service_id" class="form-control">
                            <option value="">كل الخدمات</option>
                            @foreach($services as $s)
                                <option value="{{ $s->id }}" {{ (string)$serviceId === (string)$s->id ? 'selected' : '' }}>
                                    {{ $s->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button class="btn btn-primary" type="submit">
                            <i class="fa fa-filter"></i> تطبيق
                        </button>
                        <a class="btn btn-default" href="{{ route('home') }}">
                            <i class="fa fa-refresh"></i> إعادة
                        </a>
                    </div>
                </div>
            </form>
        </div>

        {{-- KPI --}}
        <div class="kpi-grid">

            {{-- ✅ NEW: Today Count --}}
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">مواعيد اليوم</div>
                    <div class="kpi-val">{{ $todayCount ?? 0 }}</div>
                    <div class="kpi-sub">Today</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-calendar"></i></div>
            </div>

            {{-- ✅ NEW: No show today --}}
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">لم يحضر اليوم</div>
                    <div class="kpi-val">{{ $noShowTodayCount ?? 0 }}</div>
                    <div class="kpi-sub">No-show</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-user-times"></i></div>
            </div>

            {{-- ✅ NEW: New messages --}}
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">رسائل جديدة</div>
                    <div class="kpi-val">{{ $newMessagesCount ?? 0 }}</div>
                    <div class="kpi-sub">Support</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-envelope"></i></div>
            </div>

            {{-- existing cards --}}
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">مرضى جدد</div>
                    <div class="kpi-val">{{ $newPatients }}</div>
                    <div class="kpi-sub">ضمن الفترة</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-user-plus"></i></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-title">إجمالي المواعيد</div>
                    <div class="kpi-val">{{ $totalAppointments }}</div>
                    <div class="kpi-sub">ضمن الفترة</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-calendar"></i></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-title">محجوز</div>
                    <div class="kpi-val">{{ $scheduled }}</div>
                    <div class="kpi-sub">scheduled</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-clock-o"></i></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-title">مكتمل</div>
                    <div class="kpi-val">{{ $completed }}</div>
                    <div class="kpi-sub">completed</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-check"></i></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-title">ملغى</div>
                    <div class="kpi-val">{{ $cancelled }}</div>
                    <div class="kpi-sub">cancelled</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-times"></i></div>
            </div>

            <div class="kpi-card">
                <div>
                    <div class="kpi-title">لم يحضر</div>
                    <div class="kpi-val">{{ $noShow }}</div>
                    <div class="kpi-sub">no_show</div>
                </div>
                <div class="kpi-ico"><i class="fa fa-user-times"></i></div>
            </div>
        </div>

        {{-- Rates --}}
        <div class="box-content" style="background:#fff;border:1px solid #eef0f4;border-radius:14px;box-shadow:0 6px 18px rgba(0,0,0,.04);">
            <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;">
                <div>
                    <strong>نسبة الحضور:</strong>
                    <span class="badge bg-success">{{ $attendanceRate }}%</span>
                </div>
                <div>
                    <strong>نسبة الإلغاء:</strong>
                    <span class="badge bg-danger">{{ $cancellationRate }}%</span>
                </div>
                <div>
                    <strong>نسبة عدم الحضور:</strong>
                    <span class="badge bg-warning">{{ $noShowRate }}%</span>
                </div>

                <div>
                    <strong>أكثر خدمة:</strong>
                    @if($topService && $topService->service)
                        <span class="badge bg-primary">{{ $topService->service->name }}</span>
                        <span class="text-muted">({{ $topService->total }})</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </div>

                <div>
                    <strong>أكثر طبيب:</strong>
                    @if($topDoctor && $topDoctor->doctor)
                        <span class="badge bg-info">{{ $topDoctor->doctor->full_name }}</span>
                        <span class="text-muted">({{ $topDoctor->total }})</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Charts --}}
        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title">
                    <h4><i class="fa fa-area-chart"></i> المواعيد حسب الأيام</h4>
                    <div class="chart-hint">Daily</div>
                </div>
                <div class="chart-wrap">
                    <div class="loading-cover" id="loadingDaily">جاري التحميل...</div>
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-title">
                    <h4><i class="fa fa-medkit"></i> أكثر الخدمات طلبًا</h4>
                    <div class="chart-hint">Top 8</div>
                </div>
                <div class="chart-wrap">
                    <div class="loading-cover" id="loadingServices">جاري التحميل...</div>
                    <canvas id="servicesChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-title">
                    <h4><i class="fa fa-user-md"></i> نشاط الأطباء</h4>
                    <div class="chart-hint">Top 8</div>
                </div>
                <div class="chart-wrap">
                    <div class="loading-cover" id="loadingDoctors">جاري التحميل...</div>
                    <canvas id="doctorsChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <div class="chart-title">
                    <h4><i class="fa fa-pie-chart"></i> توزيع الحالات</h4>
                    <div class="chart-hint">Status</div>
                </div>
                <div class="chart-wrap">
                    <div class="loading-cover" id="loadingStatus">جاري التحميل...</div>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        {{-- Today appointments (optional) --}}
        <div class="today-card">
            <h4 style="margin:0 0 10px;font-weight:900;">
                <i class="fa fa-calendar-day"></i> مواعيد اليوم (أحدث 8)
            </h4>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>#</th>
                            <th>الوقت</th>
                            <th>الطبيب</th>
                            <th>المريض</th>
                            <th>الخدمة</th>
                            <th>الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($todayAppointments as $idx => $a)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td>{{ $a->scheduled_at?->format('H:i') }}</td>
                            <td>{{ $a->doctor?->full_name ?? '-' }}</td>
                            <td>{{ $a->patient?->full_name ?? '-' }}</td>
                            <td>{{ $a->service?->name ?? '-' }}</td>
                            <td>
                                @if($a->status === 'scheduled') <span class="badge bg-info">محجوز</span>
                                @elseif($a->status === 'completed') <span class="badge bg-success">مكتمل</span>
                                @elseif($a->status === 'cancelled') <span class="badge bg-danger">ملغى</span>
                                @else <span class="badge bg-warning">لم يحضر</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">لا توجد مواعيد اليوم.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
(function(){
    // ✅ Build params safely (avoid "null")
    const params = new URLSearchParams();
    params.set('from', @json($from));
    params.set('to', @json($to));

    const doctorId  = @json($doctorId);
    const serviceId = @json($serviceId);

    if (doctorId)  params.set('doctor_id', doctorId);
    if (serviceId) params.set('service_id', serviceId);

    const url = `{{ route('analytics') }}?` + params.toString();

    let dailyChart, servicesChart, doctorsChart, statusChart;

    function showLoading(id, on){
        const el = document.getElementById(id);
        if(!el) return;
        el.style.display = on ? 'flex' : 'none';
    }

    async function loadAnalytics(){
        showLoading('loadingDaily', true);
        showLoading('loadingServices', true);
        showLoading('loadingDoctors', true);
        showLoading('loadingStatus', true);

        const res = await fetch(url, { headers: { 'Accept': 'application/json' }});

        // ✅ Debug: status + content-type checks
        if (!res.ok) {
            const t = await res.text();
            console.error('Analytics failed:', res.status, t);
            throw new Error('Analytics request failed');
        }

        const ct = res.headers.get('content-type') || '';
        if (!ct.includes('application/json')) {
            const t = await res.text();
            console.error('Expected JSON, got:', ct, t);
            throw new Error('Non-JSON response');
        }

        const data = await res.json();

        if(dailyChart) dailyChart.destroy();
        if(servicesChart) servicesChart.destroy();
        if(doctorsChart) doctorsChart.destroy();
        if(statusChart) statusChart.destroy();

        const dailyEl   = document.getElementById('dailyChart');
        const servEl    = document.getElementById('servicesChart');
        const docEl     = document.getElementById('doctorsChart');
        const statusEl  = document.getElementById('statusChart');

        if(!dailyEl || !servEl || !docEl || !statusEl){
            console.error('Canvas not found!', {dailyEl, servEl, docEl, statusEl});
            throw new Error('Canvas missing in DOM');
        }

        dailyChart = new Chart(dailyEl, {
            type: 'line',
            data: {
                labels: (data.daily && data.daily.labels) ? data.daily.labels : [],
                datasets: [{
                    label: 'عدد المواعيد',
                    data: (data.daily && data.daily.data) ? data.daily.data : [],
                    tension: 0.35,
                    fill: false
                }]
            },
            options: { responsive:true, maintainAspectRatio:false, scales:{ y:{ beginAtZero:true } } }
        });
        showLoading('loadingDaily', false);

        servicesChart = new Chart(servEl, {
            type: 'bar',
            data: {
                labels: (data.top_services && data.top_services.labels) ? data.top_services.labels : [],
                datasets: [{
                    label: 'عدد المواعيد',
                    data: (data.top_services && data.top_services.data) ? data.top_services.data : [],
                }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false } }, scales:{ y:{ beginAtZero:true } } }
        });
        showLoading('loadingServices', false);

        doctorsChart = new Chart(docEl, {
            type: 'bar',
            data: {
                labels: (data.doctor_activity && data.doctor_activity.labels) ? data.doctor_activity.labels : [],
                datasets: [{
                    label: 'عدد المواعيد',
                    data: (data.doctor_activity && data.doctor_activity.data) ? data.doctor_activity.data : [],
                }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false } }, scales:{ y:{ beginAtZero:true } } }
        });
        showLoading('loadingDoctors', false);

        statusChart = new Chart(statusEl, {
            type: 'doughnut',
            data: {
                labels: (data.status && data.status.labels) ? data.status.labels : [],
                datasets: [{
                    label: 'الحالات',
                    data: (data.status && data.status.data) ? data.status.data : [],
                }]
            },
            options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } } }
        });
        showLoading('loadingStatus', false);
    }

    loadAnalytics().catch(err => {
        console.error(err);
        showLoading('loadingDaily', false);
        showLoading('loadingServices', false);
        showLoading('loadingDoctors', false);
        showLoading('loadingStatus', false);
    });
})();
</script>
@endpush
