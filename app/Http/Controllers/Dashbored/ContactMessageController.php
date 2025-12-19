<?php

namespace App\Http\Controllers\Dashbored;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;

class ContactMessageController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:support-list',   ['only' => ['index','show']]);
        $this->middleware('permission:support-edit',   ['only' => ['update','toggleStatus']]);
        $this->middleware('permission:support-delete', ['only' => ['destroy']]);
    }

    /**
     * عرض كل رسائل اتصل بنا + فلترة
     */
    public function index(Request $request)
    {
        ActivityLogger::activity('عرض صفحة رسائل الدعم (اتصل بنا)');

        $status = $request->get('status'); // new|in_progress|closed
        $q      = $request->get('q');

        $messages = ContactMessage::query()
            ->when($status, fn($qq) => $qq->where('status', $status))
            ->when($q, function ($qq) use ($q) {
                $qq->where(function ($x) use ($q) {
                    $x->where('name','like',"%$q%")
                      ->orWhere('phone','like',"%$q%")
                      ->orWhere('email','like',"%$q%")
                      ->orWhere('subject','like',"%$q%");
                });
            })
            ->orderBy('id','DESC')
            ->paginate(10)
            ->withQueryString();

        return view('dashboard.contact_messages.index', compact('messages','status','q'))
            ->with('i', ($request->input('page', 1) - 1) * 10);
    }

    /**
     * عرض رسالة واحدة
     */
    public function show($id)
    {
        $message_id = decrypt($id);

        $message = ContactMessage::with('handler')->findOrFail($message_id);

        ActivityLogger::activity($message_id . ': عرض تفاصيل رسالة دعم');

        return view('dashboard.contact_messages.show', compact('message'));
    }

    /**
     * تحديث الرسالة: status + internal_note
     */
    public function update(Request $request, $id)
    {
        $message_id = decrypt($id);

        $messages = [
            'status.required' => 'الرجاء اختيار الحالة',
            'status.in'       => 'الحالة المختارة غير صحيحة',
        ];

        $this->validate($request, [
            'status'        => ['required','in:new,in_progress,closed'],
            'internal_note' => ['nullable','string','max:5000'],
        ], $messages);

        try {
            DB::transaction(function () use ($request, $message_id) {

                $message = ContactMessage::findOrFail($message_id);

                $message->status        = $request->status;
                $message->internal_note = $request->internal_note;
                $message->handled_by    = auth()->id();
                $message->handled_at    = now();
                $message->save();
            });

            Alert::success('تم تحديث الرسالة بنجاح');
            ActivityLogger::activity($message_id . ': تحديث رسالة دعم (حالة/ملاحظة)');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($message_id . ': فشل تحديث رسالة دعم');
            return back()->withInput();
        }
    }

    /**
     * حذف الرسالة
     */
    public function destroy($id)
    {
        $message_id = decrypt($id);

        try {
            DB::transaction(function () use ($message_id) {
                $message = ContactMessage::findOrFail($message_id);
                $message->delete();
            });

            Alert::success('تم حذف الرسالة بنجاح');
            ActivityLogger::activity($message_id . ': حذف رسالة دعم');
            return redirect()->route('contact_messages.index');

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($message_id . ': فشل حذف رسالة دعم');
            return back();
        }
    }

    /**
     * (اختياري) تبديل الحالة بسرعة: new -> in_progress -> closed
     */
    public function toggleStatus($id)
    {
        $message_id = decrypt($id);

        try {
            DB::transaction(function () use ($message_id) {

                $message = ContactMessage::findOrFail($message_id);

                // cycle status
                $message->status = match ($message->status) {
                    'new'         => 'in_progress',
                    'in_progress' => 'closed',
                    default       => 'new',
                };

                $message->handled_by = auth()->id();
                $message->handled_at = now();
                $message->save();
            });

            Alert::success('تم تغيير حالة الرسالة بنجاح');
            ActivityLogger::activity($message_id . ': تبديل حالة رسالة دعم');
            return back();

        } catch (\Exception $e) {
            Alert::warning($e->getMessage());
            ActivityLogger::activity($message_id . ': فشل تبديل حالة رسالة دعم');
            return back();
        }
    }
}
