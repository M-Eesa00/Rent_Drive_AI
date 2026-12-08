@extends('layouts.main')

@section('content')
<main class="py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h2 fw-bold mb-1">Booking requests</h1>
            <p class="text-muted mb-0">Review requests first. A booking record is created only after approval.</p>
        </div>
        <a href="{{ route('show_booking_list') }}" class="btn btn-outline-secondary">View approved bookings</a>
    </div>

    @if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Unable to process request.</strong>
        <ul class="mb-0 mt-2">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Reference</th>
                        <th>Customer</th>
                        <th>Vehicle</th>
                        <th>Rental dates</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookingRequests as $bookingRequest)
                    <tr>
                        <td class="text-nowrap fw-semibold">{{ $bookingRequest->reference }}</td>
                        <td>
                            <div>{{ $bookingRequest->customer?->name ?? 'Customer removed' }}</div>
                            <div class="small text-muted">{{ $bookingRequest->customer?->email ?? 'Email unavailable' }}</div>
                        </td>
                        <td>
                            @if ($bookingRequest->car)
                            {{ $bookingRequest->car->brand }} {{ $bookingRequest->car->model }}
                            <div class="small text-muted">{{ $bookingRequest->car->plate_number }}</div>
                            @else
                            <span class="text-muted">Vehicle removed</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $bookingRequest->start_date }} – {{ $bookingRequest->end_date }}</td>
                        <td class="text-nowrap">Rs {{ number_format((float) $bookingRequest->total_price, 2) }}</td>
                        <td>
                            @if ($bookingRequest->status === 'pending')
                            <span class="badge text-bg-warning text-dark">Awaiting approval</span>
                            @elseif ($bookingRequest->status === 'approved')
                            <span class="badge text-bg-success">Approved</span>
                            @else
                            <span class="badge text-bg-secondary">Rejected</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($bookingRequest->status === 'pending')
                            <form action="{{ route('booking-requests.approve', $bookingRequest) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve this request and create a booking?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                            </form>
                            <form action="{{ route('booking-requests.reject', $bookingRequest) }}" method="POST" class="d-inline" onsubmit="return confirm('Reject this booking request?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                            @elseif ($bookingRequest->booking)
                            <a href="{{ route('bookings.show', $bookingRequest->booking) }}" class="btn btn-sm btn-outline-primary">View booking</a>
                            @endif
                        </td>
                    </tr>
                    @if ($bookingRequest->special_requests)
                    <tr class="table-light">
                        <td colspan="7" class="small"><strong>Special requests:</strong> {{ $bookingRequest->special_requests }}</td>
                    </tr>
                    @endif
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">There are no booking requests yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $bookingRequests->links() }}</div>
</main>
@endsection
