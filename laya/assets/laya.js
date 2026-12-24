
'use strict';

let token = '', user = null, doctors = [], departments = [];

const $ = id => document.getElementById(id);

const msg = (s, error = false) => {
    $('message').textContent = s;
    $('message').className = error ? 'error' : 'success';
};

async function api(endpoint, data = null) {
    const r = await fetch(endpoint, {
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

    if (!r.ok) throw Error(x.error || 'Request failed');
    return x;
}

async function run(fn) {
    try {
        await fn();
    } catch (e) {
        msg(e.message, true);
    }
}

function makeCell(tr, value) {
    const td = document.createElement('td');
    td.textContent = value ?? '';
    tr.append(td);
    return td;
}

function buttons(tr, edit, del) {
    const td = document.createElement('td');
    td.className = 'actions';

    const e = document.createElement('button');
    e.textContent = 'Edit';
    e.onclick = edit;
    td.append(e);

    if (user.role === 'Administrator') {
        const d = document.createElement('button');
        d.className = 'danger';
        d.textContent = 'Delete';
        d.onclick = del;
        td.append(d);
    }

    tr.append(td);
}

function editor() {
    return user && ['Administrator', 'Receptionist'].includes(user.role);
}

// PHONE VALIDATION
// Accepts exactly 10 digits, with optional hyphens.
function validDoctorPhone(value) {
    const phone = value.trim();

    return /^[0-9-]+$/.test(phone) &&
           /^[0-9]{10}$/.test(phone.replace(/-/g, ''));
}

function validateDoctorPhone(showError = true) {
    const phone = $('doctorForm').elements.namedItem('Phone');
    const error = $('doctorPhoneError');
    const valid = validDoctorPhone(phone.value);

    phone.classList.toggle('input-error', showError && !valid);

    if (showError && !valid) {
        phone.setAttribute('aria-invalid', 'true');
        error.textContent = 'Phone number must contain exactly 10 digits';
        error.style.display = 'block';
    } else {
        phone.removeAttribute('aria-invalid');
        error.style.display = 'none';
    }

    return valid;
}

function clearDoctorPhoneError() {
    const phone = $('doctorForm').elements.namedItem('Phone');
    phone.classList.remove('input-error');
    phone.removeAttribute('aria-invalid');
    $('doctorPhoneError').style.display = 'none';
}

async function boot() {
    try {
        const x = await api('../api/auth.php');

        user = x.user;
        token = x.csrf;

        $('login').classList.add('hidden');
        $('app').classList.remove('hidden');
        $('identity').textContent = user.name + ' · ' + user.role;

        document.querySelectorAll('.editor').forEach(el => {
            el.classList.toggle('hidden', !editor());
        });

        await tab('doctors');
    } catch (e) {
        $('login').classList.remove('hidden');
        $('app').classList.add('hidden');
    }
}

$('loginForm').onsubmit = e => {
    e.preventDefault();

    run(async () => {
        const f = new FormData(e.target);

        await api('../api/auth.php', {
            action: 'login',
            username: f.get('username'),
            password: f.get('password')
        });

        msg('Signed in');
        await boot();
    });
};

$('logout').onclick = () => run(async () => {
    await api('../api/auth.php', { action: 'logout' });

    token = '';
    user = null;

    msg('Signed out');
    await boot();
});

async function tab(name) {
    for (const id of ['doctors', 'departments', 'dashboard']) {
        $(id).classList.toggle('hidden', id !== name);
    }

    document.querySelectorAll('[data-tab]').forEach(b => {
        b.classList.toggle('active', b.dataset.tab === name);
    });

    if (name === 'doctors') {
        await loadDepartments();
        await loadDoctors();
    }

    if (name === 'departments') await loadDepartments();
    if (name === 'dashboard') await loadDashboard();
}

document.querySelectorAll('[data-tab]').forEach(b => {
    b.onclick = () => run(() => tab(b.dataset.tab));
});

async function loadDepartments() {
    const q = encodeURIComponent($('departmentSearch').value);

    departments = (
        await api('api/module.php?resource=departments&q=' + q)
    ).data;

    $('departmentRows').replaceChildren();

    for (const d of departments) {
        const tr = document.createElement('tr');

        [
            d.DepartmentID,
            d.DepartmentName,
            d.Location,
            d.Phone,
            d.DoctorCount
        ].forEach(v => makeCell(tr, v));

        if (editor()) {
            buttons(
                tr,
                () => {
                    const f = $('departmentForm');

                    for (const [k, v] of Object.entries(d)) {
                        const el = f.elements.namedItem(
                            k === 'DepartmentID' ? 'id' : k
                        );

                        if (el) el.value = v ?? '';
                    }

                    f.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                },
                () => run(async () => {
                    if (!confirm(
                        'Delete this department? Departments with doctors cannot be deleted.'
                    )) return;

                    await api('api/module.php?resource=departments', {
                        action: 'delete',
                        id: d.DepartmentID
                    });

                    msg('Department deleted');
                    await loadDepartments();
                })
            );
        } else {
            makeCell(tr, 'View only');
        }

        $('departmentRows').append(tr);
    }

    const all = (
        await api('api/module.php?resource=departments')
    ).data;

    const select = $('doctorDepartment');
    const old = select.value;

    select.replaceChildren();

    for (const d of all) {
        const o = document.createElement('option');
        o.value = d.DepartmentID;
        o.textContent = d.DepartmentName;
        select.append(o);
    }

    if ([...select.options].some(o => o.value === old)) {
        select.value = old;
    }
}

async function loadDoctors() {
    const q = encodeURIComponent($('doctorSearch').value);

    doctors = (
        await api('api/module.php?resource=doctors&q=' + q)
    ).data;

    $('doctorRows').replaceChildren();

    for (const d of doctors) {
        const tr = document.createElement('tr');

        [
            d.DoctorID,
            d.FirstName + ' ' + d.LastName,
            d.Specialization,
            d.DepartmentName,
            d.Phone,
            d.Email
        ].forEach(v => makeCell(tr, v));

        if (editor()) {
            buttons(
                tr,
                () => {
                    const f = $('doctorForm');

                    for (const [k, v] of Object.entries(d)) {
                        const el = f.elements.namedItem(
                            k === 'DoctorID' ? 'id' : k
                        );

                        if (el) el.value = v ?? '';
                    }

                    clearDoctorPhoneError();

                    f.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                },
                () => run(async () => {
                    if (!confirm(
                        'Delete this doctor? Linked appointments or records may prevent deletion.'
                    )) return;

                    await api('api/module.php?resource=doctors', {
                        action: 'delete',
                        id: d.DoctorID
                    });

                    msg('Doctor deleted');
                    await loadDoctors();
                })
            );
        } else {
            makeCell(tr, 'View only');
        }

        $('doctorRows').append(tr);
    }
}

// SEARCH
$('doctorSearch').oninput = () => run(loadDoctors);
$('departmentSearch').oninput = () => run(loadDepartments);
$('doctorForm').addEventListener('input', () => {
    $('doctorSuccess').hidden = true;
});

$('doctorForm').addEventListener('change', () => {
    $('doctorSuccess').hidden = true;
});
// NEW DOCTOR
$('doctorNew').onclick = () => {
    const form = $('doctorForm');

    form.reset();
    form.elements.namedItem('id').value = '';
  $('doctorSuccess').hidden = true;
    clearDoctorPhoneError();

    setTimeout(() => {
        const firstName = form.elements.namedItem('FirstName');

        firstName.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });

        firstName.focus({ preventScroll: true });
    }, 100);
};

// NEW DEPARTMENT
$('departmentNew').onclick = () => {
    const form = $('departmentForm');

    // Clear previous data
    form.reset();
    form.elements.namedItem('id').value = '';

    // Scroll smoothly to department details
    setTimeout(() => {
        const nameInput = form.elements.namedItem('DepartmentName');

        nameInput.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        // Focus without interrupting scrolling
        nameInput.focus({ preventScroll: true });
    }, 100);
};

// VALIDATE PHONE WHILE TYPING
const doctorPhone = $('doctorForm').elements.namedItem('Phone');

doctorPhone.addEventListener('input', () => {
    validateDoctorPhone(doctorPhone.value.trim() !== '');
});


 // SAVE DOCTORS AND DEPARTMENTS
for (const [type, formid, loader] of [
    ['doctors', 'doctorForm', loadDoctors],
    ['departments', 'departmentForm', loadDepartments]
]) {
    const form = $(formid);

    form.onsubmit = e => {
        e.preventDefault();

        const emailInput = type === 'doctors'
            ? form.elements.namedItem('Email')
            : null;

        const phoneInput = type === 'doctors'
            ? form.elements.namedItem('Phone')
            : null;

        const emailError = $('doctorEmailError');

        if (type === 'doctors') {
            if (!validateDoctorPhone()) {
                phoneInput.focus();
                return;
            }

            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            // Clear previous email error
            if (emailError) {
                emailError.hidden = true;
                emailError.textContent = '';
            }

            emailInput.classList.remove('input-error');
            phoneInput.classList.remove('input-error');
        }

        run(async () => {
            const d = Object.fromEntries(new FormData(form));
            d.action = d.id ? 'update' : 'create';

            try {
                await api('api/module.php?resource=' + type, d);

            } catch (error) {
                if (type === 'doctors') {
                    const message = error.message || '';

                    if (message.includes('phone number is already used')) {
                        const phoneError = $('doctorPhoneError');

                        phoneError.textContent = message;
                        phoneError.hidden = false;
                        phoneError.style.display = 'block';

                        phoneInput.classList.add('input-error');
                        phoneInput.focus();
                        return;
                    }

                    if (message.includes('email address is already used')) {
                        if (emailError) {
                            emailError.textContent = message;
                            emailError.hidden = false;
                        }

                        emailInput.classList.add('input-error');
                        emailInput.focus();
                        return;
                    }
                }

                throw error;
            }

            if (type === 'departments') {
                const success = $('departmentSuccess');
                success.textContent = '✓ Department saved successfully!';
                success.hidden = false;

            } else if (type === 'doctors') {
                const success = $('doctorSuccess');
                success.textContent = '✓ Doctor saved successfully!';
                success.hidden = false;
            }

            form.reset();

            if (type === 'doctors') {
                clearDoctorPhoneError();

                if (emailError) {
                    emailError.hidden = true;
                    emailError.textContent = '';
                }

                emailInput.classList.remove('input-error');
                phoneInput.classList.remove('input-error');
            }

            await loader();
        });
    };
}

// DASHBOARD
async function loadDashboard() {
    const d = (
        await api('api/module.php?resource=dashboard')
    ).data;

    $('stats').replaceChildren();

    for (const [key, label] of [
        ['patients', 'Patients'],
        ['doctors', 'Doctors'],
        ['departments', 'Departments'],
        ['appointments', 'Appointments'],
        ['scheduled', 'Scheduled'],
        ['completed', 'Completed'],
        ['cancelled', 'Cancelled']
    ]) {
        const div = document.createElement('article');
        const n = document.createElement('strong');
        const l = document.createElement('span');

        n.textContent = d[key];
        l.textContent = label;

        div.append(n, l);
        $('stats').append(div);
    }

    $('deptStats').replaceChildren();

    for (const r of d.byDepartment) {
        const tr = document.createElement('tr');

        makeCell(tr, r.DepartmentName);
        makeCell(tr, r.Total);

        $('deptStats').append(tr);
    }
    
}

$('refresh').onclick = () => run(loadDashboard);

boot();
