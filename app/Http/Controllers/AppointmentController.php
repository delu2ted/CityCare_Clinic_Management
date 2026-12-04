<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Department;
use App\Models\Payment;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['patient.user', 'doctor.user', 'department']);

        $user = auth()->user();
    if ($user->role === 'doctor') {
        $user->doctor
            ? $query->where('doctor_id', $user->doctor->id)
            : $query->whereRaw('1 = 0');          // no doctor record -> see nothing
    } elseif ($user->role === 'patient') {
        $user->patient
            ? $query->where('patient_id', $user->patient->id)
            : $query->whereRaw('1 = 0');
    }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_time', $request->date);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient.user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                ->orWhereHas('doctor.user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $appointments = $query->orderByDesc('appointment_time')->paginate(10)->appends($request->query());

        return view('appointments.index', compact('appointments'));
    }

    public function create()
    {
        $this->authorize('create', Appointment::class);

    $isStaff = in_array(auth()->user()->role, ['admin', 'receptionist'], true);
    $patients = $isStaff ? Patient::with('user')->get() : collect();   // patients no longer get the list
    $doctors = Doctor::with('user')->get();
    $departments = Department::all();

    return view('appointments.create', compact('patients', 'doctors', 'departments'));
}

public function store(Request $request)
{
    $this->authorize('create', Appointment::class);

    // A patient can only book for themselves
    if (auth()->user()->role === 'patient') {
        $request->merge(['patient_id' => auth()->user()->patient?->id]);
    }

    $validated = $request->validate([
        'patient_id'       => ['required', 'exists:patients,id'],
        'department_id'    => ['required', 'exists:departments,id'],
        'doctor_id'        => ['nullable', Rule::exists('doctors', 'id')->where('department_id', $request->input('department_id'))],
        'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        'appointment_time' => ['required', 'date_format:H:i'],
        'notes'            => ['nullable', 'string', 'max:1000'],
        'payment_method'   => ['required', Rule::in(config('clinic.payment_methods'))],
    ], [
        'doctor_id.exists' => 'That doctor does not work in the selected department.',
    ]);

    $dateTime = $this->resolveSlot($validated['appointment_date'], $validated['appointment_time']);

    // The fee comes from the server. Any "amount" in the request is ignored.
    $fee = Department::findOrFail($validated['department_id'])->consultation_fee
        ?? config('clinic.default_fee');

    $appointment = DB::transaction(function () use ($validated, $dateTime, $fee) {
        // Always lock in the same order (patient, then doctors by id) to avoid deadlocks
        Patient::whereKey($validated['patient_id'])->lockForUpdate()->firstOrFail();

        if ($this->patientBusy((int) $validated['patient_id'], $dateTime)) {
            throw ValidationException::withMessages([
                'appointment_time' => 'This patient already has an appointment at that time.',
            ]);
        }

        if (! empty($validated['doctor_id'])) {
            Doctor::whereKey($validated['doctor_id'])->lockForUpdate()->firstOrFail();
            $doctorId = (int) $validated['doctor_id'];

            if ($this->doctorBusy($doctorId, $dateTime)) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'That doctor is already booked at that time. Please choose another slot.',
                ]);
            }
        } else {
            $doctors = Doctor::where('department_id', $validated['department_id'])
                ->orderBy('id')->lockForUpdate()->get();

            $doctorId = $this->pickDoctor($doctors, $dateTime);

            if (! $doctorId) {
                throw ValidationException::withMessages([
                    'appointment_time' => 'No doctors are available in this department at that time. Try another time.',
                ]);
            }
        }

        $appointment = Appointment::create([
            'patient_id'       => $validated['patient_id'],
            'doctor_id'        => $doctorId,
            'department_id'    => $validated['department_id'],
            'appointment_time' => $dateTime,
            'status'           => 'scheduled',
            'notes'            => $validated['notes'] ?? null,
        ]);

        Payment::create([
            'appointment_id' => $appointment->id,
            'patient_id'     => $appointment->patient_id,
            'amount'         => $fee,
            'payment_method' => $validated['payment_method'],
            'status'         => 'pending',
        ]);

        return $appointment;
    });

    $appointment->load('doctor.user');

    return redirect()->route('appointments.show', $appointment)
        ->with('success', 'Appointment booked. Your doctor is '
            . ($appointment->doctor->user->name ?? 'to be confirmed') . '. Payment status: pending.');
}

    //Helper method to auto-pick the best doctor
    private function findBestDoctor($departmentId, $dateTime, $bufferMinutes = 5)
    {
        $doctors = Doctor::where('department_id', $departmentId)->get();

        $windowStart = (clone $dateTime)->subMinutes($bufferMinutes);
        $windowEnd = (clone $dateTime)->addMinutes($bufferMinutes);

        $eligible = [];

        foreach ($doctors as $doctor) {
            $clash = Appointment::where('doctor_id', $doctor->id)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('appointment_time', [$windowStart, $windowEnd])
                ->exists();

            if (!$clash) {
                $todayCount = Appointment::where('doctor_id', $doctor->id)
                    ->whereDate('appointment_time', $dateTime->toDateString())
                    ->where('status', '!=', 'cancelled')
                    ->count();

                $eligible[] = ['doctor' => $doctor, 'count' => $todayCount];
            }
        }

        if (empty($eligible)) {
            return null;
        }

        usort($eligible, fn ($a, $b) => $a['count'] <=> $b['count']);

        return $eligible[0]['doctor'];
    }

    public function show(Appointment $appointment)
    {
        $this->authorize('view', $appointment);

        $appointment->load(['patient.user', 'doctor.user', 'department', 'payment']);
        return view('appointments.show', compact('appointment'));
    }

    public function editConsultation(Appointment $appointment)
    {
        $this->authorize('consult', $appointment);
    return view('appointments.consultation', compact('appointment'));

    }

    public function updateConsultation(Request $request, Appointment $appointment)
    {
        $this->authorize('consult', $appointment);

        $validated = $request->validate([
            'diagnosis' => 'nullable|string',
            'consultation_notes' => 'nullable|string',
            'prescription' => 'nullable|string',
            'status' => 'required|in:scheduled,completed,cancelled,no_show',
        ]);

        $appointment->update($validated);

        return redirect()->route('appointments.show', $appointment)
            ->with('success', 'Consultation notes saved.');
    }

    public function edit(Appointment $appointment)
    {
        $this->authorize('update', $appointment);
        $patients = Patient::with('user')->get();
        $doctors = Doctor::with('user')->get();
        $departments = Department::all();

        return view('appointments.edit', compact('appointment', 'patients', 'doctors', 'departments'));
    }

    public function update(Request $request, Appointment $appointment)
{
    $this->authorize('update', $appointment);

    $validated = $request->validate([
        'patient_id'       => ['required', 'exists:patients,id'],
        'doctor_id'        => ['required', 'exists:doctors,id'],
        'department_id'    => ['nullable', 'exists:departments,id'],
        'appointment_date' => ['required', 'date_format:Y-m-d'],
        'appointment_time' => ['required', 'date_format:H:i'],
        'status'           => ['required', 'in:scheduled,completed,cancelled,no_show'],
        'notes'            => ['nullable', 'string', 'max:1000'],
    ]);

    $requested = Carbon::createFromFormat('Y-m-d H:i', $validated['appointment_date'].' '.$validated['appointment_time']);
    $changed = ! $requested->equalTo($appointment->appointment_time->copy()->startOfMinute());
    $dateTime = $changed
        ? $this->resolveSlot($validated['appointment_date'], $validated['appointment_time'])
        : $requested;

    DB::transaction(function () use ($validated, $dateTime, $appointment) {
        Doctor::whereKey($validated['doctor_id'])->lockForUpdate()->firstOrFail();

        if ($validated['status'] !== 'cancelled'
            && $this->doctorBusy((int) $validated['doctor_id'], $dateTime, $appointment->id)) {
            throw ValidationException::withMessages([
                'appointment_time' => 'This doctor already has another appointment at that time.',
            ]);
        }

        $appointment->update([
            'patient_id'       => $validated['patient_id'],
            'doctor_id'        => $validated['doctor_id'],
            'department_id'    => $validated['department_id'] ?? null,
            'appointment_time' => $dateTime,
            'status'           => $validated['status'],
            'notes'            => $validated['notes'] ?? null,
        ]);
    });

    return redirect()->route('appointments.index')->with('success', 'Appointment updated successfully.');
}

    public function destroy(Appointment $appointment)
    {
        $this->authorize('delete', $appointment);
        $appointment->delete();
        return redirect()->route('appointments.index')->with('success', 'Appointment cancelled and removed.');
    }


private function resolveSlot(string $date, string $time): Carbon
{
    $dt    = Carbon::createFromFormat('Y-m-d H:i', "$date $time");
    $open  = Carbon::createFromFormat('Y-m-d H:i', "$date ".config('clinic.open'));
    $close = Carbon::createFromFormat('Y-m-d H:i', "$date ".config('clinic.close'));

    if ($dt->lt($open) || $dt->gte($close)) {
        throw ValidationException::withMessages([
            'appointment_time' => 'Appointments run from '.$open->format('g:i A').' to '.$close->format('g:i A').'.',
        ]);
    }

    if ($dt->minute % config('clinic.slot_minutes') !== 0) {
        throw ValidationException::withMessages([
            'appointment_time' => 'Please choose a time on a '.config('clinic.slot_minutes').'-minute slot.',
        ]);
    }

    if ($dt->lte(now())) {
        throw ValidationException::withMessages([
            'appointment_time' => 'That time has already passed. Please choose a later slot.',
        ]);
    }

    return $dt;
}

private function slotWindow(Carbon $dt): array
{
    $m = config('clinic.slot_minutes') - 1;   // anything within one slot counts as a clash
    return [$dt->copy()->subMinutes($m), $dt->copy()->addMinutes($m)];
}

private function doctorBusy(int $doctorId, Carbon $dt, ?int $ignoreId = null): bool
{
    return Appointment::where('doctor_id', $doctorId)
        ->where('status', '!=', 'cancelled')
        ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
        ->whereBetween('appointment_time', $this->slotWindow($dt))
        ->exists();
}

private function patientBusy(int $patientId, Carbon $dt): bool
{
    return Appointment::where('patient_id', $patientId)
        ->where('status', '!=', 'cancelled')
        ->whereBetween('appointment_time', $this->slotWindow($dt))
        ->exists();
}

private function pickDoctor($doctors, Carbon $dt): ?int
{
    $ids = $doctors->pluck('id');

    $busy = Appointment::whereIn('doctor_id', $ids)
        ->where('status', '!=', 'cancelled')
        ->whereBetween('appointment_time', $this->slotWindow($dt))
        ->pluck('doctor_id')->all();

    $load = Appointment::whereIn('doctor_id', $ids)
        ->where('status', '!=', 'cancelled')
        ->whereDate('appointment_time', $dt->toDateString())
        ->selectRaw('doctor_id, COUNT(*) as total')
        ->groupBy('doctor_id')
        ->pluck('total', 'doctor_id');

    return $doctors->reject(fn ($d) => in_array($d->id, $busy))
        ->sortBy(fn ($d) => $load[$d->id] ?? 0)
        ->first()?->id;
}

public function availableSlots(Doctor $doctor, Request $request)
{
    $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

    $date  = $request->query('date');
    $step  = config('clinic.slot_minutes');
    $start = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "$date ".config('clinic.open'));
    $end   = \Carbon\Carbon::createFromFormat('Y-m-d H:i', "$date ".config('clinic.close'));

    $booked = Appointment::where('doctor_id', $doctor->id)
        ->whereDate('appointment_time', $date)
        ->where('status', '!=', 'cancelled')
        ->pluck('appointment_time')
        ->map(fn ($t) => \Carbon\Carbon::parse($t)->format('H:i'))
        ->all();

    $slots = [];
    for ($t = $start->copy(); $t->lt($end); $t->addMinutes($step)) {
        if (! in_array($t->format('H:i'), $booked, true) && $t->gt(now())) {
            $slots[] = ['value' => $t->format('H:i'), 'label' => $t->format('g:i A')];
        }
    }

    return response()->json(['slots' => $slots]);
}
}