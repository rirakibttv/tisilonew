<?php

namespace App\Jobs;

use App\Models\ContactMessage;
use App\Services\SmsGatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendSmsMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public ?int $logId = null;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public string $number,
        public string $message,
    ) {
        $this->onQueue('integrations');
        $this->logId = ContactMessage::query()->create([
            'full_name' => 'SMS Gateway',
            'mobile' => $number,
            'subject' => 'Outbound SMS',
            'message' => $message,
            'channel' => 'sms',
            'delivery_status' => 'queued',
        ])->getKey();
    }

    public function handle(SmsGatewayService $sms): void
    {
        $record = ContactMessage::query()->find($this->logId);

        try {
            $result = $sms->sendNow($this->number, $this->message);
            if ($record) {
                $skipped = (bool) ($result['skipped'] ?? false);
                $record->update([
                    'delivery_status' => $skipped ? 'skipped' : 'sent',
                    'provider' => $result['provider'] ?? null,
                    'provider_message_id' => $result['message_id'] ?? null,
                    'sent_at' => $skipped ? null : now(),
                    'failure_reason' => $skipped ? 'SMS provider is disabled or not configured.' : null,
                ]);
            }
        } catch (Throwable $exception) {
            $record?->update([
                'delivery_status' => 'retrying',
                'failure_reason' => mb_substr($exception->getMessage(), 0, 2000),
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        ContactMessage::query()->whereKey($this->logId)->update([
            'delivery_status' => 'failed',
            'failure_reason' => $exception ? mb_substr($exception->getMessage(), 0, 2000) : 'SMS delivery failed.',
        ]);
    }
}
