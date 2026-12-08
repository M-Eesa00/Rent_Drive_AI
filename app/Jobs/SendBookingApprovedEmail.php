<?php

namespace App\Jobs;

use App\Models\Bookings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class SendBookingApprovedEmail implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120];

    public int $uniqueFor = 300;

    public function __construct(public int $bookingId) {}

    public function uniqueId(): string
    {
        return 'booking-approved-email:'.$this->bookingId;
    }

    public function handle(): void
    {
        $booking = Bookings::with('customer')->findOrFail($this->bookingId);

        if ($booking->status !== 'confirmed' || $booking->email_sent_at !== null) {
            return;
        }

        if (! $booking->customer) {
            throw new RuntimeException("Booking {$booking->id} has no customer to email.");
        }

        $html = view('emails.bookings.approved', [
            'booking' => $booking,
        ])->render();

        Mail::html($html, function (Message $message) use ($booking): void {
            $message->to($booking->customer->email)
                ->subject('Your Rent Drive booking is approved');
        });

        $booking->update(['email_sent_at' => now()]);
    }
}
