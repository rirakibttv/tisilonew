<?php

namespace App\Services;

use App\Jobs\SendSmsMessage;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SmsGatewayService
{
    public const CREATIVE_DESIGN_ENDPOINT = 'https://www.creativedesign.com.bd/api/smsapi';
    public const ZAN_COMMUNICATIONS_ENDPOINT = 'https://sms.zancommunicationsbd.com/smsapi';

    /** @return array{body?: string, message?: string, message_id?: string, provider?: string, response?: mixed, skipped?: bool, status?: string} */
    public function sendNow(string $number, string $message, ?int $logId = null): array
    {
        $log = $logId
            ? ContactMessage::query()->find($logId)
            : ContactMessage::query()->create([
                'full_name' => 'SMS Gateway',
                'mobile' => $number,
                'subject' => 'Outbound SMS · Queued',
                'message' => $message,
            ]);

        try {
            $result = $this->sendConfigured($number, $message);
            $skipped = (bool) ($result['skipped'] ?? false);
            $log?->update([
                'subject' => $skipped ? 'Outbound SMS · Skipped' : 'Outbound SMS · Sent',
            ]);

            return $result;
        } catch (Throwable $exception) {
            $log?->update(['subject' => 'Outbound SMS · Failed']);

            throw $exception;
        }
    }

    /** @return array{body?: string, message?: string, message_id?: string, provider?: string, response?: mixed, skipped?: bool, status?: string} */
    private function sendConfigured(string $number, string $message): array
    {
        $settings = SiteSetting::valuesFor('sms');

        $provider = (string) ($settings['provider'] ?? '');
        if (! $this->boolean($settings['enabled'] ?? false)
            || ! in_array($provider, ['creative_design', 'zan_communications'], true)) {
            return ['skipped' => true];
        }

        $secretKey = $provider === 'zan_communications' ? 'api_key' : 'creative_design_api_key';
        $apiKey = trim((string) (SiteSetting::secretsFor('sms')[$secretKey] ?? ''));
        if ($apiKey === '') {
            throw new RuntimeException('Save the encrypted SMS provider API key first.');
        }

        $phone = $this->normalizeBangladeshPhone($number);
        $message = trim($message);
        if ($message === '') {
            throw new RuntimeException('The SMS message cannot be empty.');
        }
        if (mb_strlen($message) > 1000) {
            throw new RuntimeException('The SMS message cannot exceed 1,000 characters.');
        }

        if ($provider === 'zan_communications') {
            $senderId = trim((string) ($settings['sender_id'] ?? ''));
            if ($senderId === '') {
                throw new RuntimeException('Save the approved Zan Communications sender ID first.');
            }

            $internationalPhone = '88'.$phone;
            $type = preg_match('/[^\x00-\x7F]/', $message) === 1 ? 'unicode' : 'text';
            $response = Http::asForm()
                ->accept('*/*')
                ->timeout(15)
                ->post(self::ZAN_COMMUNICATIONS_ENDPOINT, [
                    'api_key' => $apiKey,
                    'type' => $type,
                    'contacts' => $internationalPhone,
                    'senderid' => $senderId,
                    'msg' => $message,
                    'label' => 'transactional',
                ]);

            $body = trim($response->body());
            if (! $response->successful()) {
                throw new RuntimeException("Zan Communications SMS request failed (HTTP {$response->status()}).");
            }
            if ($body === '') {
                throw new RuntimeException('Zan Communications returned an empty response.');
            }

            $payload = $response->json();
            $jsonPayload = is_array($payload) ? $payload : [];
            $providerMessage = $jsonPayload !== []
                ? trim((string) ($jsonPayload['message'] ?? $jsonPayload['msg'] ?? $jsonPayload['error'] ?? ''))
                : $body;
            $providerCode = $jsonPayload !== []
                ? (string) ($jsonPayload['code'] ?? $jsonPayload['error_code'] ?? '')
                : (preg_match('/^\s*(\d{4})\b/', $body, $matches) === 1 ? $matches[1] : '');
            $errorCodes = [
                '1002' => 'Sender ID/masking is not approved.',
                '1003' => 'SMS API was not found.',
                '1004' => 'SMS was rejected as spam.',
                '1005' => 'Provider internal error.',
                '1006' => 'Provider internal error.',
                '1007' => 'SMS credit balance is insufficient.',
                '1008' => 'SMS message is empty.',
                '1009' => 'SMS message type is missing or invalid.',
                '1010' => 'Provider credentials are invalid.',
                '1011' => 'Provider account ID is invalid.',
                '1012' => 'Mobile number is invalid.',
                '1013' => 'Provider API limit was reached.',
                '1014' => 'No matching SMS template was found.',
                '1015' => 'SMS content validation failed.',
                '1016' => 'Server IP is not allowed by the provider.',
                '1019' => 'SMS purpose label is missing.',
            ];
            if (isset($errorCodes[$providerCode])) {
                throw new RuntimeException('Zan Communications rejected the SMS: '.$errorCodes[$providerCode]);
            }
            if ($jsonPayload !== [] && (isset($jsonPayload['error']) || Str::lower((string) ($jsonPayload['status'] ?? '')) === 'error')) {
                throw new RuntimeException('Zan Communications rejected the SMS: '.Str::limit($providerMessage ?: 'Provider error.', 200));
            }

            return [
                'provider' => 'zan_communications',
                'status' => 'success',
                'message' => Str::limit($providerMessage, 300),
                'message_id' => (string) ($jsonPayload['sms_id'] ?? $jsonPayload['msg_id'] ?? $jsonPayload['shoot_id'] ?? ''),
                'response' => $payload ?? $body,
                'body' => Str::limit($body, 500),
            ];
        }

        $response = Http::acceptJson()
            ->timeout(15)
            ->retry(2, 300, throw: false)
            ->get(self::CREATIVE_DESIGN_ENDPOINT, [
                'api_key' => $apiKey,
                'number' => $phone,
                'message' => $message,
                'type' => 'text',
            ]);

        $payload = $this->ensureSuccessful($response);

        return [
            'provider' => 'creative_design',
            'status' => 'success',
            'message' => (string) ($payload['msg'] ?? ''),
            'message_id' => (string) $payload['msg_id'],
            'response' => $payload,
            'body' => Str::limit(trim($response->body()), 500),
        ];
    }

    public function queueOrderPlaced(Order $order): void
    {
        $settings = SiteSetting::valuesFor('sms');
        if (! $this->boolean($settings['enabled'] ?? false)
            || ! in_array(($settings['provider'] ?? null), ['creative_design', 'zan_communications'], true)
            || blank(SiteSetting::secretsFor('sms')[($settings['provider'] ?? null) === 'zan_communications' ? 'api_key' : 'creative_design_api_key'] ?? null)) {
            return;
        }

        if ($this->boolean($settings['order_confirmation'] ?? true) && filled($order->customer_phone)) {
            SendSmsMessage::dispatch(
                (string) $order->customer_phone,
                "আপনার Tisilo অর্ডার {$order->order_number} গ্রহণ করা হয়েছে। মোট: ৳".number_format((float) $order->total_amount, 2).'.',
            )->afterCommit();
        }

        if (! $this->boolean($settings['admin_new_order_alert'] ?? true)) {
            return;
        }

        $adminPhones = preg_split(
            '/[\s,;]+/',
            (string) (SiteSetting::secretsFor('sms')['admin_phone_list'] ?? ''),
            -1,
            PREG_SPLIT_NO_EMPTY,
        ) ?: [];

        collect($adminPhones)->unique()->each(function (string $phone) use ($order): void {
            SendSmsMessage::dispatch(
                $phone,
                "নতুন অর্ডার {$order->order_number}। ক্রেতা: {$order->customer_name}। মোট: ৳".number_format((float) $order->total_amount, 2).'.',
            )->afterCommit();
        });
    }

    /** @return array<string, mixed> */
    private function ensureSuccessful(Response $response): array
    {
        if (! $response->successful()) {
            throw new RuntimeException("Creative Design SMS request failed (HTTP {$response->status()}).");
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException('Creative Design returned an invalid JSON response.');
        }

        if (Str::lower(trim((string) ($payload['status'] ?? ''))) !== 'success') {
            $message = trim((string) ($payload['msg'] ?? ''));

            throw new RuntimeException($message !== ''
                ? 'Creative Design rejected the SMS request: '.Str::limit($message, 200)
                : 'Creative Design rejected the SMS request.');
        }

        if (trim((string) ($payload['msg_id'] ?? '')) === '') {
            throw new RuntimeException('Creative Design success response did not include a message ID.');
        }

        return $payload;
    }

    private function normalizeBangladeshPhone(string $number): string
    {
        $number = preg_replace('/\D+/', '', $number) ?? '';
        if (str_starts_with($number, '880') && strlen($number) === 13) {
            $number = '0'.substr($number, 3);
        }

        if (preg_match('/^01[3-9]\d{8}$/', $number) !== 1) {
            throw new RuntimeException('Enter a valid Bangladesh mobile number.');
        }

        return $number;
    }

    private function boolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
