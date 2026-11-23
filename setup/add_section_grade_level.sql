-- Run once on an existing database to enable grade-specific sections.
ALTER TABLE sections
  ADD COLUMN grade_level VARCHAR(20) NOT NULL DEFAULT 'Grade 7' AFTER name;
