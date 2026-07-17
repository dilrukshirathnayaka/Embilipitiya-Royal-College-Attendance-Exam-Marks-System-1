USE `erc_management`;

-- Seed Academic Year
INSERT IGNORE INTO `academic_years` (`year`, `is_active`) VALUES ('2026', 1);

-- Seed Grades
INSERT IGNORE INTO `grades` (`name`) VALUES 
('Grade 1'), ('Grade 2'), ('Grade 3'), ('Grade 4'), ('Grade 5'),
('Grade 6'), ('Grade 7'), ('Grade 8'), ('Grade 9'), ('Grade 10'), ('Grade 11');

-- Seed Sections
INSERT IGNORE INTO `sections` (`name`) VALUES ('A'), ('B'), ('C');

-- Seed Terms
INSERT IGNORE INTO `terms` (`name`) VALUES ('Term 1'), ('Term 2'), ('Term 3');

-- Seed Practical Activities for Grades 1-2
INSERT IGNORE INTO `practical_activities` (`name`, `description`) VALUES 
('Drawing Activities', 'Drawing, coloring, and crafting abilities'),
('Presentations', 'Speaking skills, reciting, and sharing stories'),
('Skills & Talents', 'Music, dancing, physical agility, and active play'),
('Classroom Participation', 'Attentiveness, obedience, cooperation, and social interactions');

-- Seed Subjects (Grades 3-5)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`) VALUES 
('Sinhala', '3-5', 0),
('Mathematics', '3-5', 0),
('English', '3-5', 0),
('Tamil', '3-5', 0),
('Environment', '3-5', 0),
('Buddhism', '3-5', 0);

-- Seed Subjects (Grades 6-9)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`) VALUES 
('Sinhala', '6-9', 0),
('Buddhism', '6-9', 0),
('Mathematics', '6-9', 0),
('Science', '6-9', 0),
('English', '6-9', 0),
('Tamil', '6-9', 0),
('Civics', '6-9', 0),
('Geography', '6-9', 0),
('ICT', '6-9', 0),
('History', '6-9', 0),
('Health Science', '6-9', 0),
-- Aesthetic choices (treated as assigned subjects for Grades 6-9)
('Art', '6-9', 1),
('Drama', '6-9', 1),
('Dancing', '6-9', 1);

-- Seed Subjects (Grades 10-11 Core)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`) VALUES 
('Sinhala', '10-11', 0),
('English', '10-11', 0),
('Mathematics', '10-11', 0),
('Science', '10-11', 0),
('History', '10-11', 0),
('Buddhism', '10-11', 0);

-- Seed Subjects (Grades 10-11 Group 1)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`, `group_number`) VALUES 
('Civics', '10-11', 1, '1'),
('Geography', '10-11', 1, '1'),
('Entrepreneurship', '10-11', 1, '1'),
('Tamil', '10-11', 1, '1'),
('Accounting', '10-11', 1, '1');

-- Seed Subjects (Grades 10-11 Group 2)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`, `group_number`) VALUES 
('Art', '10-11', 1, '2'),
('Dancing', '10-11', 1, '2'),
('Music', '10-11', 1, '2'),
('Drama', '10-11', 1, '2');

-- Seed Subjects (Grades 10-11 Group 3)
INSERT IGNORE INTO `subjects` (`name`, `grade_range`, `is_group_subject`, `group_number`) VALUES 
('ICT', '10-11', 1, '3'),
('Health Science', '10-11', 1, '3'),
('Food Science', '10-11', 1, '3'),
('Agriculture', '10-11', 1, '3');
