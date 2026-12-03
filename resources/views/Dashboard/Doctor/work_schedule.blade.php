<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Working Schedule | CarePlus</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/style/dashboard/doctor_schedules.css') }}">
</head>
<body>
    @php
        $doctor = $doctor ?? auth('web')->user();
        $fullName = trim(($doctor->first_name ?? '') . ' ' . ($doctor->last_name ?? ''));
        $doctorName = ($doctor->name ?? '') !== '' ? trim($doctor->name) : ($fullName !== '' ? $fullName : 'Doctor');
        $doctorImage = ($doctor && $doctor->image)
            ? asset('storage/' . ltrim(str_replace('/storage/', '', $doctor->image), '/'))
            : asset('assets/images/top-doctor2.jpg');
        $scheduleStorageKey = 'careplus-doctor-work-schedule-' . ($doctor ? (string) $doctor->getKey() : 'guest');
    @endphp

    <div class="cp-schedule-dashboard" data-storage-key="{{ $scheduleStorageKey }}">
        <div class="cp-layout">
            <aside class="cp-sidebar">
                <a class="cp-brand" href="{{ route('main_doctor') }}">
                    <span class="cp-brand__mark"><i class="fa-solid fa-heart-pulse"></i></span>
                    <span><strong>CarePlus</strong><small>Doctor Panel</small></span>
                </a>

                <div class="cp-profile">
                    <img src="{{ $doctorImage }}" alt="{{ $doctorName }}">
                    <strong>{{ $doctorName }}</strong>
                    <span>Doctor</span>
                </div>

                <nav class="cp-nav" aria-label="Doctor navigation">
                    <a href="{{ route('main_doctor') }}"><i class="fa-solid fa-house"></i>Dashboard</a>
                    <a href="{{ route('appointment_doctor') }}"><i class="fa-solid fa-calendar-check"></i>Appointments</a>
                    <a href="{{ route('patient_doctor') }}"><i class="fa-solid fa-users"></i>Patients</a>
                    <a class="is-active" href="{{ route('doctor_schedules.index') }}" aria-current="page"><i class="fa-regular fa-calendar"></i>Work Schedule</a>
                    <a href="prescription_doctor.html"><i class="fa-solid fa-file-prescription"></i>Prescriptions</a>
                    <a href="history_doctor.html"><i class="fa-solid fa-file-medical"></i>Patient History</a>
                    <a href="settings.html"><i class="fa-solid fa-gear"></i>Settings</a>
                </nav>

                <div class="cp-sidebar__footer">
                    <a class="cp-logout" href="mailto:support@careplus.example"><i class="fa-regular fa-circle-question"></i>Need Help?</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="cp-logout" type="submit"><i class="fa-solid fa-right-from-bracket"></i>Log Out</button>
                    </form>
                </div>
            </aside>

            <main class="cp-main">
                <header class="cp-topbar">
                    <div class="cp-topbar__identity"><i class="fa-solid fa-user-doctor"></i>{{ $doctorName }}</div>
                </header>

                <div class="cp-content">
                    <section class="cp-heading" aria-labelledby="schedule-title">
                        <div class="cp-heading__title">
                            <span class="cp-heading__icon"><i class="fa-regular fa-calendar-days"></i></span>
                            <div>
                                <h1 id="schedule-title">Doctor Working Schedule</h1>
                                <p>Assign shifts to multiple days quickly and easily.</p>
                            </div>
                        </div>
                    </section>

                    <p class="cp-storage-note">
                        <i class="fa-solid fa-circle-info"></i>
                        <span>Schedule changes are saved in this browser for this doctor. They are not written to the hospital database or shared with other devices.</span>
                    </p>

                    <section class="cp-stats" aria-label="Schedule summary">
                        <article class="cp-stat cp-stat--work">
                            <span class="cp-stat__icon"><i class="fa-solid fa-briefcase"></i></span>
                            <div><p>Working Days</p><strong id="working-count">0</strong></div>
                        </article>
                        <article class="cp-stat cp-stat--off">
                            <span class="cp-stat__icon"><i class="fa-regular fa-clock"></i></span>
                            <div><p>Day Off</p><strong id="dayoff-count">0</strong></div>
                        </article>
                        <article class="cp-stat cp-stat--none">
                            <span class="cp-stat__icon"><i class="fa-solid fa-user-group"></i></span>
                            <div><p>Unassigned Days</p><strong id="unassigned-count">0</strong></div>
                        </article>
                    </section>

                    <div class="cp-workspace">
                        <section class="cp-panel" aria-labelledby="generate-title">
                            <div class="cp-panel__heading">
                                <span class="cp-step">STEP 1</span>
                                <div><h2 id="generate-title">Generate Schedule Days</h2><p>Choose your schedule period and day range.</p></div>
                            </div>

                            <fieldset style="border:0;padding:0;margin:0">
                                <legend style="color:#294164;font-size:11px;font-weight:700">Schedule Period</legend>
                                <div class="cp-period-options">
                                    <label class="cp-radio"><input type="radio" name="schedule-period" value="7">7 Days</label>
                                    <label class="cp-radio"><input type="radio" name="schedule-period" value="30">30 Days</label>
                                    <label class="cp-radio"><input type="radio" name="schedule-period" value="custom">Custom</label>
                                </div>
                            </fieldset>

                            <div class="cp-range">
                                <div class="cp-field">
                                    <label for="from-day">From Day</label>
                                    <input id="from-day" type="number" min="1" max="31" value="1" inputmode="numeric">
                                </div>
                                <div class="cp-field">
                                    <label for="to-day">To Day</label>
                                    <input id="to-day" type="number" min="1" max="31" value="7" inputmode="numeric">
                                </div>
                            </div>
                            <button class="cp-button cp-button--primary cp-generate" id="generate-days" type="button"><i class="fa-regular fa-calendar-plus"></i>Generate Days</button>
                            <div class="cp-feedback" id="schedule-feedback" data-kind="info" role="status" aria-live="polite">Select a period and generate days to get started.</div>
                        </section>

                        <section class="cp-panel" aria-labelledby="assign-title">
                            <div class="cp-panel__heading">
                                <span class="cp-step">STEP 2</span>
                                <div><h2 id="assign-title">Assign Shift to Multiple Days</h2><p>Select a shift, then click any day to assign it. Click again to remove that same shift.</p></div>
                            </div>

                            <div class="cp-shifts" role="group" aria-label="Shift types">
                                <button class="cp-shift cp-shift--morning" type="button" data-shift="morning" aria-pressed="true"><span class="cp-shift__icon">☀️</span><strong>Morning</strong><small>08:00 AM – 12:00 PM</small></button>
                                <button class="cp-shift cp-shift--afternoon" type="button" data-shift="afternoon" aria-pressed="false"><span class="cp-shift__icon">🌤️</span><strong>Afternoon</strong><small>01:00 PM – 05:00 PM</small></button>
                                <button class="cp-shift cp-shift--evening" type="button" data-shift="evening" aria-pressed="false"><span class="cp-shift__icon">🌇</span><strong>Evening</strong><small>05:00 PM – 10:00 PM</small></button>
                                <button class="cp-shift cp-shift--fullday" type="button" data-shift="fullday" aria-pressed="false"><span class="cp-shift__icon">▦</span><strong>Full Day</strong><small>07:00 AM – 05:00 PM</small></button>
                                <button class="cp-shift cp-shift--night" type="button" data-shift="night" aria-pressed="false"><span class="cp-shift__icon">🌙</span><strong>Night</strong><small>07:00 PM – 05:00 AM</small></button>
                                <button class="cp-shift cp-shift--dayoff" type="button" data-shift="dayoff" aria-pressed="false"><span class="cp-shift__icon">⊘</span><strong>Day Off</strong><small>No working time</small></button>
                            </div>
                            <div class="cp-days" id="day-cards" aria-label="Generated schedule days"></div>
                            <div class="cp-feedback" id="assignment-feedback" data-kind="info" aria-live="polite">Choose a shift, then click a day card to assign it.</div>
                        </section>
                    </div>

                    <section class="cp-panel cp-list-panel" aria-labelledby="list-title">
                        <div class="cp-list-toolbar">
                            <div class="cp-list-toolbar__title"><i class="fa-solid fa-list"></i><h2 id="list-title">Schedule List</h2></div>
                            <div class="cp-list-toolbar__actions">
                                <span class="cp-count" id="visible-count">0 Days</span>
                                <label class="cp-search" aria-label="Search days"><i class="fa-solid fa-magnifying-glass"></i><input id="schedule-search" type="search" placeholder="Search Day 1 or 1-7"></label>
                                <button class="cp-button cp-button--quiet cp-toggle-view" id="reset-search" type="button">Reset Search</button>
                            </div>
                        </div>
                        <div class="cp-table-wrap">
                            <table class="cp-table">
                                <thead><tr><th>Day</th><th>Shift</th><th>Working Time</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody id="schedule-rows"></tbody>
                            </table>
                        </div>
                        <div class="cp-list-footer">
                            <small id="list-caption">Generate days to see your schedule.</small>
                            <div class="cp-row-actions">
                                <button class="cp-button cp-button--quiet cp-toggle-view" id="show-first-five" type="button">Show First 5</button>
                                <button class="cp-button cp-button--quiet cp-toggle-view" id="show-all" type="button">Show All</button>
                            </div>
                        </div>
                    </section>

                    <div class="cp-list-footer" style="margin-top:14px">
                        <small id="save-status" role="status" aria-live="polite">No browser save yet.</small>
                        <div class="cp-row-actions">
                            <button class="cp-button cp-button--quiet" id="reset-schedule" type="button"><i class="fa-solid fa-rotate-left"></i>Reset</button>
                            <button class="cp-button cp-button--primary" id="save-schedule" type="button"><i class="fa-solid fa-floppy-disk"></i>Save Schedule</button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="{{ asset('assets/script/doctor/schedule.js') }}"></script>
</body>
</html>
