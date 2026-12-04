@php
    $isStaff = in_array(auth()->user()->role, ['admin', 'cashier']);
    $canRefund = ! $payment->voided_at && in_array($payment->status, ['paid', 'partially_paid'], true) && (float) $payment->amount_paid > 0;
    $canVoid = ! $payment->voided_at && ((float) $payment->amount_paid <= 0 || $payment->status === 'refunded');
@endphp

<x-dashboard-layout>
    <h2 class="h4 mb-4">Payment Details</h2>

    @if($payment->voided_at)
        <div class="alert alert-danger">Voided on {{ $payment->voided_at->format('d M Y, H:i') }}. Reason: {{ $payment->void_reason }}</div>
    @endif

    <div class="dash-panel mb-3">
        <table class="table table-borderless mb-0">
            <tr><th style="width:200px">Patient</th><td>{{ $payment->patient->user->name ?? 'N/A' }}</td></tr>
            <tr><th>Doctor</th><td>{{ $payment->appointment->doctor->user->name ?? 'N/A' }}</td></tr>
            <tr><th>Appointment</th><td>{{ $payment->appointment?->appointment_time?->format('d M Y, H:i') ?? '—' }}</td></tr>
            <tr><th>Amount due</th><td>UGX {{ number_format($payment->amount, 0) }}</td></tr>
            <tr><th>Amount paid</th><td>UGX {{ number_format($payment->amount_paid, 0) }}</td></tr>
            <tr><th>Balance</th><td>UGX {{ number_format($payment->balance, 0) }}</td></tr>
            <tr><th>Method</th><td>{{ $payment->payment_method ?? '—' }}</td></tr>
            <tr><th>Status</th><td><x-status-badge :status="$payment->status" :void="(bool) $payment->voided_at" /></td></tr>
            <tr><th>Last payment</th><td>{{ $payment->paid_at?->format('d M Y, H:i') ?? '—' }}</td></tr>
            @if($isStaff)
                <tr><th>Recorded by</th><td>{{ $payment->recorder->name ?? '—' }}</td></tr>
                <tr><th>Notes</th><td>{!! nl2br(e($payment->notes ?? '—')) !!}</td></tr>
            @endif
        </table>
    </div>

    @can('receive', $payment)
        @if($payment->isOpen())
            <div class="dash-panel mb-3">
                <h6 class="mb-3">Record money received</h6>
                <form method="POST" action="{{ route('payments.receive', $payment) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Amount received (UGX)</label>
                        <input type="number" step="any" min="1" name="received" value="{{ old('received', (int) $payment->balance) }}"
                               class="form-control @error('received') is-invalid @enderror" required>
                        @error('received')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Method</label>
                        <select name="payment_method" class="form-select" required>
                            @foreach(config('clinic.payment_methods') as $m)
                                <option value="{{ $m }}" {{ old('payment_method', $payment->payment_method) === $m ? 'selected' : '' }}>{{ $m }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4"><button class="btn btn-success w-100" type="submit">Record payment</button></div>
                </form>
            </div>
        @endif
    @endcan

    <div class="row g-3 mb-3">
        @can('refund', $payment)
            @if($canRefund)
                <div class="col-md-6">
                    <div class="dash-panel h-100">
                        <h6 class="mb-3">Refund</h6>
                        <form method="POST" action="{{ route('payments.refund', $payment) }}">
                            @csrf
                            <input type="text" name="refund_reason" placeholder="Reason (required)" maxlength="255"
                                   class="form-control mb-2 @error('refund_reason') is-invalid @enderror" required>
                            @error('refund_reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger" type="submit">Mark as refunded</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan

        @can('voidPayment', $payment)
            @if($canVoid)
                <div class="col-md-6">
                    <div class="dash-panel h-100">
                        <h6 class="mb-3">Void this record</h6>
                        <form method="POST" action="{{ route('payments.void', $payment) }}">
                            @csrf
                            <input type="text" name="void_reason" placeholder="Reason (required)" maxlength="255"
                                   class="form-control mb-2 @error('void_reason') is-invalid @enderror" required>
                            @error('void_reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger" type="submit">Void</button>
                        </form>
                    </div>
                </div>
            @endif
        @endcan
    </div>

    <a href="{{ route('payments.index') }}" class="btn btn-outline-secondary">Back to List</a>
</x-dashboard-layout>