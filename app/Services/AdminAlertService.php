<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\MessageLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminAlertService
{
    public function notify(string $type, string $title, string $message, ?string $referenceId = null): AdminNotification
    {
        return AdminNotification::create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_id' => $referenceId,
            'is_read' => false,
        ]);
    }

    public function sendAlertEmail(string $subject, string $body, string $eventType, ?string $referenceId = null, array $to = [], array $cc = []): void
    {
        $toList = $to ?: [env('ADMIN_ALERT_TO', 'mirakijewels.india@gmail.com')];
        $ccList = $cc ?: array_filter([env('ADMIN_ALERT_CC', 'arvinddubey999@gmail.com')]);

        $status = 'LOGGED';
        try {
            if (config('mail.default') !== 'log' && env('MAIL_PASSWORD')) {
                Mail::raw($body, function ($msg) use ($toList, $ccList, $subject) {
                    $msg->to($toList)->subject($subject);
                    if (!empty($ccList)) {
                        $msg->cc($ccList);
                    }
                });
                $status = 'SENT';
            }
        } catch (\Throwable $e) {
            Log::warning('Admin email alert failed: ' . $e->getMessage());
            $status = 'FAILED';
        }

        MessageLog::create([
            'channel' => 'EMAIL',
            'recipient' => implode(', ', $toList) . (!empty($ccList) ? ' | CC: ' . implode(', ', $ccList) : ''),
            'customer_name' => 'MIRAKI Admin',
            'event_type' => $eventType,
            'subject' => $subject,
            'body' => $body,
            'status' => $status,
            'reference_id' => $referenceId,
        ]);
    }
}
