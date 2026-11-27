-- ====================================================================
-- Database: student_club_management
-- Student Club Management System
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `student_club_management` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `student_club_management`;

-- --------------------------------------------------------------------
-- Table structure for table `students`
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `event_registrations`;
DROP TABLE IF EXISTS `club_members`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `clubs`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `students`;

CREATE TABLE `students` (
  `student_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_name` VARCHAR(100) NOT NULL,
  `register_number` VARCHAR(50) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `year_of_study` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `idx_register_number` (`register_number`),
  UNIQUE KEY `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- Table structure for table `admins`
-- --------------------------------------------------------------------
CREATE TABLE `admins` (
  `admin_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `idx_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- Table structure for table `clubs`
-- --------------------------------------------------------------------
CREATE TABLE `clubs` (
  `club_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `club_name` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `objectives` TEXT DEFAULT NULL,
  `activities` TEXT DEFAULT NULL,
  `meeting_info` VARCHAR(255) DEFAULT 'Every Wednesday at 4:30 PM, Student Activity Center',
  `faculty_coordinator` VARCHAR(100) NOT NULL,
  `contact_email` VARCHAR(100) NOT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`club_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- Table structure for table `events`
-- --------------------------------------------------------------------
CREATE TABLE `events` (
  `event_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `club_id` INT UNSIGNED NOT NULL,
  `event_name` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `event_date` DATE NOT NULL,
  `event_time` TIME NOT NULL,
  `venue` VARCHAR(150) NOT NULL,
  `registration_deadline` DATETIME NOT NULL,
  `category` VARCHAR(50) DEFAULT 'General',
  `image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`),
  KEY `fk_events_club` (`club_id`),
  CONSTRAINT `fk_events_club` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`club_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- Table structure for table `club_members`
-- --------------------------------------------------------------------
CREATE TABLE `club_members` (
  `membership_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `club_id` INT UNSIGNED NOT NULL,
  `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`membership_id`),
  UNIQUE KEY `unique_student_club` (`student_id`, `club_id`),
  KEY `fk_members_club` (`club_id`),
  CONSTRAINT `fk_members_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_members_club` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`club_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- Table structure for table `event_registrations`
-- --------------------------------------------------------------------
CREATE TABLE `event_registrations` (
  `registration_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `event_id` INT UNSIGNED NOT NULL,
  `registration_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` VARCHAR(50) NOT NULL DEFAULT 'Registered',
  PRIMARY KEY (`registration_id`),
  UNIQUE KEY `unique_student_event` (`student_id`, `event_id`),
  KEY `fk_registrations_event` (`event_id`),
  CONSTRAINT `fk_registrations_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_registrations_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- Sample Data Insertions
-- Default Passwords:
-- Admin:   Admin@123   (Hash: $2y$10$2tDwqk8tBGVph4rLzFk.deJpemhSvlZ6KjOBqN6LSHSydiSJeNDpK)
-- Student: Student@123 (Hash: $2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve)
-- ====================================================================

-- 1. Insert Administrator
INSERT INTO `admins` (`admin_id`, `admin_name`, `email`, `password`, `created_at`) VALUES
(1, 'System Administrator', 'admin@college.edu', '$2y$10$2tDwqk8tBGVph4rLzFk.deJpemhSvlZ6KjOBqN6LSHSydiSJeNDpK', NOW());

-- 2. Insert Sample Students (5 students)
INSERT INTO `students` (`student_id`, `student_name`, `register_number`, `department`, `year_of_study`, `email`, `phone`, `password`, `created_at`) VALUES
(1, 'Alex Johnson', 'CS2024001', 'Computer Science and Engineering', '3rd Year', 'alex@college.edu', '9876543210', '$2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve', NOW()),
(2, 'Priya Sharma', 'IT2024045', 'Information Technology', '2nd Year', 'priya@college.edu', '9876543211', '$2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve', NOW()),
(3, 'Michael Brown', 'ME2023012', 'Mechanical Engineering', '4th Year', 'michael@college.edu', '9876543212', '$2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve', NOW()),
(4, 'Sophia Martinez', 'EC2024088', 'Electronics and Communication', '2nd Year', 'sophia@college.edu', '9876543213', '$2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve', NOW()),
(5, 'Daniel Lee', 'CS2025019', 'Computer Science and Engineering', '1st Year', 'daniel@college.edu', '9876543214', '$2y$10$bzDsha.xrgSNOFRMugyEeeoKLat95yf6fafDupZvWbtb5F5dbsxve', NOW());

-- 3. Insert Sample Clubs (5 clubs)
INSERT INTO `clubs` (`club_id`, `club_name`, `category`, `description`, `objectives`, `activities`, `meeting_info`, `faculty_coordinator`, `contact_email`, `logo`, `created_at`) VALUES
(1, 'Coding & Open Source Club', 'Technical', 
 'The premier tech society empowering students in software craftsmanship, competitive programming, web development, and open-source contributions.',
 'To foster algorithmic thinking, guide members through modern full-stack frameworks, promote open-source collaboration, and prepare students for technical interviews and hackathons.',
 'Weekly coding sprints, Git & GitHub bootcamps, competitive programming contests, open-source project mentorship, and hackathon training.',
 'Every Wednesday, 4:30 PM - 6:00 PM at Computer Lab 3',
 'Dr. Robert Sharma', 'codingclub@college.edu', 'coding-club.svg', NOW()),

(2, 'Robotics & IoT Innovation Club', 'Technical', 
 'A hands-on engineering community dedicated to robotics, microcontrollers, embedded systems, drone technology, and automated IoT hardware prototyping.',
 'To provide practical hardware exposure, teach microcontroller programming (Arduino, ESP32, Raspberry Pi), and represent the college in national robotics competitions.',
 'Sensor integration workshops, 3D printing demos, autonomous robot construction, line-follower battles, and IoT smart campus projects.',
 'Every Tuesday, 4:00 PM - 5:30 PM at Innovation & Mechatronics Lab',
 'Dr. Maya Patel', 'robotics@college.edu', 'robotics-club.svg', NOW()),

(3, 'Campus Cultural & Music Society', 'Cultural', 
 'The vibrant artistic heartbeat of the campus celebrating diversity through acoustic music, drama, vocal performance, and traditional and contemporary arts.',
 'To cultivate creative talents, organize inter-collegiate cultural festivals, provide stage performance opportunities, and promote campus camaraderie.',
 'Acoustic jam sessions, street theatre (Nukkad Natak), classical and rock band rehearsals, annual talent auditions, and festive cultural celebrations.',
 'Every Thursday, 5:00 PM - 7:00 PM at College Open Auditorium',
 'Prof. Sarah Jenkins', 'cultural@college.edu', 'cultural-club.svg', NOW()),

(4, 'Shutterbugs Photography & Media Club', 'Arts', 
 'A creative collective of visual storytellers, cinematographers, digital photographers, and photojournalists documenting campus memories.',
 'To teach photographic fundamentals, composition, digital post-processing, video editing, and manage official campus media coverage.',
 'Campus photowalks, portrait lighting workshops, Lightroom and Photoshop masterclasses, annual photo gallery exhibitions, and media coverage.',
 'Every Friday, 4:30 PM - 6:00 PM at Media Arts Room 204',
 'Prof. David Miller', 'photography@college.edu', 'photography-club.svg', NOW()),

(5, 'Titan Sports & Athletics Club', 'Sports', 
 'Promoting physical wellness, competitive sportsmanship, and teamwork through football, basketball, badminton, cricket, and athletic tournaments.',
 'To encourage physical fitness, organize intra-college athletic leagues, nurture student athletes, and prepare teams for state and national collegiate meets.',
 'Daily morning conditioning drills, intra-branch leagues, fitness bootcamps, referee certification clinics, and annual college sports gala.',
 'Every Monday & Saturday, 6:00 AM - 8:00 AM at Campus Sports Arena',
 'Coach Marcus Vance', 'sports@college.edu', 'sports-club.svg', NOW());

-- 4. Insert Sample Events (5 events)
INSERT INTO `events` (`event_id`, `club_id`, `event_name`, `description`, `event_date`, `event_time`, `venue`, `registration_deadline`, `category`, `image`, `created_at`) VALUES
(1, 1, 'HackSprint 2026: 24-Hour Campus Hackathon', 
 'Assemble your team of 2-4 and build groundbreaking solutions in AI, Web3, or Sustainable Tech. Mentorship from industry veterans and cash prizes over $2,000!', 
 DATE_ADD(CURDATE(), INTERVAL 14 DAY), '09:00:00', 'Central Auditorium & Tech Labs', DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'Technical', 'hacksprint.svg', NOW()),

(2, 2, 'RoboWars: Autonomous Arena Battles', 
 'Witness high-voltage robot warfare! Teams design custom combat bots to battle in a reinforced obstacle arena. Special beginner line-follower challenge included.', 
 DATE_ADD(CURDATE(), INTERVAL 20 DAY), '10:30:00', 'Indoor Sports Complex', DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'Technical', 'robowars.svg', NOW()),

(3, 3, 'Symphony Fest: Annual College Music Night', 
 'An electrifying evening featuring the best student bands, solo acoustic acts, choir performances, and a guest headliner DJ set under the stars.', 
 DATE_ADD(CURDATE(), INTERVAL 25 DAY), '18:00:00', 'College Amphitheater', DATE_ADD(CURDATE(), INTERVAL 23 DAY), 'Cultural', 'symphony.svg', NOW()),

(4, 4, 'Lens & Light: Campus Photo Walk & Exhibition', 
 'Explore hidden architectural angles and Golden Hour lighting across campus with guided mentorship, followed by a peer-reviewed gallery exhibition.', 
 DATE_ADD(CURDATE(), INTERVAL 10 DAY), '16:00:00', 'Campus Main Quadrangle', DATE_ADD(CURDATE(), INTERVAL 8 DAY), 'Arts', 'photowalk.svg', NOW()),

(5, 5, 'Inter-Department Futsal Championship', 
 'Fast-paced 5-a-side football tournament featuring knockouts, group stages, and the crowning of the campus champion department. Refreshments provided.', 
 DATE_ADD(CURDATE(), INTERVAL 7 DAY), '15:30:00', 'Campus Turf Field', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'Sports', 'futsal.svg', NOW());

-- 5. Insert Sample Memberships
INSERT INTO `club_members` (`membership_id`, `student_id`, `club_id`, `joined_at`) VALUES
(1, 1, 1, NOW()),
(2, 1, 2, NOW()),
(3, 2, 1, NOW()),
(4, 2, 3, NOW()),
(5, 3, 2, NOW()),
(6, 3, 5, NOW()),
(7, 4, 3, NOW()),
(8, 4, 4, NOW()),
(9, 5, 1, NOW()),
(10, 5, 5, NOW());

-- 6. Insert Sample Event Registrations
INSERT INTO `event_registrations` (`registration_id`, `student_id`, `event_id`, `registration_date`, `status`) VALUES
(1, 1, 1, NOW(), 'Confirmed'),
(2, 1, 2, NOW(), 'Confirmed'),
(3, 2, 1, NOW(), 'Registered'),
(4, 2, 3, NOW(), 'Confirmed'),
(5, 3, 2, NOW(), 'Registered'),
(6, 3, 5, NOW(), 'Confirmed'),
(7, 4, 3, NOW(), 'Registered'),
(8, 4, 4, NOW(), 'Confirmed'),
(9, 5, 1, NOW(), 'Registered'),
(10, 5, 5, NOW(), 'Confirmed');
