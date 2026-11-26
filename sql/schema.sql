-- ==========================================================================
-- CBT System — database schema and demo seed data
-- Import into MySQL 8 (phpMyAdmin → Import, or: mysql -u root < sql/schema.sql)
-- Dates for exams are relative to the moment of import, so the demo always
-- has two open exams and one finished exam.
-- ==========================================================================

CREATE DATABASE IF NOT EXISTS cbt_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cbt_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS question_order;
DROP TABLE IF EXISTS responses;
DROP TABLE IF EXISTS exam_attempts;
DROP TABLE IF EXISTS examinations;
DROP TABLE IF EXISTS questions;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','examiner','candidate') NOT NULL DEFAULT 'candidate',
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_subjects_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  question_text TEXT NOT NULL,
  option_a VARCHAR(500) NOT NULL,
  option_b VARCHAR(500) NOT NULL,
  option_c VARCHAR(500) NOT NULL,
  option_d VARCHAR(500) NOT NULL,
  correct_answer ENUM('A','B','C','D') NOT NULL,
  difficulty ENUM('easy','medium','hard') DEFAULT 'medium',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_questions_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
  CONSTRAINT fk_questions_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_questions_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE examinations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  subject_id INT NOT NULL,
  num_questions INT NOT NULL,
  duration_minutes INT NOT NULL,
  start_datetime DATETIME NOT NULL,
  end_datetime DATETIME NOT NULL,
  status ENUM('active','inactive') DEFAULT 'active',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_exams_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT,
  CONSTRAINT fk_exams_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exam_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  exam_id INT NOT NULL,
  candidate_id INT NOT NULL,
  started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  submitted_at TIMESTAMP NULL DEFAULT NULL,
  is_submitted TINYINT(1) DEFAULT 0,
  score INT NULL,
  total_questions INT NOT NULL,
  percentage DECIMAL(5,2) NULL,
  UNIQUE KEY uq_attempt (exam_id, candidate_id),
  CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id) REFERENCES examinations(id) ON DELETE CASCADE,
  CONSTRAINT fk_attempts_user FOREIGN KEY (candidate_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  selected_answer ENUM('A','B','C','D') NULL,
  is_correct TINYINT(1) NULL,
  UNIQUE KEY uq_response (attempt_id, question_id),
  CONSTRAINT fk_responses_attempt FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
  CONSTRAINT fk_responses_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE question_order (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  display_order INT NOT NULL,
  UNIQUE KEY uq_order (attempt_id, display_order),
  UNIQUE KEY uq_order_q (attempt_id, question_id),
  CONSTRAINT fk_order_attempt FOREIGN KEY (attempt_id) REFERENCES exam_attempts(id) ON DELETE CASCADE,
  CONSTRAINT fk_order_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------------
-- Seed: users (passwords are bcrypt hashes)
--   admin / admin123 · examiner1, examiner2 / exam123 · student1–5 / student123
-- --------------------------------------------------------------------------
INSERT INTO users (id, full_name, username, email, password, role) VALUES
  (1, 'System Administrator', 'admin', 'admin@cbt.edu.ng', '$2y$12$80oVPBoScY.Uxdcp08.b3OL2tCUapX7a6cLQB10b1HEhNOMEypFWW', 'admin'),
  (2, 'Dr. Adebayo Okonkwo', 'examiner1', 'a.okonkwo@cbt.edu.ng', '$2y$12$/kuvmJBPEHR6iAsco4fIXulvfcDlxTAuXL2a/k.7Ub1Ey63R4.ueO', 'examiner'),
  (3, 'Dr. Fatima Bello', 'examiner2', 'f.bello@cbt.edu.ng', '$2y$12$Ey/lS5OtPCSNr66PlFXzkuJ6EIRWqlh7L80kSOf/lceEY741WkYLS', 'examiner'),
  (4, 'Chinedu Eze', 'student1', 'chinedu.eze@student.cbt.edu.ng', '$2y$12$EC9I5HePQm7FgqUh9C1BLuy7yIl1kxsW.anL2dp3mSgOlNd32tV.O', 'candidate'),
  (5, 'Aisha Mohammed', 'student2', 'aisha.mohammed@student.cbt.edu.ng', '$2y$12$8nsBXsyRNVXa4JeSYlSKfe2mxq/WJrjbPlC6Tv3HDL2BE8MPsjp1a', 'candidate'),
  (6, 'Tunde Adeyemi', 'student3', 'tunde.adeyemi@student.cbt.edu.ng', '$2y$12$/N6SUFO2esQcRdz3/1PhseI23ob6ILp0m5H.vutyt9biPU8uzc/su', 'candidate'),
  (7, 'Ngozi Okafor', 'student4', 'ngozi.okafor@student.cbt.edu.ng', '$2y$12$bsAjzMSVPpgy88Yxw9VR4eBg0fKkw/80yn3GShgimKgoBpjCphKLS', 'candidate'),
  (8, 'Emeka Nwosu', 'student5', 'emeka.nwosu@student.cbt.edu.ng', '$2y$12$FDEWLk0LZMqKvRFi/auYLuLZ/whZxdxoE6.TJ1MY1/OLRMzILGdL6', 'candidate');

-- Seed: subjects
INSERT INTO subjects (id, code, name, created_by) VALUES
  (1, 'CSC101', 'Introduction to Computer Science', 1),
  (2, 'CSC201', 'Data Structures and Algorithms', 1),
  (3, 'CSC301', 'Software Engineering', 1),
  (4, 'CSC401', 'Database Management Systems', 1);

-- Seed: question bank (15 per subject)
INSERT INTO questions (id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, created_by) VALUES
  (1, 1, 'What does CPU stand for?', 'Central Processing Unit', 'Central Program Utility', 'Computer Personal Unit', 'Control Processing Unit', 'A', 'easy', 2),
  (2, 1, 'Which of the following is an input device?', 'Monitor', 'Printer', 'Keyboard', 'Speaker', 'C', 'easy', 2),
  (3, 1, 'How many bits make up one byte?', '4', '8', '16', '32', 'B', 'easy', 2),
  (4, 1, 'What is the binary representation of the decimal number 10?', '1010', '1001', '1100', '0110', 'A', 'easy', 2),
  (5, 1, 'Which type of memory is volatile and loses its contents when power is switched off?', 'ROM', 'Hard disk', 'RAM', 'Flash memory', 'C', 'easy', 2),
  (6, 1, 'Which of the following is an example of system software?', 'Microsoft Word', 'Operating system', 'Web browser', 'Spreadsheet', 'B', 'easy', 2),
  (7, 1, 'What is the hexadecimal equivalent of the binary number 11111111?', 'EE', 'FF', 'F0', '1F', 'B', 'medium', 2),
  (8, 1, 'Which logic gate outputs 1 only when all of its inputs are 1?', 'OR', 'XOR', 'NAND', 'AND', 'D', 'medium', 2),
  (9, 1, 'What does the acronym "ALU" refer to in computer architecture?', 'Arithmetic Logic Unit', 'Advanced Logic Utility', 'Array Load Unit', 'Automatic Logic Update', 'A', 'medium', 2),
  (10, 1, 'Which language is translated into machine code line by line at run time?', 'Compiled language', 'Assembly language', 'Interpreted language', 'Machine language', 'C', 'medium', 2),
  (11, 1, 'In the von Neumann architecture, programs and data are stored in:', 'Separate memories', 'The same memory', 'Only the CPU registers', 'Secondary storage only', 'B', 'medium', 2),
  (12, 1, 'What is the two''s complement 8-bit representation of -5?', '11111011', '10000101', '11111010', '00000101', 'A', 'hard', 2),
  (13, 1, 'Which of the following best describes an algorithm?', 'A programming language', 'A finite sequence of well-defined steps that solves a problem', 'A hardware component', 'A type of computer virus', 'B', 'easy', 2),
  (14, 1, 'Which number system has a base of 8?', 'Binary', 'Decimal', 'Octal', 'Hexadecimal', 'C', 'easy', 2),
  (15, 1, 'Cache memory is placed between the CPU and main memory primarily to:', 'Increase storage capacity', 'Reduce average memory access time', 'Store the operating system permanently', 'Back up data', 'B', 'hard', 2),
  (16, 2, 'Which data structure follows the Last In, First Out (LIFO) principle?', 'Queue', 'Stack', 'Linked list', 'Tree', 'B', 'easy', 2),
  (17, 2, 'Which data structure follows the First In, First Out (FIFO) principle?', 'Stack', 'Heap', 'Queue', 'Graph', 'C', 'easy', 2),
  (18, 2, 'What is the time complexity of binary search on a sorted array of n elements?', 'O(n)', 'O(n log n)', 'O(log n)', 'O(1)', 'C', 'easy', 2),
  (19, 2, 'What is the worst-case time complexity of quicksort?', 'O(n log n)', 'O(n²)', 'O(n)', 'O(log n)', 'B', 'medium', 2),
  (20, 2, 'Which traversal of a binary search tree visits nodes in ascending order?', 'Pre-order', 'Post-order', 'In-order', 'Level-order', 'C', 'medium', 2),
  (21, 2, 'In a singly linked list, what is the time complexity of inserting a node at the head?', 'O(1)', 'O(n)', 'O(log n)', 'O(n²)', 'A', 'easy', 2),
  (22, 2, 'Which algorithm is used to find the shortest path from a single source in a graph with non-negative edge weights?', 'Kruskal''s algorithm', 'Prim''s algorithm', 'Dijkstra''s algorithm', 'Depth-first search', 'C', 'medium', 2),
  (23, 2, 'What is the maximum number of nodes in a binary tree of height h (root at height 0)?', '2^h', '2^(h+1) - 1', 'h²', '2h + 1', 'B', 'hard', 2),
  (24, 2, 'Which sorting algorithm is stable and has a guaranteed O(n log n) running time?', 'Quicksort', 'Heap sort', 'Merge sort', 'Selection sort', 'C', 'medium', 2),
  (25, 2, 'A hash table resolves collisions by storing colliding keys in a list at the same slot. This technique is called:', 'Linear probing', 'Separate chaining', 'Double hashing', 'Rehashing', 'B', 'medium', 2),
  (26, 2, 'Which data structure is most suitable for implementing a priority queue efficiently?', 'Array', 'Stack', 'Binary heap', 'Singly linked list', 'C', 'medium', 2),
  (27, 2, 'Breadth-first search on a graph is typically implemented with which auxiliary structure?', 'Stack', 'Queue', 'Heap', 'Hash set only', 'B', 'easy', 2),
  (28, 2, 'What is the time complexity of building a binary heap from n unsorted elements using the bottom-up method?', 'O(n)', 'O(n log n)', 'O(log n)', 'O(n²)', 'A', 'hard', 2),
  (29, 2, 'An AVL tree maintains balance by ensuring the height difference between left and right subtrees of every node is at most:', '0', '1', '2', 'log n', 'B', 'hard', 2),
  (30, 2, 'Which of the following problems is typically solved using dynamic programming?', 'Binary search', 'Longest common subsequence', 'Linear search', 'Stack reversal', 'B', 'hard', 2),
  (31, 3, 'Which software development model proceeds through phases in a strict linear sequence?', 'Agile', 'Spiral', 'Waterfall', 'Scrum', 'C', 'easy', 3),
  (32, 3, 'In Scrum, a fixed-length iteration of work is called a:', 'Milestone', 'Sprint', 'Release', 'Epic', 'B', 'easy', 3),
  (33, 3, 'Which document captures what a system should do, without describing how?', 'Design specification', 'Software requirements specification', 'Test plan', 'User manual', 'B', 'easy', 3),
  (34, 3, 'Testing individual functions or methods in isolation is called:', 'Integration testing', 'System testing', 'Unit testing', 'Acceptance testing', 'C', 'easy', 3),
  (35, 3, 'Which UML diagram shows the interactions between objects ordered in time?', 'Class diagram', 'Sequence diagram', 'Use case diagram', 'Component diagram', 'B', 'medium', 3),
  (36, 3, '"A class should have only one reason to change" describes which SOLID principle?', 'Open/Closed Principle', 'Liskov Substitution Principle', 'Single Responsibility Principle', 'Dependency Inversion Principle', 'C', 'medium', 3),
  (37, 3, 'Which design pattern ensures a class has only one instance and provides a global access point to it?', 'Factory', 'Observer', 'Singleton', 'Adapter', 'C', 'easy', 3),
  (38, 3, 'Coupling and cohesion in a well-designed module should ideally be:', 'High coupling, high cohesion', 'Low coupling, high cohesion', 'High coupling, low cohesion', 'Low coupling, low cohesion', 'B', 'medium', 3),
  (39, 3, 'Which risk-driven process model combines iterative development with systematic risk analysis?', 'Waterfall model', 'V-model', 'Spiral model', 'Big Bang model', 'C', 'medium', 3),
  (40, 3, 'Re-running previously passed tests after a change to make sure nothing broke is known as:', 'Smoke testing', 'Regression testing', 'Stress testing', 'Alpha testing', 'B', 'medium', 3),
  (41, 3, 'In the COCOMO model, effort is primarily estimated from:', 'Number of developers', 'Thousands of delivered lines of code (KLOC)', 'Number of test cases', 'Project budget', 'B', 'hard', 3),
  (42, 3, 'Which testing technique designs test cases from the internal structure of the code?', 'Black-box testing', 'White-box testing', 'Usability testing', 'Beta testing', 'B', 'medium', 3),
  (43, 3, 'Cyclomatic complexity of a program''s control-flow graph is calculated as:', 'E - N + 2P', 'N - E + 2P', 'E + N - 2P', 'E × N / P', 'A', 'hard', 3),
  (44, 3, 'Which version control operation combines changes from one branch into another?', 'Clone', 'Commit', 'Merge', 'Fork', 'C', 'easy', 3),
  (45, 3, 'The Observer pattern is best suited to which situation?', 'Creating objects without specifying exact classes', 'Notifying dependent objects automatically when a subject''s state changes', 'Converting one interface into another', 'Ensuring only one instance exists', 'B', 'hard', 3),
  (46, 4, 'Which SQL statement is used to retrieve data from a database?', 'GET', 'SELECT', 'EXTRACT', 'FETCH', 'B', 'easy', 3),
  (47, 4, 'A column (or set of columns) that uniquely identifies each row in a table is called a:', 'Foreign key', 'Primary key', 'Index', 'Candidate view', 'B', 'easy', 3),
  (48, 4, 'Which SQL clause is used to filter groups after aggregation?', 'WHERE', 'ORDER BY', 'HAVING', 'GROUP BY', 'C', 'medium', 3),
  (49, 4, 'A foreign key is used to:', 'Speed up all queries', 'Enforce referential integrity between tables', 'Encrypt sensitive columns', 'Store duplicate data', 'B', 'easy', 3),
  (50, 4, 'Which normal form eliminates partial dependencies on a composite primary key?', 'First Normal Form', 'Second Normal Form', 'Third Normal Form', 'Boyce-Codd Normal Form', 'B', 'medium', 3),
  (51, 4, 'In the ACID properties of transactions, the "I" stands for:', 'Integrity', 'Isolation', 'Indexing', 'Independence', 'B', 'easy', 3),
  (52, 4, 'Which type of JOIN returns all rows from the left table and matching rows from the right table?', 'INNER JOIN', 'RIGHT JOIN', 'LEFT JOIN', 'CROSS JOIN', 'C', 'easy', 3),
  (53, 4, 'Which SQL command removes a table and its structure completely from the database?', 'DELETE', 'TRUNCATE', 'DROP TABLE', 'REMOVE', 'C', 'medium', 3),
  (54, 4, 'A relation is in Third Normal Form if it is in 2NF and has no:', 'Repeating groups', 'Transitive dependencies on the primary key', 'Composite keys', 'NULL values', 'B', 'hard', 3),
  (55, 4, 'Which of the following is a DDL (Data Definition Language) command?', 'INSERT', 'UPDATE', 'CREATE', 'SELECT', 'C', 'easy', 3),
  (56, 4, 'In an Entity-Relationship diagram, a many-to-many relationship is typically implemented in a relational database using:', 'A single foreign key', 'A junction (associative) table', 'A primary key only', 'A view', 'B', 'medium', 3),
  (57, 4, 'Which concurrency problem occurs when a transaction reads data written by another uncommitted transaction?', 'Lost update', 'Dirty read', 'Phantom read', 'Deadlock', 'B', 'hard', 3),
  (58, 4, 'Which index structure is most commonly used by relational databases for range queries?', 'Hash index', 'B+ tree', 'Bitmap only', 'Linked list', 'B', 'hard', 3),
  (59, 4, 'What does the SQL aggregate function COUNT(*) return?', 'The sum of a column', 'The number of rows', 'The average value', 'The largest value', 'B', 'easy', 3),
  (60, 4, 'Two-phase locking (2PL) guarantees which property of transaction schedules?', 'Deadlock freedom', 'Conflict serializability', 'Durability', 'Atomic commits only', 'B', 'hard', 3);

-- Seed: examinations (dates relative to import time)
INSERT INTO examinations (id, title, subject_id, num_questions, duration_minutes, start_datetime, end_datetime, status, created_by) VALUES
  (1, 'CSC101 First Continuous Assessment', 1, 10, 15, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), 'active', 2),
  (2, 'CSC201 Mid-Semester Test', 2, 10, 20, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 14 DAY), 'active', 2),
  (3, 'CSC301 Software Engineering Quiz', 3, 12, 25, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_ADD(NOW(), INTERVAL 21 DAY), 'active', 3);

-- Seed: completed results for exam 1 (all five candidates)
INSERT INTO exam_attempts (id, exam_id, candidate_id, started_at, submitted_at, is_submitted, score, total_questions, percentage) VALUES
  (1, 1, 4, DATE_SUB(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 67 MINUTE), DATE_ADD(DATE_SUB(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 67 MINUTE), INTERVAL 11 MINUTE), 1, 8, 10, 80.00),
  (2, 1, 5, DATE_SUB(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 74 MINUTE), DATE_ADD(DATE_SUB(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 74 MINUTE), INTERVAL 14 MINUTE), 1, 6, 10, 60.00),
  (3, 1, 6, DATE_SUB(DATE_SUB(NOW(), INTERVAL 9 DAY), INTERVAL 81 MINUTE), DATE_ADD(DATE_SUB(DATE_SUB(NOW(), INTERVAL 9 DAY), INTERVAL 81 MINUTE), INTERVAL 9 MINUTE), 1, 5, 10, 50.00),
  (4, 1, 7, DATE_SUB(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 88 MINUTE), DATE_ADD(DATE_SUB(DATE_SUB(NOW(), INTERVAL 8 DAY), INTERVAL 88 MINUTE), INTERVAL 15 MINUTE), 1, 4, 10, 40.00),
  (5, 1, 8, DATE_SUB(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 95 MINUTE), DATE_ADD(DATE_SUB(DATE_SUB(NOW(), INTERVAL 7 DAY), INTERVAL 95 MINUTE), INTERVAL 12 MINUTE), 1, 3, 10, 30.00);

INSERT INTO question_order (attempt_id, question_id, display_order) VALUES
  (1, 2, 1),
  (1, 15, 2),
  (1, 9, 3),
  (1, 12, 4),
  (1, 4, 5),
  (1, 14, 6),
  (1, 1, 7),
  (1, 5, 8),
  (1, 8, 9),
  (1, 6, 10),
  (2, 10, 1),
  (2, 4, 2),
  (2, 14, 3),
  (2, 2, 4),
  (2, 12, 5),
  (2, 6, 6),
  (2, 1, 7),
  (2, 13, 8),
  (2, 5, 9),
  (2, 11, 10),
  (3, 13, 1),
  (3, 12, 2),
  (3, 4, 3),
  (3, 7, 4),
  (3, 6, 5),
  (3, 3, 6),
  (3, 15, 7),
  (3, 11, 8),
  (3, 9, 9),
  (3, 14, 10),
  (4, 10, 1),
  (4, 3, 2),
  (4, 7, 3),
  (4, 15, 4),
  (4, 9, 5),
  (4, 4, 6),
  (4, 13, 7),
  (4, 11, 8),
  (4, 1, 9),
  (4, 5, 10),
  (5, 15, 1),
  (5, 9, 2),
  (5, 2, 3),
  (5, 8, 4),
  (5, 4, 5),
  (5, 7, 6),
  (5, 6, 7),
  (5, 10, 8),
  (5, 3, 9),
  (5, 12, 10);

INSERT INTO responses (attempt_id, question_id, selected_answer, is_correct) VALUES
  (1, 2, 'C', 1),
  (1, 15, 'B', 1),
  (1, 9, 'A', 1),
  (1, 12, 'A', 1),
  (1, 4, 'A', 1),
  (1, 14, 'C', 1),
  (1, 1, 'A', 1),
  (1, 5, 'C', 1),
  (1, 8, 'C', 0),
  (1, 6, 'A', 0),
  (2, 10, 'C', 1),
  (2, 4, 'A', 1),
  (2, 14, 'C', 1),
  (2, 2, 'C', 1),
  (2, 12, 'A', 1),
  (2, 6, 'B', 1),
  (2, 1, 'B', 0),
  (2, 13, 'C', 0),
  (2, 5, 'D', 0),
  (2, 11, 'A', 0),
  (3, 13, 'B', 1),
  (3, 12, 'A', 1),
  (3, 4, 'A', 1),
  (3, 7, 'B', 1),
  (3, 6, 'B', 1),
  (3, 3, 'D', 0),
  (3, 15, 'A', 0),
  (3, 11, 'C', 0),
  (3, 9, 'D', 0),
  (3, 14, NULL, 0),
  (4, 10, 'C', 1),
  (4, 3, 'B', 1),
  (4, 7, 'B', 1),
  (4, 15, 'B', 1),
  (4, 9, 'C', 0),
  (4, 4, 'D', 0),
  (4, 13, 'A', 0),
  (4, 11, 'C', 0),
  (4, 1, 'D', 0),
  (4, 5, NULL, 0),
  (5, 15, 'B', 1),
  (5, 9, 'A', 1),
  (5, 2, 'C', 1),
  (5, 8, 'A', 0),
  (5, 4, 'C', 0),
  (5, 7, 'D', 0),
  (5, 6, 'A', 0),
  (5, 10, 'B', 0),
  (5, 3, 'D', 0),
  (5, 12, NULL, 0);
