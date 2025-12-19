<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use RealRashid\SweetAlert\Facades\Alert;
use jeremykenedy\LaravelLogger\App\Http\Traits\ActivityLogger;


class ContactController extends Controller
{
    public function index()
    {
        return view('public.contact');
    }

    public function store(Request $request)
    {
        // ✅ Validation داخل الكنترول
        $validated = $request->validate([
            'name'    => ['required','string','max:120'],
            'phone'   => ['nullable','string','max:30'],
            'email'   => ['nullable','email','max:190'],
            'subject' => ['required','string','max:190'],
            'message' => ['required','string','min:10','max:5000'],
        ]);

        try {
            $msg = ContactMessage::create([
                ...$validated,
                'status'     => ContactMessage::STATUS_NEW,
                'ip'         => $request->ip(),
                'user_agent' => substr((string)$request->userAgent(), 0, 255),
            ]);

            Alert::success('تم إرسال رسالتك بنجاح ✅');
            ActivityLogger::activity($validated['name'] . ': إرسال رسالة (اتصل بنا) - #' . $msg->id);

            return redirect()->back();

        } catch (\Throwable $e) {

            Log::error('Contact submit failed', [
                'error' => $e->getMessage(),
                'payload' => $validated,
                'ip' => $request->ip(),
            ]);

            Alert::error('صار خطأ أثناء الإرسال، جرّبي مرة ثانية.');
            ActivityLogger::activity(($validated['name'] ?? 'Unknown') . ': فشل إرسال رسالة (اتصل بنا) - ' . $e->getMessage());

            return redirect()->back()->withInput();
        }
    }
}
