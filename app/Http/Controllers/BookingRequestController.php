<?php

namespace App\Http\Controllers;

use App\Jobs\SendBookingApprovedEmail;
use App\Models\BookingRequest;
use App\Models\Bookings;
use App\Models\Car;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BookingRequestController extends Controller
{
    public function index()
    {
        $bookingRequests = BookingRequest::with(['customer', 'car', 'booking'])
            ->latest()
            ->paginate(20);

        return view('booking-requests.index', compact('bookingRequests'));
    }

    public function approve(BookingRequest $bookingRequest): RedirectResponse
    {
        $booking = DB::transaction(function () use ($bookingRequest) {
            $bookingRequest = BookingRequest::whereKey($bookingRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($bookingRequest->status === 'approved') {
                if (! $bookingRequest->booking) {
                    throw new RuntimeException("Approved request {$bookingRequest->id} has no linked booking.");
                }

                return $bookingRequest->booking->load(['customer', 'car']);
            }

            if ($bookingRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'booking_request' => 'Only pending booking requests can be approved.',
                ]);
            }

            $car = Car::whereKey($bookingRequest->car_id)->lockForUpdate()->firstOrFail();
            if ($car->status === 'maintenance') {
                throw ValidationException::withMessages([
                    'booking_request' => 'This vehicle is now under maintenance and cannot be booked.',
                ]);
            }

            $hasBookingConflict = Bookings::query()
                ->where('car_id', $car->id)
                ->reservesDates()
                ->whereDate('start_date', '<=', $bookingRequest->end_date)
                ->whereDate('end_date', '>=', $bookingRequest->start_date)
                ->exists();

            if ($hasBookingConflict) {
                throw ValidationException::withMessages([
                    'booking_request' => 'Another booking now overlaps these dates. Reject this request or contact the customer.',
                ]);
            }

            $booking = Bookings::create([
                'car_id' => $car->id,
                'customer_id' => $bookingRequest->customer_id,
                'start_date' => $bookingRequest->start_date,
                'end_date' => $bookingRequest->end_date,
                'total_price' => $bookingRequest->total_price,
                'status' => 'confirmed',
                'payment_status' => 'unpaid',
                'reference' => $bookingRequest->reference,
                'special_requests' => $bookingRequest->special_requests,
                'customer_registered' => $bookingRequest->customer_registered,
            ]);

            $bookingRequest->update([
                'status' => 'approved',
                'booking_id' => $booking->id,
            ]);
            $car->update(['status' => 'rented']);

            return $booking->load(['customer', 'car']);
        });

        if (! $booking->customer) {
            return redirect()->route('booking-requests.index')
                ->with('success', "Request {$booking->reference} was approved and saved as booking #{$booking->id}. No customer confirmation email was sent because the customer record is unavailable.");
        }

        if ($booking->email_sent_at !== null) {
            return redirect()->route('booking-requests.index')
                ->with('success', "Request {$booking->reference} is already approved and its confirmation email was sent.");
        }

        try {
            SendBookingApprovedEmail::dispatch((int) $booking->getKey());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('booking-requests.index')
                ->with('error', "Request {$booking->reference} was approved and saved as booking #{$booking->id}, but the customer email could not be queued. Please retry.");
        }

        return redirect()->route('booking-requests.index')
            ->with('success', "Request {$booking->reference} was approved and saved as booking #{$booking->id}. The customer confirmation email is queued.");
    }

    public function reject(BookingRequest $bookingRequest): RedirectResponse
    {
        $bookingRequest = DB::transaction(function () use ($bookingRequest) {
            $bookingRequest = BookingRequest::whereKey($bookingRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($bookingRequest->status === 'rejected') {
                return $bookingRequest;
            }

            if ($bookingRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'booking_request' => 'Only pending booking requests can be rejected.',
                ]);
            }

            $bookingRequest->update(['status' => 'rejected']);

            return $bookingRequest;
        });

        return redirect()->route('booking-requests.index')
            ->with('success', "Request {$bookingRequest->reference} was rejected. Its requested dates are available again.");
    }
}
