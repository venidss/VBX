-- Align the two array lecture files with their lesson positions.
-- Safe to run again: each section is assigned its intended file directly.
UPDATE lesson_sections
SET pdf_path = CASE section_number
    WHEN 1 THEN 'Lectures/2D-Lesson-VBEx.pdf'
    WHEN 2 THEN 'Lectures/2D-Arrays.pdf'
END
WHERE lesson_number = 5
  AND section_number IN (1, 2);
