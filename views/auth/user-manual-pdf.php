<?php
$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<style>
    h1 { margin: 0 0 4px; font-size: 23pt; }
    h2 { margin: 20px 0 7px; padding-bottom: 4px; border-bottom: 1px solid #cfe3d8; font-size: 15pt; }
    h3 { margin: 12px 0 4px; color: #176b43; font-size: 11pt; }
    p { margin: 5px 0 8px; line-height: 1.45; }
    ul, ol { margin: 4px 0 9px; padding-left: 18px; }
    li { margin: 3px 0; line-height: 1.4; }
    .subtitle { color: #53645a; font-size: 11pt; }
    .note { padding: 8px 10px; border-left: 3px solid #087a48; background: #f0f7f2; }
    .role { page-break-inside: avoid; }
    .role h2 { color: #087a48; }
    .small { color: #617168; font-size: 9pt; }
</style>

<h1>EBAS SOFTWARES</h1>
<p class="subtitle"><?= $escape($schoolName) ?> · School Management System User Manual</p>
<p>This guide explains how to sign in, what each role's portal contains, and the common tasks available in the system. Menus and actions are governed by assigned permissions, so individual accounts may have fewer options than described here.</p>
<p class="note"><strong>Privacy:</strong> Use your own account, protect your password, and access only records needed for your role. Sign out on shared devices. Contact the school administrator for account or access problems.</p>

<h2>1. Sign in and navigate</h2>
<ol>
    <li>Open the school system login page. Staff and parents sign in with their registered email address. Students may sign in with their admission number.</li>
    <li>Enter the password supplied or set for your account. The eye control on the login page can show or hide the password while typing.</li>
    <li>After signing in, the dashboard shows role-specific information. Use the side navigation, dashboard shortcuts, or universal search (where available) to open a feature.</li>
    <li>Use <strong>Account security</strong> to update your password. Change any temporary/default password promptly. If your account is locked or you cannot sign in, contact the school administrator; do not send passwords in messages.</li>
</ol>
<p>Some lists provide search, filters, and status badges. Check the selected academic year, grade, stream, term, and student before saving. Use the page's Save/Submit controls and confirm that a success message appears. A missing link may mean the feature is not assigned to your role or your account is not linked to the required school record.</p>

<h2>2. School setup and adding records</h2>
<p>These workflows are generally for authorized administrators and module managers. Open the named page from the navigation menu or enter its path after signing in. Save one setup item at a time and verify it appears in the relevant list before continuing.</p>

<h3>Recommended school setup order</h3>
<ol>
    <li>Set up departments and grade/stream structure.</li>
    <li>Add subjects and select the correct curriculum level.</li>
    <li>Create teacher profiles and assign their subject classes.</li>
    <li>Admit students into the correct grade and stream, then check class enrolments.</li>
    <li>Set up fee structures, terms, and academic year before generating or reviewing invoices.</li>
    <li>Set up assessments and learning content after classes, students, and teachers are in place.</li>
</ol>

<h3>Add a grade and stream</h3>
<ol>
    <li>Open <strong>Classes</strong>, then choose <strong>Add Class</strong> or visit <strong>/classes/create</strong>.</li>
    <li>In “Create a grade and first stream,” enter the grade name, level, first stream name (for example A), and stream capacity. Select <strong>Create Grade</strong>.</li>
    <li>To add more streams later, open <strong>Manage Streams</strong> or <strong>/classes/streams</strong>, choose the grade, enter the stream name and capacity, and add it.</li>
</ol>

<h3>Add a subject</h3>
<ol>
    <li>Open <strong>Subjects</strong>, then select <strong>Add Subject</strong> or visit <strong>/subjects/create</strong>.</li>
    <li>Enter the unique subject code and name. Choose a subject category and the matching curriculum level: Pre-Primary, Lower Primary, Upper Primary, Junior School, or Other / General.</li>
    <li>Set credit hours and whether the subject is compulsory; add a description if useful, then select <strong>Save Subject</strong>.</li>
    <li>Choose the curriculum level carefully. Teacher subject assignment filters subjects by grade curriculum; a mismatched or unclassified subject may not be offered for that grade.</li>
</ol>

<h3>Add a teacher and assign teaching subjects</h3>
<ol>
    <li>Open <strong>Teachers</strong>, select <strong>Add Teacher</strong>, or visit <strong>/teachers/create</strong>.</li>
    <li>Enter the teacher's first and last names, email, password (8–128 characters), and employee number. Add joining date, department, specialization, qualification, experience, phone/office details, and an optional JPG/PNG/WebP photo.</li>
    <li>Select <strong>Save Teacher</strong>. The teacher profile and login account are created together; do not create a second generic user account for the same teacher.</li>
    <li>On the teacher profile, use <strong>Assign subject classes</strong>. Select academic year, grade, stream, and one or more matching subjects, then select <strong>Assign selected subjects</strong>.</li>
    <li>Use <strong>Reassign existing classes</strong> only when intentionally transferring a class from its current teacher. The class record and student history are retained when a transfer is made.</li>
    <li>To assign a homeroom/class teacher, use the class-teacher assignment section on that profile and select the grade and stream.</li>
</ol>
<p>Alternatively, an authorized administrator can create a grade/stream first and use the “Create a teaching class” section at <strong>/classes/create</strong> to select a subject, teacher, grade, stream, and academic year. Avoid creating a duplicate class if the teacher profile already created that same subject-class assignment.</p>

<h3>Add a student</h3>
<ol>
    <li>Open <strong>Students</strong>, select <strong>Add Student</strong>, or visit <strong>/students/create</strong>.</li>
    <li>The admission number is generated for you. Enter the student's first and last names, gender if known, admission date, grade, and stream. Select the stream belonging to the chosen grade.</li>
    <li>Add available address, parent/guardian names, phone numbers and emails. Add emergency contact and health information where supplied and appropriate; upload an optional photo or supporting document if needed.</li>
    <li>Select <strong>Save Student</strong>. The student portal account is linked automatically. The success message shows a unique one-time temporary password. Give it to the student securely; they sign in using their admission number and must choose a new password at first sign-in. For spreadsheet imports, view the one-time credentials list immediately after import.</li>
    <li>Matching active fee structures for the current term may be applied automatically. Check the student's account/invoice after admission rather than adding the same charge again.</li>
    <li>Parent portal records are linked using the parent/guardian email saved on the student record. To link an existing student without a portal account, an authorized user can use <strong>System Users</strong>, choose the Student role, and select that student record.</li>
</ol>
<p>For a large intake, use <strong>Data Exchange → Student Import</strong> or <strong>/data-exchange/students/import</strong>. Download the workbook template, prepare the rows using the template's columns, upload and preview the import, resolve validation errors, then confirm the import. Review the resulting student records afterward.</p>

<h3>Add a non-teaching worker or another portal login</h3>
<ol>
    <li>Open <strong>HR → Staff Directory</strong> and select <strong>Add User</strong>, or open <strong>System → Users</strong> / <strong>/system/users</strong>.</li>
    <li>Choose the person's role, enter first and last names, email, and a password between 8 and 128 characters, then confirm the password and create the user.</li>
    <li>Choose the role that matches the person's duties (for example Accounts/Bursar, Dean of Studies, Librarian, Parent, or another authorized role). Access is controlled by that role's permissions.</li>
    <li>Teachers should instead be added from <strong>Teachers → Add Teacher</strong>, which creates the teacher profile and login together. Students should be admitted from <strong>Students → Add Student</strong>.</li>
    <li>If payroll is used, open <strong>HR → Payroll</strong> / <strong>/hr/payroll</strong>, enter the worker's basic salary, monthly allowances and deductions, effective date, and optional note, then save the salary profile. Only authorized payroll users should enter or process salary data.</li>
</ol>

<h3>Departments and class enrolments</h3>
<ul>
    <li>Use <strong>Departments</strong> to maintain school departments. Select the active department while creating or editing a teacher or subject where applicable.</li>
    <li>Creating a teaching class does not necessarily mean every student is enrolled in that subject class. Open the class record, select <strong>Enroll Students</strong>, search/select eligible learners, and choose <strong>Enroll Selected</strong>. Confirm the enrolment result.</li>
    <li>If the class or student is missing from an enrolment list, verify the class grade/stream and the student's current grade/stream first.</li>
</ul>

<h3>Set up fees, invoices, and payments</h3>
<ol>
    <li>Open <strong>Finance → Fee Structures</strong> or <strong>/finance/fees</strong>.</li>
    <li>Enter a fee name, amount, fee type, academic year (for example 2026/2027), term, and optional due date. Choose a grade, stream, and student category, or leave these broad selectors at “All” only when the fee should apply school-wide.</li>
    <li>Select <strong>Save structure &amp; bill students</strong>. The system applies the schedule to matching students and protects against duplicate billing. New admissions can receive applicable active current-term fees automatically.</li>
    <li>Open <strong>Finance → Invoices</strong> to review the invoice register or use <strong>Generate invoices</strong> for a selected grade/stream/category, academic year, and term. To bill one learner, open the student's finance account and use its individual-invoice action.</li>
    <li>Record payments through the authorized finance workflow, then review the receipt and balance. If payment approval is required, submit it to the approval queue; an authorized reviewer must verify the details before approval.</li>
</ol>

<h3>Assessments, marks, and results</h3>
<ol>
    <li>Open <strong>Assessments → Create Assessment</strong> or <strong>/assessments/create</strong>. Enter the assessment name, academic year, term, type, dates, instructions, and applicable subjects/classes.</li>
    <li>Teachers open their assigned assessment/class mark sheet, set the maximum score for that subject, enter learner marks, save the draft, and submit it for review.</li>
    <li>The Dean/authorized reviewer checks the submitted mark sheet and approves or returns it using the workflow controls. Approved/published results then become available in the relevant student and parent views.</li>
    <li>Use Grading, Transcripts, and Academic Reports for grading scales, term summaries, approved results, transcripts, and reports. Check year and term before finalizing or publishing.</li>
</ol>

<h3>Library, eLearning, notices, and attendance</h3>
<ul>
    <li><strong>Library:</strong> Add a category at <strong>/library/categories</strong>, add the title and author in <strong>/library/books</strong>, then record physical copies in <strong>/library/inventory</strong>. Issue and return copies through Library Loans; each copy has its own accession/barcode record.</li>
    <li><strong>eLearning:</strong> A teacher with an assigned class opens <strong>eLearning → Courses → Create Course</strong>, chooses the assigned class/subject and course title, then adds sections, lessons, and learning materials. Publish only after checking course content and class selection.</li>
    <li><strong>School notices:</strong> An authorized communicator opens <strong>Announcements</strong>, enters a title and message, selects audience (all portals, teachers, parents, or students) and priority, then publishes.</li>
    <li><strong>Attendance:</strong> A teacher opens <strong>Attendance</strong>, selects the correct class/date, marks each learner's status, reviews the list, and saves. Attendance is not a substitute for student enrolment or a class assignment.</li>
    <li><strong>Leave:</strong> Staff submit leave requests from the available HR leave workflow; an authorized manager reviews and records the decision.</li>
    <li><strong>Other modules:</strong> Use the corresponding navigation pages for transport, discipline, communication, promotions/exits, governance, and reports. Follow the form labels, check the selected record, and verify the success message before leaving the page.</li>
</ul>

<h2>3. Superadmin portal</h2>
<div class="role">
    <p>The Superadmin dashboard gives a school-wide overview and access to system administration. It is intended for the account responsible for configuration and oversight across modules.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Student totals, active students, gender counts, active grades and streams, and active user totals.</li>
        <li>Student distribution by grade and fee-payment status, including paid, partial, unpaid, and overdue categories.</li>
        <li>Recent admission trends, finance totals (billed, collected, outstanding, and posted expenses), payment method summaries, and recent approved payments.</li>
        <li>Recent student admissions and links to the relevant school records.</li>
    </ul>
    <h3>Administration tasks</h3>
    <ul>
        <li>Maintain user accounts and role assignments; review access carefully before granting permissions.</li>
        <li>Maintain school/system settings and review audit records where available.</li>
        <li>Oversee student, teacher, class, subject, attendance, assessment, finance, communication, library, transport, HR, and reporting modules as authorized.</li>
        <li>Use module pages for detailed records; dashboard totals are summaries and may link to filtered or full registers.</li>
    </ul>
</div>

<h2>4. Admin / Deputy Headteacher portal</h2>
<div class="role">
    <p>The standard <strong>Admin</strong> role opens the Deputy Headteacher portal. It focuses on school operations and academic oversight and does not include Finance or Payroll access by default.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>School overview: active and total student records, active teachers, and classes for the current year.</li>
        <li>Today's attendance counts: students marked present, absent, late, or excused.</li>
        <li>Upcoming assessments, students grouped by grade, recent admissions, and current school notices with unread status.</li>
        <li>Quick access to students, teachers, classes and subjects, attendance, assessments, and academic reports.</li>
    </ul>
    <h3>Common tasks</h3>
    <ul>
        <li>Review or maintain student and teacher records, subject/class setup, and grade/stream information according to permission.</li>
        <li>Monitor attendance, assessment schedules, mark-sheet progress, academic reports, and school notices.</li>
        <li>Use student promotion/exit workflows when available; verify the learner and destination/status before committing changes.</li>
        <li>For payment processing or payroll, use an authorized Accounts/Bursar or Superadmin account.</li>
    </ul>
</div>

<h2>5. Dean of Studies portal</h2>
<div class="role">
    <p>This portal supports academic leadership, assessment progress, and results review.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Active and total student records, assessment totals, upcoming assessments, and submitted mark sheets awaiting approval.</li>
        <li>A review queue showing assessment, subject, grade/stream, marked-student progress, and submission status.</li>
        <li>Upcoming assessment summaries and quick access to assessments, grading, transcripts, reports, classes/subjects, and attendance.</li>
    </ul>
    <h3>Assessment and results workflow</h3>
    <ol>
        <li>Open Assessments to review or create assessment records for the correct class, subject, academic year, and term.</li>
        <li>Teachers enter marks and submit their mark sheets. Check the submitted count and class details in the review queue.</li>
        <li>Open the relevant results/mark sheet, review entries and exceptions, and approve or return it using the available workflow controls.</li>
        <li>Use Grading and Transcripts to review published academic outcomes and generate authorized reports.</li>
    </ol>
</div>

<h2>6. Accounts / Bursar portal</h2>
<div class="role">
    <p>This portal supports fee administration and financial follow-up. Access to approval, payroll, or audit functions depends on the account's assigned permissions.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Invoice count, total billed, outstanding balance, and number of open invoices.</li>
        <li>Approved collections for today, recent payment activity, and payments awaiting review.</li>
        <li>Quick links to payment review, invoices, student accounts, fee structures, expenses, and financial reports.</li>
    </ul>
    <h3>Common finance tasks</h3>
    <ul>
        <li>Set up fee structures, issue or review invoices, and inspect an individual learner's account and balance.</li>
        <li>Record payments through the approved workflow. Review payment details and supporting information before approving or rejecting a payment.</li>
        <li>Open receipts and statements to confirm posted transactions. Investigate discrepancies before changing records.</li>
        <li>Record and track expenses, budgets, and financial reports where available. Keep financial notes and supporting records accurate.</li>
    </ul>
    <p class="small">Only authorized financial staff should record, edit, approve, or export financial information.</p>
</div>

<h2>7. Teacher portal</h2>
<div class="role">
    <p>The Teacher portal is scoped to the teacher's assigned classes and teaching responsibilities.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Teaching overview with the number of assigned classes, class enrolments, and assessments in progress.</li>
        <li>Classes grouped by grade and stream, with the subjects assigned to each section.</li>
        <li>Upcoming assessments and today's attendance counts for the teacher's classes.</li>
        <li>Teaching tools and links for attendance, discipline, library books, and eLearning. Class teachers may also see their students and class fee balances.</li>
    </ul>
    <h3>Common teaching workflow</h3>
    <ol>
        <li>Check My classes and confirm the class, stream, and subject for the work you are doing.</li>
        <li>Open Attendance, select the correct class/date, record learner statuses, verify the list, and save.</li>
        <li>Create or open the correct assessment. Enter marks carefully, save drafts if offered, then submit the mark sheet for review.</li>
        <li>Use results pages to view marks and assessment outcomes available to your role. Approved/published results may be required before learners or parents can see them.</li>
        <li>Use eLearning to prepare class courses and learning materials where enabled. Keep course/class selections correct before publishing.</li>
        <li>Class teachers can use the additional class-level student and fee-balance links where permission is granted; these are for school follow-up, not payment approval.</li>
    </ol>
</div>

<h2>8. Librarian portal</h2>
<div class="role">
    <p>The Librarian portal focuses on catalogue, circulation, member activity, and stock follow-up.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Active catalogue titles, available copies, books currently on loan, overdue loans, and active library members.</li>
        <li>A list of books currently borrowed, borrower details, and due/overdue dates.</li>
        <li>Quick links to book catalogue, issue/return, overdue books, members, inventory, and library reports.</li>
    </ul>
    <h3>Common tasks</h3>
    <ul>
        <li>Add or update catalogue records and categories; maintain copy/inventory counts.</li>
        <li>Find or register an eligible member, issue an available copy, and confirm the due date.</li>
        <li>When a book is returned, record the return against the correct loan and copy.</li>
        <li>Review overdue loans and library reports for follow-up. Check borrower identity and item status before changing a loan.</li>
    </ul>
</div>

<h2>9. Parent portal</h2>
<div class="role">
    <p>The Parent portal shows information only for children linked to the parent's registered email address in the school records.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Family overview with linked-child count, combined outstanding fees, and attendance summary for the recent period.</li>
        <li>Linked children and recent absence information.</li>
        <li>Published academic results, attendance history, fee statements and balances, and approved payment receipts.</li>
        <li>Published eLearning courses and exam activity/results for linked learners.</li>
        <li>School notices, unread status, and a way to message the school where enabled.</li>
    </ul>
    <h3>Common parent tasks</h3>
    <ul>
        <li>Check that each expected child appears. If not, ask the school to verify that the portal email matches the parent/guardian email on the student record.</li>
        <li>Review attendance and published results by child and academic period.</li>
        <li>Open fee statements to see billed, paid, and outstanding amounts; use available invoice/receipt links to view or download documents.</li>
        <li>Open an available course to follow learning activity and review submitted online exam results.</li>
        <li>Read school notices and use the message link for questions. Do not send passwords or unnecessary sensitive details.</li>
    </ul>
</div>

<h2>10. Student portal</h2>
<div class="role">
    <p>The Student portal is available when the student login is linked to an active student record.</p>
    <h3>Dashboard contents</h3>
    <ul>
        <li>Profile summary with admission number, class, attendance rate, and outstanding fee balance.</li>
        <li>Published learning courses and lessons, current school notices, and available online exams.</li>
        <li>Recent attendance, published/approved assessment marks, and term results.</li>
        <li>Shortcuts to learning, notices, results, and account security.</li>
    </ul>
    <h3>Common student tasks</h3>
    <ul>
        <li>Check your name/class details and fee balance. For billing questions, contact your parent/guardian or the school office.</li>
        <li>Open My learning to continue a published course and access its lessons or resources.</li>
        <li>Open Online exams when an exam is available. Read instructions and timing carefully before starting; submit only when finished.</li>
        <li>Review your attendance and published results. Ask your teacher if a result or attendance entry appears incorrect.</li>
        <li>Use Account security to change your password and keep login details private.</li>
    </ul>
</div>

<h2>11. Help and good practice</h2>
<ul>
    <li>Roles have different access levels. The same menu or action may not be available to everyone.</li>
    <li>Use search and filters to locate records, then double-check record identity before editing or saving.</li>
    <li>Do not share screenshots or exports containing student, parent, staff, academic, or financial information with unauthorized people.</li>
    <li>For missing access, an unlinked student/child, incorrect class assignment, or a failed operation, contact the school administrator with the page name and a description of the issue. Never include your password.</li>
    <li>For a payment discrepancy, provide the receipt/reference number through the school's approved contact channel.</li>
</ul>
<p class="small">This manual describes the standard portals. Actual features can vary by school configuration, current academic setup, account links, and granted permissions.</p>
