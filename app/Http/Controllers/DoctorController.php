<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use App\Models\Department;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;


class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $query = Doctor::with(['user', 'department']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
            ->orWhere('specialization', 'like', "%{$search}%");
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $doctors = $query->orderBy('id', 'desc')->paginate(10)->appends($request->query());
        $departments = Department::all();

        return view('doctors.index', compact('doctors', 'departments'));
    }

    public function create()
    {
        $departments = Department::all();
        return view('doctors.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email'],
            'password'       => ['required', Password::defaults()],
            'department_id'  => ['nullable', 'exists:departments,id'],
            'specialization' => ['required', 'string', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = new User([
                'name'     => $validated['name'],
                'email'    => $validated['email'],
                'password' => $validated['password'],   // hashed by the model cast
            ]);
            $user->role = 'doctor';
            $user->save();

            Doctor::create([
                'user_id'        => $user->id,
                'department_id'  => $validated['department_id'] ?? null,
                'specialization' => $validated['specialization'],
                'phone'          => $validated['phone'] ?? null,
                'email'          => $validated['email'],
            ]);
        });

        return redirect()->route('doctors.index')->with('success', 'Doctor added successfully.');
    }

    public function show(Doctor $doctor)
    {
        $doctor->load(['user', 'department']);
        $upcomingAppointments = Appointment::with('patient.user')
            ->where('doctor_id', $doctor->id)
            ->where('appointment_time', '>=', now())
            ->orderBy('appointment_time')
            ->limit(10)
            ->get();

        return view('doctors.show', compact('doctor', 'upcomingAppointments'));
    }

    public function edit(Doctor $doctor)
    {
        $doctor->load('user');
        $departments = Department::all();
        return view('doctors.edit', compact('doctor', 'departments'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $doctor->user_id,
            'department_id' => 'nullable|exists:departments,id',
            'specialization' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        $doctor->user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $doctor->update([
            'department_id' => $validated['department_id'] ?? null,
            'specialization' => $validated['specialization'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'],
        ]);

        return redirect()->route('doctors.index')->with('success', 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor)
    {
        $hasUpcoming = $doctor->appointments()
            ->where('status', 'scheduled')
            ->where('appointment_time', '>=', now())
            ->exists();

        if ($hasUpcoming) {
            return back()->with('error', 'This doctor has upcoming appointments. Reassign or cancel them first.');
        }

        DB::transaction(function () use ($doctor) {
            $user = $doctor->user;
            $doctor->delete();                       // soft delete: appointment history is kept
            if ($user) {
                $user->forceFill(['deactivated_at' => now()])->save();
                $user->delete();
            }
        });

        return redirect()->route('doctors.index')->with('success', 'Doctor removed. Their records are kept for audit.');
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