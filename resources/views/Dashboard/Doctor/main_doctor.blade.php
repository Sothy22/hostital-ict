<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Doctor Dashboard | CarePlus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/main_doctor.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/aside.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/theme_dashboard.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/doctor_appointments.css') }}" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  </head>

  <body class="admin-dashboard doctor-dashboard">
    @php
      use Illuminate\Support\Carbon;

      $doctor = auth('web')->user();
      $doctorName = trim(($doctor->name ?? '') !== ''
        ? $doctor->name
        : trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? ''))
      ) ?: 'Doctor';
      $doctorImage = $doctor && $doctor->image
        ? asset('storage/' . ltrim(str_replace('/storage/', '', $doctor->image), '/'))
        : asset('assets/images/top-doctor2.jpg');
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
            <a href="{{ route('main_doctor') }}" class="active">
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
            <a href="{{ route('prescription_doctor') }}">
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

      <!-- Main Workspace -->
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
        <div class="doc-dash">
          <!-- Welcome Header -->
          <div class="doc-dash__welcome">
            <div>
              <h1>Welcome back, {{ $doctorName }}</h1>
              <p>Here is your clinical overview and patient queue for today.</p>
            </div>
            <span class="doc-dash__date-badge">
              <i class="fa-regular fa-calendar"></i>
              {{ now()->format('l, M d, Y') }}
            </span>
          </div>

          <!-- ROW 1: Clinical Summary KPIs -->
          <div class="doc-kpi-grid">
            <article class="doc-kpi-card">
              <span class="doc-kpi-card__icon is-blue"><i class="fa-solid fa-calendar-check"></i></span>
              <div>
                <span>Today's Appointments</span>
                <strong>{{ $todayTotal }}</strong>
              </div>
            </article>

            <article class="doc-kpi-card">
              <span class="doc-kpi-card__icon is-amber"><i class="fa-solid fa-user-clock"></i></span>
              <div>
                <span>Waiting / Checked-In</span>
                <strong>{{ $waitingCount }}</strong>
              </div>
            </article>

            <article class="doc-kpi-card">
              <span class="doc-kpi-card__icon is-green"><i class="fa-solid fa-circle-check"></i></span>
              <div>
                <span>Completed Today</span>
                <strong>{{ $completedToday }}</strong>
              </div>
            </article>

            <article class="doc-kpi-card">
              <span class="doc-kpi-card__icon is-purple"><i class="fa-solid fa-flask"></i></span>
              <div>
                <span>Pending Lab Results</span>
                <strong>{{ $pendingLabsCount }}</strong>
              </div>
            </article>
          </div>

          <!-- ROW 2: Active Clinical Queue & Next Patient Triage -->
          <div class="doc-row-queue">
            <!-- Left: Today's Patient Queue -->
            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-list-ul"></i> Today's Patient Queue</h2>
                <a href="{{ route('appointment_doctor') }}" class="doc-card__link">View All &rarr;</a>
              </div>

              <table class="doc-table">
                <thead>
                  <tr>
                    <th>Time</th>
                    <th>Patient</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($todaysAppointments->take(5) as $appt)
                    @php
                      $pName = $appt->patient?->full_name ?: $appt->patient?->user?->name ?: 'Patient';
                      $statusSlug = strtolower(str_replace(' ', '-', (string) $appt->status));
                    @endphp
                    <tr>
                      <td><strong>{{ $appt->appointment_date ? Carbon::parse($appt->appointment_date)->format('h:i A') : '—' }}</strong></td>
                      <td>{{ $pName }}</td>
                      <td>{{ $appt->reason ?: 'General Visit' }}</td>
                      <td>
                        <span class="status-pill is-{{ $statusSlug }}">{{ $appt->status ?: 'Pending' }}</span>
                      </td>
                      <td>
                        @if ($appt->status === 'Checked In')
                          <a href="{{ route('appointment_doctor', ['consult' => $appt->_id]) }}" class="btn-consult">
                            <i class="fa-solid fa-stethoscope"></i> Start
                          </a>
                        @else
                          <a href="{{ route('appointment_doctor') }}" class="btn-consult is-outline">Open</a>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" style="text-align:center; color:#6b7280; padding:24px;">
                        No appointments scheduled for today.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </section>

            <!-- Right: Next Patient Triage Card -->
            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-heart-pulse"></i> Next Up in Triage</h2>
              </div>

              @if ($nextAppointment)
                @php
                  $nextName = $nextAppointment->patient?->full_name ?: $nextAppointment->patient?->user?->name ?: 'Patient';
                  $nextTime = $nextAppointment->appointment_date ? Carbon::parse($nextAppointment->appointment_date)->format('h:i A') : '';
                @endphp
                <div class="next-patient-box">
                  <h3 class="next-patient-box__name">{{ $nextName }}</h3>
                  <p class="next-patient-box__meta">
                    Checked in &bull; {{ $nextAppointment->reason ?: 'Consultation' }} ({{ $nextTime }})
                  </p>

                  <div class="vitals-mini-grid">
                    <div class="vital-mini-item">
                      <span>BP</span>
                      <strong>{{ $nextPatientVitals->blood_pressure ?? '—' }}</strong>
                    </div>
                    <div class="vital-mini-item">
                      <span>Temp</span>
                      <strong>{{ isset($nextPatientVitals->temperature) ? $nextPatientVitals->temperature . ' °C' : '—' }}</strong>
                    </div>
                    <div class="vital-mini-item">
                      <span>Pulse</span>
                      <strong>{{ isset($nextPatientVitals->heart_rate) ? $nextPatientVitals->heart_rate . ' bpm' : '—' }}</strong>
                    </div>
                  </div>

                  <div class="allergy-alert">
                    <strong>Allergies:</strong> {{ $nextPatientHistory->allergies ?? 'None reported' }}
                  </div>

                  <a href="{{ route('appointment_doctor', ['consult' => $nextAppointment->_id]) }}" class="btn-consult" style="width:100%; justify-content:center; padding:10px;">
                    <i class="fa-solid fa-stethoscope"></i> Start Consultation
                  </a>
                </div>
              @else
                <div class="next-patient-box" style="text-align:center; padding:32px 16px;">
                  <p style="color:#64748b; margin:0;">No patients currently waiting in Checked-In status.</p>
                </div>
              @endif
            </section>
          </div>

          <!-- ROW 3: Weekly Consultation Trend & Top Diagnoses -->
          <div class="doc-row-charts">
            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-chart-line"></i> Weekly Consultations (Last 7 Days)</h2>
              </div>
              <div style="height: 210px; position: relative;">
                <canvas
                  id="weeklyConsultationChart"
                  data-labels="{{ json_encode($weekLabels) }}"
                  data-values="{{ json_encode($weekCounts) }}"
                ></canvas>
              </div>
            </section>

            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-notes-medical"></i> Top Diagnoses (This Month)</h2>
                <a href="{{ route('reports_doctor') }}" class="doc-card__link">Full Report &rarr;</a>
              </div>

              @php $maxDiag = $topDiagnoses->first() ?: 1; @endphp
              @forelse ($topDiagnoses as $diagLabel => $diagCount)
                @php $barPct = round(($diagCount / $maxDiag) * 100); @endphp
                <div class="diag-bar-wrap">
                  <div class="diag-bar-wrap__top">
                    <strong>{{ $diagLabel }}</strong>
                    <span>{{ $diagCount }} {{ $diagCount === 1 ? 'case' : 'cases' }}</span>
                  </div>
                  <div class="diag-bar-wrap__track">
                    <div class="diag-bar-wrap__fill" style="width: {{ $barPct }}%;"></div>
                  </div>
                </div>
              @empty
                <p style="color:#6b7280; text-align:center; padding:40px 0;">No diagnoses recorded this month.</p>
              @endforelse
            </section>
          </div>

          <!-- ROW 4: Recent Medical Records & Prescriptions / Lab Alerts -->
          <div class="doc-row-bottom">
            <!-- Left: Recent Medical Records -->
            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-file-medical"></i> Recent Medical Records</h2>
                <a href="{{ route('patient_doctor') }}" class="doc-card__link">Patient History &rarr;</a>
              </div>

              <ul class="feed-list">
                @forelse ($recentRecords as $rec)
                  @php
                    $recPatient = $rec->patient?->full_name ?: $rec->patient?->user?->name ?: 'Patient';
                    $recDate = $rec->visit_date ? Carbon::parse($rec->visit_date)->format('M d, Y') : 'N/A';
                  @endphp
                  <li class="feed-item">
                    <div>
                      <strong>{{ $recPatient }}</strong>
                      <p>{{ $rec->diagnosis ?: 'Consultation recorded' }} &bull; {{ $recDate }}</p>
                    </div>
                    <a href="{{ route('patient_doctor', ['patient_id' => $rec->patient_id]) }}" class="btn-consult is-outline">
                      History
                    </a>
                  </li>
                @empty
                  <li style="color:#6b7280; text-align:center; padding:18px 0;">No medical records saved yet.</li>
                @endforelse
              </ul>
            </section>

            <!-- Right: Recent Prescriptions & Lab Updates -->
            <section class="doc-card">
              <div class="doc-card__head">
                <h2><i class="fa-solid fa-pills"></i> Recent Prescriptions & Lab Alerts</h2>
                <a href="{{ route('prescription_doctor') }}" class="doc-card__link">Prescriptions &rarr;</a>
              </div>

              <ul class="feed-list">
                @foreach ($recentLabUpdates as $lab)
                  @php
                    $labPatient = $lab->patient?->full_name ?: $lab->patient?->user?->name ?: 'Patient';
                    $isLabDone = strtolower((string) $lab->status) === 'completed';
                  @endphp
                  <li class="feed-item">
                    <div>
                      <strong>Lab: {{ $lab->test_name }}</strong>
                      <p>Patient: {{ $labPatient }}</p>
                    </div>
                    <span class="status-pill {{ $isLabDone ? 'is-completed' : 'is-checked-in' }}">
                      {{ $isLabDone ? 'Result Ready' : 'Lab Pending' }}
                    </span>
                  </li>
                @endforeach

                @forelse ($recentPrescriptions as $rx)
                  @php
                    $rxPatient = $rx->medicalRecord?->patient?->full_name ?: $rx->medicalRecord?->patient?->user?->name ?: 'Patient';
                  @endphp
                  <li class="feed-item">
                    <div>
                      <strong>Rx: {{ $rx->medication_name }} ({{ $rx->dosage }})</strong>
                      <p>For {{ $rxPatient }} &bull; {{ $rx->frequency }}</p>
                    </div>
                    <span style="font-size:0.78rem; color:#6b7280;">Prescribed</span>
                  </li>
                @empty
                  @if ($recentLabUpdates->isEmpty())
                    <li style="color:#6b7280; text-align:center; padding:18px 0;">No recent prescriptions or lab orders.</li>
                  @endif
                @endforelse
              </ul>
            </section>
          </div>
        </div>
      </main>
    </div>

    <script src="{{ asset('assets/script/dark_mode.js') }}" type="module"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
    <script src="{{ asset('assets/script/doctor/main_doctor.js') }}"></script>
  </body>
</html>
