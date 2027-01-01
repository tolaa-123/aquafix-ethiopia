<?php
namespace App\\Services;

use App\\Models\\User;
use App\\Models\\VerificationCode;
use Illuminate\\Support\\Facades\\Http;
use Illuminate\\Support\\Facades\\Mail;
use RuntimeException;

class ContactVerificationService
{
    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        VerificationCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        VerificationCode::create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $code),
            'expires_at' => now()->addMinutes(10),
        ]);

        $message = "Your AquaFix verification code is {$code}. It expires in 10 minutes.";

        if ($user->email) {
            Mail::raw($message, fn ($mail) => $mail
                ->to($user->email)
                ->subject('Your AquaFix verification code'));

            return;
        }

        $this->sendSms($user->phone, $message);
    }

    private function sendSms(?string $phone, string $message): void
    {
        $token = config('services.afromessage.token');

        if (! $token) {
            throw new RuntimeException('AfroMessage is not configured. Set AFROMESSAGE_API_TOKEN on the backend service.');
        }

        $phone = $this->normalizeEthiopianPhone($phone);

        $payload = [
            'to' => $phone,
            'message' => $message,
        ];

        $identifier = config('services.afromessage.identifier_id');
        $sender = config('services.afromessage.sender_name');

        if ($identifier) {
            $payload['from'] = $identifier;
        }

        if ($sender) {
            $payload['sender'] = $sender;
        }

        $response = Http::asJson()
            ->acceptJson()
            ->withToken($token)
            ->timeout(20)
            ->post('https://api.afromessage.com/api/send', $payload);

        $response->throw();

        $body = $response->json();

        if (! is_array($body) || ($body['acknowledge'] ?? null) !== 'success') {
            $errors = data_get($body, 'response.errors', []);
            throw new RuntimeException(
                'AfroMessage rejected the SMS request: '.implode('; ', is_array($errors) ? $errors : [])
            );
        }
    }

    private function normalizeEthiopianPhone(?string $phone): string
    {
        $digits = preg_replace('/\\D+/', '', (string) $phone);

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '251'.substr($digits, 1);
        } elseif (strlen($digits) === 9 && preg_match('/^[79]/', $digits)) {
            $digits = '251'.$digits;
        }

        if (! preg_match('/^251[79]\\d{8}$/', $digits)) {
            throw new RuntimeException('Enter a valid Ethiopian mobile number, such as +251912345678.');
        }

        return '+'.$digits;
    }
}
