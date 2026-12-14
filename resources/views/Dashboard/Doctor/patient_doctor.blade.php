<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
    />
    <link rel="stylesheet" href="{{ asset("assets/style/doctor/main_doctor.css") }}">
    <link rel="stylesheet" href="{{ asset("assets/style/dashboard/aside.css") }}">
    <link rel="stylesheet" href="{{ asset("assets/style/dashboard/list_page.css") }}">
    <link rel="stylesheet" href="{{ asset("assets/style/dashboard/theme_dashboard.css") }}">
    <link rel="stylesheet" href="{{ asset("assets/style/dashboard/add.css") }}">
    <link rel="stylesheet" href="{{ asset("assets/style/doctor/patient_directory.css") }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>My Patients | CarePlus</title>
  </head>

  <body class="admin-dashboard doctor-dashboard">
    @php
      $doctor = auth('web')->user();
      $doctorName = trim(($doctor->name ?? '') !== ''
        ? $doctor->name
        : trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? ''))
      );
      $doctorName = $doctorName ?: 'Doctor';
      $doctorImage = $doctor && $doctor->image
        ? asset('storage/' . ltrim(str_replace('/storage/', '', $doctor->image), '/'))
        : asset('assets/images/top-doctor2.jpg');
    @endphp

    <div class="container">
        <!-- aside -->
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

        <main class="main">
            <!-- Header -->
            <div class="header">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" placeholder="Search" aria-label="Search dashboard" />
                </div>
                <div class="right-header">
                    <button class="header-action" type="button" aria-label="Documents" title="Documents">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                    <button class="header-action" type="button" aria-label="Settings" title="Settings">
                        <i class="fa-solid fa-gear"></i>
                    </button>
                    <div class="mode-icon">
                        <i id="theme-toggle" class="fa-regular fa-moon"></i>
                    </div>
                    <div class="notification">
                        <i class="fa-solid fa-bell"></i>
                        <span class="dot"></span>
                    </div>
                    <div class="profile">
                        <span class="profile-initial">
                            {{ strtoupper(substr(auth('admin')->user()->name ?? $doctorName, 0, 1)) }}
                        </span>
                        <div class="info-name">
                            <h4>{{ auth('admin')->user()->name ?? $doctorName }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- contain -->
            @if (session('success'))
                <div class="doctor-appointment-message doctor-appointment-message--success" role="status">
                    {{ session('success') }}
                </div>
            @endif

            <section class="doctor-patient-directory" data-patient-directory>
              <header class="doctor-patient-directory__heading">
                <div>
                  <h1>My Patients</h1>
                  <p>Patients currently under your care, most recent visit first.</p>
                </div>
                @if ($doctor->hasPermission('create_appointment'))
                  <button class="doctor-patient-directory__add-button" type="button" data-open-appointment-modal>
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    Add Patient
                  </button>
                @endif
              </header>

              <form class="doctor-patient-directory__filters" data-patient-filters>
                <label class="doctor-patient-directory__search">
                  <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                  <input type="search" placeholder="Search by name, phone, or ID..." aria-label="Search patients" data-patient-search>
                </label>

                <label class="doctor-patient-directory__select">
                  <span class="sr-only">Filter by gender</span>
                  <select aria-label="Filter by gender" data-gender-filter>
                    <option value="">All Gender</option>
                    <option value="female">Female</option>
                    <option value="male">Male</option>
                    <option value="other">Other</option>
                  </select>
                  <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </label>

                <label class="doctor-patient-directory__select">
                  <span class="sr-only">Filter by age</span>
                  <select aria-label="Filter by age" data-age-filter>
                    <option value="">All Age</option>
                    <option value="0-17">Under 18</option>
                    <option value="18-29">18–29</option>
                    <option value="30-44">30–44</option>
                    <option value="45-120">45+</option>
                  </select>
                  <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </label>

                <label class="doctor-patient-directory__select">
                  <span class="sr-only">Filter by status</span>
                  <select aria-label="Filter by status" data-status-filter>
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                  </select>
                  <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </label>

                <button class="doctor-patient-directory__filter-button" type="submit">
                  <i class="fa-solid fa-filter" aria-hidden="true"></i>
                  Filter
                </button>
                <button class="doctor-patient-directory__clear-button" type="reset">
                  <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                  Clear
                </button>
              </form>

              <div class="doctor-patient-directory__table-wrap">
                <table class="doctor-patient-directory__table">
                  <thead>
                    <tr>
                      <th scope="col">#</th>
                      <th scope="col">Patient Info</th>
                      <th scope="col">Gender</th>
                      <th scope="col">Age</th>
                      <th scope="col">Phone</th>
                      <th scope="col">Last Visit</th>
                      <th scope="col">Status</th>
                      <th scope="col">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($patients as $patient)
                        @php
                          $patientId = $patient->getKey();
                          $patientAccount = $patient->user;
                          $patientName = $patient->full_name ?: $patientAccount?->name ?: 'Patient';
                          $patientPhone = $patient->phone ?: $patientAccount?->mobile;
                          $patientGender = $patientAccount?->gender ?: $patient->gender;
                          $birthDate = $patient->date_of_birth ?? $patient->dob ?? $patientAccount?->date_of_birth;
                          $patientAge = $birthDate ? \Illuminate\Support\Carbon::parse($birthDate)->age : null;
                          $patientImage = $patientAccount?->image;
                          $patientCode = 'PID-' . str_pad((string) $patientId, 4, '0', STR_PAD_LEFT);
                          $lastVisitAppointment = $appointments->first(function ($appointment) use ($patientId) {
                            return (string) $appointment->patient_id === (string) $patientId
                              && $appointment->appointment_date
                              && $appointment->appointment_date->lte(now());
                          });
                          $lastVisit = $lastVisitAppointment?->appointment_date;
                          $patientStatus = strtolower($patientAccount?->status ?? '') === 'active' ? 'active' : 'inactive';

                          // Serialize ERD relationships for View & History Modals
                          $emergency = $patient->emergencyContacts?->first();
                          $historyBg = $patient->medicalHistory instanceof \Illuminate\Support\Collection
                              ? $patient->medicalHistory->first()
                              : $patient->medicalHistory;
                          $latestVital = $patient->vitalSigns?->first();
                          $latestWeight = $latestVital?->weight ?? $latestVital?->weight_kg;

                          $patientPayload = [
                            'id'         => $patientCode,
                            'fullName'   => $patientName,
                            'gender'     => $patientGender ?: 'Not provided',
                            'age'        => $patientAge !== null ? $patientAge . ' yrs' : 'N/A',
                            'dob'        => $birthDate ? \Illuminate\Support\Carbon::parse($birthDate)->format('M j, Y') : 'Not provided',
                            'bloodGroup' => $patient->blood_group ?: 'Not provided',
                            'phone'      => $patientPhone ?: 'Not provided',
                            'address'    => $patient->address ?: 'Not provided',
                            'registered' => $patient->created_at ? \Illuminate\Support\Carbon::parse($patient->created_at)->format('M j, Y') : 'N/A',
                            'emergency'  => [
                              'name'         => $emergency->contact_name ?? 'Not provided',
                              'relationship' => $emergency->relationship ?? 'N/A',
                              'phone'        => $emergency->contact_phone ?? 'N/A',
                            ],
                            'baseline'   => [
                              'pastDiseases'      => $historyBg->past_diseases ?? 'None',
                              'previousSurgeries' => $historyBg->previous_surgeries ?? 'None',
                              'allergies'         => $historyBg->allergies ?? 'None',
                              'chronicConditions' => $historyBg->chronic_conditions ?? 'None',
                              'lastUpdated'       => $historyBg?->last_updated
                                ? \Illuminate\Support\Carbon::parse($historyBg->last_updated)->format('M j, Y')
                                : 'N/A',
                            ],
                            'latestVital' => $latestVital ? [
                              'bp'         => $latestVital->blood_pressure ?? '—',
                              'temp'       => $latestVital->temperature ? $latestVital->temperature . ' °C' : '—',
                              'hr'         => $latestVital->heart_rate ? $latestVital->heart_rate . ' bpm' : '—',
                              'weight'     => $latestWeight ? $latestWeight . ' kg' : '—',
                              'recordedAt' => $latestVital->recorded_at
                                ? \Illuminate\Support\Carbon::parse($latestVital->recorded_at)->format('M j, Y')
                                : '',
                            ] : null,
                            'records' => ($patient->medicalRecords ?? collect())->map(function ($rec) {
                              $vital = $rec->vitalSigns?->first();
                              $vitalWeight = $vital?->weight ?? $vital?->weight_kg;
                              $inv = $rec->invoice;
                              $pay = $inv?->payments?->first();

                              return [
                                'recordId'       => 'REC-' . $rec->getKey(),
                                'visitDate'      => $rec->visit_date ? \Illuminate\Support\Carbon::parse($rec->visit_date)->format('M j, Y h:i A') : 'N/A',
                                'doctor'         => $rec->staff->full_name ?? $rec->staff->name ?? 'Doctor',
                                'diagnosis'      => $rec->diagnosis ?? 'No diagnosis',
                                'treatmentNotes' => $rec->treatment_notes ?? 'No notes',
                                'followUpDate'   => $rec->follow_up_date ? \Illuminate\Support\Carbon::parse($rec->follow_up_date)->format('M j, Y') : null,
                                'vitals'         => $vital ? [
                                  'bp'     => $vital->blood_pressure ?? '—',
                                  'temp'   => $vital->temperature ? $vital->temperature . ' °C' : '—',
                                  'hr'     => $vital->heart_rate ? $vital->heart_rate . ' bpm' : '—',
                                  'weight' => $vitalWeight ? $vitalWeight . ' kg' : '—',
                                ] : null,
                                'prescriptions'  => ($rec->prescriptions ?? collect())->map(fn ($p) => [
                                  'name'      => $p->medication_name,
                                  'dosage'    => $p->dosage,
                                  'frequency' => $p->frequency,
                                  'dates'     => trim(($p->start_date ?? '') . ($p->end_date ? ' to ' . $p->end_date : '')),
                                ])->values(),
                                'labTests'       => ($rec->labTests ?? collect())->map(fn ($l) => [
                                  'name'   => $l->test_name,
                                  'status' => $l->status ?? 'Pending',
                                  'result' => $l->result ?? 'Awaiting result',
                                ])->values(),
                                'invoice'        => $inv ? [
                                  'id'     => 'INV-' . $inv->getKey(),
                                  'total'  => number_format((float) $inv->total_amount, 2),
                                  'status' => $inv->payment_status ?? 'Pending',
                                  'method' => $pay->payment_method ?? null,
                                ] : null,
                              ];
                            })->values(),
                          ];
                        @endphp

                        <tr
                          data-patient-row
                          data-search="{{ strtolower($patientName . ' ' . ($patientPhone ?? '') . ' ' . $patientCode) }}"
                          data-gender="{{ strtolower($patientGender ?? '') }}"
                          data-age="{{ $patientAge ?? '' }}"
                          data-status="{{ $patientStatus }}"
                        >
                          <td class="doctor-patient-directory__number">{{ $loop->iteration }}</td>
                          <td>
                            <div class="doctor-patient-directory__person">
                              @if ($patientImage)
                                <img src="{{ asset('storage/' . ltrim(str_replace('/storage/', '', $patientImage), '/')) }}" alt="">
                              @else
                                <span class="doctor-patient-directory__avatar">{{ strtoupper(substr($patientName, 0, 1)) }}</span>
                              @endif
                              <span class="doctor-patient-directory__person-copy">
                                <strong>{{ $patientName }}</strong>
                                <small>{{ $patientCode }}</small>
                              </span>
                            </div>
                          </td>
                          <td><span class="doctor-patient-directory__gender doctor-patient-directory__gender--{{ strtolower($patientGender ?: 'other') }}">{{ $patientGender ?: 'Not provided' }}</span></td>
                          <td>{{ $patientAge !== null ? $patientAge : '—' }}</td>
                          <td class="doctor-patient-directory__phone">
                            @if ($patientPhone)
                              <i class="fa-solid fa-phone" aria-hidden="true"></i>
                              {{ $patientPhone }}
                            @else
                              —
                            @endif
                          </td>
                          <td>{{ $lastVisit?->format('M j, Y') ?? 'No visits' }}</td>
                          <td><span class="doctor-patient-directory__status doctor-patient-directory__status--{{ $patientStatus }}">{{ ucfirst($patientStatus) }}</span></td>
                          <td>
                            <div class="doctor-patient-directory__actions">
                              <button type="button" class="doctor-patient-directory__view" data-view-patient="{{ $patientId }}" aria-label="View {{ $patientName }}">
                                <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                View
                              </button>
                              <button type="button" class="doctor-patient-directory__history" data-history-patient="{{ $patientId }}" aria-label="History for {{ $patientName }}">
                                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                                History
                              </button>
                              <button type="button" class="doctor-patient-directory__more" aria-label="More actions for {{ $patientName }}">
                                <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                              </button>
                            </div>
                            <script id="patient-data-{{ $patientId }}" type="application/json">
                              {!! json_encode($patientPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}
                            </script>
                          </td>
                        </tr>
                    @empty
                      <tr data-empty-row>
                        <td colspan="8">No patients found.</td>
                      </tr>
                    @endforelse
                    @if ($patients->isNotEmpty())
                      <tr data-empty-row hidden>
                        <td colspan="8">No patients match these filters.</td>
                      </tr>
                    @endif
                  </tbody>
                </table>
              </div>

              <div class="doctor-patient-directory__footer">
                <p data-patient-count aria-live="polite"></p>
                <nav class="doctor-patient-directory__pagination" aria-label="Patient list pages" data-patient-pagination></nav>
              </div>
            </section>
        </main>
    </div>

    <!-- 1. VIEW PATIENT PROFILE MODAL (Centered) -->
    <div class="care-patient-modal" id="patientViewModal" hidden>
      <div class="care-patient-modal__backdrop" data-close-patient-modals></div>
      <section class="care-patient-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="viewPatientName">
        <div class="care-patient-modal__header">
          <div>
            <span id="viewPatientCode">PID-0000</span>
            <h2 id="viewPatientName">Patient Profile</h2>
          </div>
          <button type="button" class="care-patient-modal__close" data-close-patient-modals aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div id="patientViewBody"></div>
      </section>
    </div>

    <!-- 2. PATIENT HISTORY DRAWER (Slide-over Right) -->
    <div class="care-patient-modal care-patient-modal--drawer" id="patientHistoryModal" hidden>
      <div class="care-patient-modal__backdrop" data-close-patient-modals></div>
      <section class="care-patient-modal__drawer" role="dialog" aria-modal="true" aria-labelledby="historyPatientName">
        <div class="care-patient-modal__header">
          <div>
            <span id="historyPatientCode">Medical Journey</span>
            <h2 id="historyPatientName">Patient History</h2>
          </div>
          <button type="button" class="care-patient-modal__close" data-close-patient-modals aria-label="Close">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>
        <div id="patientHistoryBody"></div>
      </section>
    </div>

    @if ($doctor->hasPermission('create_appointment'))
    <div class="doctor-appointment-modal" data-appointment-modal @if (!$errors->any()) hidden @endif>
      <div class="doctor-appointment-modal__backdrop" data-close-appointment-modal></div>
      <section class="doctor-appointment-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="doctor-appointment-title">
        <div class="doctor-appointment-modal__header">
          <div class="doctor-appointment-modal__title-wrap">
            <span class="doctor-appointment-modal__icon">
              <i class="fa-regular fa-calendar-check"></i>
            </span>
            <h2 id="doctor-appointment-title">Add New Appointment</h2>
          </div>
          <button type="button" class="doctor-appointment-modal__close" aria-label="Close appointment form" data-close-appointment-modal>
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <form class="doctor-appointment-form" action="{{ route('patient_doctor.store') }}" method="POST">
          @csrf

          @if ($errors->any())
            <div class="doctor-appointment-form__errors" role="alert">
              @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
              @endforeach
            </div>
          @endif

          <div class="doctor-appointment-form__grid">
            <div class="doctor-appointment-form__left">
              <label class="doctor-appointment-form__label">
                <span class="doctor-appointment-form__label-icon">
                  <i class="fa-solid fa-user"></i>
                </span>
                <span>Select Patient <strong>*</strong></span>
              </label>

              <div class="doctor-appointment-form__search-box">
                <select name="patient_id" id="doctor-patient-select" required aria-label="Select patient">
                  <option value="">Select a patient</option>
                  @foreach ($patients as $patient)
                    @php
                      $patientName = $patient->full_name ?: $patient->user?->name ?: 'Patient';
                      $patientPhone = $patient->phone ?: $patient->user?->mobile ?: 'Phone not provided';
                      $patientDob = $patient->dob ?? $patient->user?->date_of_birth;
                      $patientAge = $patientDob ? \Illuminate\Support\Carbon::parse($patientDob)->age : null;
                      $patientImage = $patient->user?->image
                        ? asset('storage/' . ltrim(str_replace('/storage/', '', $patient->user->image), '/'))
                        : '';
                    @endphp
                    <option
                      value="{{ $patient->getKey() }}"
                      data-name="{{ $patientName }}"
                      data-phone="{{ $patientPhone }}"
                      data-age="{{ $patientAge !== null ? $patientAge . ' years old' : 'Age not provided' }}"
                      data-image="{{ $patientImage }}"
                      @selected(old('patient_id') === (string) $patient->getKey())
                    >
                      {{ $patientName }} — {{ $patientPhone }}
                    </option>
                  @endforeach
                </select>
                <i class="fa-solid fa-chevron-down"></i>
              </div>
              @error('patient_id')
                <span class="doctor-appointment-form__field-error">{{ $message }}</span>
              @enderror

              <div class="doctor-appointment-form__patient-card">
                <div class="doctor-appointment-form__avatar">
                  <img src="" alt="" data-selected-patient-image hidden />
                  <i class="fa-solid fa-user" data-selected-patient-fallback aria-hidden="true"></i>
                </div>
                <div class="doctor-appointment-form__patient-info">
                  <h3 data-selected-patient-name>Select a patient</h3>
                  <p><i class="fa-solid fa-phone"></i> <span data-selected-patient-phone>Select a patient</span></p>
                  <p class="doctor-appointment-form__meta"><i class="fa-solid fa-cake-candles"></i> Age: <span data-selected-patient-age>Age not provided</span></p>
                  <span>Patient ID: <span data-selected-patient-id>—</span></span>
                </div>
              </div>
            </div>

            <div class="doctor-appointment-form__right">
              <div class="doctor-appointment-form__row">
                <div class="doctor-appointment-form__field-group">
                  <label class="doctor-appointment-form__label">
                    <span class="doctor-appointment-form__label-icon">
                      <i class="fa-regular fa-calendar"></i>
                    </span>
                    <span>Appointment Date <strong>*</strong></span>
                  </label>
                  <div class="doctor-appointment-form__field doctor-appointment-form__field--date">
                    <i class="fa-regular fa-calendar"></i>
                    <input type="date" name="appointment_date" value="{{ old('appointment_date', now()->format('Y-m-d')) }}" min="{{ now()->format('Y-m-d') }}" required />
                    <i class="fa-solid fa-chevron-down"></i>
                  </div>
                  @error('appointment_date')
                    <span class="doctor-appointment-form__field-error">{{ $message }}</span>
                  @enderror
                </div>

                <div class="doctor-appointment-form__field-group">
                  <label class="doctor-appointment-form__label">
                    <span class="doctor-appointment-form__label-icon">
                      <i class="fa-regular fa-clock"></i>
                    </span>
                    <span>Appointment Time <strong>*</strong></span>
                  </label>
                  <div class="doctor-appointment-form__field doctor-appointment-form__field--time">
                    <i class="fa-regular fa-clock"></i>
                    <input type="time" name="appointment_time" value="{{ old('appointment_time') }}" required />
                    <i class="fa-solid fa-chevron-down"></i>
                  </div>
                  @error('appointment_time')
                    <span class="doctor-appointment-form__field-error">{{ $message }}</span>
                  @enderror
                </div>
              </div>

              <div class="doctor-appointment-form__field-group doctor-appointment-form__field-group--doctor">
                <label class="doctor-appointment-form__label">
                  <span class="doctor-appointment-form__label-icon">
                    <i class="fa-solid fa-user-doctor"></i>
                  </span>
                  <span>Doctor <strong>*</strong></span>
                </label>
                <div class="doctor-appointment-form__field doctor-appointment-form__field--select">
                  <div class="doctor-appointment-form__doctor-badge">
                    <img src="{{ $doctorImage }}" alt="" />
                  </div>
                  <span class="doctor-appointment-form__doctor-name">{{ $doctorName }}</span>
                  <span class="doctor-appointment-form__doctor-account">Signed in doctor</span>
                </div>
              </div>

              <div class="doctor-appointment-form__field-group">
                <label class="doctor-appointment-form__label">
                  <span class="doctor-appointment-form__label-icon">
                    <i class="fa-solid fa-notes-medical"></i>
                  </span>
                  <span>Reason for Visit <strong>*</strong></span>
                </label>
                <textarea class="doctor-appointment-form__textarea" name="purpose" maxlength="500" placeholder="Enter reason for visit..." required>{{ old('purpose') }}</textarea>
              </div>
              @error('purpose')
                <span class="doctor-appointment-form__field-error">{{ $message }}</span>
              @enderror

              <div class="doctor-appointment-form__actions">
                <button type="button" class="doctor-appointment-form__cancel" data-close-appointment-modal>
                  <i class="fa-solid fa-xmark"></i>
                  Cancel
                </button>
                <button type="submit" class="doctor-appointment-form__submit">
                  <i class="fa-regular fa-calendar-plus"></i>
                  Save Appointment
                </button>
              </div>
            </div>
          </div>
        </form>
      </section>
    </div>
    @endif

    <script src="{{ asset("assets/script/doctor/patient.js") }}"></script>
    <script src="{{ asset("assets/script/doctor/patient_directory.js") }}?v={{ time() }}"></script>
    <script src="{{ asset("assets/script/dark_mode.js") }}" type="module"></script>
    <script src="{{ asset("assets/script/menu_dashboard.js") }}"></script>
    {{-- <script id="patient-data-{{ $patientId }}" type="application/json">
        {!! json_encode($patientPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) !!}
    </script> --}}
  </body>
</html>
