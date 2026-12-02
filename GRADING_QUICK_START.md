# Grading Module - Quick Start Guide

## Quick Navigation

### For Teachers
- **Grade Students:** http://localhost:8000/grading/grade-class
- **View Performance:** http://localhost:8000/grading/performance
- **Term Grades:** http://localhost:8000/grading/term-grades

### For Administrators
- **Main Dashboard:** http://localhost:8000/grading
- **Bulk Import:** http://localhost:8000/grading/bulk-import
- **Performance Analysis:** http://localhost:8000/grading/class-performance
- **Audit Trail:** http://localhost:8000/grading/audit-logs

### For Assessments
- **Manage Assessments:** http://localhost:8000/assessments
- **Enter Marks:** http://localhost:8000/assessments/{id}/marks

---

## Key Features at a Glance

| Feature | Location | Status |
|---------|----------|--------|
| Grade Students | `/grading/grade-class` | ✓ Ready |
| Bulk Import Marks | `/grading/bulk-import` | ✓ Ready |
| Export to Excel | `/api/grading/export/{id}` | ✓ Ready |
| Class Performance | `/grading/class-performance` | ✓ Ready |
| Audit Logs | `/grading/audit-logs` | ✓ Ready |
| Draft/Submit | `/grading/grade-class` | ✓ Ready |
| Lock Results | `/grading/grade-class` | ✓ Ready |
| KNEC Scales | Database | ✓ Ready |

---

## Grading Scales

### Primary Upper (Grades 4-5)
- **EE** (Exceeds Expectation): 80-100% - Green
- **ME** (Meets Expectation): 65-79% - Cyan
- **AE** (Approaches Expectation): 50-64% - Orange
- **BE** (Below Expectation): 0-49% - Red

### Secondary (Forms 3-4)
- **A** (Excellent): 80-100% - Green
- **B** (Good): 70-79% - Cyan
- **C** (Satisfactory): 60-69% - Orange
- **D** (Adequate): 50-59% - Red
- **E** (Poor): 0-49% - Dark Red

---

## Common Tasks

### Enter Marks for a Class
1. Go to `/grading/grade-class`
2. Select Academic Year, Term, Grade
3. Click on assessment
4. Enter marks for each student
5. Click "💾 Save Draft" or "✓ Submit"

### Import Marks from Excel
1. Go to `/grading/bulk-import`
2. Download template
3. Fill in marks and comments
4. Upload file
5. View import report

### Check Performance
1. Go to `/grading/class-performance`
2. Select class and term
3. View rankings and analysis
4. Identify students needing support

### View Change History
1. Go to `/grading/audit-logs`
2. Select assessment
3. See who changed what and when
4. Verify compliance

---

## Database Tables

**Core Tables:**
- `assessments` - Assessment definitions
- `student_marks` - Individual marks
- `grading_scales` - Grade scales
- `grading_scale_ranges` - Grade ranges

**Enhanced Tables:**
- `grading_audit_logs` - Change tracking
- `assessment_submissions` - Submission status
- `assessment_rubrics` - Rubric criteria
- `marks_import_logs` - Import history

---

## API Endpoints

### POST /api/grading/save-draft
Save marks without submission
```json
{
  "assessment_id": 1,
  "class_id": 5,
  "marks": {"1": 85, "2": 92}
}
```

### POST /api/grading/submit
Submit marks for approval
```json
{
  "assessment_id": 1,
  "class_id": 5
}
```

### POST /api/grading/lock
Lock assessment from editing
```json
{
  "id": 1
}
```

### GET /api/grading/export/{id}
Export marks as CSV/Excel

### GET /api/grading/statistics
Get class statistics
```json
{
  "class_id": 5,
  "academic_year": "2026",
  "term": 1
}
```

---

## Integration Points

### With Assessments Module
- Create assessments at `/assessments`
- Enter marks at `/assessments/{id}/marks`
- Or use bulk import

### With Transcripts
- Term grades feed into transcripts
- Performance analysis inputs to reports

### With RBAC
- Teachers can only grade own classes
- Admins can access all
- Auditors can view audit logs

---

## Troubleshooting

**Marks not calculating?**
- Check grading_scales are configured
- Verify assessment has grading_scale_id set

**Import not working?**
- Ensure CSV has admission_number and marks columns
- Check admission numbers exist in database

**Can't submit?**
- Ensure all required marks are entered
- Check user has teacher role

**Audit logs empty?**
- Logs only record changes from this version
- Check grading_audit_logs table

---

## Performance Tips

✓ Use bulk import for large classes  
✓ Save as draft frequently  
✓ Batch imports are faster than individual entry  
✓ Export to Excel for backup/review  

---

## Mobile Access

All pages work on:
- Desktop browsers
- Tablets (iPad, Android)
- Mobile phones

Responsive design automatically adjusts layout.

---

## Support

For issues:
1. Check audit logs
2. Verify data in database
3. Review controller methods
4. Check browser console for errors

---

**Last Updated:** November 14, 2026
