-- =============================================
-- TALENTFLOW DATABASE SCHEMA
-- Source: employe.html UI analysis
-- Normalization target: practical 3NF for current screens
-- =============================================

DROP DATABASE IF EXISTS talentflow_db;
CREATE DATABASE talentflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE talentflow_db;

CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('candidate', 'hr', 'admin') NOT NULL DEFAULT 'candidate',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_verified TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role),
    INDEX idx_users_active (is_active)
);

CREATE TABLE user_profiles (
    profile_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    headline VARCHAR(255),
    location VARCHAR(150),
    bio TEXT,
    completion_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_profiles_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT uq_profiles_user UNIQUE (user_id)
);

CREATE TABLE otp_verifications (
    otp_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    otp_code CHAR(4) NOT NULL,
    expires_at DATETIME NOT NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_otp_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_otp_user (user_id),
    INDEX idx_otp_code (otp_code)
);

CREATE TABLE skills (
    skill_id INT PRIMARY KEY AUTO_INCREMENT,
    skill_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_skills (
    user_skill_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    skill_id INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_skills_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_skills_skill
        FOREIGN KEY (skill_id) REFERENCES skills(skill_id)
        ON DELETE CASCADE,
    CONSTRAINT uq_user_skill UNIQUE (user_id, skill_id)
);

CREATE TABLE companies (
    company_id INT PRIMARY KEY AUTO_INCREMENT,
    company_name VARCHAR(150) NOT NULL UNIQUE,
    logo_text VARCHAR(10) NOT NULL,
    location VARCHAR(150),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE jobs (
    job_id INT PRIMARY KEY AUTO_INCREMENT,
    company_id INT NOT NULL,
    created_by INT NULL,
    title VARCHAR(200) NOT NULL,
    department VARCHAR(100) NOT NULL,
    location_label VARCHAR(150) NOT NULL,
    work_mode ENUM('Remote', 'Hybrid', 'On-site') NOT NULL DEFAULT 'Remote',
    experience_level ENUM('Entry', 'Mid', 'Senior') NOT NULL DEFAULT 'Mid',
    salary_min DECIMAL(12,2) NOT NULL,
    salary_max DECIMAL(12,2) NULL,
    description TEXT NOT NULL,
    status ENUM('published', 'archived') NOT NULL DEFAULT 'published',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_jobs_company
        FOREIGN KEY (company_id) REFERENCES companies(company_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_jobs_creator
        FOREIGN KEY (created_by) REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_jobs_status (status),
    INDEX idx_jobs_department (department),
    INDEX idx_jobs_experience (experience_level)
);

CREATE TABLE applications (
    application_id INT PRIMARY KEY AUTO_INCREMENT,
    job_id INT NOT NULL,
    candidate_id INT NOT NULL,
    expected_salary DECIMAL(12,2) NULL,
    notice_period_days INT NULL,
    resume_filename VARCHAR(255) NULL,
    cover_letter TEXT NULL,
    ats_score DECIMAL(5,2) NULL,
    stage_status VARCHAR(60) NOT NULL DEFAULT 'Applied',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_applications_job
        FOREIGN KEY (job_id) REFERENCES jobs(job_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_applications_candidate
        FOREIGN KEY (candidate_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_applications_job (job_id),
    INDEX idx_applications_candidate (candidate_id),
    INDEX idx_applications_stage (stage_status)
);

CREATE TABLE interviews (
    interview_id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    panel_lead_user_id INT NULL,
    scheduled_date DATE NOT NULL,
    scheduled_time TIME NOT NULL,
    status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    meeting_url VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_interviews_application
        FOREIGN KEY (application_id) REFERENCES applications(application_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_interviews_panel_lead
        FOREIGN KEY (panel_lead_user_id) REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_interviews_date (scheduled_date),
    INDEX idx_interviews_status (status)
);

CREATE TABLE notifications (
    notification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'system',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_created (created_at)
);

CREATE TABLE audit_logs (
    audit_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    action_type VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NULL,
    description VARCHAR(255) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Success',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE SET NULL,
    INDEX idx_audit_created (created_at),
    INDEX idx_audit_action (action_type)
);

INSERT INTO users (user_id, full_name, email, password_hash, role, is_active, is_verified) VALUES
(1, 'Alex Rivera', 'alex.rivera@example.com', '$2y$10$bu9nervcUSO1FYCcTIX2H.4CEtWy2QwNFKsv9KTs10cKrs7K8QR2K', 'candidate', 1, 1),
(2, 'Sarah Jenkins', 'sarah.jenkins@vercel.com', '$2y$10$LdufLGLakuENQCQ4XbqUi.YA5B/GQZmdGS7zr2G7uveS.russ1YTe', 'hr', 1, 1),
(3, 'Marcus Vance', 'marcus.vance@example.com', '$2y$10$bu9nervcUSO1FYCcTIX2H.4CEtWy2QwNFKsv9KTs10cKrs7K8QR2K', 'candidate', 1, 1),
(4, 'Elena Rostova', 'elena.rostova@example.com', '$2y$10$bu9nervcUSO1FYCcTIX2H.4CEtWy2QwNFKsv9KTs10cKrs7K8QR2K', 'candidate', 1, 1),
(5, 'Amara Okafor', 'amara.okafor@example.com', '$2y$10$bu9nervcUSO1FYCcTIX2H.4CEtWy2QwNFKsv9KTs10cKrs7K8QR2K', 'candidate', 1, 1);

INSERT INTO user_profiles (user_id, headline, location, bio, completion_percent) VALUES
(1, 'Senior UX Lead & Frontend Architect', 'Madrid, Spain', 'Highly motivated frontend leader with strong design systems and API integration experience.', 85),
(2, 'Chief Talent Partner', 'San Francisco, USA', 'Recruitment lead managing enterprise talent pipelines.', 100),
(3, 'Senior Platform Engineer', 'Berlin, Germany', 'Backend and systems engineer.', 72),
(4, 'Product Designer', 'Warsaw, Poland', 'Design specialist focused on workflow products.', 69),
(5, 'Full Stack Engineer', 'Lagos, Nigeria', 'Engineer experienced in cloud products.', 77);

INSERT INTO skills (skill_id, skill_name) VALUES
(1, 'TypeScript'),
(2, 'ReactJS'),
(3, 'TailwindCSS'),
(4, 'System Design'),
(5, 'Node.js');

INSERT INTO user_skills (user_id, skill_id) VALUES
(1, 1),
(1, 2),
(1, 3),
(3, 4),
(5, 5);

INSERT INTO companies (company_id, company_name, logo_text, location) VALUES
(1, 'Spotify', 'SP', 'Stockholm, Sweden'),
(2, 'Retool', 'RT', 'San Francisco, CA'),
(3, 'Vercel', 'VC', 'Remote'),
(4, 'Airtable', 'AT', 'New York, NY'),
(5, 'TalentFlow Sandbox', 'TF', 'Remote');

INSERT INTO jobs (job_id, company_id, created_by, title, department, location_label, work_mode, experience_level, salary_min, salary_max, description, status) VALUES
(1, 1, 2, 'Design System Lead', 'Design', 'Stockholm, Sweden', 'Remote', 'Senior', 115000.00, NULL, 'Champion unified frontend design architectures and direct the standard Tailwind theme structure used globally.', 'published'),
(2, 2, 2, 'Senior Full-Stack Developer', 'Engineering', 'San Francisco, CA', 'Hybrid', 'Senior', 145000.00, NULL, 'Synthesize highly reactive microservices with beautiful frontend dashboard tools and customizable state controllers.', 'published'),
(3, 3, 2, 'Product Owner - Platform Operations', 'Product Management', 'Remote', 'Remote', 'Mid', 98000.00, NULL, 'Scale operational workflow interfaces to empower front-end delivery ecosystems worldwide.', 'published'),
(4, 4, 2, 'Junior Interface Builder', 'Design', 'New York, NY', 'On-site', 'Entry', 75000.00, NULL, 'Produce high-quality aesthetic layout cards and maintain reusable visual guides.', 'published');

INSERT INTO applications (application_id, job_id, candidate_id, expected_salary, notice_period_days, resume_filename, cover_letter, ats_score, stage_status) VALUES
(1, 1, 1, 115000.00, 30, 'alex-rivera-resume.pdf', 'Interested in leading scalable design systems.', 92.00, 'Tech Assessment'),
(2, 2, 3, 140000.00, 45, 'marcus-vance-resume.pdf', 'Strong background in distributed systems.', 95.00, 'Applied'),
(3, 3, 4, 95000.00, 30, 'elena-rostova-resume.pdf', 'Experienced product design operator.', 81.00, 'Applied'),
(4, 1, 5, 108000.00, 21, 'amara-okafor-resume.pdf', 'Passionate about high-performing interfaces.', 88.00, 'Interviews Scheduled');

INSERT INTO interviews (interview_id, application_id, panel_lead_user_id, scheduled_date, scheduled_time, status, meeting_url) VALUES
(1, 1, 2, '2026-07-06', '15:00:00', 'Confirmed', 'https://zoom.us');

INSERT INTO notifications (user_id, title, message, type, is_read, created_at) VALUES
(1, 'Interview Scheduled Alert', 'Spotify Architecture round is booked on Monday, 3:00 PM CET.', 'interview', 0, '2026-07-04 20:49:02'),
(2, 'New Candidate Application', 'Alex Rivera applied for Design System Lead.', 'application', 0, '2026-07-04 20:52:15');

INSERT INTO audit_logs (user_id, action_type, entity_type, entity_id, description, status, created_at) VALUES
(2, 'stage_update', 'application', 1, 'Promote Rivera to Interview Scheduled', 'Success', '2026-07-04 20:59:02'),
(1, 'login', 'user', 1, 'Candidate logged into workspace', 'Success', '2026-07-04 20:20:00');

-- =============================================
-- EXTENSION TABLES FOR PROFILES
-- =============================================

CREATE TABLE user_experiences (
    experience_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    company_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NOT NULL,
    location VARCHAR(150) NULL,
    department VARCHAR(100) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_experiences_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

CREATE TABLE user_education (
    education_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    university_name VARCHAR(150) NOT NULL,
    course VARCHAR(150) NOT NULL,
    location VARCHAR(150) NULL,
    graduation_year VARCHAR(50) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_education_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

CREATE TABLE user_certificates (
    certificate_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    certificate_name VARCHAR(150) NOT NULL,
    issuing_organization VARCHAR(150) NULL,
    issue_date VARCHAR(50) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_certificates_user
        FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE
);

INSERT INTO user_experiences (user_id, company_name, designation, location, department) VALUES
(1, 'Retool', 'Senior Frontend Architect', 'San Francisco, CA', 'Engineering'),
(1, 'Spotify', 'UX Lead', 'Stockholm, Sweden', 'Design');

INSERT INTO user_education (user_id, university_name, course, location, graduation_year) VALUES
(1, 'Stanford University', 'M.S. Computer Science', 'Stanford, CA', '2019'),
(1, 'MIT', 'B.S. Software Engineering', 'Cambridge, MA', '2017');

INSERT INTO user_certificates (user_id, certificate_name, issuing_organization, issue_date) VALUES
(1, 'AWS Solutions Architect', 'Amazon Web Services', '2024'),
(1, 'Certified Scrum Master', 'Scrum Alliance', '2022');

