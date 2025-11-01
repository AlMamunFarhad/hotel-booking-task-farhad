@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <h2 class="mb-4 text-center">🏨 Hotel Room Booking</h2>

        {{-- Booking Form --}}
        <div class="card p-4 shadow rounded-3">
            <form id="bookingForm">
                @csrf
                <div class="row mb-3">
                    {{-- Guest Info --}}
                    <div class="col-md-4">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="guest_name" class="form-control" placeholder="Full Name" required>
                        <div class="invalid-feedback" data-field="guest_name"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="Email" required>
                        <div class="invalid-feedback" data-field="email"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Phone (BD Format) <span class="text-danger">*</span></label>
                        <input type="text" name="phone" class="form-control" placeholder="01XXXXXXXXX" required>
                        <div class="invalid-feedback" data-field="phone"></div>
                    </div>
                </div>

                {{-- Date Range --}}
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">From Date <span class="text-danger">*</span></label>
                        <input type="date" id="from_date" name="from_date" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">To Date <span class="text-danger">*</span></label>
                        <input type="date" id="to_date" name="to_date" class="form-control" required>
                    </div>
                </div>

                {{-- Availability Button --}}
                <div class="text-center mb-4">
                    <button type="button" id="checkAvailabilityBtn" class="btn btn-primary px-4">
                        🔍 Check Availability
                    </button>
                </div>

                {{-- Global error message area --}}
                <div id="globalError" class="alert alert-danger d-none mt-3"></div>

                {{-- Availability Result Area --}}
                <div id="availabilityResult" class="mt-4"></div>
            </form>
        </div>
    </div>

    {{-- Booking Success Modal --}}
    <div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="successModalLabel">Booking Confirmed!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="successMessage"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Global CSRF setup for AJAX
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let fromPicker = null;
        let toPicker = null;

        // Fetch disabled dates (returns ['YYYY-MM-DD', ...])
        function fetchDisabledDates(start = null, end = null, categoryId = null) {
            const params = {};
            if (start) params.start = start;
            if (end) params.end = end;
            if (categoryId) params.category_id = categoryId;

            return $.get('{{ route('booking.disabledDates') }}', params)
                .then(res => res?.disabled ?? [])
                .catch(err => {
                    console.error('Failed to load disabled dates', err);
                    return [];
                });
        }

        // Initialize Flatpickr Date Pickers
        async function initPickers() {
            const today = new Date();
            const start = today.toISOString().slice(0, 10);
            const endDate = new Date();
            endDate.setMonth(endDate.getMonth() + 6);
            const end = endDate.toISOString().slice(0, 10);

            const disabled = await fetchDisabledDates(start, end);

            // destroy old pickers if any
            try {
                fromPicker?.destroy();
            } catch {}
            try {
                toPicker?.destroy();
            } catch {}

            // From Date Picker
            fromPicker = flatpickr("#from_date", {
                dateFormat: "Y-m-d",
                minDate: "today",
                disable: disabled,
                onChange(selectedDates, dateStr) {
                    if (dateStr) {
                        if (toPicker) toPicker.set('minDate', dateStr);
                        const curTo = $('#to_date').val();
                        if (curTo && curTo < dateStr) $('#to_date').val('');
                    }
                }
            });

            // To Date Picker
            toPicker = flatpickr("#to_date", {
                dateFormat: "Y-m-d",
                minDate: "today",
                disable: disabled
            });
        }


        // Clear inline validation errors
        function clearInlineErrors() {
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').text('');
            $('#globalError').addClass('d-none').text('');
        }

        // Show validation errors properly
        function showInlineErrors(errors) {
            clearInlineErrors();

            let hasGlobalError = false;

            for (const field in errors) {
                const messages = Array.isArray(errors[field]) ? errors[field] : [errors[field]];
                const $input = $(`[name="${field}"]`);
                const $errDiv = $(`.invalid-feedback[data-field="${field}"]`);

                if ($input.length) {
                    $input.addClass('is-invalid');
                    $errDiv.html(messages.join('<br>')).hide().fadeIn(200);
                } else {
                    // For general errors not tied to a field
                    hasGlobalError = true;
                    $('#globalError').removeClass('d-none').html(messages.join('<br>'));
                }
            }

            // Focus the first invalid input if exists
            const $firstInvalid = $('.is-invalid').first();
            if ($firstInvalid.length) $firstInvalid.focus();

            // Show global error if no field-specific input exists
            if (hasGlobalError) $('#globalError').removeClass('d-none');
        }


        // Initialize booking form actions
        function initBookingScripts() {
            $(document).off('click', '#checkAvailabilityBtn');
            $(document).off('click', '.bookNowBtn');

            initPickers();

            // Check Room Availability
            $(document).on('click', '#checkAvailabilityBtn', function() {
                const from = $('#from_date').val();
                const to = $('#to_date').val();

                if (!from || !to) return alert('Please select both From and To dates!');

                $('#availabilityResult').html('<p class="text-center text-muted">Checking availability...</p>');

                $.ajax({
                    url: '{{ route('booking.availability') }}',
                    type: 'POST',
                    data: {
                        from_date: from,
                        to_date: to
                    },
                    success(res) {
                        if (!res || res.length === 0) {
                            $('#availabilityResult').html(
                                '<p class="text-danger text-center">No data found!</p>');
                            return;
                        }

                        // Generate dynamic table for room availability
                        let html = `
                        <table class="table table-bordered text-center align-middle">
                            <thead class="table-dark">
                                <tr>
                                    <th>Category</th>
                                    <th>Base Price (per night)</th>
                                    <th>Status</th>
                                    <th>Final Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>`;

                        res.forEach(item => {
                            html += item.is_available ? `
                            <tr>
                                <td>${item.name}</td>
                                <td>${item.pricing.base_total} BDT</td>
                                <td><span class="badge bg-success">Available</span></td>
                                <td>${item.pricing.final_total} BDT (${item.pricing.nights} nights)</td>
                                <td>
                                    <button class="btn btn-sm btn-success bookNowBtn"
                                        data-id="${item.id}"
                                        data-name="${item.name}"
                                        data-price="${item.pricing.final_total}">
                                        Book Now
                                    </button>
                                </td>
                            </tr>` :
                                `<tr>
                                <td>${item.name}</td>
                                <td>-</td>
                                <td><span class="badge bg-danger">Full</span></td>
                                <td>–</td>
                                <td>–</td>
                            </tr>`;
                        });

                        html += '</tbody></table>';
                        $('#availabilityResult').html(html);
                    },
                    error() {
                        $('#availabilityResult').html(
                            '<p class="text-danger text-center">Something went wrong!</p>');
                    }
                });
            });

            // Book Now Handler
            $(document).on('click', '.bookNowBtn', function() {
                const $btn = $(this);
                const formData = {
                    guest_name: $('input[name="guest_name"]').val(),
                    email: $('input[name="email"]').val(),
                    phone: $('input[name="phone"]').val(),
                    from_date: $('#from_date').val(),
                    to_date: $('#to_date').val(),
                    room_category_id: $btn.data('id')
                };

                $btn.prop('disabled', true);

                $.ajax({
                    url: '{{ route('booking.store') }}',
                    type: 'POST',
                    data: formData,
                    success(res) {
                        initPickers(); // refresh date picker after booking

                        if (res?.redirect_url) {
                            window.location.href = res.redirect_url;
                            return;
                        }

                        // Success modal fallback
                        $('#successMessage').html(`
                        <p class="mb-1"><strong>${$btn.data('name')}</strong> room booked successfully!</p>
                        <p class="mb-1">Total Amount: <strong>${$btn.data('price')} BDT</strong></p>
                        <p>Thank you, ${formData.guest_name}! A confirmation mail will be sent shortly.</p>
                    `);
                        $('#successModal').modal('show');
                        $('#availabilityResult').html('');
                        $('#bookingForm')[0].reset();
                    },
                    error(xhr) {
                        clearInlineErrors();
                        if (xhr.status === 422) {
                            const errors = xhr.responseJSON?.errors ?? xhr.responseJSON;
                            if (errors) return showInlineErrors(errors);
                        }

                        $('#globalError').removeClass('d-none').text(xhr.responseJSON?.message ??
                            'Booking failed!');
                    },
                    complete() {
                        $btn.prop('disabled', false);
                    }
                });
            });
        }

        // Initialize on load + browser back-cache restore
        $(document).ready(initBookingScripts);
        window.addEventListener('pageshow', e => {
            if (e.persisted) initBookingScripts();
        });
    </script>
@endpush
