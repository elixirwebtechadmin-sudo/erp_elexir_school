-- =====================================================================
--  Elexirweb Tech — Multi-school ERP database (MySQL 8 / MariaDB 10.6+)
--
--  Every school's data is separated by school_id.
--  Billing: each school has a package (fixed or per-student) and a billing
--  cycle (monthly / quarterly / half-yearly / yearly); receipts are created
--  at the start of each cycle within the school's 12-month session.
--  Students have:
--    • students.uid            permanent ID for life           e.g. EWT000123
--    • students.admission_no   permanent within the school     e.g. SPS/2024/0142
--    • student_enrollments.student_yearly_id
--                              NEW every session               e.g. SPS2627-0142
--  Results, fees and attendance hang off the enrollment, so one yearly ID
--  fetches everything for that year, and the permanent uid fetches every year.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Platform level (super admin)
-- ---------------------------------------------------------------------
-- Billing packages: a fixed yearly price, or a rate per student per year (with a minimum)
CREATE TABLE packages (
  id            SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(60)  NOT NULL UNIQUE,              -- Basic, Premium, Per Student Plus …
  pricing_type  ENUM('fixed','per_student') NOT NULL,
  annual_price  DECIMAL(12,2) NULL,                        -- fixed: price per year
  student_limit INT UNSIGNED NULL,                         -- fixed: max students (NULL = no limit)
  rate_per_student DECIMAL(10,2) NULL,                     -- per_student: price per student per year
  min_students  INT UNSIGNED NULL,                         -- per_student: minimum billed
  features      VARCHAR(255) NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Which billing cycles a package allows, and the % discount (−) or extra (+) for each
CREATE TABLE package_cycles (
  package_id     SMALLINT UNSIGNED NOT NULL,
  billing_cycle  ENUM('monthly','quarterly','half_yearly','yearly') NOT NULL,
  months         TINYINT UNSIGNED NOT NULL,                -- 1, 3, 6, 12
  allowed        TINYINT(1) NOT NULL DEFAULT 1,
  adjust_pct     DECIMAL(5,2) NOT NULL DEFAULT 0,          -- e.g. -5.00 for yearly
  PRIMARY KEY (package_id, billing_cycle),
  FOREIGN KEY (package_id) REFERENCES packages(id)
) ENGINE=InnoDB;

CREATE TABLE academic_sessions (
  id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label       CHAR(9)  NOT NULL UNIQUE,                    -- '2026-2027'
  start_year  SMALLINT NOT NULL UNIQUE,                    -- 2026
  short_code  CHAR(4)  NOT NULL UNIQUE,                    -- '2627' (used inside yearly student IDs)
  is_current  TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE schools (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                VARCHAR(6)   NOT NULL UNIQUE,        -- 'SPS'  (prefix of every yearly student ID)
  slug                VARCHAR(80)  NOT NULL UNIQUE,        -- 'sunrise-public-school' (login link + custom folder name)
  name                VARCHAR(150) NOT NULL,
  city                VARCHAR(80)  NOT NULL,
  address             VARCHAR(255) NULL,
  phone               VARCHAR(20)  NULL,
  admin_email         VARCHAR(150) NULL,
  logo_url            VARCHAR(255) NULL,                   -- shown on the school's own login page
  brand_color         CHAR(7)      NOT NULL DEFAULT '#7A4F00',
  tagline             VARCHAR(150) NULL,
  package_id          SMALLINT UNSIGNED NOT NULL,
  billing_cycle       ENUM('monthly','quarterly','half_yearly','yearly') NOT NULL DEFAULT 'yearly',
  student_basis       ENUM('contract','enrolled') NOT NULL DEFAULT 'contract', -- per-student packages: agreed count or live enrolled count
  contracted_students INT UNSIGNED NOT NULL DEFAULT 0,
  session_start_month TINYINT UNSIGNED NOT NULL,           -- 1-12; session ends the month before, 12 months later
  joined_on           DATE NOT NULL,
  created_by          INT UNSIGNED NULL,                  -- the super admin / BDE user who onboarded the school
  status              ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_start_month CHECK (session_start_month BETWEEN 1 AND 12),
  FOREIGN KEY (package_id) REFERENCES packages(id)
) ENGINE=InnoDB;

CREATE TABLE school_history (                              -- start-month / plan / status changes
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id  INT UNSIGNED NOT NULL,
  note       VARCHAR(255) NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (school_id) REFERENCES schools(id),
  INDEX ix_school (school_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE subscription_receipts (                       -- auto-generated at the start of each billing cycle
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no    VARCHAR(20) NOT NULL UNIQUE,               -- 'EWT/26-27/0004'
  school_id     INT UNSIGNED NOT NULL,
  session_id    SMALLINT UNSIGNED NOT NULL,
  package_id    SMALLINT UNSIGNED NOT NULL,
  billing_cycle ENUM('monthly','quarterly','half_yearly','yearly') NOT NULL,
  period_start  DATE NOT NULL,
  period_end    DATE NOT NULL,
  months        TINYINT UNSIGNED NOT NULL,
  kind          ENUM('Annual','Monthly','Quarterly','Half-yearly','Pro-rata','Adjustment') NOT NULL,
  -- how the amount was worked out (kept so old receipts never change)
  students_counted INT UNSIGNED NULL,                      -- per-student: students at the time
  students_billed  INT UNSIGNED NULL,                      -- after the package minimum
  rate_per_student DECIMAL(10,2) NULL,
  annual_price     DECIMAL(12,2) NOT NULL,                 -- fixed price, or rate × students billed
  adjust_pct       DECIMAL(5,2) NOT NULL DEFAULT 0,
  amount        DECIMAL(12,2) NOT NULL,                    -- annual_price × months / 12 × (1 + adjust_pct/100)
  tax           DECIMAL(12,2) NOT NULL,
  total         DECIMAL(12,2) NOT NULL,
  issued_on     DATE NOT NULL,
  due_on        DATE NOT NULL,
  paid_on       DATE NULL,
  payment_mode  VARCHAR(20) NULL,
  reference     VARCHAR(60) NULL,
  FOREIGN KEY (school_id)  REFERENCES schools(id),
  FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  FOREIGN KEY (package_id) REFERENCES packages(id),
  UNIQUE KEY uq_school_period (school_id, period_start),   -- never bill the same period twice
  INDEX ix_due (paid_on, due_on)
) ENGINE=InnoDB;

-- Module types and per-school Default / Custom choice
CREATE TABLE module_types (
  id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_key VARCHAR(40)  NOT NULL UNIQUE,                 -- 'exam'  → modules/exam/index.html
  name       VARCHAR(80)  NOT NULL,
  description VARCHAR(255) NULL,
  built_in   TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE school_modules (
  school_id  INT UNSIGNED NOT NULL,
  module_id  SMALLINT UNSIGNED NOT NULL,
  mode       ENUM('default','custom') NOT NULL DEFAULT 'default', -- custom → schools/{slug}/{module_key}/index.html
  enabled    TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (school_id, module_id),
  FOREIGN KEY (school_id) REFERENCES schools(id),
  FOREIGN KEY (module_id) REFERENCES module_types(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Users, roles, permissions (platform team AND school staff/parents)
--   Level 1  platform : users.school_id IS NULL      roles.scope='platform'  (super_admin, accounts, bde, telecaller, support)
--   Level 2  school   : users.school_id = <school>   roles.scope='school'    (school_admin, teacher, accountant …)
--   Level 3  family   : users.role = parent/student, linked to children through guardians → student_guardians
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  id        SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_key  VARCHAR(40) NOT NULL UNIQUE,                   -- super_admin, accounts, bde, telecaller, support, school_admin, teacher, parent, student
  name      VARCHAR(60) NOT NULL,
  scope     ENUM('platform','school') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id    SMALLINT UNSIGNED NOT NULL,
  module     VARCHAR(40) NOT NULL,                         -- overview, schools, sessions, receipts, students, leads, modules, users …
  can_view   TINYINT(1) NOT NULL DEFAULT 0,
  can_create TINYINT(1) NOT NULL DEFAULT 0,
  can_edit   TINYINT(1) NOT NULL DEFAULT 0,
  can_delete TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (role_id, module),
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id     INT UNSIGNED NULL,                         -- NULL = platform team (super admin, BDE, telecaller…)
  role_id       SMALLINT UNSIGNED NOT NULL,
  name          VARCHAR(120) NOT NULL,
  email         VARCHAR(150) NULL,
  phone         VARCHAR(20)  NULL,
  password_hash VARCHAR(255) NOT NULL,
  status        ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  last_login_at DATETIME NULL,
  created_by    INT UNSIGNED NULL,                         -- super admin → school admin → parent chain
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (school_id) REFERENCES schools(id),
  FOREIGN KEY (role_id)   REFERENCES roles(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  UNIQUE KEY uq_school_email (school_id, email),
  UNIQUE KEY uq_school_phone (school_id, phone)
) ENGINE=InnoDB;

ALTER TABLE schools ADD CONSTRAINT fk_school_creator FOREIGN KEY (created_by) REFERENCES users(id);

-- Leads for BDE / telecaller
CREATE TABLE leads (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_name  VARCHAR(150) NOT NULL,
  contact_name VARCHAR(120) NOT NULL,
  phone        VARCHAR(20)  NOT NULL,
  email        VARCHAR(150) NULL,
  city         VARCHAR(80)  NOT NULL,
  students     INT UNSIGNED NULL,
  source       VARCHAR(30)  NOT NULL,
  package_id   SMALLINT UNSIGNED NULL,
  owner_id     INT UNSIGNED NOT NULL,                      -- BDE / telecaller (users.id)
  stage        ENUM('New','Contacted','Demo Scheduled','Proposal Sent','Negotiation','Won','Lost') NOT NULL DEFAULT 'New',
  follow_up_on DATE NULL,
  school_id    INT UNSIGNED NULL,                          -- set when the lead is onboarded as a school
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (owner_id)  REFERENCES users(id),
  FOREIGN KEY (school_id) REFERENCES schools(id),
  INDEX ix_owner_stage (owner_id, stage),
  INDEX ix_followup (follow_up_on)
) ENGINE=InnoDB;

CREATE TABLE lead_notes (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  note       VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- School level: classes, sections, students (all keyed by school_id)
-- ---------------------------------------------------------------------
CREATE TABLE classes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id  INT UNSIGNED NOT NULL,
  name       VARCHAR(20) NOT NULL,                         -- 'Nursery', '1' … '12'
  sort_order TINYINT NOT NULL,                             -- promotion order: students move to the next sort_order
  FOREIGN KEY (school_id) REFERENCES schools(id),
  UNIQUE KEY uq_class (school_id, name)
) ENGINE=InnoDB;

CREATE TABLE sections (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id  INT UNSIGNED NOT NULL,
  class_id   INT UNSIGNED NOT NULL,
  name       VARCHAR(10) NOT NULL,                         -- 'A', 'B'
  capacity   SMALLINT UNSIGNED NULL,
  FOREIGN KEY (school_id) REFERENCES schools(id),
  FOREIGN KEY (class_id)  REFERENCES classes(id),
  UNIQUE KEY uq_section (class_id, name),
  INDEX ix_school (school_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- School configuration: classes & sections are created ONCE (tables above);
-- each school then switches sessions, classes and sections on/off per session.
-- ---------------------------------------------------------------------------
CREATE TABLE school_sessions (                              -- which platform sessions a school runs
  school_id     INT UNSIGNED      NOT NULL,
  session_id    SMALLINT UNSIGNED NOT NULL,
  is_active     TINYINT(1) NOT NULL DEFAULT 0,              -- 0 = closed / read-only, no new admissions
  activated_on  DATE NULL,
  deactivated_on DATE NULL,
  PRIMARY KEY (school_id, session_id),
  FOREIGN KEY (school_id)  REFERENCES schools(id),
  FOREIGN KEY (session_id) REFERENCES academic_sessions(id)
) ENGINE=InnoDB;

CREATE TABLE session_classes (                              -- classes running in a session
  school_id   INT UNSIGNED      NOT NULL,
  session_id  SMALLINT UNSIGNED NOT NULL,
  class_id    INT UNSIGNED      NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (school_id, session_id, class_id),
  FOREIGN KEY (school_id, session_id) REFERENCES school_sessions(school_id, session_id),
  FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB;

CREATE TABLE session_sections (                             -- sections running in a session
  school_id   INT UNSIGNED      NOT NULL,
  session_id  SMALLINT UNSIGNED NOT NULL,
  section_id  INT UNSIGNED      NOT NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  capacity    SMALLINT UNSIGNED NULL,                       -- NULL = use sections.capacity
  PRIMARY KEY (school_id, session_id, section_id),
  FOREIGN KEY (school_id, session_id) REFERENCES school_sessions(school_id, session_id),
  FOREIGN KEY (section_id) REFERENCES sections(id)
) ENGINE=InnoDB;

CREATE TABLE students (                                    -- one row per child, for life
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uid           CHAR(9)  NOT NULL UNIQUE,                  -- 'EWT000123'  permanent, platform-wide
  school_id     INT UNSIGNED NOT NULL,
  admission_no  VARCHAR(20) NOT NULL,                      -- 'SPS/2024/0142' permanent within the school
  name          VARCHAR(120) NOT NULL,
  gender        ENUM('Male','Female','Other') NOT NULL,
  dob           DATE NOT NULL,
  admitted_on   DATE NOT NULL,
  status        ENUM('Active','Left','Alumni') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (school_id) REFERENCES schools(id),
  UNIQUE KEY uq_admission (school_id, admission_no),
  INDEX ix_school_name (school_id, name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------------
-- Parents / guardians. One guardian can have several children (siblings),
-- and a child can have several guardians (mother, father, local guardian).
-- A guardian gets a parent login by pointing user_id at a users row.
-- ---------------------------------------------------------------------------
CREATE TABLE guardians (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id   INT UNSIGNED NOT NULL,                       -- guardians belong to one school (tenant isolation)
  user_id     INT UNSIGNED NULL UNIQUE,                    -- parent login; NULL = no app access yet
  name        VARCHAR(120) NOT NULL,
  phone       VARCHAR(20)  NOT NULL,                       -- login / OTP number
  email       VARCHAR(150) NULL,
  occupation  VARCHAR(80)  NULL,
  address     VARCHAR(255) NULL,
  created_by  INT UNSIGNED NULL,                           -- school admin who added them
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (school_id)  REFERENCES schools(id),
  FOREIGN KEY (user_id)    REFERENCES users(id),
  FOREIGN KEY (created_by) REFERENCES users(id),
  UNIQUE KEY uq_school_phone (school_id, phone)            -- same parent is never entered twice in a school
) ENGINE=InnoDB;

CREATE TABLE student_guardians (
  student_id    BIGINT UNSIGNED NOT NULL,
  guardian_id   BIGINT UNSIGNED NOT NULL,
  relation      ENUM('Father','Mother','Guardian','Grandparent','Other') NOT NULL,
  is_primary    TINYINT(1) NOT NULL DEFAULT 0,             -- main contact for fees & notices
  can_pickup    TINYINT(1) NOT NULL DEFAULT 1,
  gets_alerts   TINYINT(1) NOT NULL DEFAULT 1,             -- SMS / app notifications
  PRIMARY KEY (student_id, guardian_id),
  FOREIGN KEY (student_id)  REFERENCES students(id),
  FOREIGN KEY (guardian_id) REFERENCES guardians(id),
  INDEX ix_guardian (guardian_id)
) ENGINE=InnoDB;

CREATE TABLE student_enrollments (                         -- one row per student per session
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_yearly_id VARCHAR(16) NOT NULL UNIQUE,           -- 'SPS2627-0142'  NEW every session
  student_id        BIGINT UNSIGNED NOT NULL,
  school_id         INT UNSIGNED NOT NULL,
  session_id        SMALLINT UNSIGNED NOT NULL,
  class_id          INT UNSIGNED NOT NULL,
  section_id        INT UNSIGNED NOT NULL,
  roll_no           SMALLINT UNSIGNED NOT NULL,
  status            ENUM('Studying','Promoted','Detained','Passed out','Left') NOT NULL DEFAULT 'Studying',
  attendance_pct    DECIMAL(5,2) NULL,                     -- cached; real data in attendance
  FOREIGN KEY (student_id) REFERENCES students(id),
  FOREIGN KEY (school_id)  REFERENCES schools(id),
  FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  FOREIGN KEY (class_id)   REFERENCES classes(id),
  FOREIGN KEY (section_id) REFERENCES sections(id),
  UNIQUE KEY uq_student_session (student_id, session_id),  -- one class per student per year
  UNIQUE KEY uq_roll (school_id, session_id, section_id, roll_no),
  INDEX ix_class_section (school_id, session_id, class_id, section_id)
) ENGINE=InnoDB;

-- Generates yearly IDs safely: one counter per school per session
CREATE TABLE id_sequences (
  school_id  INT UNSIGNED NOT NULL,
  session_id SMALLINT UNSIGNED NOT NULL,
  last_seq   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (school_id, session_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Results
-- ---------------------------------------------------------------------
CREATE TABLE subjects (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id INT UNSIGNED NOT NULL,
  name      VARCHAR(60) NOT NULL,
  FOREIGN KEY (school_id) REFERENCES schools(id),
  UNIQUE KEY uq_subject (school_id, name)
) ENGINE=InnoDB;

CREATE TABLE exams (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id  INT UNSIGNED NOT NULL,
  session_id SMALLINT UNSIGNED NOT NULL,
  name       VARCHAR(60) NOT NULL,                         -- 'Mid-term', 'Final'
  weight_pct DECIMAL(5,2) NULL,
  starts_on  DATE NULL,
  FOREIGN KEY (school_id)  REFERENCES schools(id),
  FOREIGN KEY (session_id) REFERENCES academic_sessions(id),
  UNIQUE KEY uq_exam (school_id, session_id, name)
) ENGINE=InnoDB;

CREATE TABLE exam_results (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enrollment_id  BIGINT UNSIGNED NOT NULL,
  exam_id        INT UNSIGNED NOT NULL,
  subject_id     INT UNSIGNED NOT NULL,
  marks_obtained DECIMAL(5,2) NOT NULL,
  max_marks      DECIMAL(5,2) NOT NULL DEFAULT 100,
  grade          VARCHAR(3) NULL,
  FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id),
  FOREIGN KEY (exam_id)       REFERENCES exams(id),
  FOREIGN KEY (subject_id)    REFERENCES subjects(id),
  UNIQUE KEY uq_result (enrollment_id, exam_id, subject_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Fees
-- ---------------------------------------------------------------------
CREATE TABLE fee_heads (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  school_id INT UNSIGNED NOT NULL,
  name      VARCHAR(60) NOT NULL,                          -- Tuition, Transport, Activities …
  FOREIGN KEY (school_id) REFERENCES schools(id),
  UNIQUE KEY uq_head (school_id, name)
) ENGINE=InnoDB;

CREATE TABLE fee_structure (                               -- class-wise fee for a session
  school_id   INT UNSIGNED NOT NULL,
  session_id  SMALLINT UNSIGNED NOT NULL,
  class_id    INT UNSIGNED NOT NULL,
  fee_head_id INT UNSIGNED NOT NULL,
  amount      DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (school_id, session_id, class_id, fee_head_id),
  FOREIGN KEY (class_id)    REFERENCES classes(id),
  FOREIGN KEY (fee_head_id) REFERENCES fee_heads(id)
) ENGINE=InnoDB;

CREATE TABLE student_fees (                                -- what each student owes this year
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  fee_head_id   INT UNSIGNED NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  concession    DECIMAL(10,2) NOT NULL DEFAULT 0,
  due_on        DATE NOT NULL,
  FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id),
  FOREIGN KEY (fee_head_id)   REFERENCES fee_heads(id),
  UNIQUE KEY uq_fee (enrollment_id, fee_head_id, due_on)
) ENGINE=InnoDB;

CREATE TABLE fee_payments (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  receipt_no    VARCHAR(24) NOT NULL,
  school_id     INT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  amount        DECIMAL(10,2) NOT NULL,
  paid_on       DATE NOT NULL,
  mode          VARCHAR(20) NOT NULL,
  reference     VARCHAR(60) NULL,
  FOREIGN KEY (school_id)     REFERENCES schools(id),
  FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id),
  UNIQUE KEY uq_receipt (school_id, receipt_no),
  INDEX ix_enrollment (enrollment_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Attendance
-- ---------------------------------------------------------------------
CREATE TABLE attendance (
  enrollment_id BIGINT UNSIGNED NOT NULL,
  att_date      DATE NOT NULL,
  status        ENUM('P','A','L','H') NOT NULL,            -- present, absent, leave, holiday
  PRIMARY KEY (enrollment_id, att_date),
  FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
