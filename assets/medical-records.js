'use strict';
let medicalRecords = [];
let medicalAppointments = [];

function canAccessMedicalRecords() {
    return user && (
        user.role === 'Administrator' ||
        user.role === 'Doctor'
    );
}

// Load medical records
async function loadMedicalRecords() {

    if (!canAccessMedicalRecords()) return;

    const tbody = $('medicalRecordRows');

    tbody.replaceChildren();

    tableStatus(
        'medicalRecordRows',
        'Loading medical records...'
    );

    const q = encodeURIComponent(
        $('medicalRecordSearch').value
    );

    try {

        const response = await api(
            'medical_records?q=' + q
        );

        medicalRecords = response.data;

        tbody.replaceChildren();

        if (medicalRecords.length === 0) {

            tableStatus(
                'medicalRecordRows',
                'No medical records found.'
            );

            return;
        }

        for (const record of medicalRecords) {

            const actions = [];

            // Edit medical record
            actions.push([
                'Edit',
                () => editMedicalRecord(record)
            ]);

            // Only Administrator can delete
            if (user.role === 'Administrator') {

                actions.push([
                    'Delete',
                    async () => {

                        if (!confirm(
                            'Delete this medical record?'
                        )) return;

                        await api('medical_records', {
                            action: 'delete',
                            id: record.RecordID
                        });

                        message('Medical record deleted');

                        await loadMedicalRecords();

                    },
                    true
                ]);
            }

            row('medicalRecordRows', [
                record.RecordID,
                record.PatientName,
                record.DoctorName,
                record.RecordDate,
                record.Diagnosis,
                record.Treatment
            ], actions);
        }

    } catch (error) {

        tbody.replaceChildren();

        tableStatus(
            'medicalRecordRows',
            error.message
        );
    }
}

// Load completed appointments
async function loadMedicalAppointments() {

    const response = await api(
        'appointments?q=Completed'
    );

    medicalAppointments = response.data.filter(
        appointment =>
            appointment.Status === 'Completed'
    );

    const select = $('medicalAppointment');

    select.replaceChildren(
        new Option('Select appointment', '')
    );

    for (const appointment of medicalAppointments) {

        select.add(new Option(

            `#${appointment.AppointmentID} - ` +
            `${appointment.PatientName} - ` +
            `${appointment.AppointmentDate}`,

            appointment.AppointmentID

        ));
    }
}

// Display patient and doctor automatically
function syncMedicalAppointment() {

    const appointment = medicalAppointments.find(a =>
        String(a.AppointmentID) ===
        $('medicalAppointment').value
    );

    $('medicalPatient').value =
        appointment ? appointment.PatientName : '';

    $('medicalDoctor').value =
        appointment ? appointment.DoctorName : '';
}

$('medicalAppointment').addEventListener(
    'change',
    syncMedicalAppointment
);

// Open new medical record form
async function openMedicalRecord(appointment = null) {

    if (!canAccessMedicalRecords()) return;

    const form = $('medicalRecordForm');

    form.reset();

    form.elements.id.value = '';

    $('medicalAppointment').disabled = false;

    await loadMedicalAppointments();

    if (appointment) {

        const select = $('medicalAppointment');

        if (!medicalAppointments.some(a =>
            String(a.AppointmentID) ===
            String(appointment.AppointmentID)
        )) {
            medicalAppointments.push(appointment);

            select.add(new Option(
                `#${appointment.AppointmentID} - ` +
                appointment.PatientName,
                appointment.AppointmentID
            ));
        }

        select.value = appointment.AppointmentID;
    }

    syncMedicalAppointment();

    $('medicalRecordFormWrapper').hidden = false;

    form.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
}

// Edit existing medical record
async function editMedicalRecord(record) {

    if (!canAccessMedicalRecords()) return;

    const form = $('medicalRecordForm');

    form.reset();

    const select = $('medicalAppointment');

    select.replaceChildren(
        new Option(
            `#${record.AppointmentID} - ${record.PatientName}`,
            record.AppointmentID
        )
    );

    select.value = record.AppointmentID;

    // Prevent changing appointment during editing
    select.disabled = true;

    form.elements.id.value = record.RecordID;

    $('medicalPatient').value = record.PatientName;

    $('medicalDoctor').value = record.DoctorName;

    form.elements.Symptoms.value =
        record.Symptoms ?? '';

    form.elements.Diagnosis.value =
        record.Diagnosis ?? '';

    form.elements.Treatment.value =
        record.Treatment ?? '';

    form.elements.Notes.value =
        record.Notes ?? '';

    $('medicalRecordFormWrapper').hidden = false;

    setTimeout(() => {
    form.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });
}, 500);
}

// New Medical Record button
$('medicalRecordNew').onclick = () =>
    action(() => openMedicalRecord());

// Search
$('medicalRecordSearch').oninput = () =>
    action(loadMedicalRecords);

// Cancel
$('cancelMedicalRecord').onclick = () => {

    $('medicalRecordForm').reset();

    $('medicalAppointment').disabled = false;

    $('medicalRecordFormWrapper').hidden = true;
};

// Save medical record
$('medicalRecordForm').onsubmit = event => {

    event.preventDefault();

    if (!canAccessMedicalRecords()) return;

    action(async () => {

        const form = event.target;

        const data = Object.fromEntries(
            new FormData(form)
        );

        data.action = data.id ? 'update' : 'create';

        if (
            !data.Diagnosis.trim() ||
            !data.Treatment.trim()
        ) {
            throw new Error(
                'Diagnosis and prescription are required.'
            );
        }

        if (
            data.action === 'create' &&
            !data.AppointmentID
        ) {
            throw new Error(
                'Please select an appointment.'
            );
        }

      const scrollPosition = window.scrollY;

await api('medical_records', data);

message('Medical record saved successfully!');

form.reset();

$('medicalAppointment').disabled = false;

$('medicalRecordFormWrapper').hidden = true;

await loadMedicalRecords();

requestAnimationFrame(() => {
    window.scrollTo({
        top: scrollPosition,
        behavior: 'instant'
    });
});
    });
};