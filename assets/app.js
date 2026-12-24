
'use strict';

let token = '', user = null, patients = [], appointments = [], users = [];
const $ = id => document.getElementById(id);

function message(s, error = false) {
    $('message').textContent = s;
    $('message').className = 'message' + (error ? ' error' : '');
}

async function api(endpoint, data = null) {
    const [path, query] = endpoint.split('?');

    const url = 'api/' + path + '.php' +
        (query !== undefined ? '?' + query : '');

    const r = await fetch(url, {
        method: data === null ? 'GET' : 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': token
        },
        body: data === null ? undefined : JSON.stringify(data)
    });

    let x;

    try {
        x = await r.json();
    } catch {
        throw Error('Unexpected server response');
    }

    if (!r.ok) {
        throw Error(x.error || 'Request failed');
    }

    return x;
}

async function action(fn) {
    try {
        await fn();
    } catch (e) {
        message(e.message || 'Something went wrong. Please try again.', true);
    }
}

function row(tbody, values, buttons) {
    const tr = document.createElement('tr');

    values.forEach(v => {
        const td = document.createElement('td');
        td.textContent = v ?? '';
        tr.append(td);
    });

    const td = document.createElement('td');
    td.className = 'actions';

    buttons.forEach(([name, fn, danger]) => {
        const b = document.createElement('button');
        b.textContent = name;

        if (danger) b.className = 'danger';

        b.onclick = () => action(fn);
        td.append(b);
    });

    tr.append(td);
    $(tbody).append(tr);
}

function tableStatus(tbodyId, text) {
    const tr = document.createElement('tr');
    const td = document.createElement('td');

    td.colSpan = 6;
    td.textContent = text;
    td.className = 'table-status';

    tr.appendChild(td);
    $(tbodyId).appendChild(tr);
}
function tab(name) {

    if (name === 'medicalRecords' &&
        !canAccessMedicalRecords()) {
        return;
    }

    for (const id of [
        'patients',
        'appointments',
        'users',
        'doctors',
        'departments',
        'dashboard',
        'medicalRecords'
    ]) {
        $(id).classList.toggle('hidden', id !== name);
    }

    if (['doctors', 'departments', 'dashboard'].includes(name)) {
        action(() => window.layaModule.show(name));
        return;
    }

    if (name === 'patients') {
        action(loadPatients);
    }

    if (name === 'appointments') {
        action(async () => {
            await loadPatientOptions();
            await loadDoctorOptions();
            await loadAppointments();
        });
    }

    if (name === 'users') {
        action(loadUsers);
    }

    if (name === 'medicalRecords') {
        action(loadMedicalRecords);
    }
}
async function boot() {
    try {
        const x = await api('auth');
        user = x.user;

        const canManageAppointments =
            user.role === 'Administrator' ||
            user.role === 'Receptionist';

        $('appointmentNewWrapper').hidden = !canManageAppointments;
        const canManagePatients =
            user.role === 'Administrator' ||
            user.role === 'Receptionist';

        $('patientNewWrapper').hidden = !canManagePatients;
        $('patientFormWrapper').hidden = !canManagePatients;

        token = x.csrf;

        $('login').classList.add('hidden');
        $('app').classList.remove('hidden');

        $('identity').textContent =
            user.name + ' (' + user.role + ')';

        $('usersTab').classList.toggle(
            'hidden',
            user.role !== 'Administrator'
        );

        $('medicalRecordsTab').classList.toggle(
            'hidden',
            user.role !== 'Administrator' &&
            user.role !== 'Doctor'
        );

        $('medicalRecordForm').reset();
        $('medicalAppointment').disabled = false;
        $('medicalRecordFormWrapper').hidden = true;
        $('medicalRecordRows').replaceChildren();
        $('medicalRecordSearch').value = '';

        medicalRecords = [];
        medicalAppointments = [];

        window.layaModule.init(user, token);
        tab('dashboard');

    } catch (error) {

        console.error('BOOT ERROR:', error);

        $('login').classList.remove('hidden');
        $('app').classList.add('hidden');
    }
}

$('loginForm').onsubmit = e => {
    e.preventDefault();

    action(async () => {
        const f = new FormData(e.target);

        const x = await api('auth', {
            action: 'login',
            username: f.get('username'),
            password: f.get('password')
        });

        token = x.csrf;
        user = x.user;

        message('Signed in');
        await boot();
    });
};

$('logout').onclick = () => action(async () => {
    await api('auth', { action: 'logout' });

    token = '';
    user = null;

    medicalRecords = [];
    medicalAppointments = [];

    $('medicalRecordRows').replaceChildren();
    $('medicalRecordForm').reset();
    $('medicalAppointment').replaceChildren();
    $('medicalRecordFormWrapper').hidden = true;
    $('medicalRecordSearch').value = '';

    message('Signed out');
    await boot();
});

document.querySelectorAll('[data-tab]').forEach(b => {
    b.onclick = () => tab(b.dataset.tab);
});

// PATIENTS

async function loadPatients() {
    $('patientRows').replaceChildren();
    tableStatus('patientRows', 'Loading patients...');

    const q = encodeURIComponent($('patientSearch').value);
    const x = await api('patients?q=' + q);

    patients = x.data;
    $('patientRows').replaceChildren();

    if (patients.length === 0) {
        tableStatus('patientRows', 'No patients found.');
        return;
    }

    for (const p of patients) {
        const actions = [];

        if (
            user.role === 'Administrator' ||
            user.role === 'Receptionist'
        ) {
            actions.push(['Edit', () => {
                const form = $('patientForm');

                $('patientSuccess').hidden = true;
                clearPatientPhoneError();

                for (const [k, v] of Object.entries(p)) {
                    const el = form.elements.namedItem(
                        k === 'PatientID' ? 'id' : k
                    );

                    if (el) el.value = v ?? '';
                }

                form.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }]);
        }

        if (user.role === 'Administrator') {
            actions.push(['Delete', async () => {
                if (!confirm('Delete this patient?')) return;

                await api('patients', {
                    action: 'delete',
                    id: p.PatientID
                });

                message('Deleted');
                await loadPatients();
            }, true]);
        }

        row('patientRows', [
            p.PatientID,
            p.FirstName + ' ' + p.LastName,
            p.DateOfBirth,
            p.Gender,
            p.Phone
        ], actions);
    }
}
$('patientSearch').oninput = () => action(loadPatients);

const patientForm = $('patientForm');
const patientPhone = patientForm.elements.namedItem('Phone');

function clearPatientPhoneError() {
    const error = $('patientPhoneError');
    error.textContent = '';
    error.hidden = true;
    patientPhone.classList.remove('input-error');
}

function showPatientPhoneError(text) {
    const error = $('patientPhoneError');
    error.textContent = text;
    error.hidden = false;
    patientPhone.classList.add('input-error');
}

patientPhone.addEventListener('input', () => {
    clearPatientPhoneError();
    $('patientSuccess').hidden = true;
});

patientForm.addEventListener('input', () => {
    $('patientSuccess').hidden = true;
});

patientForm.addEventListener('change', () => {
    $('patientSuccess').hidden = true;
});

patientForm.onsubmit = e => {
    e.preventDefault();

    clearPatientPhoneError();

    const digits = patientPhone.value.replace(/-/g, '');

    if (!/^[0-9]{10}$/.test(digits)) {
        showPatientPhoneError(
            'Phone number must contain exactly 10 digits.'
        );
        patientPhone.focus();
        return;
    }

    action(async () => {
        const d = Object.fromEntries(new FormData(patientForm));
        d.action = d.id ? 'update' : 'create';

        try {
            await api('patients', d);
        } catch (error) {
            const text = error.message || '';

            if (
                text.includes('phone number is already used') ||
                text.includes('Phone number must contain exactly 10 digits')
            ) {
                showPatientPhoneError(text);
                patientPhone.focus();
                return;
            }

            throw error;
        }

        patientForm.reset();
        clearPatientPhoneError();

        const success = $('patientSuccess');
        success.textContent = '✓ Patient saved successfully!';
        success.hidden = false;

        await loadPatients();
    });
};

// APPOINTMENTS

let appointmentPatients = [];

async function loadPatientOptions() {
    const response = await api('patients');
    appointmentPatients = response.data;

    const suggestions = $('patientSuggestions');
    suggestions.replaceChildren();

    for (const p of appointmentPatients) {
        const option = document.createElement('option');
        option.value =
            `#${p.PatientID} — ${p.FirstName} ${p.LastName}`;

        suggestions.appendChild(option);
    }
}

function syncPatientSelection() {
    const input = $('patientAutocomplete');
    const hidden = $('appointmentPatient');

    const selected = appointmentPatients.find(p =>
        input.value ===
        `#${p.PatientID} — ${p.FirstName} ${p.LastName}`
    );

    hidden.value = selected ? selected.PatientID : '';

    input.setCustomValidity(
        selected ? '' : 'Please select a patient from the suggestions'
    );
}

$('patientAutocomplete').addEventListener(
    'input',
    syncPatientSelection
);

$('patientAutocomplete').addEventListener(
    'change',
    syncPatientSelection
);

async function loadDoctorOptions() {
    const response = await api('doctors');
    const select = $('appointmentDoctor');

    const previousValue = select.value;

    select.replaceChildren(
        new Option('Select doctor', '')
    );

    for (const doctor of response.data) {
        const option = new Option(
            `#${doctor.DoctorID} — ${doctor.FirstName} ${doctor.LastName}`,
            doctor.DoctorID
        );

        select.add(option);
    }

    select.value = previousValue;
}

async function loadAppointments() {
    $('appointmentRows').replaceChildren();
    tableStatus('appointmentRows', 'Loading appointments...');

    const q = encodeURIComponent($('appointmentSearch').value);
    const x = await api('appointments?q=' + q);

    appointments = x.data;
    let appointmentRecords = [];

if (user.role === 'Doctor' ||
    user.role === 'Administrator') {

    const recordsResponse = await api('medical_records?q=');

    appointmentRecords = recordsResponse.data;
}
    $('appointmentRows').replaceChildren();

    if (appointments.length === 0) {
        tableStatus('appointmentRows', 'No appointments found.');
        return;
    }

    for (const a of appointments) {
        const actions = [];
if ((user.role === 'Doctor' ||
     user.role === 'Administrator') &&
     a.Status === 'Completed') {

    const existingRecord = appointmentRecords.find(
        record =>
            String(record.AppointmentID) ===
            String(a.AppointmentID)
    );

    actions.push([
        existingRecord
            ? 'Edit Prescription'
            : 'Write Prescription',

        async () => {

            tab('medicalRecords');

            if (existingRecord) {
                await editMedicalRecord(existingRecord);
            } else {
                await openMedicalRecord(a);
            }
        }
    ]);
}
        if (
            user.role === 'Administrator' ||
            user.role === 'Receptionist'
        ) {
            actions.push(['Edit', async () => {
                const form = $('appointmentForm');

                if (!appointmentPatients.length) {
                    await loadPatientOptions();
                }

                for (const [k, v] of Object.entries(a)) {
                    const el = form.elements.namedItem(
                        k === 'AppointmentID' ? 'id' : k
                    );

                    if (el) {
                        el.value = k === 'AppointmentDate' && v
                            ? v.replace(' ', 'T').slice(0, 16)
                            : v ?? '';
                    }
                }

                const patient = appointmentPatients.find(
                    p => String(p.PatientID) === String(a.PatientID)
                );

                $('patientAutocomplete').value = patient
                    ? `#${patient.PatientID} — ${patient.FirstName} ${patient.LastName}`
                    : '';

                syncPatientSelection();

                form.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }]);
        }

        if (user.role === 'Administrator') {
            actions.push(['Delete', async () => {
                if (!confirm('Delete this appointment?')) return;

                await api('appointments', {
                    action: 'delete',
                    id: a.AppointmentID
                });

                message('Deleted');
                await loadAppointments();
            }, true]);
        }

        row('appointmentRows', [
            a.AppointmentID,
            a.PatientName,
            a.DoctorName,
            a.AppointmentDate,
            a.Status
        ], actions);
    }
}

$('appointmentSearch').oninput = () => action(loadAppointments);

$('appointmentNew').onclick = () => {
    const form = $('appointmentForm');

    form.reset();
    form.elements.id.value = '';

    $('patientAutocomplete').setCustomValidity('');
    $('appointmentDoctor').setCustomValidity('');

    form.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });

    setTimeout(() => {
        $('appointmentPatient').focus({
            preventScroll: true
        });
    }, 500);
};

// USERS

async function loadUsers() {
    if (user.role !== 'Administrator') return;

    $('userRows').replaceChildren();
    tableStatus('userRows', 'Loading users...');

    const x = await api('users');
    users = x.data;

    $('userRows').replaceChildren();

    if (users.length === 0) {
        tableStatus('userRows', 'No users found.');
        return;
    }

    for (const u of users) {
        row('userRows', [
            u.UserID,
            u.Username,
            u.FullName,
            u.Role,
            u.IsActive ? 'Yes' : 'No'
        ], [
            ['Toggle active', async () => {
                if (!confirm('Change account active status?')) return;

                await api('users', {
                    action: 'update',
                    id: u.UserID,
                    FullName: u.FullName,
                    Role: u.Role,
                    IsActive: Number(u.IsActive) === 1 ? 0 : 1
                });

                message('Updated');
                await loadUsers();
            }],
            ['Reset password', async () => {
                openResetPassword(u.UserID);
            }]
        ]);
    }
}

const userRoleSelect = $('userForm').elements['Role'];
const userDoctorSelect = $('userDoctorID');
const doctorSelectWrapper = $('doctorSelectWrapper');

async function updateUserDoctorSelection() {
    const isDoctor = userRoleSelect.value === 'Doctor';

    doctorSelectWrapper.hidden = !isDoctor;
    userDoctorSelect.required = isDoctor;

    if (!isDoctor) {
        userDoctorSelect.value = '';
        return;
    }

    const response = await api('users?list=doctors');

    userDoctorSelect.replaceChildren(
        new Option('-- Select Doctor --', '')
    );

    for (const doctor of response.data) {
        userDoctorSelect.add(
            new Option(
                `#${doctor.DoctorID} — ${doctor.DoctorName}`,
                doctor.DoctorID
            )
        );
    }
}

userRoleSelect.addEventListener('change', () => {
    action(updateUserDoctorSelection);
});

$('userForm').onsubmit = e => {
    e.preventDefault();

    const form = e.target;
    const d = Object.fromEntries(new FormData(form));
    const passwordInput = form.elements['Password'];
    const error = $('userPasswordError');
    const success = $('userSuccess');

    error.hidden = true;
    passwordInput.classList.remove('input-error');
    success.hidden = true;

    const password = d.Password || '';
    const confirmPassword = form.elements['ConfirmPassword'].value;
    const confirmError = $('userConfirmPasswordError');
    const confirmInput = form.elements['ConfirmPassword'];

    confirmError.hidden = true;
    confirmInput.classList.remove('input-error');

    if (
        password.length < 10 ||
        !/[A-Z]/.test(password) ||
        !/[a-z]/.test(password) ||
        !/[0-9]/.test(password) ||
        !/[^A-Za-z0-9]/.test(password)
    ) {
        error.textContent =
            'Password must contain at least 10 characters, an uppercase letter, a lowercase letter, a number, and a special character.';

        error.hidden = false;
        passwordInput.classList.add('input-error');
        return;
    }

    if (password !== confirmPassword) {
        confirmError.textContent = 'Passwords do not match.';
        confirmError.hidden = false;
        confirmInput.classList.add('input-error');
        return;
    }

    action(async () => {
        await api('users', { action: 'create', ...d });

        success.textContent = '✓ Account created successfully!';
        success.hidden = false;

        form.reset();
        passwordInput.classList.remove('input-error');

        await loadUsers();
    });
};

$('userConfirmPassword').addEventListener('input', () => {
    $('userConfirmPasswordError').hidden = true;
    $('userConfirmPassword').classList.remove('input-error');
});

$('userForm').addEventListener('input', () => {
    $('userSuccess').hidden = true;
});

$('userForm').addEventListener('change', () => {
    $('userSuccess').hidden = true;
});

// APPOINTMENT FORM SUBMISSION

$('appointmentForm').onsubmit = e => {
    e.preventDefault();

    action(async () => {
        syncPatientSelection();

        const patientInput = $('patientAutocomplete');
        const doctorSelect = $('appointmentDoctor');

        if (!patientInput.reportValidity()) {
            return;
        }

        if (!doctorSelect.value) {
            doctorSelect.setCustomValidity('Please select a doctor');
            doctorSelect.reportValidity();
            return;
        }

        doctorSelect.setCustomValidity('');

        const form = e.target;
        const d = Object.fromEntries(new FormData(form));

        d.action = d.id ? 'update' : 'create';

        d.PatientID = Number(d.PatientID);
        d.DoctorID = Number(d.DoctorID);

        await api('appointments', d);

        message('Appointment saved');

        form.reset();
        $('patientAutocomplete').value = '';
        $('patientAutocomplete').setCustomValidity('');

        await loadAppointments();
    });
};

$('appointmentDoctor').addEventListener('change', () => {
    $('appointmentDoctor').setCustomValidity('');
});

// RESET PASSWORD

function openResetPassword(userId) {
    const modal = $('resetPasswordModal');
    const form = $('resetPasswordForm');

    form.reset();

    $('resetPasswordError').hidden = true;
    $('resetPasswordError').textContent = '';
    $('resetPasswordSuccess').hidden = true;

    form.dataset.userId = userId;
    modal.hidden = false;

    $('newPassword').focus();
}

$('cancelResetPassword').onclick = () => {
    $('resetPasswordModal').hidden = true;
};

$('resetPasswordForm').onsubmit = e => {
    e.preventDefault();

    const form = e.target;
    const password = $('newPassword').value;
    const confirmPassword = $('confirmPassword').value;
    const error = $('resetPasswordError');
    const success = $('resetPasswordSuccess');

    error.hidden = true;
    success.hidden = true;

    if (
        password.length < 10 ||
        !/[A-Z]/.test(password) ||
        !/[a-z]/.test(password) ||
        !/[0-9]/.test(password) ||
        !/[^A-Za-z0-9]/.test(password)
    ) {
        error.textContent =
            'Password must contain at least 10 characters, an uppercase letter, a lowercase letter, a number, and a special character.';

        error.hidden = false;
        return;
    }

    if (password !== confirmPassword) {
        error.textContent = 'Passwords do not match.';
        error.hidden = false;
        return;
    }

    action(async () => {
        await api('users', {
            action: 'reset',
            id: Number(form.dataset.userId),
            Password: password
        });

        form.reset();

        success.textContent = '✓ Password reset successfully!';
        success.hidden = false;
    });
};

// USER SEARCH

$('userSearch').addEventListener('input', function () {
    const search = this.value.trim().toLowerCase();

    document.querySelectorAll('#userRows tr').forEach(tr => {
        const cells = Array.from(tr.querySelectorAll('td'));

        const searchableText = cells
            .slice(0, 4)
            .map(td => td.textContent.toLowerCase())
            .join(' ');

        tr.hidden = !searchableText.includes(search);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    boot();
});