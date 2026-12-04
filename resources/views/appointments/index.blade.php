<x-dashboard-layout>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 mb-0">Appointments</h2>
        <a href="{{ route('appointments.create') }}" class="btn btn-primary">Book Appointment</a>
    </div>

    <div class="dash-panel mb-3">
        <form method="GET" class="row g-2">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search patient or doctor..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach(['scheduled','completed','cancelled','no_show'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <input type="date" name="date" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-secondary w-100" type="submit">Filter</button>
            </div>
        </form>
    </div>

    @php
        $role = auth()->user()->role;
        $canEdit = in_array($role, ['admin', 'receptionist']);
        $canDelete = $role === 'admin';
    @endphp

    <div class="dash-panel">
        @if($appointments->count())
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Patient</th><th>Doctor</th><th>Department</th><th>Date &amp; Time</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    @foreach($appointments as $appt)
                        <tr>
                            <td>{{ $appt->patient->user->name ?? 'N/A' }}</td>
                            <td>{{ $appt->doctor->user->name ?? 'N/A' }}</td>
                            <td>{{ $appt->department->name ?? '—' }}</td>
                            <td>{{ $appt->appointment_time->format('d M Y, H:i') }}</td>
                            <td><x-status-badge :status="$appt->status" /></td>
                            <td>
                                <a href="{{ route('appointments.show', $appt) }}" class="btn btn-sm btn-outline-secondary">View</a>

                                @if($canEdit)
                                    <a href="{{ route('appointments.edit', $appt) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                @endif

                                @if($canDelete)
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAppt{{ $appt->id }}">Delete</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Modals sit outside the table so Bootstrap doesn't flicker inside hover rows --}}
            @if($canDelete)
                @foreach($appointments as $appt)
                    <x-confirm-delete-modal
                        :id="'deleteAppt' . $appt->id"
                        :action="route('appointments.destroy', $appt)"
                        title="Remove Appointment?"
                        message="This removes it from the lists. The record is kept for audit. To simply cancel it, use Edit and set the status to Cancelled."
                    />
                @endforeach
            @endif

            <div class="mt-3">{{ $appointments->links() }}</div>
        @else
            <p class="text-muted mb-0">No appointments found.</p>
        @endif
    </div>
</x-dashboard-layout>