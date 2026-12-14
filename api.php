<?php

declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/database.php';

function json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }

    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function request_data(): array
{
    return $_SERVER['REQUEST_METHOD'] === 'GET' ? $_GET : json_input();
}

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $message, int $status = 400): void
{
    respond(['success' => false, 'message' => $message], $status);
}

function split_name(string $fullName): array
{
    $parts = preg_split('/\s+/', trim($fullName)) ?: [];
    if (!$parts) {
        return ['', ''];
    }

    $first = array_shift($parts);
    $last = $parts ? implode(' ', $parts) : '';
    return [$first, $last];
}

function initials_for(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    return $initials ?: 'TF';
}

function current_user_id(PDO $db): int
{
    if (!isset($_SESSION['user_id'])) {
        return 0;
    }

    $stmt = $db->prepare('SELECT user_id FROM users WHERE user_id = ? AND is_active = 1');
    $stmt->execute([$_SESSION['user_id']]);
    $userId = $stmt->fetchColumn();

    if (!$userId) {
        return 0;
    }

    return (int) $userId;
}

function fetch_user(PDO $db, int $userId): ?array
{
    $stmt = $db->prepare(
        'SELECT u.user_id AS id, u.full_name AS name, u.email, u.role, up.headline, up.location, up.completion_percent
         FROM users u
         LEFT JOIN user_profiles up ON up.user_id = u.user_id
         WHERE u.user_id = ?'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function fetch_jobs(PDO $db): array
{
    $stmt = $db->query(
        "SELECT
            j.job_id AS id,
            j.title,
            c.company_name AS company,
            c.logo_text AS logo,
            j.location_label AS location,
            j.work_mode AS type,
            j.department,
            j.experience_level AS experience,
            CAST(j.salary_min AS UNSIGNED) AS salary,
            j.description AS `desc`
         FROM jobs j
         INNER JOIN companies c ON c.company_id = j.company_id
         WHERE j.status = 'published'
         ORDER BY j.created_at DESC, j.job_id DESC"
    );

    return $stmt->fetchAll();
}

function fetch_applicants(PDO $db): array
{
    $stmt = $db->query(
        'SELECT
            a.application_id AS id,
            u.full_name AS name,
            u.email,
            CAST(COALESCE(a.ats_score, 0) AS UNSIGNED) AS score,
            a.stage_status AS stage,
            j.title AS role
         FROM applications a
         INNER JOIN users u ON u.user_id = a.candidate_id
         INNER JOIN jobs j ON j.job_id = a.job_id
         ORDER BY a.updated_at DESC, a.application_id DESC'
    );

    return $stmt->fetchAll();
}

function fetch_interviews(PDO $db): array
{
    $stmt = $db->query(
        'SELECT
            i.interview_id AS id,
            candidate.full_name AS candidate,
            j.title AS role,
            c.company_name AS company,
            COALESCE(lead.full_name, "Unassigned") AS lead,
            DATE_FORMAT(i.scheduled_date, "%Y-%m-%d") AS `date`,
            DATE_FORMAT(i.scheduled_time, "%H:%i") AS `time`,
            i.status,
            COALESCE(i.meeting_url, "https://zoom.us") AS meeting_url
         FROM interviews i
         INNER JOIN applications a ON a.application_id = i.application_id
         INNER JOIN users candidate ON candidate.user_id = a.candidate_id
         INNER JOIN jobs j ON j.job_id = a.job_id
         INNER JOIN companies c ON c.company_id = j.company_id
         LEFT JOIN users lead ON lead.user_id = i.panel_lead_user_id
         ORDER BY i.scheduled_date ASC, i.scheduled_time ASC, i.interview_id DESC'
    );

    return $stmt->fetchAll();
}

function fetch_notifications(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        'SELECT
            notification_id AS id,
            title,
            message,
            type,
            created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY created_at DESC, notification_id DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function fetch_audit_logs(PDO $db): array
{
    $stmt = $db->query(
        'SELECT
            DATE_FORMAT(a.created_at, "%Y-%m-%d %H:%i:%s") AS created_at,
            COALESCE(u.full_name, "System") AS actor,
            a.description,
            a.status
         FROM audit_logs a
         LEFT JOIN users u ON u.user_id = a.user_id
         ORDER BY a.created_at DESC, a.audit_id DESC
         LIMIT 20'
    );

    return $stmt->fetchAll();
}

function fetch_profile(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        'SELECT
            u.full_name AS name,
            u.email,
            COALESCE(up.headline, "") AS headline,
            COALESCE(up.location, "") AS location,
            COALESCE(up.completion_percent, 0) AS completion_percent
         FROM users u
         LEFT JOIN user_profiles up ON up.user_id = u.user_id
         WHERE u.user_id = ?'
    );
    $stmt->execute([$userId]);
    $profile = $stmt->fetch() ?: [
        'name' => '',
        'email' => '',
        'headline' => '',
        'location' => '',
        'completion_percent' => 0,
    ];

    $skillsStmt = $db->prepare(
        'SELECT s.skill_name
         FROM user_skills us
         INNER JOIN skills s ON s.skill_id = us.skill_id
         WHERE us.user_id = ?
         ORDER BY s.skill_name ASC'
    );
    $skillsStmt->execute([$userId]);
    $profile['skills'] = array_map(
        static fn(array $row): string => $row['skill_name'],
        $skillsStmt->fetchAll()
    );

    // Fetch Experiences
    $expStmt = $db->prepare(
        'SELECT company_name AS company, designation, location, department 
         FROM user_experiences 
         WHERE user_id = ? 
         ORDER BY experience_id ASC'
    );
    $expStmt->execute([$userId]);
    $profile['experiences'] = $expStmt->fetchAll();

    // Fetch Educations
    $eduStmt = $db->prepare(
        'SELECT university_name AS university, course, location, graduation_year AS year 
         FROM user_education 
         WHERE user_id = ? 
         ORDER BY education_id ASC'
    );
    $eduStmt->execute([$userId]);
    $profile['educations'] = $eduStmt->fetchAll();

    // Fetch Certificates
    $certStmt = $db->prepare(
        'SELECT certificate_name AS name, issuing_organization AS organization, issue_date AS date 
         FROM user_certificates 
         WHERE user_id = ? 
         ORDER BY certificate_id ASC'
    );
    $certStmt->execute([$userId]);
    $profile['certificates'] = $certStmt->fetchAll();

    return $profile;
}

function insert_audit(PDO $db, ?int $userId, string $action, string $entityType, ?int $entityId, string $description): void
{
    $stmt = $db->prepare(
        'INSERT INTO audit_logs (user_id, action_type, entity_type, entity_id, description, status)
         VALUES (?, ?, ?, ?, ?, "Success")'
    );
    $stmt->execute([$userId, $action, $entityType, $entityId, $description]);
}

function insert_notification(PDO $db, int $userId, string $title, string $message, string $type = 'system'): void
{
    $stmt = $db->prepare(
        'INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $title, $message, $type]);
}

function find_or_create_candidate(PDO $db, string $fullName, string $email): int
{
    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existingId = $stmt->fetchColumn();

    if ($existingId) {
        return (int) $existingId;
    }

    $passwordHash = password_hash('talentflowpass123', PASSWORD_BCRYPT);
    $stmt = $db->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, is_verified) VALUES (?, ?, ?, "candidate", 1)'
    );
    $stmt->execute([$fullName, $email, $passwordHash]);
    $userId = (int) $db->lastInsertId();

    $profileStmt = $db->prepare(
        'INSERT INTO user_profiles (user_id, headline, location, completion_percent) VALUES (?, "", "", 20)'
    );
    $profileStmt->execute([$userId]);

    return $userId;
}

$db = talentflow_db();
$action = request_data()['action'] ?? ($_GET['action'] ?? '');

try {
    switch ($action) {
        case 'bootstrap':
            $userId = current_user_id($db);
            respond([
                'success' => true,
                'currentUser' => fetch_user($db, $userId),
                'profile' => fetch_profile($db, $userId),
                'jobs' => fetch_jobs($db),
                'applicants' => fetch_applicants($db),
                'interviews' => fetch_interviews($db),
                'notifications' => fetch_notifications($db, $userId),
                'auditLogs' => fetch_audit_logs($db),
            ]);

        case 'login':
            $data = request_data();
            $email = trim((string) ($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');

            if ($email === '' || $password === '') {
                fail('Email and password are required.');
            }

            $stmt = $db->prepare('SELECT user_id, password_hash FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                fail('Invalid login credentials.', 401);
            }

            $_SESSION['user_id'] = (int) $user['user_id'];
            insert_audit($db, $_SESSION['user_id'], 'login', 'user', $_SESSION['user_id'], 'User logged into workspace');

            respond([
                'success' => true,
                'message' => 'Login successful.',
                'currentUser' => fetch_user($db, $_SESSION['user_id']),
            ]);

        case 'logout':
            $userId = $_SESSION['user_id'] ?? null;
            if ($userId) {
                insert_audit($db, (int) $userId, 'logout', 'user', (int) $userId, 'User logged out of workspace');
            }

            $_SESSION = [];
            session_destroy();
            respond(['success' => true, 'message' => 'Logged out.']);

        case 'register':
            $data = request_data();
            $fullName = trim((string) ($data['fullName'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');

            if ($fullName === '' || $email === '' || $password === '') {
                fail('Full name, email and password are required.');
            }

            $check = $db->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$email]);
            if ($check->fetchColumn()) {
                fail('Email address is already registered.');
            }

            $db->beginTransaction();
            $userStmt = $db->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, is_verified) VALUES (?, ?, ?, "candidate", 0)'
            );
            $userStmt->execute([$fullName, $email, password_hash($password, PASSWORD_BCRYPT)]);
            $userId = (int) $db->lastInsertId();

            $profileStmt = $db->prepare(
                'INSERT INTO user_profiles (user_id, headline, location, completion_percent) VALUES (?, "", "", 15)'
            );
            $profileStmt->execute([$userId]);

            $otpStmt = $db->prepare(
                'INSERT INTO otp_verifications (user_id, otp_code, expires_at) VALUES (?, "1234", DATE_ADD(NOW(), INTERVAL 10 MINUTE))'
            );
            $otpStmt->execute([$userId]);
            $db->commit();

            respond([
                'success' => true,
                'message' => 'Account created. Use OTP 1234 in this local demo.',
                'email' => $email,
            ]);

        case 'verify_otp':
            $data = request_data();
            $email = trim((string) ($data['email'] ?? ''));
            $otpCode = trim((string) ($data['otp'] ?? ''));

            if ($email === '' || $otpCode === '') {
                fail('Email and OTP are required.');
            }

            $stmt = $db->prepare(
                'SELECT o.otp_id, o.user_id
                 FROM otp_verifications o
                 INNER JOIN users u ON u.user_id = o.user_id
                 WHERE u.email = ? AND o.otp_code = ? AND o.verified_at IS NULL AND o.expires_at >= NOW()
                 ORDER BY o.otp_id DESC
                 LIMIT 1'
            );
            $stmt->execute([$email, $otpCode]);
            $otp = $stmt->fetch();

            if (!$otp) {
                fail('Invalid or expired OTP.', 401);
            }

            $db->beginTransaction();
            $updateOtp = $db->prepare('UPDATE otp_verifications SET verified_at = NOW() WHERE otp_id = ?');
            $updateOtp->execute([(int) $otp['otp_id']]);
            $updateUser = $db->prepare('UPDATE users SET is_verified = 1 WHERE user_id = ?');
            $updateUser->execute([(int) $otp['user_id']]);
            $db->commit();

            $_SESSION['user_id'] = (int) $otp['user_id'];
            insert_audit($db, $_SESSION['user_id'], 'verify_otp', 'user', $_SESSION['user_id'], 'User verified OTP and activated account');

            respond([
                'success' => true,
                'message' => 'OTP verified successfully.',
                'currentUser' => fetch_user($db, $_SESSION['user_id']),
            ]);

        case 'save_profile':
            $data = request_data();
            $userId = current_user_id($db);
            if ($userId <= 0) {
                fail('Authentication required.', 401);
            }

            $name = trim((string) ($data['name'] ?? ''));
            $headline = trim((string) ($data['headline'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $location = trim((string) ($data['location'] ?? ''));

            if ($name === '' || $email === '') {
                fail('Name and email are required.');
            }

            $experiences = $data['experiences'] ?? [];
            $educations = $data['educations'] ?? [];
            $certificates = $data['certificates'] ?? [];

            $db->beginTransaction();
            $userStmt = $db->prepare('UPDATE users SET full_name = ?, email = ? WHERE user_id = ?');
            $userStmt->execute([$name, $email, $userId]);

            $profileStmt = $db->prepare(
                'UPDATE user_profiles SET headline = ?, location = ?, completion_percent = GREATEST(completion_percent, 85) WHERE user_id = ?'
            );
            $profileStmt->execute([$headline, $location, $userId]);

            // Save experiences
            $delExp = $db->prepare('DELETE FROM user_experiences WHERE user_id = ?');
            $delExp->execute([$userId]);
            if (is_array($experiences)) {
                $insExp = $db->prepare('INSERT INTO user_experiences (user_id, company_name, designation, location, department) VALUES (?, ?, ?, ?, ?)');
                foreach ($experiences as $exp) {
                    $cName = trim((string) ($exp['company'] ?? ''));
                    $desig = trim((string) ($exp['designation'] ?? ''));
                    $loc = trim((string) ($exp['location'] ?? ''));
                    $dept = trim((string) ($exp['department'] ?? ''));
                    if ($cName !== '' && $desig !== '') {
                        $insExp->execute([$userId, $cName, $desig, $loc, $dept]);
                    }
                }
            }

            // Save educations
            $delEdu = $db->prepare('DELETE FROM user_education WHERE user_id = ?');
            $delEdu->execute([$userId]);
            if (is_array($educations)) {
                $insEdu = $db->prepare('INSERT INTO user_education (user_id, university_name, course, location, graduation_year) VALUES (?, ?, ?, ?, ?)');
                foreach ($educations as $edu) {
                    $uName = trim((string) ($edu['university'] ?? ''));
                    $course = trim((string) ($edu['course'] ?? ''));
                    $loc = trim((string) ($edu['location'] ?? ''));
                    $year = trim((string) ($edu['year'] ?? ''));
                    if ($uName !== '' && $course !== '') {
                        $insEdu->execute([$userId, $uName, $course, $loc, $year]);
                    }
                }
            }

            // Save certificates
            $delCert = $db->prepare('DELETE FROM user_certificates WHERE user_id = ?');
            $delCert->execute([$userId]);
            if (is_array($certificates)) {
                $insCert = $db->prepare('INSERT INTO user_certificates (user_id, certificate_name, issuing_organization, issue_date) VALUES (?, ?, ?, ?)');
                foreach ($certificates as $cert) {
                    $certName = trim((string) ($cert['name'] ?? ''));
                    $org = trim((string) ($cert['organization'] ?? ''));
                    $date = trim((string) ($cert['date'] ?? ''));
                    if ($certName !== '') {
                        $insCert->execute([$userId, $certName, $org, $date]);
                    }
                }
            }

            $db->commit();

            insert_audit($db, $userId, 'save_profile', 'user_profile', $userId, 'User saved profile details');

            respond([
                'success' => true,
                'message' => 'Profile saved.',
                'profile' => fetch_profile($db, $userId),
                'currentUser' => fetch_user($db, $userId),
            ]);

        case 'add_skill':
            $data = request_data();
            $userId = current_user_id($db);
            if ($userId <= 0) {
                fail('Authentication required.', 401);
            }
            $skillName = trim((string) ($data['skill'] ?? ''));

            if ($skillName === '') {
                fail('Skill is required.');
            }

            $skillStmt = $db->prepare('INSERT INTO skills (skill_name) VALUES (?) ON DUPLICATE KEY UPDATE skill_id = LAST_INSERT_ID(skill_id)');
            $skillStmt->execute([$skillName]);
            $skillId = (int) $db->lastInsertId();

            $linkStmt = $db->prepare('INSERT IGNORE INTO user_skills (user_id, skill_id) VALUES (?, ?)');
            $linkStmt->execute([$userId, $skillId]);

            insert_audit($db, $userId, 'add_skill', 'skill', $skillId, 'User added skill ' . $skillName);

            respond([
                'success' => true,
                'message' => 'Skill added.',
                'profile' => fetch_profile($db, $userId),
            ]);

        case 'remove_skill':
            $data = request_data();
            $userId = current_user_id($db);
            if ($userId <= 0) {
                fail('Authentication required.', 401);
            }
            $skillName = trim((string) ($data['skill'] ?? ''));

            if ($skillName === '') {
                fail('Skill is required.');
            }

            $stmt = $db->prepare(
                'DELETE us FROM user_skills us
                 INNER JOIN skills s ON s.skill_id = us.skill_id
                 WHERE us.user_id = ? AND s.skill_name = ?'
            );
            $stmt->execute([$userId, $skillName]);

            insert_audit($db, $userId, 'remove_skill', 'skill', null, 'User removed skill ' . $skillName);

            respond([
                'success' => true,
                'message' => 'Skill removed.',
                'profile' => fetch_profile($db, $userId),
            ]);

        case 'apply':
            $data = request_data();
            $jobId = (int) ($data['jobId'] ?? 0);
            $fullName = trim((string) ($data['fullName'] ?? ''));
            $email = trim((string) ($data['email'] ?? ''));
            $expectedSalaryRaw = $data['expectedSalary'] ?? '';
            $noticePeriodRaw = $data['noticePeriod'] ?? '';
            $expectedSalary = $expectedSalaryRaw !== '' ? (float) $expectedSalaryRaw : null;
            $noticePeriod = $noticePeriodRaw !== '' ? (int) $noticePeriodRaw : null;
            $resumeFilename = trim((string) ($data['resumeFilename'] ?? ''));
            $coverLetter = trim((string) ($data['coverLetter'] ?? ''));

            if ($jobId <= 0 || $fullName === '' || $email === '') {
                fail('Job, full name and email are required.');
            }

            $jobStmt = $db->prepare('SELECT title FROM jobs WHERE job_id = ? AND status = "published"');
            $jobStmt->execute([$jobId]);
            $jobTitle = $jobStmt->fetchColumn();
            if (!$jobTitle) {
                fail('Selected job was not found.', 404);
            }

            $candidateId = find_or_create_candidate($db, $fullName, $email);
            $appStmt = $db->prepare(
                'INSERT INTO applications (job_id, candidate_id, expected_salary, notice_period_days, resume_filename, cover_letter, ats_score, stage_status)
                 VALUES (?, ?, ?, ?, ?, ?, 0, "Applied")'
            );
            $appStmt->execute([$jobId, $candidateId, $expectedSalary, $noticePeriod, $resumeFilename, $coverLetter]);
            $applicationId = (int) $db->lastInsertId();

            insert_notification($db, 2, 'New Candidate Application', $fullName . ' applied for ' . $jobTitle . '.', 'application');
            insert_audit($db, $candidateId, 'apply', 'application', $applicationId, $fullName . ' applied for ' . $jobTitle);

            respond([
                'success' => true,
                'message' => 'Application submitted.',
                'applicants' => fetch_applicants($db),
                'notifications' => fetch_notifications($db, current_user_id($db)),
                'auditLogs' => fetch_audit_logs($db),
            ]);

        case 'create_vacancy':
            $data = request_data();
            $userId = current_user_id($db);
            if ($userId <= 0) {
                fail('Authentication required.', 401);
            }
            $title = trim((string) ($data['title'] ?? ''));
            $department = trim((string) ($data['department'] ?? ''));
            $workMode = trim((string) ($data['locationMode'] ?? 'Remote'));
            $salary = (float) ($data['salary'] ?? 0);
            $description = trim((string) ($data['description'] ?? ''));

            if ($title === '' || $department === '' || $description === '' || $salary <= 0) {
                fail('Vacancy form is incomplete.');
            }

            $companyStmt = $db->query("SELECT company_id FROM companies WHERE company_name = 'TalentFlow Sandbox' LIMIT 1");
            $companyId = (int) $companyStmt->fetchColumn();

            $stmt = $db->prepare(
                'INSERT INTO jobs (company_id, created_by, title, department, location_label, work_mode, experience_level, salary_min, description, status)
                 VALUES (?, ?, ?, ?, "Remote", ?, "Mid", ?, ?, "published")'
            );
            $stmt->execute([$companyId, $userId, $title, $department, $workMode, $salary, $description]);
            $jobId = (int) $db->lastInsertId();

            insert_audit($db, $userId, 'create_vacancy', 'job', $jobId, 'Created vacancy ' . $title);

            respond([
                'success' => true,
                'message' => 'Vacancy created.',
                'jobs' => fetch_jobs($db),
                'auditLogs' => fetch_audit_logs($db),
            ]);

        case 'schedule_interview':
            $data = request_data();
            $userId = current_user_id($db);
            if ($userId <= 0) {
                fail('Authentication required.', 401);
            }
            $candidateName = trim((string) ($data['candidate'] ?? ''));
            $leadName = trim((string) ($data['lead'] ?? ''));
            $date = trim((string) ($data['date'] ?? ''));
            $time = trim((string) ($data['time'] ?? ''));

            if ($candidateName === '' || $leadName === '' || $date === '' || $time === '') {
                fail('Interview form is incomplete.');
            }

            $candidateStmt = $db->prepare('SELECT user_id FROM users WHERE full_name = ? LIMIT 1');
            $candidateStmt->execute([$candidateName]);
            $candidateId = (int) $candidateStmt->fetchColumn();

            if ($candidateId <= 0) {
                fail('Candidate was not found.', 404);
            }

            $leadStmt = $db->prepare('SELECT user_id FROM users WHERE full_name = ? LIMIT 1');
            $leadStmt->execute([$leadName]);
            $leadId = (int) $leadStmt->fetchColumn();
            if ($leadId <= 0) {
                $leadId = $userId;
            }

            $applicationStmt = $db->prepare(
                'SELECT application_id
                 FROM applications
                 WHERE candidate_id = ?
                 ORDER BY updated_at DESC, application_id DESC
                 LIMIT 1'
            );
            $applicationStmt->execute([$candidateId]);
            $applicationId = (int) $applicationStmt->fetchColumn();

            if ($applicationId <= 0) {
                fail('Candidate has no application to schedule.', 404);
            }

            $stmt = $db->prepare(
                'INSERT INTO interviews (application_id, panel_lead_user_id, scheduled_date, scheduled_time, status, meeting_url)
                 VALUES (?, ?, ?, ?, "Confirmed", "https://zoom.us")'
            );
            $stmt->execute([$applicationId, $leadId, $date, $time]);
            $interviewId = (int) $db->lastInsertId();

            $jobTitleStmt = $db->prepare(
                'SELECT j.title
                 FROM applications a
                 INNER JOIN jobs j ON j.job_id = a.job_id
                 WHERE a.application_id = ?'
            );
            $jobTitleStmt->execute([$applicationId]);
            $jobTitle = (string) $jobTitleStmt->fetchColumn();

            insert_notification($db, $candidateId, 'Interview Scheduled Alert', $jobTitle . ' interview booked on ' . $date . ' at ' . $time . '.', 'interview');
            insert_audit($db, $userId, 'schedule_interview', 'interview', $interviewId, 'Scheduled interview for ' . $candidateName);

            respond([
                'success' => true,
                'message' => 'Interview scheduled.',
                'interviews' => fetch_interviews($db),
                'notifications' => fetch_notifications($db, current_user_id($db)),
                'auditLogs' => fetch_audit_logs($db),
            ]);

        default:
            fail('Unknown action.', 404);
    }
} catch (Throwable $e) {
    fail($e->getMessage(), 500);
}
