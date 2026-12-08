<?php

namespace App\Jobs;

use App\Models\BookingRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendBookingRequestEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $uniqueFor = 300;

    public function __construct(public int $bookingRequestId) {}

    public function uniqueId(): string
    {
        return 'booking-request-email:'.$this->bookingRequestId;
    }

    public function handle(): void
    {
        $bookingRequest = BookingRequest::with(['car', 'customer'])->findOrFail($this->bookingRequestId);

        if ($bookingRequest->status !== 'pending' || $bookingRequest->admin_email_sent_at !== null) {
            return;
        }

        $adminEmail = config('services.booking.admin_email');
        if (! is_string($adminEmail) || filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('The booking administrator email address is not configured.');
        }

        if (! $bookingRequest->customer || ! $bookingRequest->car) {
            throw new RuntimeException("Booking request {$bookingRequest->id} is missing its customer or vehicle.");
        }

        $html = view('emails.bookings.request', [
            'bookingRequest' => $bookingRequest,
        ])->render();

        Mail::html($html, function (Message $message) use ($adminEmail, $bookingRequest): void {
            $message->to($adminEmail)
                ->subject('Booking request awaiting approval: '.$bookingRequest->reference);
        });

        $bookingRequest->update(['admin_email_sent_at' => now()]);
    }
}
