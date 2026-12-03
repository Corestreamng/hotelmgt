<?php

namespace App\Jobs;

use App\Domain\Shared\Contracts\SmsGatewayInterface;
use App\Domain\Shared\Contracts\WhatsAppGatewayInterface;
use App\Domain\Shared\Support\HotelConfig;
use App\Domain\Staff\Models\Notification;
use App\Mail\HotelCommunicationMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendGuestCommunicationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly ?int $userId,
        public readonly string $category,
        public readonly ?string $email,
        public readonly ?string $phone,
        public readonly string $headline,
        public readonly string $emailBody,
        public readonly string $smsText,
        public readonly ?string $actionLabel = null,
        public readonly ?string $actionUrl = null,
        public readonly ?string $pdfStoragePath = null,
        public readonly ?string $pdfFilename = null
    ) {}

    public function handle(SmsGatewayInterface $smsGateway, WhatsAppGatewayInterface $whatsapp): void
    {
        $propertyName = HotelConfig::propertyName();

        if ($this->email) {
            Mail::to($this->email)->send(new HotelCommunicationMail(
                headline: $this->headline,
                bodyText: $this->emailBody,
                actionLabel: $this->actionLabel,
                actionUrl: $this->actionUrl,
                pdfStoragePath: $this->pdfStoragePath,
                pdfFilename: $this->pdfFilename,
                propertyName: $propertyName,
            ));

            if ($this->userId) {
                Notification::create([
                    'user_id' => $this->userId,
                    'channel' => 'email',
                    'category' => $this->category,
                    'title' => $this->headline,
                    'body' => $this->emailBody,
                    'action_url' => $this->actionUrl,
                    'sent_at' => now(),
                ]);
            }
        }

        if ($this->phone) {
            $smsResult = $smsGateway->send($this->phone, $this->smsText, ['category' => $this->category]);
            $waResult = $whatsapp->sendTemplate($this->phone, "aurelia_{$this->category}", $this->smsText, ['property' => $propertyName]);

            if ($this->userId) {
                Notification::create([
                    'user_id' => $this->userId,
                    'channel' => 'sms',
                    'category' => $this->category,
                    'title' => $this->headline,
                    'body' => $this->smsText,
                    'data' => $smsResult,
                    'sent_at' => now(),
                ]);
                Notification::create([
                    'user_id' => $this->userId,
                    'channel' => 'whatsapp',
                    'category' => $this->category,
                    'title' => $this->headline,
                    'body' => $this->smsText,
                    'data' => $waResult,
                    'sent_at' => now(),
                ]);
            }
        }
    }
}
