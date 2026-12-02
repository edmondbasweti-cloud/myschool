# E2060 School Management System - Modules Documentation

## Overview

This document outlines all the academic modules implemented in the E2060 School Management System. The system follows a modular architecture with clear separation of concerns using Controllers, Services, and Repositories.

---

## Table of Contents

1. [Academic Module](#academic-module)
2. [Teachers Module](#teachers-module)
3. [Classes Module](#classes-module)
4. [Subjects Module](#subjects-module)
5. [Timetable Module](#timetable-module)
6. [Grading & Marks Module](#grading--marks-module)
7. [Assessments Module](#assessments-module)
8. [Transcripts & Reports Module](#transcripts--reports-module)

---

## Academic Module

### Overview
The Academic Module manages all academic structures including subjects, teacher assignments, class management, and student enrollments.

### Database Tables
- **subjects**: Core subject definitions
- **teachers**: Teacher information and profiles
- **subject_teachers**: Teacher-subject assignments
- **classes**: Class definitions (subject instances for grade/stream)
- **class_enrollments**: Student enrollment tracking
- **attendance**: Class attendance records

### Key Features
- **Subject Management**: Create, edit, and manage subjects
- **Teacher Assignments**: Assign teachers to subjects for specific grades/streams
- **Class Management**: Create classes and manage enrollments
- **Attendance Tracking**: Record daily attendance

### Routes

#### Subjects
- `GET /subjects` - List all subjects
- `GET /subjects/create` - Show create form
- `POST /subjects` - Store new subject
- `GET /subjects/{id}` - Show subject details
- `GET /subjects/{id}/edit` - Show edit form
- `POST /subjects/{id}` - Update subject
- `POST /subjects/{id}/delete` - Delete subject
- `GET /api/subjects/search` - Search subjects

#### Teachers
- `GET /teachers` - List all teachers
- `GET /teachers/create` - Show create form
- `POST /teachers` - Store new teacher
- `GET /teachers/{id}` - Show teacher details
- `GET /teachers/{id}/edit` - Show edit form
- `POST /teachers/{id}` - Update teacher
- `POST /teachers/{id}/delete` - Delete teacher (soft delete)
- `GET /api/teachers/{id}/subjects` - Get subjects taught
- `GET /api/teachers/{id}/classes` - Get classes assigned
- `GET /api/teachers/search` - Search teachers

#### Classes
- `GET /classes` - List all classes
- `GET /classes/create` - Show create form
- `POST /classes` - Store new class
- `GET /classes/{id}` - Show class details
- `GET /classes/{id}/edit` - Show edit form
- `POST /classes/{id}` - Update class
- `POST /classes/{id}/delete` - Delete class
- `GET /classes/{id}/enroll` - Show enrollment form
- `POST /api/classes/enroll` - Enroll students (batch)
- `POST /api/classes/drop` - Remove student from class
- `GET /api/classes/{id}/enrollments` - Get class enrollments

### Controllers
- **SubjectController**: Manages subject operations
- **TeacherController**: Manages teacher profiles and assignments
- **ClassController**: Manages class creation and enrollments

### Repositories
- **SubjectRepository**: Subject data access
- **TeacherRepository**: Teacher data access
- **ClassRepository**: Class and enrollment data access

### Services
- **AcademicService**: Orchestrates academic operations

---

## Teachers Module

### Overview
The Teachers Module manages teacher information, qualifications, assignments, and departmental organization.

### Database Tables
- **teachers**: Extended user information for teachers
- **subject_teachers**: Subject assignments (with academic year)
- **teacher_availability**: Teacher availability for scheduling

### Key Features
- **Profile Management**: Create and maintain teacher profiles
- **Qualification Tracking**: Record qualifications and specializations
- **Subject Assignment**: Assign teachers to multiple subjects
- **Form Teacher Management**: Designate form teachers for classes
- **Availability Management**: Track teacher availability for scheduling

### Data Structure

```php
Teacher Record {
    id: int,
    user_id: int (foreign key to users),
    employee_number: string (unique),
    qualification: string,
    specialization: string,
    date_of_joining: date,
    department: string,
    office_number: string,
    phone_number: string,
    experience_years: int,
    is_form_teacher: boolean,
    form_teacher_stream_id: int (foreign key to streams),
    is_active: boolean,
    created_at: timestamp,
    updated_at: timestamp,
    deleted_at: timestamp (soft delete)
}
```

### Key Operations

#### Create Teacher
```php
POST /teachers
{
    "email": "teacher@email.com",
    "first_name": "John",
    "last_name": "Doe",
    "password": "secure_password",
    "employee_number": "EMP001",
    "qualification": "Bachelor of Education",
    "specialization": "Mathematics",
    "date_of_joining": "2020-01-15",
    "department": "Science",
    "phone_number": "0700000000",
    "experience_years": 5
}
```

#### Get Teacher Details
```php
GET /teachers/{id}
```
Returns teacher profile, subjects taught, and assigned classes for current academic year.

---

## Classes Module

### Overview
The Classes Module manages the organization of students into classes and tracks class-specific information.

### Database Tables
- **classes**: Academic class definitions
- **class_enrollments**: Student-class relationships
- **attendance**: Attendance records

### Key Features
- **Class Creation**: Create subject-specific classes for grades/streams
- **Enrollment Management**: Add/remove students from classes
- **Attendance Tracking**: Record daily attendance
- **Capacity Management**: Track class capacity and current enrollment

### Data Structure

```php
Class Record {
    id: int,
    subject_id: int (foreign key to subjects),
    teacher_id: int (foreign key to teachers),
    grade_id: int (foreign key to grades),
    stream_id: int (foreign key to streams),
    academic_year: string,
    class_code: string,
    room_number: string,
    capacity: int,
    enrollment_count: int,
    created_at: timestamp,
    updated_at: timestamp
}
```

### Key Operations

#### Create Class
```php
POST /classes
{
    "subject_id": 1,
    "teacher_id": 5,
    "grade_id": 7,
    "stream_id": 1,
    "academic_year": "2024",
    "class_code": "MATH-7-A",
    "room_number": "Lab 1",
    "capacity": 50
}
```

#### Enroll Students (Batch)
```php
POST /api/classes/enroll
{
    "class_id": 15,
    "student_ids": [1, 2, 3, 4, 5]
}
```

#### Get Class Enrollments
```php
GET /classes/{id}
```
Shows all enrolled students with their details.

---

## Subjects Module

### Overview
The Subjects Module defines and manages all academic subjects offered by the school.

### Database Tables
- **subjects**: Subject definitions
- **subject_teachers**: Subject-teacher assignments

### Key Features
- **Subject Definition**: Create and manage subject information
- **Category Classification**: Organize subjects by category
- **Compulsory/Elective**: Mark subjects as compulsory or elective
- **Credit Hours**: Track credit hours for each subject

### Data Structure

```php
Subject Record {
    id: int,
    code: string (unique),
    name: string,
    description: string,
    category: string (Language, Science, Humanities, etc.),
    department: string,
    credit_hours: int,
    is_compulsory: boolean,
    is_active: boolean,
    created_at: timestamp,
    updated_at: timestamp
}
```

### Key Operations

#### Create Subject
```php
POST /subjects
{
    "code": "MATH",
    "name": "Mathematics",
    "description": "Pure and Applied Mathematics",
    "category": "Science",
    "department": "Science",
    "credit_hours": 3,
    "is_compulsory": true
}
```

#### Get Subjects by Category
```php
GET /api/subjects/search?q=Math
```
Returns subjects matching the search query.

---

## Timetable Module

### Overview
The Timetable Module manages school schedules, class timetables, and resource allocation.

### Database Tables
- **timetable_periods**: School periods/slots definition
- **school_days**: School day configuration
- **class_timetables**: Class schedule assignments
- **teacher_availability**: Teacher availability tracking
- **room_bookings**: Room/venue bookings

### Key Features
- **Period Definition**: Configure school periods (bell times)
- **Class Scheduling**: Create class timetables
- **Conflict Detection**: Check for scheduling conflicts
- **Room Management**: Track room bookings
- **Teacher Availability**: Manage teacher availability

### Data Structure

```php
Timetable Period {
    id: int,
    period_number: int,
    start_time: time,
    end_time: time,
    duration_minutes: int,
    break_type: string (Morning Break, Lunch Break, etc.),
    is_active: boolean
}

Class Timetable {
    id: int,
    class_id: int,
    period_id: int,
    day_of_week: int,
    room_number: string,
    academic_year: string
}
```

### Default School Structure
- 8 periods per day
- Periods 1-2: Morning classes (08:00-10:00)
- Period 3: Morning break (10:00-10:30)
- Periods 4-5: Mid-morning classes (10:30-12:30)
- Period 6: Lunch break (12:30-13:15)
- Periods 7-8: Afternoon classes (13:15-15:15)

---

## Grading & Marks Module

### Overview
The Grading Module manages grading scales, student marks, term grades, and performance tracking.

### Database Tables
- **grading_scales**: Grading scale definitions (A-E, Numeric, Descriptive)
- **grading_scale_ranges**: Grade ranges (A: 80-100, B: 70-79, etc.)
- **assessment_types**: Types of assessments (Quiz, Test, Assignment, Exam)
- **student_marks**: Individual student marks per assessment
- **term_grades**: Consolidated term grades per subject
- **student_performance**: Performance tracking and intervention notes

### Key Features
- **Flexible Grading Scales**: Support multiple grading systems
- **Mark Recording**: Record student marks for assessments
- **Grade Calculation**: Automatic grade calculation based on scale
- **Term Grades**: Calculate weighted term grades
- **Performance Tracking**: Monitor student performance trends
- **Intervention Identification**: Flag students needing intervention

### Data Structure

```php
Grading Scale {
    id: int,
    name: string,
    scale_type: string (Letter, Numeric, Descriptive),
    is_active: boolean
}

Grade Range {
    grade_code: string,
    grade_name: string,
    min_score: decimal,
    max_score: decimal,
    points: decimal (for GPA calculation)
}

Student Mark {
    id: int,
    assessment_id: int,
    student_id: int,
    score: decimal,
    grade_code: string,
    is_marked: boolean,
    marked_by: int (teacher id),
    marked_at: timestamp
}

Term Grade {
    id: int,
    student_id: int,
    subject_id: int,
    class_id: int,
    academic_year: string,
    term: int,
    total_score: decimal,
    weighted_score: decimal,
    grade_code: string,
    grade_name: string,
    position_in_class: int,
    position_in_grade: int
}
```

### Grading Scales (Default)

#### Kenyan A-E Scale
- **A**: 80-100 (Excellent) - 4.0 GPA
- **B**: 70-79 (Good) - 3.5 GPA
- **C**: 60-69 (Satisfactory) - 3.0 GPA
- **D**: 50-59 (Adequate) - 2.0 GPA
- **E**: 0-49 (Poor) - 1.0 GPA

#### Assessment Types (Default)
- **Quiz**: 10% weight, max 20 points
- **Test**: 20% weight, max 50 points
- **Assignment**: 15% weight, max 30 points
- **Project**: 15% weight, max 50 points
- **Exam**: 40% weight, max 100 points

### Routes

#### View Grading Scales
```php
GET /grading
```

#### Record Student Marks
```php
POST /api/assessments/marks
{
    "assessment_id": 5,
    "marks": {
        "1": 45.5,
        "2": 67.0,
        "3": 89.5
    }
}
```

#### Get Class Statistics
```php
GET /api/grading/statistics?class_id=10&academic_year=2024&term=1
```

---

## Assessments Module

### Overview
The Assessments Module manages the creation and administration of assessments/examinations.

### Database Tables
- **assessment_types**: Types of assessments
- **assessments**: Specific assessments
- **student_marks**: Student marks per assessment

### Key Features
- **Assessment Creation**: Create assessments for classes
- **Mark Entry**: Enter and track student marks
- **Assessment Statistics**: View assessment statistics
- **Status Tracking**: Track assessment lifecycle (Scheduled, Active, Completed, Cancelled)

### Data Structure

```php
Assessment {
    id: int,
    class_id: int,
    subject_id: int,
    assessment_type_id: int,
    title: string,
    description: string,
    academic_year: string,
    term: int,
    assessment_date: date,
    due_date: date,
    max_score: int,
    grading_scale_id: int,
    created_by: int (teacher id),
    status: enum (Scheduled, Active, Completed, Cancelled),
    created_at: timestamp,
    updated_at: timestamp
}
```

### Routes

#### Create Assessment
```php
POST /assessments
{
    "class_id": 10,
    "subject_id": 1,
    "assessment_type_id": 5,
    "title": "Mid-Term Mathematics Test",
    "description": "Algebra and Geometry",
    "academic_year": "2024",
    "term": 1,
    "assessment_date": "2024-03-15",
    "due_date": "2024-03-22",
    "max_score": 100
}
```

#### Enter Marks for Assessment
```php
GET /assessments/{id}/marks
POST /api/assessments/marks
```

#### Get Assessment Statistics
```php
GET /api/assessments/{id}/marks
```
Returns all marks with statistics (average, highest, lowest).

---

## Transcripts & Reports Module

### Overview
The Transcripts & Reports Module manages student transcripts, report cards, co-curricular activities, behavior records, and academic achievements.

### Database Tables
- **academic_transcripts**: Student transcripts
- **transcript_details**: Subject-wise transcript breakdown
- **report_cards**: Student report cards
- **report_card_subjects**: Report card subject lines
- **student_activities**: Co-curricular activities
- **behavioral_records**: Conduct and behavior records
- **discipline_cases**: Discipline cases and incidents
- **academic_achievements**: Academic honors and awards
- **student_progress_tracking**: Multi-term progress tracking

### Key Features
- **Transcript Generation**: Generate comprehensive academic transcripts
- **Report Cards**: Create detailed report cards
- **Activity Tracking**: Record co-curricular activities
- **Behavior Tracking**: Track student conduct and behavior
- **Discipline Management**: Record discipline cases
- **Achievement Recognition**: Track student achievements
- **Progress Tracking**: Monitor multi-term progress

### Data Structure

```php
Academic Transcript {
    id: int,
    student_id: int,
    transcript_type: string (TERM, ANNUAL, FINAL),
    academic_year: string,
    term: int,
    overall_grade: string,
    overall_score: decimal,
    gpa: decimal,
    rank_in_class: int,
    rank_in_grade: int,
    total_subjects: int,
    passed_subjects: int,
    failed_subjects: int,
    status: string (DRAFT, FINALIZED),
    comments: text,
    generated_by: int (user id),
    generated_at: timestamp
}

Report Card {
    id: int,
    student_id: int,
    academic_year: string,
    term: int,
    stream_id: int,
    class_total: int,
    overall_grade: string,
    overall_score: decimal,
    gpa: decimal,
    position: int,
    next_term_comment: text,
    principal_comment: text,
    form_teacher_comment: text,
    is_finalized: boolean,
    finalized_by: int,
    finalized_at: timestamp
}

Student Activity {
    id: int,
    student_id: int,
    activity_name: string,
    activity_type: string (Sports, Music, Drama, etc.),
    academic_year: string,
    term: int,
    description: text,
    performance_rating: string (Excellent, Good, Fair, Poor),
    certificate_earned: boolean,
    achievement_level: string,
    teacher_comments: text,
    recorded_by: int (teacher id)
}

Behavioral Record {
    id: int,
    student_id: int,
    academic_year: string,
    term: int,
    conduct_grade: string,
    discipline_case: int,
    warning_count: int,
    suspension_count: int,
    punctuality: string (Excellent, Good, Fair, Poor),
    cooperation: string,
    neatness: string,
    honesty: string,
    general_comments: text,
    form_teacher_id: int
}

Academic Achievement {
    id: int,
    student_id: int,
    achievement_type: string (Honors List, Award, Certificate),
    achievement_title: string,
    description: text,
    academic_year: string,
    term: int,
    award_date: date,
    criteria_met: text,
    certificate_issued: boolean
}
```

### Routes

#### Generate Transcript
```php
GET /transcripts/generate?student_id=10&academic_year=2024&term=1
POST /transcripts/generate
{
    "student_id": 10,
    "academic_year": "2024",
    "term": 1
}
```

#### View Transcript
```php
GET /transcripts/{id}
```
Shows transcript with all subject details and statistics.

#### Manage Report Card
```php
GET /report-cards?student_id=10&academic_year=2024&term=1
POST /api/report-cards/update
{
    "report_card_id": 5,
    "overall_grade": "A",
    "overall_score": 85.5,
    "gpa": 3.8,
    "position": 3,
    "principal_comment": "Excellent performance",
    "form_teacher_comment": "Well done!"
}
```

#### Record Activities
```php
POST /api/transcripts/activities
{
    "student_id": 10,
    "activity_name": "Football Team",
    "activity_type": "Sports",
    "academic_year": "2024",
    "term": 1,
    "performance_rating": "Excellent",
    "certificate_earned": true
}
```

#### Record Behavior
```php
POST /api/transcripts/behavior
{
    "student_id": 10,
    "academic_year": "2024",
    "term": 1,
    "conduct_grade": "A",
    "punctuality": "Good",
    "cooperation": "Excellent",
    "neatness": "Good",
    "honesty": "Excellent",
    "general_comments": "Well-behaved student"
}
```

#### Add Achievement
```php
POST /api/transcripts/achievements
{
    "student_id": 10,
    "achievement_type": "Honors List",
    "achievement_title": "Academic Excellence",
    "description": "Top 5 in class",
    "academic_year": "2024",
    "term": 1,
    "award_date": "2024-03-30"
}
```

---

## API Response Format

All API endpoints follow a consistent response format:

### Success Response
```json
{
    "status": "success",
    "data": { /* response data */ },
    "timestamp": "2024-03-15T10:30:00Z"
}
```

### Error Response
```json
{
    "status": "error",
    "message": "Error description",
    "errors": { /* validation errors if applicable */ },
    "timestamp": "2024-03-15T10:30:00Z"
}
```

---

## Data Relationships

```
Users (1) ──── (1) Teachers
            └─ roles
            └ permissions

Grades (1) ──── (*) Streams
                    └ form_teacher (Teacher)
                    └ (*) Classes
                        └ (*) Students
                        └ (*) Subjects
                            └ Teachers
                            └ Assessments
                                └ Student_marks
                            └ Term_grades

Academic_year ─ Term ── Classes ── Assessments ── Student_marks ── Student_performance
                                                                  └ Term_grades
                                                                  └ Transcripts
```

---

## Installation & Setup

### Database Migrations
Run migrations in order:
```bash
php database/migrate.php 001
php database/migrate.php 002
php database/migrate.php 003
php database/migrate.php 004
php database/migrate.php 005
php database/migrate.php 006
php database/migrate.php 007
```

### Container Registration
Repositories and Services are auto-registered in the container:
```php
// In Application.php
$this->container->register(SubjectRepository::class);
$this->container->register(TeacherRepository::class);
$this->container->register(ClassRepository::class);
$this->container->register(AssessmentRepository::class);
$this->container->register(GradingRepository::class);
$this->container->register(TranscriptRepository::class);
$this->container->register(AcademicService::class);
```

### Controllers Usage
Controllers are instantiated by the router with dependency injection:
```php
new SubjectController($academicService, $subjectRepo);
new TeacherController($teacherRepo, $userRepo, $subjectRepo, $db);
new ClassController($classRepo, $teacherRepo, $subjectRepo, $studentRepo);
```

---

## Best Practices

1. **Data Validation**: Always validate input before processing
2. **Error Handling**: Use try-catch blocks and return meaningful errors
3. **Permissions**: Check user permissions before sensitive operations
4. **Soft Deletes**: Use soft deletes for important records (teachers, students)
5. **Audit Trail**: Log important operations for compliance
6. **Performance**: Use indexes on frequently queried columns
7. **Transactions**: Use database transactions for multi-step operations

---

## Future Enhancements

- [ ] Advanced scheduling conflict detection
- [ ] Automated grade calculation workflows
- [ ] SMS/Email notifications for parents
- [ ] Mobile app integration
- [ ] Advanced analytics and reporting
- [ ] Learning management system integration
- [ ] Assessment bank and question pooling
- [ ] Online assignment submission

---

## Support

For issues or questions about any module, please refer to the individual controller documentation or contact the development team.

**Last Updated**: November 2024
**Version**: 1.0.0
