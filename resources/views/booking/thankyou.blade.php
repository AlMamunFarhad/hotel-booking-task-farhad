@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="text-center mb-4">
        <h2 class="fw-bold text-success">🎉 Booking Confirmed!</h2>
        <p class="text-muted">Your reservation has been successfully completed.</p>
    </div>

    <div class="card shadow-lg p-4 rounded-3">
        <h4 class="mb-3 text-center text-primary">Booking Summary</h4>

        <div class="row mb-3">
            <div class="col-md-6">
                <p><strong>Reference:</strong> {{ $booking->reference }}</p>
                <p><strong>Guest Name:</strong> {{ $booking->guest_name }}</p>
                <p><strong>Email:</strong> {{ $booking->email }}</p>
                <p><strong>Phone:</strong> {{ $booking->phone }}</p>
            </div>
            <div class="col-md-6">
                <p><strong>Room Category:</strong> {{ $booking->roomCategory->name }}</p>
                <p><strong>From:</strong> {{ $booking->from_date }}</p>
                <p><strong>To:</strong> {{ $booking->to_date }}</p>
                <p><strong>Total Nights:</strong> {{ $pricing['nights'] }}</p>
            </div>
        </div>

        <hr>

        <h5 class="text-center mb-3">💰 Price Breakdown (Per Day)</h5>
        <div class="table-responsive">
            <table class="table table-bordered text-center align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Base Price</th>
                        <th>Surcharge</th>
                        <th>Total (Day)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pricing['per_day'] as $date => $day)
                    <tr>
                        <td>{{ $date }}</td>
                        <td>{{ number_format($day['base']) }} BDT</td>
                        <td>
                            @if($day['surcharge'] > 0)
                                <span class="text-danger fw-bold">+{{ number_format($day['surcharge']) }} BDT</span>
                            @else
                                <span class="text-muted">–</span>
                            @endif
                        </td>
                        <td><strong>{{ number_format($day['final']) }} BDT</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <hr>

        <div class="text-end">
            <p><strong>Base Total:</strong> {{ number_format($pricing['base_total']) }} BDT</p>
            @if($pricing['discount'] > 0)
                <p><strong>Discount (10%):</strong> -{{ number_format($pricing['discount']) }} BDT</p>
            @endif
            <p><strong class="fs-5 text-success">Final Total:</strong>
                <span class="fs-5 text-success fw-bold">{{ number_format($pricing['final_total']) }} BDT</span>
            </p>
        </div>

        <div class="text-center mt-4">
            <a href="{{ route('booking.form') }}" class="btn btn-primary">
                🔁 Book Another Room
            </a>
        </div>
    </div>
</div>
@endsection
