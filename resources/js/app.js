import './bootstrap';
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/* ---------- helpers ---------- */
function makeOption(value, label, selected = false) {
    const opt = document.createElement('option');
    opt.value = value;
    opt.textContent = label;   // textContent, never innerHTML
    opt.selected = selected;
    return opt;
}

/* ---------- 1. Booking form: department -> doctor -> slots ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const departmentSelect = document.getElementById('department_id');
    const doctorSelect = document.getElementById('doctor_id');
    const dateInput = document.getElementById('appointment_date');
    const slotSelect = document.getElementById('appointment_time');

    if (!departmentSelect || !doctorSelect) return;

    const allDoctors = JSON.parse(doctorSelect.dataset.allDoctors || '[]');
    const oldDoctorId = doctorSelect.dataset.oldDoctor || '';
    const oldTime = slotSelect?.dataset.oldTime || '';

    function filterDoctors(keepValue = '') {
        const deptId = departmentSelect.value;
        const filtered = allDoctors.filter(d => String(d.department_id) === String(deptId));

        doctorSelect.replaceChildren(
            makeOption('', 'Any available doctor in this department'),
            ...filtered.map(d =>
                makeOption(d.id, `${d.name ?? 'Doctor'} (${d.specialization})`, String(d.id) === String(keepValue))
            )
        );
    }

    async function loadSlots(keepValue = '') {
        if (!slotSelect || !dateInput?.value) return;

        const doctorId = doctorSelect.value;
        // "Any available doctor" has no slot endpoint yet, so fall back to a fixed list
        if (!doctorId) {
            fillFixedSlots(keepValue);
            return;
        }

        slotSelect.replaceChildren(makeOption('', 'Loading available slots...'));
        try {
            const res = await window.axios.get(`/api/doctors/${encodeURIComponent(doctorId)}/available-slots`, {
                params: { date: dateInput.value },
            });
            const slots = res.data.slots || [];
            if (slots.length === 0) {
                slotSelect.replaceChildren(makeOption('', 'No slots available this day'));
                return;
            }
            slotSelect.replaceChildren(
                ...slots.map(s => makeOption(s.value, s.label, s.value === keepValue))
            );
        } catch (e) {
            slotSelect.replaceChildren(makeOption('', 'Could not load slots'));
        }
    }

    // Fixed 30-minute list, 09:00 to 16:30. Keep in sync with the server's clinic hours.
    function fillFixedSlots(keepValue = '') {
        const options = [makeOption('', 'Select a time')];
        for (let h = 9; h < 17; h++) {
            for (const m of [0, 30]) {
                const value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
                const hour12 = h > 12 ? h - 12 : h;
                const label = `${hour12}:${String(m).padStart(2, '0')} ${h >= 12 ? 'PM' : 'AM'}`;
                options.push(makeOption(value, label, value === keepValue));
            }
        }
        slotSelect.replaceChildren(...options);
    }

    departmentSelect.addEventListener('change', () => {
        filterDoctors();
        loadSlots();
    });
    doctorSelect.addEventListener('change', () => loadSlots());
    dateInput?.addEventListener('change', () => loadSlots());

    // On page load (including after a validation error), restore the old choices
    if (departmentSelect.value) filterDoctors(oldDoctorId);
    if (slotSelect && dateInput?.value) loadSlots(oldTime);
});

/* ---------- 2. Patient instant search (XSS-safe) ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const patientSearch = document.getElementById('patient-instant-search');
    const patientResults = document.getElementById('patient-search-results');
    if (!patientSearch || !patientResults) return;

    let searchTimer;

    patientSearch.addEventListener('input', (e) => {
        clearTimeout(searchTimer);
        const q = e.target.value.trim();

        searchTimer = setTimeout(async () => {
            if (q.length < 2) {
                patientResults.replaceChildren();
                return;
            }
            try {
                const res = await window.axios.get('/api/patients/search', { params: { q } });

                const items = res.data.map(p => {
                    const a = document.createElement('a');
                    a.href = `/patients/${encodeURIComponent(p.id)}`;
                    a.className = 'd-block px-3 py-2 text-decoration-none border-bottom small';

                    const name = document.createElement('strong');
                    name.textContent = p.full_name;

                    const phone = document.createElement('span');
                    phone.className = 'text-muted';
                    phone.textContent = ` · ${p.phone ?? ''}`;

                    a.append(name, phone);
                    return a;
                });

                if (items.length) {
                    patientResults.replaceChildren(...items);
                } else {
                    const none = document.createElement('div');
                    none.className = 'px-3 py-2 text-muted small';
                    none.textContent = 'No matches';
                    patientResults.replaceChildren(none);
                }
            } catch (err) {
                patientResults.replaceChildren();
            }
        }, 300);
    });

    document.addEventListener('click', (e) => {
        if (!patientResults.contains(e.target) && e.target !== patientSearch) {
            patientResults.replaceChildren();
        }
    });
});

/* ---------- 3. Payment method extra fields ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const methodSelect = document.getElementById('payment_method');
    if (!methodSelect) return;

    // Card fields are intentionally gone, so only show the extra fields for Mobile Money and Insurance
    const groups = {
        'Mobile Money': document.getElementById('mobile_money_fields'),
        'Insurance': document.getElementById('insurance_fields'),
    };

    function toggleFields() {
        Object.values(groups).forEach(el => { if (el) el.style.display = 'none'; });
        const selected = groups[methodSelect.value];
        if (selected) selected.style.display = 'block';
    }

    methodSelect.addEventListener('change', toggleFields);
    toggleFields();
});

/* ---------- 4. Auto-dismiss the success alert ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const successAlert = document.querySelector('.alert-success');
    if (!successAlert) return;

    setTimeout(() => {
        bootstrap.Alert.getOrCreateInstance(successAlert).close();
    }, 8000);   // 8 s: long enough to read "Your assigned doctor is..."
});

/* ---------- Fee display (read-only, set by the server) ---------- */
document.addEventListener('DOMContentLoaded', () => {
    const dept = document.getElementById('department_id');
    const out = document.getElementById('fee_display');
    if (!dept || !out) return;

    const show = () => {
        const fee = dept.selectedOptions[0]?.dataset.fee;
        out.textContent = fee ? `UGX ${Number(fee).toLocaleString('en-US')}` : 'Select a department';
    };
    dept.addEventListener('change', show);
    show();
});