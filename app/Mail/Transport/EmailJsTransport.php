<?php

declare(strict_types=1);

namespace App\Mail\Transport;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

/**
 * Mengirim email Laravel lewat REST API EmailJS (MAIL_MAILER=emailjs).
 *
 * Dipanggil dari server, sehingga Private Key tidak pernah sampai ke browser dan status
 * `sent`/`failed` tetap dicatat oleh backend. Template di dashboard EmailJS memakai
 * {{to_email}}, {{subject}}, {{{message_html}}}, ditambah isian dari header X-EmailJS-Params.
 */
class EmailJsTransport extends AbstractTransport
{
    private const ENDPOINT = 'https://api.emailjs.com/api/v1.0/email/send';

    /** @param  array<string, mixed>  $config  Isi `services.emailjs`. */
    public function __construct(private readonly array $config)
    {
        parent::__construct();
    }

    public function __toString(): string
    {
        return 'emailjs';
    }

    protected function doSend(SentMessage $message): void
    {
        foreach (['service_id', 'template_id', 'public_key', 'private_key'] as $key) {
            if (blank($this->config[$key] ?? null)) {
                throw new TransportException('EMAILJS_'.strtoupper($key).' belum diisi di .env.');
            }
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());

        // Email teks polos diubah menjadi HTML agar memakai template yang sama.
        $html = $email->getHtmlBody() ?? nl2br(e((string) $email->getTextBody()));

        // Isian tambahan untuk template EmailJS, dikirim lewat header oleh Mailable (mis. ControlReminderMail).
        $extra = json_decode((string) $email->getHeaders()->getHeaderBody('X-EmailJS-Params'), true) ?: [];

        foreach ($message->getEnvelope()->getRecipients() as $recipient) {
            $response = Http::timeout((int) ($this->config['timeout'] ?? 15))
                // EmailJS membatasi 1 permintaan per detik; coba sekali lagi bila terkena batas itu.
                ->retry(2, 1100, fn (Throwable $exception) => $exception instanceof RequestException
                    && $exception->response->status() === 429, throw: false)
                ->post(self::ENDPOINT, [
                    'service_id' => $this->config['service_id'],
                    'template_id' => $this->config['template_id'],
                    'user_id' => $this->config['public_key'],
                    'accessToken' => $this->config['private_key'],
                    'template_params' => $extra + [
                        'to_email' => $recipient->getAddress(),
                        'subject' => (string) $email->getSubject(),
                        'message_html' => $html,
                    ],
                ]);

            if (! $response->successful()) {
                throw new TransportException("EmailJS menolak pengiriman ({$response->status()}): {$response->body()}");
            }
        }
    }
}
