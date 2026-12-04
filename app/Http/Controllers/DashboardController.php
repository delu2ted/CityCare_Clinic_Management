<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        return match (Auth::user()->role) {
            'admin'        => $this->admin(),
            'doctor'       => $this->doctor(),
            'patient'      => $this->patient(),
            'cashier'      => $this->cashier(),
            'receptionist' => $this->receptionist(),
            default        => view('dashboard.admin', [
                'doctorCount' => 0, 'patientCount' => 0, 'appointmentCount' => 0,
                'income' => 0, 'monthlyTraffic' => collect(),
            ]),
        };
    }

    private function outstanding($query)
    {
        return $query->active()->whereIn('status', ['pending', 'partially_paid']);
    }

    protected function admin()
    {
        $doctorCount = Doctor::count();
        $patientCount = Patient::count();
        $appointmentCount = Appointment::whereDate('appointment_time', today())
            ->where('status', '!=', 'cancelled')->count();

        $income = Payment::active()->where('status', '!=', 'refunded')->sum('amount_paid');

        // Counted in PHP so it works on MySQL and SQLite
        $monthlyTraffic = Appointment::whereYear('appointment_time', now()->year)
            ->where('status', '!=', 'cancelled')
            ->get(['appointment_time'])
            ->countBy(fn ($a) => $a->appointment_time->month);

        return view('dashboard.admin', compact('doctorCount', 'patientCount', 'appointmentCount', 'income', 'monthlyTraffic'));
    }

    protected function doctor()
    {
        $doctor = Auth::user()->doctor;

        $todayCount = $doctor
            ? Appointment::where('doctor_id', $doctor->id)->whereDate('appointment_time', today())
                ->where('status', '!=', 'cancelled')->count()
            : 0;

        $upcoming = $doctor
            ? Appointment::with('patient.user')->where('doctor_id', $doctor->id)
                ->where('status', 'scheduled')->where('appointment_time', '>=', now())
                ->orderBy('appointment_time')->limit(5)->get()
            : collect();

        $completedCount = $doctor
            ? Appointment::where('doctor_id', $doctor->id)->where('status', 'completed')->count()
            : 0;

        return view('dashboard.doctor', compact('todayCount', 'upcoming', 'completedCount'));
    }

    protected function patient()
    {
        $patient = Auth::user()->patient;

        $upcoming = $patient
            ? Appointment::with(['doctor.user', 'payment'])->where('patient_id', $patient->id)
                ->where('status', 'scheduled')->where('appointment_time', '>=', now())
                ->orderBy('appointment_time')->limit(5)->get()
            : collect();

        $visitHistoryCount = $patient
            ? Appointment::where('patient_id', $patient->id)->where('status', 'completed')->count()
            : 0;

        $balanceDue = $patient
            ? (float) $this->outstanding(Payment::where('patient_id', $patient->id))
                ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as due')->value('due')
            : 0;

        return view('dashboard.patient', compact('upcoming', 'visitHistoryCount', 'balanceDue'));
    }

    protected function cashier()
    {
        $pendingCount = $this->outstanding(Payment::query())->count();

        $pendingTotal = (float) $this->outstanding(Payment::query())
            ->selectRaw('COALESCE(SUM(amount - amount_paid), 0) as due')->value('due');

        // paid_at is the date of the latest payment on a record, so a partly-paid
        // record paid on two different days is counted on its latest day only.
        $todayCollected = Payment::active()->whereIn('status', ['paid', 'partially_paid'])
            ->whereDate('paid_at', today())->sum('amount_paid');

        return view('dashboard.cashier', compact('pendingCount', 'pendingTotal', 'todayCollected'));
    }

    protected function receptionist()
    {
        $base = Appointment::with(['patient.user', 'doctor.user'])
            ->whereDate('appointment_time', today())->where('status', '!=', 'cancelled');

        $todayCount = (clone $base)->count();
        $todayList = $base->orderBy('appointment_time')->limit(6)->get();

        return view('dashboard.receptionist', compact('todayCount', 'todayList'));
    }
}