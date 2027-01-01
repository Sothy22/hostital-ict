<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Prescriptions | CarePlus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/main_doctor.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/aside.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/list_page.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/theme_dashboard.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/patient_directory.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/prescription.css') }}" />
  </head>

  <body class="admin-dashboard doctor-dashboard">
    @php
      $doctor = auth('web')->user();
      $doctorName = trim(($doctor->name ?? '') !== ''
        ? $doctor->name
        : trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? ''))
      ) ?: 'Doctor';
      $doctorImage = $doctor && $doctor->image
        ? asset('storage/' . ltrim(str_replace('/storage/', '', $doctor->image), '/'))
        : asset('assets/images/top-doctor2.jpg');

      $activeCount = $prescriptions->filter(fn ($rx) => !$rx->end_date || \Illuminate\Support\Carbon::parse($rx->end_date)->gte(now()->startOfDay()))->count();
      $completedCount = $prescriptions->count() - $activeCount;
    @endphp

    <div class="container">
      <!-- Aside Sidebar -->
      <aside class="aside">
        <div class="title-head">
          <i class="fa-solid fa-heart-pulse"></i>
          <div class="title">
            <span>CarePlus</span>
            <span>Doctor Panel</span>
          </div>
        </div>

        <div class="aside-head">
          <div class="upper-head">
            <a href="{{ route('main_doctor') }}">
              <i class="fa-solid fa-house"></i>
              Dashboard
            </a>
            <a href="{{ route('appointment_doctor') }}">
              <i class="fa-solid fa-users"></i>
              Appointments
            </a>
            <a href="{{ route('patient_doctor') }}">
              <i class="fa-solid fa-calendar"></i>
              Patients
            </a>
            <a href="{{ route('doctor_schedules.index') }}">
              <i class="fa-regular fa-calendar"></i>
              Work Schedule
            </a>
            <a href="{{ route('prescription_doctor') }}" class="active">
              <i class="fa-solid fa-file-prescription"></i>
              Prescriptions
            </a>
            <a href="{{ route('reports_doctor') }}">
              <i class="fa-regular fa-clipboard"></i>
              Reports
            </a>
          </div>

          <div class="under-head">
            <div class="avatar-user">
              <div class="avatar-user-photo">
                <img src="{{ $doctorImage }}" alt="{{ $doctorName }}">
              </div>
              <p>{{ $doctorName }}</p>
            </div>

            <a href="#">
              <i class="fa-regular fa-circle-question"></i>
              Support
            </a>

            <form action="{{ route('logout') }}" method="POST">
              @csrf
              <button type="submit" class="logout-btn">
                <i class="fa-solid fa-right-from-bracket"></i>
                Log Out
              </button>
            </form>
          </div>
        </div>
      </aside>

      <!-- Main Content -->
      <main class="main">
            <div class="header">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation menu" aria-controls="adminSidebar">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>

                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" placeholder="Search" aria-label="Search dashboard" />
                </div>

                <div class="right-header">
                    <div class="notification">
                        <i class="fa-solid fa-bell" aria-hidden="true"></i>
                    </div>

                    <div class="mode-icon">
                        <i id="theme-toggle" class="fa-regular fa-moon" aria-hidden="true"></i>
                    </div>

                    <div class="profile">
                        <span class="profile-initial">{{ strtoupper(substr($doctorName, 0, 1)) }}</span>
                        <div class="info-name">
                            <h4>{{ $doctorName }}</h4>
                            <span>Doctor</span>
                        </div>
                    </div>
                </div>
            </div>

        @if (session('success'))
          <div class="doctor-appointment-message doctor-appointment-message--success" role="status">
            {{ session('success') }}
          </div>
        @endif

        <section class="doctor-patient-directory" data-rx-directory>
          <header class="doctor-patient-directory__heading">
            <div>
              <h1>Prescriptions</h1>
              <p>Manage patient medications, dosages, and treatment durations.</p>
            </div>
            <button class="doctor-patient-directory__add-button" type="button" data-open-new-rx>
              <i class="fa-solid fa-plus"></i>
              New Prescription
            </button>
          </header>

          <!-- Summary Cards -->
          <div class="rx-summary-grid">
            <article class="rx-summary-card">
              <span class="rx-summary-icon is-blue"><i class="fa-solid fa-prescription-bottle-medical"></i></span>
              <div>
                <p>Total Prescriptions</p>
                <strong>{{ $prescriptions->count() }}</strong>
              </div>
            </article>
            <article class="rx-summary-card">
              <span class="rx-summary-icon is-green"><i class="fa-solid fa-capsules"></i></span>
              <div>
                <p>Active Medications</p>
                <strong>{{ $activeCount }}</strong>
              </div>
            </article>
            <article class="rx-summary-card">
              <span class="rx-summary-icon is-amber"><i class="fa-solid fa-circle-check"></i></span>
              <div>
                <p>Completed Courses</p>
                <strong>{{ $completedCount }}</strong>
              </div>
            </article>
          </div>

          <!-- Filter Bar -->
          <form class="doctor-patient-directory__filters" data-rx-filters>
            <label class="doctor-patient-directory__search">
              <i class="fa-solid fa-magnifying-glass"></i>
              <input type="search" placeholder="Search by patient name, medication, or record ID..." data-rx-search>
            </label>

            <label class="doctor-patient-directory__select">
              <select aria-label="Filter by status" data-rx-status-filter>
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="completed">Completed</option>
              </select>
              <i class="fa-solid fa-chevron-down"></i>
            </label>

            <button class="doctor-patient-directory__clear-button" type="reset">
              <i class="fa-solid fa-rotate-right"></i>
              Clear
            </button>
          </form>

          <!-- Prescriptions Table -->
          <div class="doctor-patient-directory__table-wrap">
            <table class="doctor-patient-directory__table">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Patient</th>
                  <th>Medication</th>
                  <th>Dosage &amp; Frequency</th>
                  <th>Duration</th>
                  <th>Pharmacy Status</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($prescriptions as $rx)
                  @php
                    $rxId = (string) $rx->getKey();
                    $patient = $rx->patient;
                    $patientName = $patient?->full_name ?: $patient?->user?->name ?: 'Patient';
                    $patientPhone = $patient?->phone ?: $patient?->user?->mobile ?: 'No phone';
                    $startDate = $rx->start_date ? \Illuminate\Support\Carbon::parse($rx->start_date)->format('M j, Y') : 'N/A';
                    $endDate = $rx->end_date ? \Illuminate\Support\Carbon::parse($rx->end_date)->format('M j, Y') : 'Ongoing';
                    $isActive = !$rx->end_date || \Illuminate\Support\Carbon::parse($rx->end_date)->gte(now()->startOfDay());
                    $statusKey = $isActive ? 'active' : 'completed';

                    $rxPayload = [
                      'id'         => 'RX-' . strtoupper(substr($rxId, -6)),
                      'recordId'   => $rx->record_id ? 'REC-' . strtoupper(substr((string) $rx->record_id, -6)) : 'Direct Rx',
                      'patient'    => $patientName,
                      'phone'      => $patientPhone,
                      'doctor'     => $doctorName,
                      'medication' => $rx->medication_name,
                      'dosage'     => $rx->dosage ?: 'As directed',
                      'frequency'  => $rx->frequency ?: 'As directed',
                      'startDate'  => $startDate,
                      'endDate'    => $endDate,
                      'status'     => ucfirst($statusKey),
                    ];
                  @endphp
                  <tr
                    data-rx-row
                    data-search="{{ strtolower($patientName . ' ' . $rx->medication_name . ' ' . $rxId) }}"
                    data-status="{{ $statusKey }}"
                  >
                    <td class="doctor-patient-directory__number">{{ $loop->iteration }}</td>
                    <td>
                      <div class="doctor-patient-directory__person">
                        <span class="doctor-patient-directory__avatar">{{ strtoupper(substr($patientName, 0, 1)) }}</span>
                        <span class="doctor-patient-directory__person-copy">
                          <strong>{{ $patientName }}</strong>
                          <small>{{ $patientPhone }}</small>
                        </span>
                      </div>
                    </td>
                    <td>
                      <strong>{{ $rx->medication_name }}</strong><br>
                      <small style="color:#6b7280;">{{ $rxPayload['recordId'] }}</small>
                    </td>
                    <td>
                      <span>{{ $rx->dosage ?: '—' }}</span><br>
                      <small style="color:#2563eb; font-weight:600;">{{ $rx->frequency ?: '—' }}</small>
                    </td>
                    <td>
                      <small>{{ $startDate }} &rarr; {{ $endDate }}</small>
                    </td>
                    <td>
                        @if (($rx->status ?? '') === 'Dispensed')
                            <span class="rx-badge is-green">Dispensed</span>
                        @else
                            <span>Padding Pharmacy</span>
                        @endif
                    </td>
                    <td>
                      <span class="rx-badge is-{{ $statusKey }}">{{ ucfirst($statusKey) }}</span>
                    </td>
                    <td>
                      <div class="doctor-patient-directory__actions">
                        <button type="button" class="doctor-patient-directory__view" data-view-rx="{{ $rxId }}">
                          <i class="fa-regular fa-eye"></i> View Slip
                        </button>
                      </div>
                      <script id="rx-data-{{ $rxId }}" type="application/json">
                        {!! json_encode($rxPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}
                      </script>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7">No prescriptions recorded yet.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <!-- 1. VIEW / PRINT PRESCRIPTION SLIP MODAL -->
    <div class="rx-modal" id="rxViewModal" hidden>
      <div class="rx-modal__backdrop" data-close-rx-modals></div>
      <section class="rx-modal__dialog" role="dialog" aria-modal="true">
        <div class="rx-modal__header">
          <div>
            <span id="rxSlipCode">RX-000000</span>
            <h2>Prescription Slip</h2>
          </div>
          <button type="button" class="rx-modal__close" data-close-rx-modals aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div id="rxViewBody"></div>
        <div class="rx-modal__actions">
          <button type="button" class="rx-btn-secondary" data-close-rx-modals>Close</button>
          <button type="button" class="rx-btn-primary" onclick="window.print()">
            <i class="fa-solid fa-print"></i> Print Prescription
          </button>
        </div>
      </section>
    </div>

    <!-- 2. NEW PRESCRIPTION MODAL -->
    <div class="rx-modal" id="rxCreateModal" hidden>
      <div class="rx-modal__backdrop" data-close-rx-modals></div>
      <section class="rx-modal__dialog" role="dialog" aria-modal="true">
        <div class="rx-modal__header">
          <div>
            <span>Direct Medication Order</span>
            <h2>Issue New Prescription</h2>
          </div>
          <button type="button" class="rx-modal__close" data-close-rx-modals aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <form method="POST" action="{{ route('prescription_doctor.store') }}">
          @csrf
          <div class="rx-form-group">
            <label for="rxPatientSelect">Select Patient *</label>
            <select id="rxPatientSelect" name="patient_id" required>
              <option value="">-- Choose Patient --</option>
              @foreach ($patients as $p)
                <option value="{{ $p->getKey() }}">
                  {{ $p->full_name ?: $p->user?->name }} ({{ $p->phone ?: 'No phone' }})
                </option>
              @endforeach
            </select>
          </div>

          <div class="rx-form-group">
            <label for="rxMedName">Medication Name &amp; Strength *</label>
            <input type="text" id="rxMedName" name="medication_name" placeholder="e.g. Amlodipine 5mg" required />
          </div>

          <div class="rx-form-grid">
            <div class="rx-form-group">
              <label for="rxDosage">Dosage *</label>
              <input type="text" id="rxDosage" name="dosage" placeholder="e.g. 1 tablet" required />
            </div>
            <div class="rx-form-group">
              <label for="rxFrequency">Frequency *</label>
              <input type="text" id="rxFrequency" name="frequency" placeholder="e.g. 1x daily (morning)" required />
            </div>
          </div>

          <div class="rx-form-grid">
            <div class="rx-form-group">
              <label for="rxStartDate">Start Date *</label>
              <input type="date" id="rxStartDate" name="start_date" value="{{ now()->format('Y-m-d') }}" required />
            </div>
            <div class="rx-form-group">
              <label for="rxEndDate">End Date (Optional)</label>
              <input type="date" id="rxEndDate" name="end_date" min="{{ now()->format('Y-m-d') }}" />
            </div>
          </div>

          <div class="rx-modal__actions">
            <button type="button" class="rx-btn-secondary" data-close-rx-modals>Cancel</button>
            <button type="submit" class="rx-btn-primary">
              <i class="fa-solid fa-check"></i> Save Prescription
            </button>
          </div>
        </form>
      </section>
    </div>

    <script src="{{ asset('assets/script/dark_mode.js') }}" type="module"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
    <script src="{{ asset('assets/script/doctor/doctor_prescription.js') }}"></script>
  </body>
</html>
