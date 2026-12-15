-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 07, 2025 at 01:57 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `internconnect_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `resume_file` varchar(255) DEFAULT NULL,
  `date_applied` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `slots_available` int(11) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `reviewer` varchar(100) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `date_submitted` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journals`
--

CREATE TABLE `journals` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `entry_date` date DEFAULT NULL,
  `content` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `filename` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `program` varchar(100) DEFAULT NULL,
  `otp_code` char(6) DEFAULT NULL,
  `otp_expiration` datetime DEFAULT NULL,
  `role` enum('student','coordinator') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `journals`
--
ALTER TABLE `journals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journals`
--
ALTER TABLE `journals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `journals`
--
ALTER TABLE `journals`
  ADD CONSTRAINT `journals_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- Apply once after 001 on databases created with the original seven tables.
ALTER TABLE users ADD profile_complete BOOLEAN DEFAULT FALSE;
ALTER TABLE companies ADD deadline DATE, ADD logo VARCHAR(255),
 ADD location VARCHAR(200) DEFAULT '', ADD specialization VARCHAR(100) DEFAULT '',
 MODIFY status VARCHAR(32) DEFAULT 'active';
UPDATE companies SET specialization=industry;
ALTER TABLE announcements ADD content TEXT, ADD posted_by INT, ADD is_pinned BOOLEAN DEFAULT FALSE,
 ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP, ADD updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
UPDATE announcements SET content=message, created_at=posted_at, updated_at=posted_at;
ALTER TABLE resources ADD file_path VARCHAR(512), ADD file_type VARCHAR(100),
 ADD access_level VARCHAR(30) DEFAULT 'all', ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP;
UPDATE resources SET file_path=filename, created_at=uploaded_at;
CREATE TABLE positions (
 id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, title VARCHAR(160) NOT NULL,
 description TEXT, status VARCHAR(24) DEFAULT 'active',
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
);
INSERT INTO positions(company_id,title,description)
 SELECT id, CONCAT(COALESCE(industry,'General'),' internship'),description FROM companies;
ALTER TABLE applications MODIFY status VARCHAR(40) DEFAULT 'Application Sent',
 ADD applied_date DATETIME DEFAULT CURRENT_TIMESTAMP, ADD position_id INT,
 ADD interview_date DATETIME, ADD start_date DATE, ADD end_date DATE, ADD notes TEXT, ADD review_notes TEXT;
UPDATE applications a JOIN positions p ON a.company_id=p.company_id
 SET a.position_id=p.id, a.applied_date=COALESCE(a.date_applied,CURRENT_TIMESTAMP),
 a.status=CASE a.status WHEN 'pending' THEN 'Application Sent' WHEN 'approved' THEN 'Accepted' ELSE 'Rejected' END;
CREATE TABLE bookmarks (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, company_id INT NOT NULL,
 created_at DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(user_id,company_id),
 FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
);
CREATE TABLE company_skills (
 company_id INT NOT NULL, skill_name VARCHAR(120) NOT NULL, PRIMARY KEY(company_id,skill_name),
 FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
);
CREATE TABLE student_profiles (
 user_id INT PRIMARY KEY, student_id VARCHAR(64), full_name VARCHAR(200), contact_number VARCHAR(64),
 address TEXT, course VARCHAR(160), year_level VARCHAR(50), program VARCHAR(100),
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE documents (
 id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL, document_type VARCHAR(80) NOT NULL,
 file_path VARCHAR(512), upload_date DATETIME DEFAULT CURRENT_TIMESTAMP, UNIQUE(student_id,document_type),
 FOREIGN KEY(student_id) REFERENCES users(id)
);
CREATE TABLE application_documents (
 id INT AUTO_INCREMENT PRIMARY KEY, application_id INT NOT NULL, document_type VARCHAR(80),
 file_path VARCHAR(512), uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(application_id) REFERENCES applications(id) ON DELETE CASCADE
);
CREATE TABLE journal_entries (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(255), start_date DATE,
 end_date DATE, content TEXT, status VARCHAR(32) DEFAULT 'draft', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 submitted_at DATETIME, FOREIGN KEY(user_id) REFERENCES users(id)
);
INSERT INTO journal_entries(user_id,title,start_date,end_date,content,status,submitted_at)
 SELECT student_id,'Journal entry',entry_date,entry_date,content,'submitted',entry_date FROM journals WHERE student_id IS NOT NULL;
CREATE TABLE journal_attachments (
 id INT AUTO_INCREMENT PRIMARY KEY, entry_id INT NOT NULL, file_name VARCHAR(255),
 file_path VARCHAR(512), uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE
);
ALTER TABLE feedback ADD company_id INT, ADD positive_comments TEXT, ADD improvement_comments TEXT,
 ADD would_recommend VARCHAR(32), ADD is_anonymous BOOLEAN, ADD status VARCHAR(32) DEFAULT 'submitted',
 ADD created_at DATETIME DEFAULT CURRENT_TIMESTAMP;
UPDATE feedback SET positive_comments=comments, created_at=COALESCE(date_submitted,CURRENT_TIMESTAMP);
CREATE TABLE issues (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, company_id INT, subject VARCHAR(255),
 description TEXT, priority VARCHAR(32), discussed_with_supervisor VARCHAR(32), is_confidential BOOLEAN,
 status VARCHAR(32) DEFAULT 'open', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id)
);
CREATE TABLE coordinator_reports (
 report_id INT AUTO_INCREMENT PRIMARY KEY, coordinator_id INT NOT NULL, title VARCHAR(255),
 report_type VARCHAR(80), report_content TEXT, deadline_date DATE, status VARCHAR(40),
 submission_date DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(coordinator_id) REFERENCES users(id)
);
CREATE TABLE report_attachments (
 id INT AUTO_INCREMENT PRIMARY KEY, report_id INT NOT NULL, file_name VARCHAR(255),
 file_path VARCHAR(512), file_type VARCHAR(160), file_size INT,
 FOREIGN KEY(report_id) REFERENCES coordinator_reports(report_id) ON DELETE CASCADE
);
ALTER TABLE journal_entries ADD hours DECIMAL(7,2) NOT NULL DEFAULT 0;
