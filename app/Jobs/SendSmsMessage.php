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
            'subject' => 'Outbound SMS · Queued',
            'message' => $message,
        ])->getKey();
    }

    public function handle(SmsGatewayService $sms): void
    {
        $record = ContactMessage::query()->find($this->logId);

        try {
            $result = $sms->sendNow($this->number, $this->message, $this->logId);
            if ($record) {
                $skipped = (bool) ($result['skipped'] ?? false);
                $record->update([
                    'subject' => $skipped ? 'Outbound SMS · Skipped' : 'Outbound SMS · Sent',
                ]);
            }
        } catch (Throwable $exception) {
            $record?->update([
                'subject' => 'Outbound SMS · Retrying',
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        ContactMessage::query()->whereKey($this->logId)->update([
            'subject' => 'Outbound SMS · Failed',
        ]);
    }
}
