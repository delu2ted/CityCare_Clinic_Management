<x-dashboard-layout>
    <h2 class="h4 mb-4">New Payment Record</h2>

    <div class="dash-panel">
        <form action="{{ route('payments.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Appointment</label>
                    <select name="appointment_id" class="form-select @error('appointment_id') is-invalid @enderror" required>
                        <option value="">Select appointment</option>
                        @foreach($appointments as $a)
                            <option value="{{ $a->id }}" {{ old('appointment_id', $selectedAppointmentId) == $a->id ? 'selected' : '' }}>
                                {{ $a->patient->user->name ?? 'N/A' }} — Dr. {{ $a->doctor->user->name ?? 'N/A' }} —
                                {{ $a->appointment_time->format('d M Y, H:i') }} — UGX {{ number_format($a->department?->consultation_fee ?? config('clinic.default_fee'), 0) }}
                            </option>
                        @endforeach
                    </select>
                    @error('appointment_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Only appointments without a payment record are listed. The amount due is the department's consultation fee.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Expected payment method</label>
                    <select name="payment_method" class="form-select" required>
                        @foreach(config('clinic.payment_methods') as $m)
                            <option value="{{ $m }}" {{ old('payment_method', 'Cash') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create Record</button>
                <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-dashboard-layout>