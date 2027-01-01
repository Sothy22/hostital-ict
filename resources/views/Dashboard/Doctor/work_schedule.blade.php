<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Doctor Working Schedule | CarePlus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/main_doctor.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/aside.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/theme_dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/style/doctor/doctor_schedules.css') }}">
</head>
<body class="admin-dashboard doctor-dashboard doctor-work-schedule">
    @php
        $doctor = $doctor ?? auth('web')->user();
        $fullName = trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? ''));
        $doctorName = ($doctor->name ?? '') !== '' ? trim($doctor->name) : ($fullName !== '' ? $fullName : 'Doctor');
        $doctorImage = !empty($doctor?->image)
            ? asset('storage/' . ltrim(str_replace('/storage/', '', $doctor->image), '/'))
            : asset('assets/images/top-doctor2.jpg');
    @endphp

    <div
        class="cp-schedule-dashboard"
        data-load-url="{{ route('api.doctor_schedules.data') }}"
        data-save-url="{{ route('api.doctor_schedules.store') }}"
    >
        <div class="container">
            <aside class="aside">
                <div class="title-head">
                    <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i>
                    <div class="title">
                        <span>CarePlus</span>
                        <span>Doctor Panel</span>
                    </div>
                </div>

                <div class="aside-head">
                    <nav class="upper-head" aria-label="Doctor navigation">
                        <a href="{{ route('main_doctor') }}">
                            <i class="fa-solid fa-house" aria-hidden="true"></i>
                            Dashboard
                        </a>
                        <a href="{{ route('appointment_doctor') }}">
                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                            Appointments
                        </a>
                        <a href="{{ route('patient_doctor') }}">
                            <i class="fa-solid fa-calendar" aria-hidden="true"></i>
                            Patients
                        </a>
                        <a href="{{ route('doctor_schedules.index') }}" class="active" aria-current="page">
                            <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                            Work Schedule
                        </a>
                        <a href="{{ route('prescription_doctor') }}">
                            <i class="fa-solid fa-file-prescription" aria-hidden="true"></i>
                            Prescriptions
                        </a>
                        <a href="{{ route('reports_doctor') }}">
                            <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                            Reports
                        </a>
                    </nav>

                    <div class="under-head">
                        <div class="avatar-user">
                            <div class="avatar-user-photo">
                                <img src="{{ $doctorImage }}" alt="{{ $doctorName }}">
                            </div>
                            <p>{{ $doctorName }}</p>
                        </div>

                        <a href="#support">
                            <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                            Support
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="logout-btn">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <main class="cp-main">
                <!-- Header -->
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

                <div class="cp-content">
                    <!-- Shift Selector, Search & Month Picker Bar -->
                    <section class="cp-shift-bar" aria-label="Select work shift">
                        <div class="cp-shift-bar__info">
                            <div>
                                <strong>SELECT WORK SHIFT TO SET AVAILABILITY (24H / 15-MIN):</strong>
                                <span>Scroll right-to-left or search a time below, then click any day on the calendar</span>
                            </div>

                            <label class="cp-shift-search" aria-label="Search shift time">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input id="shift-search" type="search" placeholder="Search time (e.g. 08:00, 08:00-12:00, PM)...">
                            </label>
                        </div>

                        <div class="cp-shift-bar__controls">
                            <div class="cp-shifts" id="shift-buttons" role="group" aria-label="Shift types">
                                <!-- Rendered dynamically by schedule.js -->
                            </div>

                            <div class="cp-month-picker-wrap">
                                <label for="schedule-month-picker">Selected Month:</label>
                                <input id="schedule-month-picker" type="month" value="{{ substr($startDate ?? now()->format('Y-m-d'), 0, 7) }}">
                                <input id="schedule-start-date" type="hidden" value="{{ $startDate ?? now()->startOfMonth()->format('Y-m-d') }}">
                            </div>
                        </div>
                    </section>

                    <!-- Status Feedback Line -->
                    <div class="cp-status-strip">
                        <span id="save-status" class="cp-save-status" role="status" aria-live="polite">Loading schedule from database…</span>
                        <span id="assignment-feedback" class="cp-assignment-feedback" aria-live="polite">Select a shift, then click any day card.</span>
                    </div>

                    <!-- MONTH VIEW: Calendar Grid -->
                    <section id="month-view-panel" class="cp-calendar-panel" aria-label="Monthly calendar">
                        <div class="cp-calendar-weekdays">
                            <div>MON</div>
                            <div>TUE</div>
                            <div>WED</div>
                            <div>THU</div>
                            <div>FRI</div>
                            <div>SAT</div>
                            <div>SUN</div>
                        </div>
                        <div class="cp-calendar-grid" id="calendar-grid">
                            <!-- Rendered by schedule.js -->
                        </div>
                    </section>

                    <!-- LIST VIEW: Table -->
                    <section id="list-view-panel" class="cp-panel cp-list-panel" hidden aria-labelledby="list-title">
                        <div class="cp-list-toolbar">
                            <div class="cp-list-toolbar__title">
                                <i class="fa-solid fa-list" aria-hidden="true"></i>
                                <h2 id="list-title">Schedule List</h2>
                            </div>
                            <span class="cp-count" id="visible-count">0 Days</span>
                        </div>

                        <div class="cp-table-wrap">
                            <table class="cp-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Shift</th>
                                        <th>Working Time</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="schedule-rows"></tbody>
                            </table>
                        </div>
                    </section>
                </div>
            </main>
        </div>
        <div class="cp-cal-topbar__right">
            <button type="button" class="cp-icon-btn" id="reset-schedule" title="Reset schedule">
                <i class="fa-solid fa-rotate-left"></i>
                Reset Schedule
            </button>
            <button type="button" class="cp-button cp-button--primary" id="save-schedule">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save Schedule</span>
            </button>
        </div>

        <script id="schedule-initial-state" type="application/json">@json($initialSchedule ?? [])</script>
    </div>

    <script src="{{ asset('assets/script/dark_mode.js') }}" type="module"></script>
    <script src="{{ asset('assets/script/doctor/schedule.js') }}"></script>
    <script src="{{ asset('assets/script/menu_dashboard.js') }}"></script>
</body>
</html>
