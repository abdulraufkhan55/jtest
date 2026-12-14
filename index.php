<?php

declare(strict_types=1);

function talentflowFallbackHtml(): string
{
    return <<<'HTML'
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TalentFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen">
    <div id="toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 pointer-events-none"></div>

    <div id="apply-modal" class="fixed inset-0 bg-slate-900/60 z-50 hidden items-center justify-center p-4">
        <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl p-6">
            <div class="flex justify-between items-center mb-4">
                <div>
                    <h3 class="text-2xl font-bold text-indigo-600">Apply for Job Position</h3>
                    <p id="apply-job-title" class="text-slate-500">Role</p>
                </div>
                <button onclick="closeModal('apply-modal')" class="text-slate-500"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="apply-job-form" onsubmit="handleApplySubmit(event)" class="space-y-4">
                <input type="hidden" id="apply-job-id">
                <input type="text" id="apply-full-name" required placeholder="Full Name" class="w-full border rounded-lg px-4 py-2">
                <input type="email" id="apply-email" required placeholder="Email Address" class="w-full border rounded-lg px-4 py-2">
                <div class="grid grid-cols-2 gap-4">
                    <input type="number" id="apply-expected-salary" required placeholder="Expected Salary" class="w-full border rounded-lg px-4 py-2">
                    <input type="number" id="apply-notice-period" required placeholder="Notice Period" class="w-full border rounded-lg px-4 py-2">
                </div>
                <div class="border-2 border-dashed rounded-lg p-4 text-center relative">
                    <input type="file" id="resume-upload-input" onchange="updateUploadLabel(this)" class="absolute inset-0 opacity-0 cursor-pointer">
                    <p id="resume-upload-text" class="text-sm text-slate-500">PDF, DOCX up to 10MB.</p>
                </div>
                <textarea id="apply-cover-letter" rows="4" placeholder="Cover letter" class="w-full border rounded-lg px-4 py-2"></textarea>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeModal('apply-modal')" class="px-4 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Submit Application</button>
                </div>
            </form>
        </div>
    </div>

    <header class="sticky top-0 bg-white border-b z-40">
        <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold">TF</div>
                <div>
                    <div class="font-extrabold text-indigo-600">TalentFlow</div>
                    <div class="text-[10px] uppercase tracking-widest text-slate-400">Recruitment Hub</div>
                </div>
            </div>
            <nav class="flex gap-2 flex-wrap">
                <button onclick="showPage('home')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">Home</button>
                <button onclick="showPage('jobs')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">Jobs</button>
                <button onclick="showPage('candidate-dashboard')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">Candidate</button>
                <button onclick="showPage('hr-dashboard')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">HR</button>
                <button onclick="showPage('profile')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">Profile</button>
                <button onclick="showPage('auth-login')" class="px-3 py-2 text-sm rounded-lg bg-slate-100">Login</button>
            </nav>
            <div class="flex items-center gap-3">
                <button onclick="toggleDarkMode()" class="w-9 h-9 rounded-full bg-slate-100"><i id="theme-toggle-icon" class="fa-regular fa-moon"></i></button>
                <button onclick="showPage('notifications')" class="w-9 h-9 rounded-full bg-slate-100"><i class="fa-regular fa-bell"></i></button>
                <span id="header-user-name" class="text-sm font-bold">Alex Rivera</span>
                <button onclick="handleLogout()" class="w-9 h-9 rounded-full bg-slate-100 text-red-500"><i class="fa-solid fa-power-off"></i></button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 py-8 space-y-8">
        <section id="page-home" class="view-panel">
            <div class="bg-gradient-to-r from-indigo-700 to-slate-900 text-white rounded-3xl p-10 space-y-6">
                <h1 class="text-4xl font-black">TalentFlow Recruitment Platform</h1>
                <p class="text-indigo-100 max-w-2xl">The original HTML file is currently empty, so this fallback page is serving the same database-backed app shell and keeping the project usable.</p>
                <div class="flex gap-3 max-w-xl">
                    <input type="text" id="hero-search-query" placeholder="Job title, skill, or keyword..." class="flex-1 rounded-xl px-4 py-3 text-slate-900">
                    <button onclick="performHeroSearch()" class="px-5 py-3 bg-indigo-500 rounded-xl font-bold">Search Jobs</button>
                </div>
            </div>
            <div class="grid md:grid-cols-3 gap-6" id="home-featured-jobs-grid"></div>
        </section>

        <section id="page-jobs" class="view-panel hidden space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-extrabold">Explore Jobs</h2>
                    <p class="text-slate-500"><span id="filtered-jobs-count">0</span> openings found</p>
                </div>
            </div>
            <div class="grid lg:grid-cols-4 gap-6">
                <aside class="bg-white border rounded-2xl p-5 space-y-4">
                    <input id="jobs-search-input" oninput="runFilters()" type="text" placeholder="Search..." class="w-full border rounded-lg px-3 py-2">
                    <select id="filter-dept" onchange="runFilters()" class="w-full border rounded-lg px-3 py-2">
                        <option value="all">All Departments</option>
                        <option value="Engineering">Engineering</option>
                        <option value="Product Management">Product Management</option>
                        <option value="Design">Design</option>
                    </select>
                    <select id="filter-location" onchange="runFilters()" class="w-full border rounded-lg px-3 py-2">
                        <option value="all">All Modes</option>
                        <option value="Remote">Remote</option>
                        <option value="Hybrid">Hybrid</option>
                        <option value="On-site">On-site</option>
                    </select>
                    <div class="space-y-2 text-sm">
                        <label class="flex gap-2"><input class="filter-exp" type="checkbox" checked value="Entry" onchange="runFilters()"> Entry</label>
                        <label class="flex gap-2"><input class="filter-exp" type="checkbox" checked value="Mid" onchange="runFilters()"> Mid</label>
                        <label class="flex gap-2"><input class="filter-exp" type="checkbox" checked value="Senior" onchange="runFilters()"> Senior</label>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-2"><span>Salary</span><span id="salary-val-badge">$50,000</span></div>
                        <input id="filter-salary" type="range" min="50000" max="150000" step="5000" value="50000" oninput="updateSalaryLabel(this.value); runFilters()" class="w-full">
                    </div>
                    <button onclick="resetFilters()" class="w-full border rounded-lg py-2">Reset All</button>
                </aside>
                <div class="lg:col-span-3 space-y-4" id="jobs-list-container"></div>
            </div>
        </section>

        <section id="page-job-details" class="view-panel hidden">
            <div id="job-detail-card-container" class="bg-white border rounded-3xl p-8"></div>
        </section>

        <section id="page-auth-login" class="view-panel hidden">
            <div class="max-w-xl mx-auto bg-white border rounded-3xl p-8 space-y-6">
                <div class="flex bg-slate-100 p-1 rounded-xl">
                    <button id="auth-tab-btn-login" onclick="toggleAuthTab('login')" class="flex-1 py-2 rounded-lg font-bold text-xs bg-white text-indigo-600">Sign In</button>
                    <button id="auth-tab-btn-register" onclick="toggleAuthTab('register')" class="flex-1 py-2 rounded-lg font-bold text-xs text-slate-500">Register</button>
                </div>
                <form id="auth-login-form" onsubmit="handleAuthLoginSubmit(event)" class="space-y-4">
                    <select id="login-persona" class="w-full border rounded-lg px-3 py-2">
                        <option value="candidate">Alex Rivera (Candidate)</option>
                        <option value="hr">Sarah Jenkins (HR Recruiter)</option>
                    </select>
                    <input id="login-email" type="email" class="w-full border rounded-lg px-3 py-2">
                    <input id="login-password" type="password" class="w-full border rounded-lg px-3 py-2">
                    <button type="submit" class="w-full py-3 bg-indigo-600 text-white rounded-xl font-bold">Sign In</button>
                </form>
                <form id="auth-register-form" onsubmit="handleAuthRegisterSubmit(event)" class="space-y-4 hidden">
                    <input id="register-full-name" type="text" placeholder="Full Name" class="w-full border rounded-lg px-3 py-2">
                    <input id="register-email" type="email" placeholder="Email" class="w-full border rounded-lg px-3 py-2">
                    <div>
                        <div class="flex justify-between mb-1"><span class="text-xs font-bold">Password</span><span id="password-strength-badge" class="text-[10px] font-bold text-red-500">Weak</span></div>
                        <input id="reg-password" oninput="checkPasswordStrength(this.value)" type="password" class="w-full border rounded-lg px-3 py-2">
                    </div>
                    <button type="submit" class="w-full py-3 bg-indigo-600 text-white rounded-xl font-bold">Create Account</button>
                </form>
                <div id="auth-otp-screen" class="hidden space-y-4">
                    <div class="flex justify-center gap-3">
                        <input maxlength="1" class="otp-input w-12 h-12 text-center border rounded-xl">
                        <input maxlength="1" class="otp-input w-12 h-12 text-center border rounded-xl">
                        <input maxlength="1" class="otp-input w-12 h-12 text-center border rounded-xl">
                        <input maxlength="1" class="otp-input w-12 h-12 text-center border rounded-xl">
                    </div>
                    <button onclick="confirmOTP()" class="w-full py-3 bg-emerald-600 text-white rounded-xl font-bold">Confirm OTP</button>
                </div>
                <div id="auth-success-screen" class="hidden text-center space-y-3">
                    <div class="text-emerald-600 text-5xl"><i class="fa-solid fa-circle-check"></i></div>
                    <h3 class="text-xl font-extrabold">Account Verified</h3>
                </div>
            </div>
        </section>

        <section id="page-candidate-dashboard" class="view-panel hidden space-y-6">
            <div class="bg-white border rounded-3xl p-8">
                <h2 class="text-2xl font-extrabold mb-4">Candidate Dashboard</h2>
                <div class="grid md:grid-cols-2 gap-4" id="candidate-recommended-jobs"></div>
            </div>
        </section>

        <section id="page-hr-dashboard" class="view-panel hidden space-y-6">
            <div class="bg-white border rounded-3xl p-8">
                <h2 class="text-2xl font-extrabold mb-4">HR Dashboard</h2>
                <div class="h-72"><canvas id="hrFunnelChart"></canvas></div>
            </div>
        </section>

        <section id="page-profile" class="view-panel hidden space-y-6">
            <div class="bg-white border rounded-3xl p-8 space-y-6">
                <div class="flex justify-between items-center">
                    <h2 class="text-2xl font-extrabold">Profile</h2>
                    <button onclick="saveProfile()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Save Changes</button>
                </div>
                <div class="grid md:grid-cols-2 gap-4">
                    <input id="prof-name" type="text" class="w-full border rounded-lg px-3 py-2" placeholder="Full Name">
                    <input id="prof-headline" type="text" class="w-full border rounded-lg px-3 py-2" placeholder="Headline">
                    <input id="prof-email" type="email" class="w-full border rounded-lg px-3 py-2" placeholder="Email">
                    <input id="prof-location" type="text" class="w-full border rounded-lg px-3 py-2" placeholder="Location">
                </div>
                <div>
                    <h3 class="font-bold mb-3">Skills</h3>
                    <div id="profile-skills-holder" class="flex flex-wrap gap-2 mb-3"></div>
                    <div class="flex gap-2 max-w-sm">
                        <input id="new-skill-input" type="text" class="flex-1 border rounded-lg px-3 py-2" placeholder="Add skill">
                        <button onclick="addSkill()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Add</button>
                    </div>
                </div>
            </div>
        </section>

        <section id="page-cv-preview" class="view-panel hidden">
            <div class="bg-white border rounded-3xl p-8">
                <h1 id="cv-name" class="text-3xl font-black">Alex Rivera</h1>
                <p id="cv-title" class="text-indigo-600 font-bold uppercase tracking-widest mt-2">Senior Front-End Architect</p>
            </div>
        </section>

        <section id="page-job-management" class="view-panel hidden space-y-6">
            <div class="bg-white border rounded-3xl p-8 space-y-6">
                <div class="flex justify-between items-center">
                    <h2 class="text-2xl font-extrabold">Active Corporate Vacancies</h2>
                    <button onclick="openNewVacancyForm()" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Create New Vacancy</button>
                </div>
                <div id="new-vacancy-panel" class="hidden border rounded-2xl p-6 space-y-4">
                    <form onsubmit="handleCreateVacancy(event)" class="space-y-4">
                        <input id="vac-title" type="text" required placeholder="Job Title" class="w-full border rounded-lg px-3 py-2">
                        <div class="grid md:grid-cols-3 gap-4">
                            <select id="vac-dept" class="w-full border rounded-lg px-3 py-2">
                                <option value="Engineering">Engineering</option>
                                <option value="Design">Design</option>
                                <option value="Product Management">Product Management</option>
                            </select>
                            <select id="vac-loc" class="w-full border rounded-lg px-3 py-2">
                                <option value="Remote">Remote</option>
                                <option value="Hybrid">Hybrid</option>
                                <option value="On-site">On-site</option>
                            </select>
                            <input id="vac-salary" type="number" required value="110000" class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <textarea id="vac-desc" required rows="4" class="w-full border rounded-lg px-3 py-2" placeholder="Detailed description"></textarea>
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="openNewVacancyForm()" class="px-4 py-2 border rounded-lg">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg">Launch Open Role</button>
                        </div>
                    </form>
                </div>
                <div class="space-y-4 mt-6"></div>
            </div>
        </section>

        <section id="page-applicant-management" class="view-panel hidden">
            <div class="bg-white border rounded-3xl p-8 overflow-x-auto">
                <h2 class="text-2xl font-extrabold mb-4">Candidate Screening Portal</h2>
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-slate-500">
                            <th class="p-3">Candidate Name</th>
                            <th class="p-3">Role Applied</th>
                            <th class="p-3">ATS Score</th>
                            <th class="p-3">Stage Status</th>
                            <th class="p-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>

        <section id="page-interview-scheduling" class="view-panel hidden space-y-6">
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white border rounded-3xl p-8">
                    <h2 class="text-2xl font-extrabold mb-4">Interview Scheduler</h2>
                    <form onsubmit="handleScheduleInterview(event)" class="space-y-4">
                        <select id="sch-candidate" class="w-full border rounded-lg px-3 py-2">
                            <option value="Alex Rivera">Alex Rivera</option>
                            <option value="Marcus Vance">Marcus Vance</option>
                        </select>
                        <input id="sch-lead" type="text" value="Sarah Jenkins" class="w-full border rounded-lg px-3 py-2">
                        <div class="grid grid-cols-2 gap-4">
                            <input id="sch-date" type="date" class="w-full border rounded-lg px-3 py-2">
                            <input id="sch-time" type="time" class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <button type="submit" class="w-full py-3 bg-indigo-600 text-white rounded-xl font-bold">Schedule Interview</button>
                    </form>
                </div>
                <div class="bg-white border rounded-3xl p-8">
                    <h3 class="text-xl font-extrabold mb-4">Scheduled Meetings</h3>
                    <div id="scheduled-interviews-list" class="space-y-4"></div>
                </div>
            </div>
        </section>

        <section id="page-notifications" class="view-panel hidden">
            <div class="bg-white border rounded-3xl p-8">
                <h2 class="text-2xl font-extrabold mb-4">Notifications</h2>
                <div id="notifications-list" class="space-y-4"></div>
            </div>
        </section>

        <section id="page-audit-log" class="view-panel hidden">
            <div class="bg-white border rounded-3xl p-8 overflow-x-auto">
                <h2 class="text-2xl font-extrabold mb-4">Audit Logs</h2>
                <table class="w-full text-left text-sm">
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        function showPage(pageId) {
            document.querySelectorAll('.view-panel').forEach(panel => panel.classList.add('hidden'));
            const panel = document.getElementById('page-' + pageId);
            if (panel) {
                panel.classList.remove('hidden');
            }
            if (pageId === 'hr-dashboard' && typeof initHRFunnelChart === 'function') {
                setTimeout(initHRFunnelChart, 50);
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function toggleDarkMode() {
            const html = document.documentElement;
            const icon = document.getElementById('theme-toggle-icon');
            html.classList.toggle('dark');
            document.body.classList.toggle('bg-slate-950');
            document.body.classList.toggle('text-slate-100');
            if (icon) {
                icon.className = html.classList.contains('dark') ? 'fa-regular fa-sun' : 'fa-regular fa-moon';
            }
        }

        function toggleAuthTab(type) {
            const loginBtn = document.getElementById('auth-tab-btn-login');
            const registerBtn = document.getElementById('auth-tab-btn-register');
            const loginForm = document.getElementById('auth-login-form');
            const registerForm = document.getElementById('auth-register-form');

            if (type === 'login') {
                loginBtn.className = 'flex-1 py-2 rounded-lg font-bold text-xs bg-white text-indigo-600';
                registerBtn.className = 'flex-1 py-2 rounded-lg font-bold text-xs text-slate-500';
                loginForm.classList.remove('hidden');
                registerForm.classList.add('hidden');
            } else {
                registerBtn.className = 'flex-1 py-2 rounded-lg font-bold text-xs bg-white text-indigo-600';
                loginBtn.className = 'flex-1 py-2 rounded-lg font-bold text-xs text-slate-500';
                registerForm.classList.remove('hidden');
                loginForm.classList.add('hidden');
            }
        }

        function checkPasswordStrength(val) {
            const badge = document.getElementById('password-strength-badge');
            if (!badge) return;
            if (!val || val.length < 6) {
                badge.textContent = 'Weak';
                badge.className = 'text-[10px] font-bold text-red-500';
            } else if (val.length >= 8 && /[A-Z]/.test(val) && /[^A-Za-z0-9]/.test(val)) {
                badge.textContent = 'Exceptional';
                badge.className = 'text-[10px] font-bold text-emerald-500';
            } else {
                badge.textContent = 'Good';
                badge.className = 'text-[10px] font-bold text-amber-500';
            }
        }

        function openNewVacancyForm() {
            document.getElementById('new-vacancy-panel')?.classList.toggle('hidden');
        }

        document.addEventListener('click', function (event) {
            const modal = document.getElementById('apply-modal');
            if (event.target === modal) {
                closeModal('apply-modal');
            }
        });
    </script>
    <script src="./assets/talentflow-app.js"></script>
</body>
</html>
HTML;
}

$htmlPath = __DIR__ . '/employe.html';
$html = file_exists($htmlPath) ? file_get_contents($htmlPath) : false;

if ($html === false) {
    http_response_code(500);
    echo 'Unable to load employe.html';
    exit;
}

$scriptTag = '    <script src="./assets/talentflow-app.js"></script>' . PHP_EOL;

if (trim($html) === '') {
    $html = talentflowFallbackHtml();
} elseif (strpos($html, './assets/talentflow-app.js') === false) {
    $updated = str_replace('</body>', $scriptTag . '</body>', $html, $count);
    $html = $count > 0 ? $updated : $html . PHP_EOL . $scriptTag;
}

header('Content-Type: text/html; charset=utf-8');
echo $html;
