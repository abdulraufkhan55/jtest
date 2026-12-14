(function () {
    const API_URL = './api.php';

    let currentAuthUser = null;
    let currentProfile = null;
    let jobDatabase = [];
    let applicantTracker = [];
    let interviewsDatabase = [];
    let notificationsDatabase = [];
    let auditLogDatabase = [];
    let pendingVerificationEmail = '';
    let currentChartInstance = null;
    let profileExperiences = [];
    let profileEducations = [];
    let profileCertificates = [];

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function apiRequest(action, method = 'GET', payload = null) {
        const options = { method, headers: {} };
        const url = `${API_URL}?action=${encodeURIComponent(action)}`;

        if (method !== 'GET' && payload) {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify({ action, ...payload });
        }

        const response = await fetch(url, options);
        const data = await response.json();

        if (!response.ok || data.success === false) {
            throw new Error(data.message || 'Request failed.');
        }

        return data;
    }

    function showToast(message, type = 'success') {
        const toastContainer = document.getElementById('toast-container');
        if (!toastContainer) return;

        const toast = document.createElement('div');
        toast.className = 'p-4 rounded-xl shadow-2xl glass-panel border border-slate-200/80 dark:border-slate-800 pointer-events-auto flex items-center gap-3 translate-x-12 opacity-0 transition-all duration-300';

        const icon = type === 'success'
            ? '<i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i>'
            : '<i class="fa-solid fa-triangle-exclamation text-red-500 text-lg"></i>';

        toast.innerHTML = `${icon}<div><p class="text-xs font-bold">${escapeHtml(message)}</p></div>`;
        toastContainer.appendChild(toast);

        setTimeout(() => toast.classList.remove('translate-x-12', 'opacity-0'), 50);
        setTimeout(() => {
            toast.classList.add('translate-x-12', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function renderProfileSkills() {
        const holder = document.getElementById('profile-skills-holder');
        if (!holder || !currentProfile) return;

        holder.innerHTML = '';
        (currentProfile.skills || []).forEach(skill => {
            holder.innerHTML += `
                <span class="px-3 py-1 bg-brand-500/10 text-brand-500 rounded-full font-bold text-xs border border-brand-500/20">
                    ${escapeHtml(skill)}
                    <i class="fa-solid fa-xmark ml-1.5 cursor-pointer hover:text-red-500" onclick="removeSkill(this)"></i>
                </span>
            `;
        });
    }

    function renderExperiences() {
        const holder = document.getElementById('profile-experience-list');
        if (!holder) return;

        holder.innerHTML = '';
        if (profileExperiences.length === 0) {
            holder.innerHTML = '<p class="text-xs text-slate-400 italic py-2">No experiences added yet.</p>';
            return;
        }

        profileExperiences.forEach((exp, idx) => {
            holder.innerHTML += `
                <div class="flex justify-between items-center bg-slate-100 dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 p-3.5 rounded-xl max-w-2xl">
                    <div>
                        <h4 class="font-extrabold text-xs text-brand-500">${escapeHtml(exp.designation)} at ${escapeHtml(exp.company)}</h4>
                        <p class="text-[10px] text-slate-400 mt-0.5">${escapeHtml(exp.department)} • ${escapeHtml(exp.location)}</p>
                    </div>
                    <button type="button" onclick="removeExperience(${idx})" class="text-xs text-red-500 hover:text-red-600 transition"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            `;
        });
    }

    function renderEducations() {
        const holder = document.getElementById('profile-education-list');
        if (!holder) return;

        holder.innerHTML = '';
        if (profileEducations.length === 0) {
            holder.innerHTML = '<p class="text-xs text-slate-400 italic py-2">No education entries added yet.</p>';
            return;
        }

        profileEducations.forEach((edu, idx) => {
            holder.innerHTML += `
                <div class="flex justify-between items-center bg-slate-100 dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 p-3.5 rounded-xl max-w-2xl">
                    <div>
                        <h4 class="font-extrabold text-xs text-brand-500">${escapeHtml(edu.course)}</h4>
                        <p class="text-[10px] text-slate-400 mt-0.5">${escapeHtml(edu.university)} • ${escapeHtml(edu.location)} (${escapeHtml(edu.year)})</p>
                    </div>
                    <button type="button" onclick="removeEducation(${idx})" class="text-xs text-red-500 hover:text-red-600 transition"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            `;
        });
    }

    function renderCertificates() {
        const holder = document.getElementById('profile-certificate-list');
        if (!holder) return;

        holder.innerHTML = '';
        if (profileCertificates.length === 0) {
            holder.innerHTML = '<p class="text-xs text-slate-400 italic py-2">No certificates added yet.</p>';
            return;
        }

        profileCertificates.forEach((cert, idx) => {
            holder.innerHTML += `
                <div class="flex justify-between items-center bg-slate-100 dark:bg-slate-900 border border-slate-200/50 dark:border-slate-800 p-3.5 rounded-xl max-w-2xl">
                    <div>
                        <h4 class="font-extrabold text-xs text-brand-500">${escapeHtml(cert.name)}</h4>
                        <p class="text-[10px] text-slate-400 mt-0.5">${escapeHtml(cert.organization)} (${escapeHtml(cert.date)})</p>
                    </div>
                    <button type="button" onclick="removeCertificate(${idx})" class="text-xs text-red-500 hover:text-red-600 transition"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            `;
        });
    }

    window.addExperienceToList = function () {
        const comp = document.getElementById('exp-company');
        const desig = document.getElementById('exp-designation');
        const loc = document.getElementById('exp-location');
        const dept = document.getElementById('exp-department');

        const company = comp?.value.trim() || '';
        const designation = desig?.value.trim() || '';
        const location = loc?.value.trim() || '';
        const department = dept?.value.trim() || '';

        if (!company || !designation) {
            showToast('Company Name and Designation are required.', 'error');
            return;
        }

        profileExperiences.push({ company, designation, location, department });
        renderExperiences();

        if (comp) comp.value = '';
        if (desig) desig.value = '';
        if (loc) loc.value = '';
        if (dept) dept.value = '';
        showToast('Work Experience added locally! Remember to save changes.');
    };

    window.removeExperience = function (idx) {
        profileExperiences.splice(idx, 1);
        renderExperiences();
        showToast('Work Experience removed locally! Remember to save changes.');
    };

    window.addEducationToList = function () {
        const univ = document.getElementById('edu-university');
        const crs = document.getElementById('edu-course');
        const loc = document.getElementById('edu-location');
        const yr = document.getElementById('edu-year');

        const university = univ?.value.trim() || '';
        const course = crs?.value.trim() || '';
        const location = loc?.value.trim() || '';
        const year = yr?.value.trim() || '';

        if (!university || !course) {
            showToast('University Name and Course are required.', 'error');
            return;
        }

        profileEducations.push({ university, course, location, year });
        renderEducations();

        if (univ) univ.value = '';
        if (crs) crs.value = '';
        if (loc) loc.value = '';
        if (yr) yr.value = '';
        showToast('Education background added locally! Remember to save changes.');
    };

    window.removeEducation = function (idx) {
        profileEducations.splice(idx, 1);
        renderEducations();
        showToast('Education background removed locally! Remember to save changes.');
    };

    window.addCertificateToList = function () {
        const nm = document.getElementById('cert-name');
        const org = document.getElementById('cert-org');
        const dt = document.getElementById('cert-date');

        const name = nm?.value.trim() || '';
        const organization = org?.value.trim() || '';
        const date = dt?.value.trim() || '';

        if (!name) {
            showToast('Certificate Name is required.', 'error');
            return;
        }

        profileCertificates.push({ name, organization, date });
        renderCertificates();

        if (nm) nm.value = '';
        if (org) org.value = '';
        if (dt) dt.value = '';
        showToast('Certificate added locally! Remember to save changes.');
    };

    window.removeCertificate = function (idx) {
        profileCertificates.splice(idx, 1);
        renderCertificates();
        showToast('Certificate removed locally! Remember to save changes.');
    };

    function renderFeaturedJobs() {
        const grid = document.getElementById('home-featured-jobs-grid');
        if (!grid) return;

        grid.innerHTML = '';
        jobDatabase.slice(0, 3).forEach(job => {
            grid.innerHTML += `
                <div class="glass-panel p-6 rounded-2xl border border-slate-200 dark:border-slate-800 card-lift space-y-4">
                    <div class="flex justify-between items-start">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-indigo-500/10 text-brand-500 rounded-xl flex items-center justify-center font-bold text-lg">${escapeHtml(job.logo)}</div>
                            <div>
                                <h4 class="font-extrabold text-sm hover:text-brand-500 cursor-pointer" onclick="viewJobDetails(${job.id})">${escapeHtml(job.title)}</h4>
                                <p class="text-xs text-slate-400">${escapeHtml(job.company)} • ${escapeHtml(job.location)}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 bg-brand-500/10 text-brand-500 dark:text-brand-400 text-[10px] font-bold rounded-full">${escapeHtml(job.type)}</span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-300 line-clamp-2">${escapeHtml(job.desc)}</p>
                    <div class="flex justify-between items-center pt-2">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">$${Number(job.salary).toLocaleString()}/yr</span>
                        <button onclick="viewJobDetails(${job.id})" class="px-3.5 py-1.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-lg transition">Apply Now</button>
                    </div>
                </div>
            `;
        });
    }

    function runFilters() {
        const searchInput = document.getElementById('jobs-search-input');
        const searchVal = searchInput ? searchInput.value.toLowerCase() : '';
        const deptVal = document.getElementById('filter-dept')?.value || 'all';
        const locVal = document.getElementById('filter-location')?.value || 'all';
        const maxSalaryVal = parseInt(document.getElementById('filter-salary')?.value || '50000', 10);
        const expArray = Array.from(document.querySelectorAll('.filter-exp:checked')).map(chk => chk.value);

        const filteredJobs = jobDatabase.filter(job => {
            const matchesSearch = job.title.toLowerCase().includes(searchVal) || job.desc.toLowerCase().includes(searchVal);
            const matchesDept = deptVal === 'all' || job.department === deptVal;
            const matchesLoc = locVal === 'all' || job.type === locVal;
            const matchesExp = expArray.length === 0 || expArray.includes(job.experience);
            const matchesSalary = Number(job.salary) >= maxSalaryVal;
            return matchesSearch && matchesDept && matchesLoc && matchesExp && matchesSalary;
        });

        const countLabel = document.getElementById('filtered-jobs-count');
        if (countLabel) countLabel.textContent = filteredJobs.length;

        const container = document.getElementById('jobs-list-container');
        if (!container) return;
        container.innerHTML = '';

        if (!filteredJobs.length) {
            container.innerHTML = `
                <div class="p-8 text-center glass-panel rounded-2xl border border-dashed border-slate-300 dark:border-slate-800 space-y-3">
                    <i class="fa-solid fa-hourglass-empty text-3xl text-slate-300"></i>
                    <h4 class="font-bold">No Positions Vetted</h4>
                    <p class="text-xs text-slate-400">Try tweaking parameters.</p>
                </div>
            `;
            return;
        }

        filteredJobs.forEach(job => {
            container.innerHTML += `
                <div class="glass-panel p-6 rounded-2xl border border-slate-200 dark:border-slate-800 card-lift flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div class="flex gap-4">
                        <div class="w-14 h-14 bg-brand-500/10 text-brand-500 rounded-xl flex items-center justify-center font-black text-xl">${escapeHtml(job.logo)}</div>
                        <div class="space-y-1">
                            <h4 class="font-extrabold text-md hover:text-brand-500 cursor-pointer" onclick="viewJobDetails(${job.id})">${escapeHtml(job.title)}</h4>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                <span>${escapeHtml(job.company)}</span>
                                <span>•</span>
                                <span>${escapeHtml(job.location)}</span>
                                <span>•</span>
                                <span class="px-2 py-0.5 bg-brand-500/10 text-brand-500 dark:text-brand-400 text-[10px] font-bold rounded-full">${escapeHtml(job.type)}</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-300 line-clamp-2 pt-1 max-w-xl">${escapeHtml(job.desc)}</p>
                        </div>
                    </div>
                    <div class="flex flex-col items-start md:items-end justify-between self-stretch">
                        <span class="text-md font-extrabold text-slate-800 dark:text-slate-200">$${Number(job.salary).toLocaleString()}/yr</span>
                        <div class="flex gap-2 mt-4 md:mt-0">
                            <button onclick="viewJobDetails(${job.id})" class="px-4 py-2 bg-indigo-50 dark:bg-indigo-950/40 text-brand-500 border border-brand-500/20 text-xs font-bold rounded-lg hover:bg-brand-500 hover:text-white transition">Full Overview</button>
                            <button onclick="openApplyModal(${job.id}, '${escapeHtml(job.title)}')" class="px-4 py-2 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold rounded-lg transition btn-glow">Apply</button>
                        </div>
                    </div>
                </div>
            `;
        });
    }

    function updateSalaryLabel(val) {
        const label = document.getElementById('salary-val-badge');
        if (label) label.textContent = `$${parseInt(val, 10).toLocaleString()}`;
    }

    function resetFilters() {
        const searchInput = document.getElementById('jobs-search-input');
        if (searchInput) searchInput.value = '';
        if (document.getElementById('filter-dept')) document.getElementById('filter-dept').value = 'all';
        if (document.getElementById('filter-location')) document.getElementById('filter-location').value = 'all';

        const filterSalary = document.getElementById('filter-salary');
        if (filterSalary) {
            filterSalary.value = '50000';
            updateSalaryLabel(50000);
        }

        document.querySelectorAll('.filter-exp').forEach(chk => chk.checked = true);
        runFilters();
        showToast('All filters reset successfully!');
    }

    function performHeroSearch() {
        const query = document.getElementById('hero-search-query')?.value || '';
        window.showPage?.('jobs');
        const searchInput = document.getElementById('jobs-search-input');
        if (searchInput) searchInput.value = query;
        runFilters();
    }

    function viewJobDetails(jobId) {
        const job = jobDatabase.find(item => Number(item.id) === Number(jobId));
        if (!job) return;

        const container = document.getElementById('job-detail-card-container');
        if (!container) return;

        container.innerHTML = `
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 border-b border-slate-200 dark:border-slate-800 pb-6">
                <div class="flex gap-4 items-center">
                    <div class="w-16 h-16 bg-brand-500/10 text-brand-500 rounded-2xl flex items-center justify-center font-black text-2xl">${escapeHtml(job.logo)}</div>
                    <div>
                        <h2 class="text-2xl font-extrabold">${escapeHtml(job.title)}</h2>
                        <p class="text-sm text-slate-400">${escapeHtml(job.company)} • ${escapeHtml(job.location)}</p>
                    </div>
                </div>
                <div class="flex flex-col items-start md:items-end">
                    <span class="text-2xl font-extrabold text-brand-500">$${Number(job.salary).toLocaleString()}</span>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-6 pt-2">
                <div class="md:col-span-2 space-y-6">
                    <div>
                        <h3 class="font-extrabold text-md mb-2">Detailed Role Summary</h3>
                        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">${escapeHtml(job.desc)} TalentFlow has thoroughly screened the compensation metrics of this enterprise.</p>
                    </div>
                </div>

                <div class="p-5 bg-slate-100 dark:bg-slate-900 rounded-2xl space-y-4">
                    <h4 class="font-bold text-xs uppercase tracking-wider text-slate-400">Position Metadata</h4>
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Department</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">${escapeHtml(job.department)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Experience</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">${escapeHtml(job.experience)}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Mode</span>
                            <span class="font-bold text-slate-700 dark:text-slate-200">${escapeHtml(job.type)}</span>
                        </div>
                    </div>
                    <button onclick="openApplyModal(${job.id}, '${escapeHtml(job.title)}')" class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl transition shadow-lg flex items-center justify-center gap-2"><i class="fa-solid fa-paper-plane"></i> Initialize Fast-Track Application</button>
                </div>
            </div>
        `;

        window.showPage?.('job-details');
    }

    function renderRecommendedJobs() {
        const container = document.getElementById('candidate-recommended-jobs');
        if (!container) return;

        container.innerHTML = '';
        jobDatabase.slice(0, 2).forEach(job => {
            container.innerHTML += `
                <div class="p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-brand-500/10 text-brand-500 rounded-lg flex items-center justify-center font-bold">${escapeHtml(job.logo)}</div>
                        <div>
                            <h4 class="font-bold text-sm">${escapeHtml(job.title)}</h4>
                            <p class="text-[10px] text-slate-400">${escapeHtml(job.company)} • ${escapeHtml(job.type)}</p>
                        </div>
                    </div>
                    <button onclick="viewJobDetails(${job.id})" class="w-full py-2 bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold rounded-lg transition">Open Match</button>
                </div>
            `;
        });
    }

    function renderVacancyList() {
        const container = document.querySelector('#page-job-management .space-y-4.mt-6');
        if (!container) return;

        container.innerHTML = '';
        jobDatabase.forEach(job => {
            container.innerHTML += `
                <div class="p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl flex justify-between items-center">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-brand-500/10 text-brand-500 rounded-lg flex items-center justify-center font-bold">${escapeHtml(job.logo)}</div>
                        <div>
                            <h4 class="font-bold text-sm">${escapeHtml(job.title)}</h4>
                            <p class="text-xs text-slate-400">${escapeHtml(job.department)} • ${escapeHtml(job.type)} • $${Number(job.salary).toLocaleString()}/yr</p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="viewJobDetails(${job.id})" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded text-xs font-bold">View</button>
                    </div>
                </div>
            `;
        });
    }

    function renderApplicantTable() {
        const body = document.querySelector('#page-applicant-management tbody');
        if (!body) return;

        body.innerHTML = '';
        applicantTracker.forEach(applicant => {
            body.innerHTML += `
                <tr>
                    <td class="p-4">
                        <div class="font-bold text-slate-800 dark:text-slate-200">${escapeHtml(applicant.name)}</div>
                        <div class="text-[10px] text-slate-400">${escapeHtml(applicant.email || '')}</div>
                    </td>
                    <td class="p-4 font-medium">${escapeHtml(applicant.role || '')}</td>
                    <td class="p-4 text-center"><span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-500 font-bold">${escapeHtml(applicant.score)}% Match</span></td>
                    <td class="p-4"><span class="px-2 py-0.5 rounded bg-yellow-500/10 text-yellow-500 font-bold">${escapeHtml(applicant.stage)}</span></td>
                    <td class="p-4 text-right">
                        <button onclick="previewCandidate('${escapeHtml(applicant.name)}')" class="px-3 py-1 bg-brand-500 text-white rounded font-bold hover:bg-brand-600 transition">Grade & Assess</button>
                    </td>
                </tr>
            `;
        });
    }

    function renderNotifications() {
        const list = document.getElementById('notifications-list');
        if (!list) return;

        list.innerHTML = '';
        notificationsDatabase.forEach(item => {
            list.innerHTML += `
                <div class="p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl flex justify-between items-start">
                    <div class="flex gap-3">
                        <span class="w-2 h-2 mt-1.5 bg-brand-500 rounded-full animate-pulse"></span>
                        <div>
                            <h4 class="font-bold text-sm text-brand-500">${escapeHtml(item.title)}</h4>
                            <p class="text-xs text-slate-400">${escapeHtml(item.message)}</p>
                        </div>
                    </div>
                    <span class="text-[10px] text-slate-400">${escapeHtml(String(item.created_at).slice(0, 16).replace('T', ' '))}</span>
                </div>
            `;
        });
    }

    function renderAuditLogs() {
        const body = document.querySelector('#page-audit-log tbody');
        if (!body) return;

        body.innerHTML = '';
        auditLogDatabase.forEach(log => {
            body.innerHTML += `
                <tr>
                    <td class="py-3 text-slate-500">${escapeHtml(log.created_at)}</td>
                    <td class="font-semibold">${escapeHtml(log.actor)}</td>
                    <td>${escapeHtml(log.description)}</td>
                    <td class="text-right text-emerald-500">${escapeHtml(log.status)}</td>
                </tr>
            `;
        });
    }

    function renderInterviewsList() {
        const list = document.getElementById('scheduled-interviews-list');
        if (!list) return;

        list.innerHTML = '';
        interviewsDatabase.forEach(interview => {
            list.innerHTML += `
                <div class="p-3 bg-brand-50/50 dark:bg-brand-950/20 rounded-xl space-y-2 border border-brand-500/20">
                    <div class="flex justify-between font-bold text-xs">
                        <span>${escapeHtml(interview.company)} ${escapeHtml(interview.role.split(' ')[0])} • ${escapeHtml(interview.candidate)}</span>
                        <span class="${interview.status === 'Confirmed' ? 'text-emerald-500' : 'text-brand-500'} font-mono">${escapeHtml(interview.status)}</span>
                    </div>
                    <p class="text-[10px] text-slate-400">Assigned Partner: ${escapeHtml(interview.lead)} | ${escapeHtml(interview.date)} • ${escapeHtml(interview.time)}</p>
                    <a href="${escapeHtml(interview.meeting_url || 'https://zoom.us')}" target="_blank" class="block w-full text-center py-1.5 bg-brand-500 hover:bg-brand-600 text-white font-bold text-[10px] rounded-lg transition">Launch Zoom link</a>
                </div>
            `;
        });
    }

    function hydrateSession() {
        const headerName = document.getElementById('header-user-name');
        if (headerName) {
            if (currentAuthUser) {
                headerName.textContent = currentAuthUser.name;
                headerName.classList.remove('hidden');
            } else {
                headerName.textContent = '';
                headerName.classList.add('hidden');
            }
        }

        // Dynamic Role-based Navigation
        const loginBtn = document.getElementById('nav-btn-login');
        const logoutBtn = document.getElementById('header-btn-logout');
        const navLogoutBtn = document.getElementById('nav-btn-logout');
        const notifBtn = document.getElementById('header-btn-notifications');
        const candidateDashboardBtn = document.getElementById('nav-btn-candidate');
        const profileBtn = document.getElementById('nav-btn-profile');
        
        const hrDashboardBtn = document.getElementById('nav-btn-hr');
        const hrJobsBtn = document.getElementById('nav-btn-hr-jobs');
        const hrApplicantsBtn = document.getElementById('nav-btn-hr-applicants');
        const hrInterviewsBtn = document.getElementById('nav-btn-hr-interviews');
        const hrAuditBtn = document.getElementById('nav-btn-hr-audit');

        // Hide all conditional buttons initially
        [candidateDashboardBtn, profileBtn, hrDashboardBtn, hrJobsBtn, hrApplicantsBtn, hrInterviewsBtn, hrAuditBtn, logoutBtn, navLogoutBtn, notifBtn].forEach(btn => {
            if (btn) btn.classList.add('hidden');
        });
        if (loginBtn) loginBtn.classList.remove('hidden');

        if (currentAuthUser) {
            if (loginBtn) loginBtn.classList.add('hidden');
            if (logoutBtn) logoutBtn.classList.remove('hidden');
            if (navLogoutBtn) navLogoutBtn.classList.remove('hidden');
            if (notifBtn) notifBtn.classList.remove('hidden');
            if (profileBtn) profileBtn.classList.remove('hidden');

            if (currentAuthUser.role === 'candidate') {
                if (candidateDashboardBtn) candidateDashboardBtn.classList.remove('hidden');
            } else if (currentAuthUser.role === 'hr' || currentAuthUser.role === 'admin') {
                if (hrDashboardBtn) hrDashboardBtn.classList.remove('hidden');
                if (hrJobsBtn) hrJobsBtn.classList.remove('hidden');
                if (hrApplicantsBtn) hrApplicantsBtn.classList.remove('hidden');
                if (hrInterviewsBtn) hrInterviewsBtn.classList.remove('hidden');
                if (hrAuditBtn) hrAuditBtn.classList.remove('hidden');
            }
        }

        if (!currentProfile) return;

        const map = {
            'prof-name': currentProfile.name || '',
            'prof-headline': currentProfile.headline || '',
            'prof-email': currentProfile.email || '',
            'prof-location': currentProfile.location || '',
            'apply-full-name': currentProfile.name || '',
            'apply-email': currentProfile.email || ''
        };

        Object.entries(map).forEach(([id, value]) => {
            const field = document.getElementById(id);
            if (field) field.value = value;
        });

        const cvName = document.getElementById('cv-name');
        const cvTitle = document.getElementById('cv-title');
        if (cvName) cvName.textContent = currentProfile.name || 'TalentFlow User';
        if (cvTitle) cvTitle.textContent = currentProfile.headline || 'Candidate';

        renderProfileSkills();

        profileExperiences = currentProfile.experiences || [];
        profileEducations = currentProfile.educations || [];
        profileCertificates = currentProfile.certificates || [];

        renderExperiences();
        renderEducations();
        renderCertificates();
    }

    async function loadAppData() {
        const data = await apiRequest('bootstrap');
        currentAuthUser = data.currentUser;
        currentProfile = data.profile;
        jobDatabase = data.jobs || [];
        applicantTracker = data.applicants || [];
        interviewsDatabase = data.interviews || [];
        notificationsDatabase = data.notifications || [];
        auditLogDatabase = data.auditLogs || [];

        hydrateSession();
        renderFeaturedJobs();
        renderRecommendedJobs();
        renderVacancyList();
        renderApplicantTable();
        renderInterviewsList();
        renderNotifications();
        renderAuditLogs();

        if (typeof window.runFilters === 'function') {
            window.runFilters();
        }
    }

    function syncLoginPersonaFields() {
        const persona = document.getElementById('login-persona')?.value || 'candidate';
        const emailInput = document.getElementById('login-email');
        const passwordInput = document.getElementById('login-password');

        if (!emailInput || !passwordInput) return;

        if (persona === 'hr') {
            emailInput.value = 'sarah.jenkins@vercel.com';
            passwordInput.value = 'hrpass123!';
        } else {
            emailInput.value = 'alex.rivera@example.com';
            passwordInput.value = 'talentflowpass123';
        }
    }

    function collectOtp() {
        return Array.from(document.querySelectorAll('.otp-input')).map(input => input.value).join('');
    }

    window.onload = async function () {
        try {
            const personaSelect = document.getElementById('login-persona');
            if (personaSelect) {
                personaSelect.addEventListener('change', syncLoginPersonaFields);
                syncLoginPersonaFields();
            }

            await loadAppData();
            if (typeof window.showPage === 'function') {
                window.showPage('auth-login');
            }
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.openApplyModal = function (jobIdOrTitle, maybeTitle) {
        const title = typeof maybeTitle === 'string' ? maybeTitle : jobIdOrTitle;
        const jobId = typeof maybeTitle === 'string'
            ? jobIdOrTitle
            : (jobDatabase.find(job => job.title === jobIdOrTitle)?.id || '');

        const modalTitle = document.getElementById('apply-job-title');
        const modal = document.getElementById('apply-modal');
        const jobIdInput = document.getElementById('apply-job-id');

        if (modalTitle) modalTitle.textContent = title || 'Job Application';
        if (jobIdInput) jobIdInput.value = jobId;
        if (modal) modal.classList.remove('hidden');
    };

    window.updateUploadLabel = function (input) {
        const filename = input.files[0] ? input.files[0].name : 'PDF, DOCX up to 10MB.';
        const labelText = document.getElementById('resume-upload-text');
        if (labelText) labelText.textContent = `Loaded File: ${filename}`;
        showToast('Document securely uploaded and matched!');
    };

    window.handleApplySubmit = async function (event) {
        event.preventDefault();

        try {
            const data = await apiRequest('apply', 'POST', {
                jobId: document.getElementById('apply-job-id')?.value || '',
                fullName: document.getElementById('apply-full-name')?.value || '',
                email: document.getElementById('apply-email')?.value || '',
                expectedSalary: document.getElementById('apply-expected-salary')?.value || '',
                noticePeriod: document.getElementById('apply-notice-period')?.value || '',
                resumeFilename: document.getElementById('resume-upload-input')?.files?.[0]?.name || '',
                coverLetter: document.getElementById('apply-cover-letter')?.value || ''
            });

            applicantTracker = data.applicants || applicantTracker;
            notificationsDatabase = data.notifications || notificationsDatabase;
            auditLogDatabase = data.auditLogs || auditLogDatabase;

            renderApplicantTable();
            renderNotifications();
            renderAuditLogs();

            window.closeModal?.('apply-modal');
            event.target.reset();
            hydrateSession();
            showToast('Application submitted securely!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.handleAuthLoginSubmit = async function (event) {
        event.preventDefault();

        try {
            const data = await apiRequest('login', 'POST', {
                email: document.getElementById('login-email')?.value || '',
                password: document.getElementById('login-password')?.value || ''
            });

            currentAuthUser = data.currentUser;
            await loadAppData();

            if (currentAuthUser?.role === 'hr' || currentAuthUser?.role === 'admin') {
                window.showPage?.('hr-dashboard');
            } else {
                window.showPage?.('candidate-dashboard');
            }

            showToast(`Welcome back, ${currentAuthUser?.name || 'TalentFlow user'}!`);
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.handleAuthRegisterSubmit = async function (event) {
        event.preventDefault();

        try {
            const email = document.getElementById('register-email')?.value || '';
            const data = await apiRequest('register', 'POST', {
                fullName: document.getElementById('register-full-name')?.value || '',
                email,
                password: document.getElementById('reg-password')?.value || ''
            });

            pendingVerificationEmail = data.email || email;
            document.getElementById('auth-register-form')?.classList.add('hidden');
            document.getElementById('auth-otp-screen')?.classList.remove('hidden');
            showToast('SMS & Email OTP dispatched. Use 1234 for this local demo.');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.confirmOTP = async function () {
        try {
            const data = await apiRequest('verify_otp', 'POST', {
                email: pendingVerificationEmail,
                otp: collectOtp()
            });

            currentAuthUser = data.currentUser;
            document.getElementById('auth-otp-screen')?.classList.add('hidden');
            document.getElementById('auth-success-screen')?.classList.remove('hidden');
            await loadAppData();
            showToast('OTP checked successfully!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.handleLogout = async function () {
        try {
            await apiRequest('logout', 'POST', {});
            await loadAppData();
            window.showPage?.('auth-login');
            showToast('Logged out successfully!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.handleScheduleInterview = async function (event) {
        event.preventDefault();

        try {
            const data = await apiRequest('schedule_interview', 'POST', {
                candidate: document.getElementById('sch-candidate')?.value || '',
                lead: document.getElementById('sch-lead')?.value || '',
                date: document.getElementById('sch-date')?.value || '',
                time: document.getElementById('sch-time')?.value || ''
            });

            interviewsDatabase = data.interviews || interviewsDatabase;
            notificationsDatabase = data.notifications || notificationsDatabase;
            auditLogDatabase = data.auditLogs || auditLogDatabase;

            renderInterviewsList();
            renderNotifications();
            renderAuditLogs();
            event.target.reset();
            showToast('Interview confirmed!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.saveProfile = async function () {
        try {
            const data = await apiRequest('save_profile', 'POST', {
                name: document.getElementById('prof-name')?.value || '',
                headline: document.getElementById('prof-headline')?.value || '',
                email: document.getElementById('prof-email')?.value || '',
                location: document.getElementById('prof-location')?.value || '',
                experiences: profileExperiences,
                educations: profileEducations,
                certificates: profileCertificates
            });

            currentAuthUser = data.currentUser;
            currentProfile = data.profile;
            hydrateSession();
            showToast('Profile tailored and saved!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.addSkill = async function () {
        const input = document.getElementById('new-skill-input');
        const skill = input?.value.trim() || '';
        if (!skill) return;

        try {
            const data = await apiRequest('add_skill', 'POST', { skill });
            currentProfile = data.profile;
            renderProfileSkills();
            input.value = '';
            showToast('Skill logged into ATS metadata model!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.removeSkill = async function (icon) {
        const skill = icon.parentElement.textContent.trim();

        try {
            const data = await apiRequest('remove_skill', 'POST', { skill });
            currentProfile = data.profile;
            renderProfileSkills();
            showToast('Skill removed');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.handleCreateVacancy = async function (event) {
        event.preventDefault();

        try {
            const data = await apiRequest('create_vacancy', 'POST', {
                title: document.getElementById('vac-title')?.value || '',
                department: document.getElementById('vac-dept')?.value || '',
                locationMode: document.getElementById('vac-loc')?.value || '',
                salary: document.getElementById('vac-salary')?.value || '',
                description: document.getElementById('vac-desc')?.value || ''
            });

            jobDatabase = data.jobs || jobDatabase;
            auditLogDatabase = data.auditLogs || auditLogDatabase;

            renderFeaturedJobs();
            renderRecommendedJobs();
            renderVacancyList();
            renderAuditLogs();
            window.runFilters?.();
            document.getElementById('new-vacancy-panel')?.classList.add('hidden');
            event.target.reset();
            showToast('Vacancy live on explore board!');
        } catch (error) {
            showToast(error.message, 'error');
        }
    };

    window.previewCandidate = function (candidateName) {
        const cvName = document.getElementById('cv-name');
        const cvTitle = document.getElementById('cv-title');
        
        const applicant = applicantTracker.find(app => app.name === candidateName);
        
        if (cvName) cvName.textContent = candidateName;
        if (cvTitle && applicant) {
            cvTitle.textContent = applicant.role;
        } else if (cvTitle) {
            cvTitle.textContent = 'Candidate';
        }
        
        window.showPage?.('evaluation');
        showToast(`Loading files for: ${candidateName}`);
    };

    window.initHRFunnelChart = function () {
        const ctx = document.getElementById('hrFunnelChart');
        if (!ctx || typeof Chart === 'undefined') return;

        if (currentChartInstance) currentChartInstance.destroy();

        const isDark = document.documentElement.classList.contains('dark');
        const labelColor = isDark ? '#94a3b8' : '#64748b';
        const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';

        currentChartInstance = new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Sourced', 'Applied', 'Tech Screening', 'Interview scheduled', 'Offer Issued', 'Fully Hired'],
                datasets: [{
                    label: 'Candidate Funnel Volume',
                    data: [540, 210, 85, 42, 12, 8],
                    backgroundColor: ['#6384ff', '#405ff2', '#2c43d8', '#2131b3', '#10b981', '#059669'],
                    borderWidth: 0,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { color: gridColor }, ticks: { color: labelColor, font: { family: 'Plus Jakarta Sans', size: 10 } } },
                    y: { grid: { color: gridColor }, ticks: { color: labelColor, font: { family: 'Plus Jakarta Sans', size: 10 } } }
                }
            }
        });
    };

    window.renderFeaturedJobs = renderFeaturedJobs;
    window.runFilters = runFilters;
    window.updateSalaryLabel = updateSalaryLabel;
    window.resetFilters = resetFilters;
    window.performHeroSearch = performHeroSearch;
    window.viewJobDetails = viewJobDetails;
})();
