<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Doctors</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            color: #263238;
            padding: 40px 20px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        h1 {
            text-align: center;
            color: #245b83;
            margin-bottom: 12px;
        }

        .description {
            text-align: center;
            color: #667085;
            margin-bottom: 30px;
        }

        #doctorSearch {
            display: block;
            width: 100%;
            max-width: 450px;
            margin: 0 auto 25px;
            padding: 13px;
            border: 1px solid #ccd3dc;
            border-radius: 8px;
            font-size: 16px;
        }

        #doctorStatus {
            text-align: center;
            margin: 20px 0;
            color: #667085;
        }

        .doctor-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .doctor-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.07);
        }

        .doctor-card h2 {
            color: #245b83;
            font-size: 20px;
            margin-bottom: 10px;
        }

        .doctor-card p {
            color: #667085;
        }
    </style>
    <link rel="stylesheet" href="assets/luxury-medical.css?v=1">
</head>

<body class="public-page">
    <div class="appearance-control"><label><input type="checkbox" id="appearanceMode"><span class="mode-track" aria-hidden="true"></span><span>Dark mode</span></label></div>
    <main class="container">
        <h1>Our Doctors</h1>
        <p class="description">
            Meet our doctors and healthcare professionals.
        </p>

        <input
            type="text"
            id="doctorSearch"
            placeholder="Search doctors by name..."
        >

        <p id="doctorStatus">Loading doctors...</p>

        <div id="doctorList" class="doctor-grid"></div>
    </main>

    <script>
        const doctorList = document.getElementById('doctorList');
        const doctorStatus = document.getElementById('doctorStatus');
        const doctorSearch = document.getElementById('doctorSearch');

        let doctors = [];

        async function loadDoctors() {
            doctorStatus.textContent = 'Loading doctors...';

            try {
                const response = await fetch('api/public_doctors.php');

                if (!response.ok) {
                    throw new Error('Could not load doctors.');
                }

                const result = await response.json();

                if (!result.success || !Array.isArray(result.data)) {
                    throw new Error('Invalid server response.');
                }

                doctors = result.data;
                displayDoctors(doctors);

            } catch (error) {
                doctorList.replaceChildren();
                doctorStatus.textContent =
                    'Unable to load doctors. Please try again later.';
            }
        }

        function displayDoctors(list) {
            doctorList.replaceChildren();

            if (list.length === 0) {
                doctorStatus.textContent = 'No doctors found.';
                return;
            }

            doctorStatus.textContent = `${list.length} doctor(s) found.`;

            list.forEach(doctor => {
                const card = document.createElement('article');
                card.className = 'doctor-card';

                const name = document.createElement('h2');
                name.textContent =
                    `${doctor.FirstName} ${doctor.LastName}`;

                const id = document.createElement('p');
                id.textContent = `Doctor ID: ${doctor.DoctorID}`;

                card.append(name, id);
                doctorList.appendChild(card);
            });
        }

        doctorSearch.addEventListener('input', () => {
            const search = doctorSearch.value.trim().toLowerCase();

            const filtered = doctors.filter(doctor => {
                const fullName =
                    `${doctor.FirstName} ${doctor.LastName}`.toLowerCase();

                return fullName.includes(search);
            });

            displayDoctors(filtered);
        });

        loadDoctors();
    </script>
</body>
</html>
