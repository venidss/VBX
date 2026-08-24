# Feedback Collection System - Implementation Guide

## Overview
A comprehensive feedback collection system has been added to gather user ratings and comments on lessons and activities, supporting continuous system improvement.

## Components

### 1. Database Tables
Two new tables have been created:

#### `lecture_feedback`
- Stores ratings and comments for lectures
- Fields: id, student_id, lecture_id, course_id, rating (1-5), comment, created_at, updated_at
- Each student can provide one rating per lecture (updates are tracked)

#### `activity_feedback`
- Stores ratings and comments for activities
- Fields: id, student_id, activity_id, course_id, rating (1-5), comment, created_at, updated_at
- Each student can provide one rating per activity (updates are tracked)

### 2. Files

#### `setup_feedback_table.php`
- Creates the feedback tables in the database
- Run this file once to initialize the system
- Access: http://localhost/capstone/setup_feedback_table.php

#### `submit_feedback.php`
- API endpoint to submit/update feedback
- Accepts POST requests with:
  - `lecture_id` or `activity_id` (required)
  - `course_id` (required)
  - `rating` (1-5, required)
  - `comment` (optional)
- Returns JSON response with success/error messages
- Validates student enrollment before accepting feedback

#### `view_feedback.php`
- Teacher dashboard for viewing feedback analytics
- Features:
  - Toggle between lectures and activities feedback
  - Star rating distribution charts
  - Average ratings visualization
  - Recent comments display
  - Shows rating count and breakdown (1-5 stars)
- Access: http://localhost/capstone/view_feedback.php?course_id=X&type=lectures

#### `student_lectures.php` (Updated)
- Added feedback form to each lecture card
- Interactive star rating system (1-5 stars)
- Optional comment textarea
- Instant feedback submission via AJAX
- Real-time status messages

#### `student_activities.php` (Updated)
- Added feedback form to each activity card
- Same interactive rating system as lectures
- Optional comment textarea
- Instant feedback submission via AJAX
- Real-time status messages

### 3. Features

#### Student Features
- **Interactive Star Rating**: Click to rate 1-5 stars
- **Hover Preview**: See rating as you hover over stars
- **Optional Comments**: Share detailed feedback (optional)
- **Instant Submission**: Real-time feedback submission
- **Visual Feedback**: Confirmation messages on submission
- **Update Ability**: Can update feedback anytime

#### Teacher Features
- **Analytics Dashboard**: View all feedback analytics
- **Rating Distribution**: See breakdown of 1-5 star ratings
- **Average Ratings**: Visual display with star graphics
- **Comment Review**: Read recent student comments
- **Feedback Count**: Track engagement metrics
- **Course Comparison**: View feedback by lectures and activities

### 4. Usage

#### For Students
1. Navigate to Lectures or Activities page
2. Scroll to the "Rate this Lecture/Activity" section
3. Click on stars to rate (1-5)
4. (Optional) Add a comment
5. Click "Submit Feedback"
6. See confirmation message

#### For Teachers
1. Go to Teacher Dashboard
2. Select a course
3. Click on "Feedback Analytics" or navigate to: `/view_feedback.php?course_id=X&type=lectures`
4. View ratings and comments
5. Switch between Lectures/Activities tabs

### 5. Database Setup

Run the setup file to create tables:
```
http://localhost/capstone/setup_feedback_table.php
```

Or manually in MySQL:
```sql
CREATE TABLE lecture_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    lecture_id INT NOT NULL,
    course_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_feedback (student_id, lecture_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lecture_id) REFERENCES lectures(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

CREATE TABLE activity_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    activity_id INT NOT NULL,
    course_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_feedback (student_id, activity_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);
```

### 6. Security Features
- Student enrollment verification before accepting feedback
- SQL injection prevention via prepared statements
- XSS protection via htmlspecialchars()
- Session-based authentication
- Role validation (students only for feedback submission)
- Rating range validation (1-5 stars)

### 7. Design Integration
- Matches modern UI design system (white navbar, blue accents)
- Responsive feedback forms
- Interactive star rating with hover effects
- Smooth animations and transitions
- Color-coded rating distributions
- Professional analytics visualization

### 8. Next Steps
1. Run `setup_feedback_table.php` to create database tables
2. Students can start rating lectures and activities
3. Teachers can view analytics in Teacher Dashboard or `view_feedback.php`
4. System continuously tracks improvements based on feedback
