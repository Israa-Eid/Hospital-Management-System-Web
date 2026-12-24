
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Hospital | Israa Module</title>
    <link rel="stylesheet" href="assets/style.css?v=31">
    <link rel="stylesheet" href="assets/unified-additions.css?v=1">
    <link rel="stylesheet" href="assets/luxury-medical.css?v=1">
    <link rel="stylesheet" href="assets/workspace-refinement.css?v=2">
</head>

<body>
    <div class="intro-screen" aria-hidden="true">
        <div class="intro-content">
            <p class="intro-kicker">A NEW STANDARD OF CARE</p>
            <svg class="intro-pulse" viewBox="0 0 600 120" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0 65H170l18-17 19 30 25-68 28 100 27-45h30l18-16 20 16H600" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" pathLength="1"/></svg>
            <div class="intro-brand">HOSPITAL<span>.</span></div>
            <p class="intro-sub">MANAGEMENT SYSTEM</p>
            <p class="intro-tagline">Every heartbeat matters.</p>
            <div class="intro-progress"></div>
        </div>
    </div>
    <div class="appearance-control"><label><input type="checkbox" id="appearanceMode"><span class="mode-track" aria-hidden="true"></span><span>Dark mode</span></label></div>
    <aside class="login-art" aria-hidden="true"><div class="heart-art"></div><div class="login-art-copy"><p class="art-kicker">A NEW STANDARD OF CARE</p><p class="art-headline">Every heartbeat <span>matters.</span></p><p class="art-description">Advanced Care. Smarter Management.<br>A Healthier Tomorrow.</p></div><div class="art-wave"></div></aside>
    <header>
        <strong>Hospital <span class="brand-accent">Management</span> <span class="brand-operations">— Operations</span></strong>
        <span id="identity"></span>
    </header>

    <div class="public-doctors-link" style="text-align: center; padding: 15px;">
     <a href="our-doctors.php" target="_blank" rel="noopener">
    Meet Our Doctors
</a>
    </div>

    <main>
        <div id="message" role="status" aria-live="polite"></div>

        <section id="login" class="login">
            <p class="login-kicker">SECURE STAFF PORTAL</p>
            <h1>Staff Login</h1>
            <p class="login-subtitle">Access the hospital management system.</p>
            <form id="loginForm" class="grid">
                <label>Username<input name="username" required autocomplete="username"></label>
                <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
                <button>Sign in</button>
            </form>
        </section>

        <div id="app" class="hidden">
            <nav>
                <button data-tab="dashboard">Dashboard</button>
                <button data-tab="doctors">Doctors</button>
                <button data-tab="departments">Departments</button>
                <button data-tab="patients">Patients</button>
                <button data-tab="appointments">Appointments</button>
                <button id="medicalRecordsTab" data-tab="medicalRecords" class="hidden">
    Medical Records
</button>
                <button id="usersTab" data-tab="users">Users</button>
                <button class="secondary" id="logout">Logout</button>
            </nav>

            <section id="doctors" class="panel">
                <div class="heading">
                    <h2>Doctors Management</h2>
                    <button id="doctorNew" class="editor">+ New doctor</button>
                </div>

                <label>Search doctors<input id="doctorSearch" placeholder="Search by ID, name, specialization, or department"></label>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th>Department</th>
                                <th>Phone</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="doctorRows"></tbody>
                    </table>
                </div>

                <div id="doctorEditor" class="editor">
                    <h3>Doctor details</h3>
                    <form id="doctorForm" class="fields" novalidate>
                        <input type="hidden" name="id">
                        <label>First name<input name="FirstName" required maxlength="50"></label>
                        <label>Last name<input name="LastName" required maxlength="50"></label>
                        <label>Specialization<input name="Specialization" required maxlength="100"></label>
                        <label>Department<select name="DepartmentID" id="doctorDepartment" required></select></label>
                        <label>Phone<input name="Phone" type="tel" maxlength="25" placeholder="0591234567" required aria-describedby="doctorPhoneError">
                            <small class="phone-hint">Enter exactly 10 digits. Hyphens will be added automatically.</small>
                            <small id="doctorPhoneError" style="display:none;color:#d32f2f;margin-top:6px">Phone number must contain exactly 10 digits</small>
                        </label>
                        <label>Email<input name="Email" type="email" maxlength="120"><small id="doctorEmailError" class="field-error" hidden></small></label>
                        <button>Save doctor</button>
                    </form>
                </div>
            </section>

            <section id="departments" class="panel hidden">
                <div class="heading">
                    <h2>Departments Management</h2>
                    <button id="departmentNew" class="editor">+ New department</button>
                </div>

                <label>Search departments<input id="departmentSearch" placeholder="Search by ID, name or location"></label>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Department</th>
                                <th>Location</th>
                                <th>Phone</th>
                                <th>Doctors</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="departmentRows"></tbody>
                    </table>
                </div>

                <div id="departmentEditor" class="editor">
                    <h3>Department details</h3>
                    <form id="departmentForm" class="fields">
                        <input type="hidden" name="id">
                        <label>Department name<input name="DepartmentName" required maxlength="100"></label>
                        <label>Location<input name="Location" maxlength="100"></label>
                        <label>Phone<input name="Phone" maxlength="25"></label>
                        <button>Save department</button>
                        <div id="departmentSuccess" class="form-success" role="status" hidden>✓ Department saved successfully!</div>
                    </form>
                </div>
            </section>

            <section id="dashboard" class="panel hidden">
                <div class="heading">
                    <h2>Live Dashboard</h2>
                    <button id="refresh">↻ Refresh</button>
                </div>

                <p>Statistics retrieved directly from HospitalDB.</p>
                <div id="stats" class="stats"></div>

                <div class="weather-widget">
                    <h3>Weather Information</h3>

                    <form id="weatherForm">
<input type="text" id="weatherCity"
       list="weatherCities"
       value="Bethlehem - Palestine"
       placeholder="Search Palestinian cities..."
       autocomplete="off"
       aria-label="Palestinian city"
       required>

<datalist id="weatherCities"></datalist>
                <button type="submit" id="weatherSearch">Check Weather</button>
                    </form>

                    <p id="weatherStatus">Loading weather...</p>

                    <div id="weatherResult" hidden>
                        <h3 id="weatherPlace"></h3>
                        <p id="weatherDescription"></p>
                        <h2 id="weatherTemperature"></h2>
                        <p>Humidity: <span id="weatherHumidity"></span></p>
                        <p>Wind: <span id="weatherWind"></span></p>
                    </div>

                    <small>Weather data: Open-Meteo</small>
                </div>

                <h3>Doctors by department</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Doctors</th>
                            </tr>
                        </thead>
                        <tbody id="deptStats"></tbody>
                    </table>
                </div>
            </section>

            <section id="patients">
                <div class="heading">
                    <h2>Patients</h2>

                    <div id="patientNewWrapper">
                        <button id="patientNew" type="button"
                            onclick="document.getElementById('patientForm').scrollIntoView({behavior:'smooth',block:'center'})">
                            + New patient
                        </button>
                    </div>
                </div>

                <label>Search by ID or name<input id="patientSearch" placeholder="Search patients"></label>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Birth date</th>
                                <th>Gender</th>
                                <th>Phone</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="patientRows"></tbody>
                    </table>
                </div>

                <div id="patientFormWrapper">
                    <h3>Patient form</h3>
                    <form id="patientForm" class="grid">
                        <input type="hidden" name="id">
                        <label>First name<input name="FirstName" required></label>
                        <label>Last name<input name="LastName" required></label>
                        <label>Birth date<input type="date" name="DateOfBirth" required></label>
                        <label>Gender
                            <select name="Gender">
                                <option>Male</option>
                                <option>Female</option>
                                <option>Other</option>
                            </select>
                        </label>
                        <label>Phone<input name="Phone">
                            <small id="patientPhoneError" class="field-error" hidden></small>
                        </label>
                        <label>Email<input name="Email" type="email"></label>
                        <label>Address<input name="Address"></label>
                        <label>Blood type
                            <select name="BloodType">
                                <option value="">Unknown</option>
                                <option>A+</option>
                                <option>A-</option>
                                <option>B+</option>
                                <option>B-</option>
                                <option>AB+</option>
                                <option>AB-</option>
                                <option>O+</option>
                                <option>O-</option>
                            </select>
                        </label>
                        <button>Save patient</button>
                        <div id="patientSuccess" class="form-success" role="status" hidden>
                            ✓ Patient saved successfully!
                        </div>
                    </form>
                </div>
            </section>

            <section id="appointments" class="hidden">
                <div class="heading">
                    <h2>Appointments</h2>
                    <div id="appointmentNewWrapper">
                        <button id="appointmentNew" type="button">+ New appointment</button>
                    </div>
                </div>

                <label>Search by patient, doctor, date or status<input id="appointmentSearch" placeholder="Search appointments"></label>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="appointmentRows"></tbody>
                    </table>
                </div>

                <div id="appointmentFormWrapper">
                    <h3>Appointment form</h3>
                    <form id="appointmentForm" class="grid">
                        <input type="hidden" name="id">
                        <label>Patient — ID &amp; Name
                            <input type="text" id="patientAutocomplete" list="patientSuggestions" placeholder="Type patient name or ID..." autocomplete="off" required>
                            <datalist id="patientSuggestions"></datalist>
                            <input type="hidden" name="PatientID" id="appointmentPatient">
                        </label>
                        <label>Doctor — ID & Name
                            <select name="DoctorID" id="appointmentDoctor" required>
                                <option value="">Select doctor</option>
                            </select>
                        </label>
                        <label>Date/time<input name="AppointmentDate" type="datetime-local" required></label>
                        <label>Reason<input name="Reason"></label>
                        <label>Status
                            <select name="Status">
                                <option>Scheduled</option>
                                <option>Completed</option>
                                <option>Cancelled</option>
                            </select>
                        </label>
                        <button>Save appointment</button>
                    </form>
                </div>
            </section>
<section id="medicalRecords" class="panel hidden">

    <div class="heading">
        <h2>Medical Records &amp; Prescriptions</h2>

        <button id="medicalRecordNew" type="button">
            + New Medical Record
        </button>
    </div>

    <label>Search medical records
        <input id="medicalRecordSearch"
               placeholder="Search by patient, doctor or diagnosis">
    </label>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Patient</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Diagnosis</th>
                    <th>Prescription</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody id="medicalRecordRows"></tbody>
        </table>
    </div>

    <div id="medicalRecordFormWrapper" hidden>

        <h3>Medical Record / Prescription Form</h3>

        <form id="medicalRecordForm" class="grid">

            <input type="hidden" name="id">

            <label>Appointment
                <select name="AppointmentID"
                        id="medicalAppointment" required>
                    <option value="">Select appointment</option>
                </select>
            </label>

            <label>Patient
                <input id="medicalPatient" readonly>
            </label>

            <label>Doctor
                <input id="medicalDoctor" readonly>
            </label>

            <label>Symptoms
                <textarea name="Symptoms"
                          rows="3" maxlength="2500"></textarea>
            </label>

            <label>Diagnosis
                <textarea name="Diagnosis"
                          rows="3" maxlength="2500" required></textarea>
            </label>

            <label>Treatment / Prescription
                <textarea name="Treatment"
                          rows="4" maxlength="2500" required></textarea>
            </label>

            <label>Notes
                <textarea name="Notes"
                          rows="3" maxlength="2500"></textarea>
            </label>

            <button type="submit">
                Save Medical Record
            </button>

            <button type="button"
                    id="cancelMedicalRecord"
                    class="secondary">
                Cancel
            </button>

        </form>
    </div>

</section>
            <section id="users" class="hidden">
                <div class="heading">
                    <h2>Users</h2>
                    <button type="button" id="newUserBtn"
                        onclick="document.getElementById('userForm').scrollIntoView({behavior:'smooth',block:'center'})">
                        + New user
                    </button>
                </div>

                <label for="userSearch">Search users</label>
                <input type="text" id="userSearch" placeholder="Search by ID, username, name, or role" autocomplete="off">

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Active</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="userRows"></tbody>
                    </table>
                </div>

                <h3>Create user</h3>

                <form id="userForm" class="grid">
                    <label>Username<input name="Username" required></label>
                    <label>Full name<input name="FullName" required></label>

                    <label>Role
                        <select name="Role">
                            <option value="Receptionist">Receptionist</option>
                            <option value="Administrator">Administrator</option>
                            <option value="Doctor">Doctor</option>
                        </select>
                    </label>

                    <label id="doctorSelectWrapper" hidden>
                        Select Doctor
                        <select name="DoctorID" id="userDoctorID">
                            <option value="">-- Select Doctor --</option>
                        </select>
                    </label>

                    <label>Password
                        <input type="password" name="Password" minlength="10" required>
                        <small id="userPasswordError" class="field-error" hidden></small>
                    </label>

                    <label>Confirm Password
                        <input type="password" name="ConfirmPassword" id="userConfirmPassword" minlength="10" required>
                        <small id="userConfirmPasswordError" class="field-error" hidden></small>
                    </label>

                    <button>Create account</button>

                    <div id="userSuccess" class="form-success" role="status" hidden>
                        ✓ Account created successfully!
                    </div>
                </form>
            </section>
        </div>
    </main>

    <div id="resetPasswordModal" class="password-modal" hidden>
        <div class="password-modal-content">
            <h2>Reset Password</h2>

            <form id="resetPasswordForm">
                <label for="newPassword">New password</label>
                <input id="newPassword" type="password" minlength="10" autocomplete="new-password" required>

                <label for="confirmPassword">Confirm new password</label>
                <input id="confirmPassword" type="password" minlength="10" autocomplete="new-password" required>

                <small id="resetPasswordError" class="field-error" hidden></small>

                <div id="resetPasswordSuccess" class="form-success" role="status" hidden>
                    ✓ Password reset successfully!
                </div>

                <div class="password-modal-actions">
                    <button type="button" id="cancelResetPassword" class="secondary">Cancel</button>
                    <button type="submit">Save new password</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/laya-unified.js?v=1"></script>
<script src="assets/app.js?v=8"></script>
<script src="assets/medical-records.js?v=2"></script>
<script src="assets/weather.js?v=2"></script>
<script src="assets/workspace-refinement.js?v=2"></script>
</body>

</html>
