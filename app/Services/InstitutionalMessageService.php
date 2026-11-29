<?php

namespace App\Services;

use App\Mail\Websitemail;
use App\Models\InstitutionalFeedback;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InstitutionalMessageService
{
    public function receive(array $data, string $kind): InstitutionalFeedback
    {
        $message = InstitutionalFeedback::create([
            'reference' => (string) Str::uuid(), 'kind' => $kind,
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'message' => $data['message'], 'answers' => $data['answers'] ?? [],
            'privacy_consent' => true, 'due_at' => \App\Support\WorkingDays::deadline(now()),
        ]);
        $recipient = Setting::where('id', 1)->value('top_bar_email');
        $reference = e($message->reference);
        $body = '<p>Reference / الرقم المرجعي: '.$reference.'</p><p>'.e($data['name']).'</p><p>'.e($data['email']).'</p><p>'.nl2br(e($data['message'])).'</p>';
        // A delivery failure never loses the received message or asks the visitor to resubmit it.
        try {
            if (filter_var($recipient, FILTER_VALIDATE_EMAIL)) Mail::to($recipient)->send(new Websitemail('MEUC website enquiry / استفسار من موقع الكلية', $body));
            Mail::to($data['email'])->send(new Websitemail('MEUC: received / تأكيد استلام', '<p>تم استلام رسالتك وإحالتها إلى الجهة المختصة. احتفظ بالرقم المرجعي للمتابعة.</p><p>Your message has been received and forwarded to the relevant office. Please retain your reference.</p><p>'.$reference.'</p>'));
            if (!in_array(config('mail.default'), ['log', 'array'], true)) $message->update(['acknowledged_at' => now()]);
        } catch (\Throwable $error) {
            // Do not place the visitor's message or email in an application error log.
            logger()->warning('Institutional acknowledgement delivery needs attention.', ['reference' => $message->reference]);
        }
        return $message;
    }
}
