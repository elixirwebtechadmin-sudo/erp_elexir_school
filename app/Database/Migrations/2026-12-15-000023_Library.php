<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Library: books (title) with copies (one accession number each), issue / return with due dates and fines,
 * library settings per school, and e-books (PDF + cover made from page 1).
 */
class Library extends Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE library_settings (
            school_id INT UNSIGNED NOT NULL PRIMARY KEY,
            loan_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
            fine_per_day DECIMAL(8,2) NOT NULL DEFAULT 1.00,
            max_student TINYINT UNSIGNED NOT NULL DEFAULT 2,
            max_staff TINYINT UNSIGNED NOT NULL DEFAULT 5,
            acc_prefix VARCHAR(10) NOT NULL DEFAULT '',
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_libset_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE library_books (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            title VARCHAR(200) NOT NULL,
            author VARCHAR(150) NULL,
            isbn VARCHAR(20) NULL,
            publisher VARCHAR(120) NULL,
            edition VARCHAR(40) NULL,
            pub_year SMALLINT UNSIGNED NULL,
            category VARCHAR(60) NULL,
            language VARCHAR(30) NULL,
            subject_id INT UNSIGNED NULL,
            class_name VARCHAR(30) NULL,
            rack VARCHAR(30) NULL,
            price DECIMAL(10,2) NULL,
            pages SMALLINT UNSIGNED NULL,
            note VARCHAR(255) NULL,
            created_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_school_title (school_id, title),
            KEY ix_isbn (school_id, isbn),
            CONSTRAINT fk_lb_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_lb_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE library_copies (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            book_id INT UNSIGNED NOT NULL,
            accession_no VARCHAR(30) NOT NULL,
            status ENUM('Available','Issued','Lost','Damaged','Withdrawn') NOT NULL DEFAULT 'Available',
            note VARCHAR(150) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_acc (school_id, accession_no),
            KEY ix_book (book_id, status),
            CONSTRAINT fk_lc_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_lc_book FOREIGN KEY (book_id) REFERENCES library_books(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE library_issues (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            copy_id INT UNSIGNED NOT NULL,
            book_id INT UNSIGNED NOT NULL,
            member_type ENUM('student','staff') NOT NULL,
            enrollment_id BIGINT UNSIGNED NULL,
            student_id BIGINT UNSIGNED NULL,
            staff_user_id INT UNSIGNED NULL,
            issued_on DATE NOT NULL,
            due_on DATE NOT NULL,
            returned_on DATE NULL,
            return_condition ENUM('Good','Damaged','Lost') NULL,
            fine DECIMAL(10,2) NOT NULL DEFAULT 0,
            fine_waived DECIMAL(10,2) NOT NULL DEFAULT 0,
            issue_note VARCHAR(150) NULL,
            return_note VARCHAR(150) NULL,
            issued_by INT UNSIGNED NULL,
            returned_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            open_copy INT UNSIGNED AS (IF(returned_on IS NULL, copy_id, NULL)) PERSISTENT,
            UNIQUE KEY uq_open_copy (open_copy),
            KEY ix_school_open (school_id, returned_on, due_on),
            KEY ix_student (student_id, returned_on),
            KEY ix_staff (staff_user_id, returned_on),
            CONSTRAINT fk_li_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_li_copy FOREIGN KEY (copy_id) REFERENCES library_copies(id) ON DELETE CASCADE,
            CONSTRAINT fk_li_book FOREIGN KEY (book_id) REFERENCES library_books(id) ON DELETE CASCADE,
            CONSTRAINT fk_li_enr FOREIGN KEY (enrollment_id) REFERENCES student_enrollments(id) ON DELETE SET NULL,
            CONSTRAINT fk_li_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_li_staff FOREIGN KEY (staff_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE library_ebooks (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            school_id INT UNSIGNED NOT NULL,
            title VARCHAR(200) NOT NULL,
            author VARCHAR(150) NULL,
            category VARCHAR(60) NULL,
            subject_id INT UNSIGNED NULL,
            description VARCHAR(500) NULL,
            audience ENUM('all','classes','staff') NOT NULL DEFAULT 'all',
            class_ids VARCHAR(255) NULL,
            file_path VARCHAR(255) NOT NULL,
            file_name VARCHAR(150) NOT NULL,
            file_size INT UNSIGNED NOT NULL,
            cover_path VARCHAR(255) NULL,
            pages SMALLINT UNSIGNED NULL,
            allow_download TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('Active','Hidden') NOT NULL DEFAULT 'Active',
            views INT UNSIGNED NOT NULL DEFAULT 0,
            uploaded_by INT UNSIGNED NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_school (school_id, status),
            CONSTRAINT fk_le_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
            CONSTRAINT fk_le_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down()
    {
        foreach (['library_ebooks', 'library_issues', 'library_copies', 'library_books', 'library_settings'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
