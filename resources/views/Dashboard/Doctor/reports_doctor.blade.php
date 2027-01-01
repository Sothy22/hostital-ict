<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Clinical Report | CarePlus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/main_doctor.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/aside.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/theme_dashboard.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/report_doctor.css') }}" />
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
            <a href="{{ route('prescription_doctor') }}">
              <i class="fa-solid fa-file-prescription"></i>
              Prescriptions
            </a>
            <a href="{{ route('reports_doctor') }}"  class="active">
              <i class="fa-regular fa-clipboard"></i>
              Reports
            </a>
          </div>

          <div class="under-head">
            <div class="avatar-user">
              <div class="avatar-user-photo">
                <img src="{{ $doctorImage }}" alt="{{ $doctorName }}" />
              </div>
              <p>{{ $doctorName }}</p>
            </div>

            <a href="http://">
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

        <section class="simple-report">
          <!-- Page Title & Month Dropdown -->
          <div class="simple-report__header">
            <div>
              <h1>Clinical Report</h1>
              <p>Monthly consultation and medical order summary</p>
            </div>

            <form method="GET" action="{{ route('reports_doctor') }}" id="reportMonthForm">
              <label class="simple-report__month-select">
                <i class="fa-regular fa-calendar"></i>
                <select name="month" aria-label="Select month" data-month-select>
                  @foreach ($monthOptions as $val => $label)
                    <option value="{{ $val }}" @selected($selectedMonth === $val)>{{ $label }}</option>
                  @endforeach
                </select>
              </label>
            </form>
          </div>

          <!-- Row 1: 3 KPI Cards -->
          <div class="simple-report__kpis">
            <article class="simple-kpi-card">
              <div class="simple-kpi-card__top">
                <i class="fa-solid fa-user-doctor"></i>
                <span>Total Consultations</span>
              </div>
              <strong>{{ $totalConsultations }}</strong>
              <span>Completed this month</span>
            </article>

            <article class="simple-kpi-card">
              <div class="simple-kpi-card__top">
                <i class="fa-solid fa-file-prescription"></i>
                <span>Prescriptions Issued</span>
              </div>
              <strong>{{ $prescriptionsCount }}</strong>
              <span>Medications prescribed</span>
            </article>

            <article class="simple-kpi-card">
              <div class="simple-kpi-card__top">
                <i class="fa-solid fa-flask"></i>
                <span>Lab Orders</span>
              </div>
              <strong>{{ $labOrdersTotal }}</strong>
              <span>{{ $labCompleted }} Completed, {{ $labPending }} Pending</span>
            </article>
          </div>

          <!-- Row 2: Top Diagnoses Progress Bars -->
          <div class="simple-report__card">
            <h2>Top Diagnoses</h2>
            @forelse ($topDiagnoses as $diagnosisName => $caseCount)
              @php
                $percent = $totalConsultations > 0 ? round(($caseCount / $totalConsultations) * 100) : 0;
              @endphp
              <div class="diag-row">
                <div class="diag-row__label">
                  <span>{{ $diagnosisName }}</span>
                  <span>{{ $caseCount }} {{ $caseCount === 1 ? 'case' : 'cases' }}</span>
                </div>
                <div class="diag-row__track">
                  <div class="diag-row__fill" style="width: {{ $percent }}%;"></div>
                </div>
              </div>
            @empty
              <p style="color:#6b7280; margin:0;">No diagnoses recorded for this month.</p>
            @endforelse
          </div>

          <!-- Row 3: Recent Consultations Table -->
          <div class="simple-report__card">
            <h2>Recent Consultations</h2>
            <table class="simple-report__table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Patient Name</th>
                  <th>Diagnosis</th>
                  <th>Prescriptions</th>
                  <th>Lab Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($recentConsultations as $record)
                  @php
                    $patientName = $record->patient?->full_name ?: $record->patient?->user?->name ?: 'Patient';
                    $medList = $record->prescriptions->pluck('medication_name')->join(', ') ?: 'None';
                    $firstLab = $record->labTests->first();
                  @endphp
                  <tr>
                    <td>{{ $record->visit_date ? \Illuminate\Support\Carbon::parse($record->visit_date)->format('M d, Y') : 'N/A' }}</td>
                    <td><strong>{{ $patientName }}</strong></td>
                    <td>{{ $record->diagnosis ?: '—' }}</td>
                    <td>{{ $medList }}</td>
                    <td>
                      @if ($firstLab)
                        @php $isDone = strtolower((string) $firstLab->status) === 'completed'; @endphp
                        <span class="lab-pill {{ $isDone ? 'is-completed' : 'is-pending' }}">
                          {{ $isDone ? 'Completed' : 'Pending' }}
                        </span>
                      @else
                        <span style="color:#9ca3af;">—</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" style="color:#6b7280; text-align:center; padding:18px;">
                      No consultations recorded in {{ $monthOptions[$selectedMonth] ?? $selectedMonth }}.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>

    <script src="{{ asset('assets/script/dark_mode.js') }}" type="module"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
    <script src="{{ asset('assets/script/doctor/report_doctor.js') }}"></script>
  </body>
</html>
