<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'partially_paid', 'paid', 'refunded', 'void'])],
        ]);

        $query = Payment::with(['appointment', 'patient.user']);

        $user = auth()->user();
        if ($user->role === 'patient') {
            $user->patient
                ? $query->where('patient_id', $user->patient->id)
                : $query->whereRaw('1 = 0');
        }

        if ($request->status === 'void') {
            $query->whereNotNull('voided_at');
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status)->whereNull('voided_at');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('patient.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
        }

        $payments = $query->orderByDesc('created_at')->paginate(10)->appends($request->query());

        return view('payments.index', compact('payments'));
    }

    public function create(Request $request)
    {
        $this->authorize('receive', new Payment());

        $appointments = Appointment::with(['patient.user', 'doctor.user', 'department'])
            ->whereDoesntHave('payment')
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('appointment_time')
            ->get();

        $selectedAppointmentId = $request->query('appointment_id');

        return view('payments.create', compact('appointments', 'selectedAppointmentId'));
    }

    public function store(Request $request)
    {
        $this->authorize('receive', new Payment());

        $validated = $request->validate([
            'appointment_id' => [
                'required',
                Rule::exists('appointments', 'id')->whereNull('deleted_at'),
                Rule::unique('payments', 'appointment_id'),
            ],
            'payment_method' => ['required', Rule::in(config('clinic.payment_methods'))],
            'notes'          => ['nullable', 'string', 'max:1000'],
        ]);

        $appointment = Appointment::with('department')->findOrFail($validated['appointment_id']);

        // The amount due comes from the department's fee, never from the form
        $payment = Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id'     => $appointment->patient_id,
            'amount'         => $appointment->department?->consultation_fee ?? config('clinic.default_fee'),
            'payment_method' => $validated['payment_method'],
            'status'         => 'pending',
            'notes'          => $validated['notes'] ?? null,
        ]);

        return redirect()->route('payments.show', $payment)
            ->with('success', 'Payment record created. Record the money received below.');
    }

    public function show(Payment $payment)
    {
        $this->authorize('view', $payment);

        $payment->load(['appointment.doctor.user', 'patient.user', 'recorder']);

        return view('payments.show', compact('payment'));
    }

    public function receive(Request $request, Payment $payment)
    {
        $this->authorize('receive', $payment);

        $validated = $request->validate([
            'received'       => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', Rule::in(config('clinic.payment_methods'))],
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);

            if (! $locked->isOpen()) {
                throw ValidationException::withMessages([
                    'received' => 'This payment is not open for further payments.',
                ]);
            }
            if ((float) $validated['received'] > $locked->balance + 0.001) {
                throw ValidationException::withMessages([
                    'received' => 'That is more than the balance of UGX '.number_format($locked->balance, 0).'.',
                ]);
            }

            $locked->receive((float) $validated['received'], $validated['payment_method'], auth()->id());
        });

        return redirect()->route('payments.show', $payment)->with('success', 'Payment recorded.');
    }

    public function refund(Request $request, Payment $payment)
    {
        $this->authorize('refund', $payment);

        $validated = $request->validate(['refund_reason' => ['required', 'string', 'max:255']]);

        DB::transaction(function () use ($payment, $validated) {
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($locked->voided_at
                || ! in_array($locked->status, ['paid', 'partially_paid'], true)
                || (float) $locked->amount_paid <= 0) {
                throw ValidationException::withMessages([
                    'refund_reason' => 'Only payments with money received can be refunded.',
                ]);
            }

            $locked->markRefunded($validated['refund_reason'], auth()->id());
        });

        return redirect()->route('payments.show', $payment)->with('success', 'Payment marked as refunded.');
    }

    public function void(Request $request, Payment $payment)
    {
        $this->authorize('voidPayment', $payment);

        $validated = $request->validate(['void_reason' => ['required', 'string', 'max:255']]);

        DB::transaction(function () use ($payment, $validated) {
            $locked = Payment::lockForUpdate()->findOrFail($payment->id);

            $hasMoney = (float) $locked->amount_paid > 0 && $locked->status !== 'refunded';

            if ($locked->voided_at || $hasMoney) {
                throw ValidationException::withMessages([
                    'void_reason' => 'Money has been received. Refund the payment before voiding it.',
                ]);
            }

            $locked->markVoid($validated['void_reason'], auth()->id());
        });

        return redirect()->route('payments.show', $payment)->with('success', 'Payment voided.');
    }
}