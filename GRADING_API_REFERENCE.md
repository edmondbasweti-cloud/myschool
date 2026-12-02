# Grading Module - API Reference

Complete API documentation for the enhanced grading module.

---

## Base URL
```
http://localhost:8000/api/grading
```

## Authentication
All endpoints require `AuthMiddleware` - valid session with logged-in user.

---

## Endpoints

### 1. Save Marks as Draft

**Endpoint:** `POST /api/grading/save-draft`

**Purpose:** Save marks without formal submission. Creates draft submission record and logs changes.

**Headers:**
```json
{
  "Content-Type": "application/json"
}
```

**Request Body:**
```json
{
  "assessment_id": 15,
  "class_id": 8,
  "marks": {
    "1": 85,
    "2": 92,
    "3": 78,
    "4": 88
  }
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| assessment_id | Integer | Yes | ID of the assessment |
| class_id | Integer | Yes | ID of the class |
| marks | Object | Yes | Student ID → Score mapping |

**Response (Success):**
```json
{
  "status": "success",
  "message": "Marks saved as draft",
  "results": [
    {"student_id": 1, "status": "saved"},
    {"student_id": 2, "status": "saved"}
  ],
  "stats": {
    "marked": 4,
    "total": 50
  }
}
```

**Response (Error):**
```json
{
  "error": "Assessment not found",
  "status": 400
}
```

**Status Codes:**
- 200: Success
- 400: Bad request / Invalid data
- 401: Unauthorized
- 500: Server error

---

### 2. Submit Marks for Approval

**Endpoint:** `POST /api/grading/submit`

**Purpose:** Formally submit marks for approval. Changes status to "Submitted" and prevents further edits without unlock.

**Headers:**
```json
{
  "Content-Type": "application/json"
}
```

**Request Body:**
```json
{
  "assessment_id": 15,
  "class_id": 8
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| assessment_id | Integer | Yes | ID of the assessment |
| class_id | Integer | Yes | ID of the class |

**Response (Success):**
```json
{
  "status": "success",
  "message": "Marks submitted successfully"
}
```

**Response (Error):**
```json
{
  "error": "All marks must be entered before submission",
  "status": 400
}
```

**Side Effects:**
- Sets `assessment_submissions.status = 'Submitted'`
- Sets `assessment_submissions.submitted_at = NOW()`
- Logs audit entry

---

### 3. Lock Assessment Results

**Endpoint:** `POST /api/grading/lock`

**Purpose:** Lock assessment to prevent any further modifications. Used after approval.

**Headers:**
```json
{
  "Content-Type": "application/json"
}
```

**Request Body:**
```json
{
  "id": 15
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | Integer | Yes | Assessment ID |

**Response (Success):**
```json
{
  "status": "success",
  "message": "Assessment locked"
}
```

**Response (Error):**
```json
{
  "error": "Assessment not found",
  "status": 404
}
```

**Side Effects:**
- Sets `assessments.is_locked = true`
- Sets `assessments.locked_at = NOW()`
- Sets `assessments.locked_by = {teacher_id}`
- Logs audit entry

---

### 4. Bulk Import Marks

**Endpoint:** `POST /api/grading/bulk-import`

**Purpose:** Import marks from Excel/CSV file. Validates and processes multiple records.

**Content-Type:** `multipart/form-data`

**Request Body:**
```
assessment_id: 15 (form field)
marks_file: [CSV/XLSX file] (file)
```

**File Format (CSV):**
```csv
admission_number,marks,comment
ADM001,85,Good work
ADM002,92,Excellent
ADM003,78,Needs improvement
```

**Response (Success):**
```json
{
  "status": "success",
  "message": "Bulk import completed",
  "results": {
    "success": 48,
    "failed": 2,
    "errors": [
      "Row 3: Student not found",
      "Row 15: Invalid marks value"
    ]
  }
}
```

**Response (Error):**
```json
{
  "error": "No file uploaded",
  "status": 400
}
```

**Validation:**
- File must be CSV or XLSX
- Must have admission_number and marks columns
- Admission numbers must match students in database
- Marks must be numeric and within max_score

**Side Effects:**
- Creates entry in `marks_import_logs`
- Records in `grading_audit_logs` for each mark
- Calculates percentages and grades automatically

---

### 5. Export Marks to Excel

**Endpoint:** `GET /api/grading/export/{id}`

**Purpose:** Export assessment marks as downloadable CSV file.

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | Integer | Yes | Assessment ID (in URL) |

**Query Parameters:**
None

**Response (Success):**
- HTTP 200
- Content-Type: application/vnd.ms-excel
- Content-Disposition: attachment; filename="marks-{id}.csv"
- CSV file contents

**CSV Format:**
```csv
admission_number,learner_name,marks,percentage,grade,performance_level,comment
ADM001,John Doe,85,85.0,A,Excellent,Good work
ADM002,Jane Smith,92,92.0,A,Excellent,Excellent
ADM003,Bob Johnson,78,78.0,B,Good,Average
```

**Response (Error):**
```json
{
  "error": "Assessment not found",
  "status": 404
}
```

---

### 6. Get Class Statistics

**Endpoint:** `GET /api/grading/statistics`

**Purpose:** Get performance statistics for a class.

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| class_id | Integer | Yes | Class ID |
| academic_year | String | No | Academic year (default: current) |
| term | Integer | No | Term 1-3 (default: 1) |

**Example:**
```
/api/grading/statistics?class_id=5&academic_year=2026&term=1
```

**Response (Success):**
```json
{
  "statistics": {
    "total_students": 50,
    "performance": [
      {
        "id": 1,
        "admission_number": "ADM001",
        "first_name": "John",
        "last_name": "Doe",
        "average_score": 85.5,
        "grades": "A,A,A"
      }
    ]
  }
}
```

---

### 7. Get Student Performance

**Endpoint:** `GET /api/grading/performance`

**Purpose:** Get performance data for a specific student.

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| student_id | Integer | Yes | Student ID |
| academic_year | String | No | Academic year |
| term | Integer | No | Term 1-3 |

**Example:**
```
/api/grading/performance?student_id=42&academic_year=2026&term=1
```

**Response (Success):**
```json
{
  "performance": {
    "student_id": 42,
    "average_score": 78.5,
    "progress_status": "Good",
    "trend": "Improving",
    "strength": "Good in Mathematics",
    "weakness": "Needs work in English",
    "teacher_comments": "Consistent performer",
    "needs_intervention": false
  }
}
```

---

## Common Response Codes

| Code | Meaning | Example |
|------|---------|---------|
| 200 | Success | Mark saved successfully |
| 400 | Bad Request | Invalid data format |
| 401 | Unauthorized | Not logged in |
| 403 | Forbidden | No permission to access |
| 404 | Not Found | Assessment doesn't exist |
| 422 | Unprocessable Entity | Validation error |
| 500 | Server Error | Database error |

---

## Error Handling

All errors follow this format:
```json
{
  "error": "Human-readable error message",
  "status": 400
}
```

**Common Errors:**

| Error | Cause | Solution |
|-------|-------|----------|
| `Assessment not found` | Invalid ID | Verify assessment ID exists |
| `Class not found` | Invalid class ID | Verify class ID exists |
| `No file uploaded` | Missing file in bulk import | Upload file in correct format |
| `All marks must be entered` | Incomplete marks | Fill all marks before submit |
| `Student not found` | Invalid admission number | Check CSV for correct numbers |
| `Invalid marks value` | Non-numeric marks | Use numeric values only |

---

## Audit Logging

Every API call that modifies data is logged:

**Logged Data:**
- Assessment ID
- Student ID
- Old value
- New value
- Changed by (teacher ID)
- Timestamp
- IP address
- User agent

**Query Audit Logs:**
```sql
SELECT * FROM grading_audit_logs 
WHERE assessment_id = 15
ORDER BY created_at DESC;
```

---

## Rate Limiting

No explicit rate limiting, but:
- Bulk import limited to ~200 records per request
- Export limited to class size
- Recommendation: Implement rate limiting in production

---

## Security Considerations

✅ **Implemented:**
- CSRF protection via middleware
- SQL injection prevention via prepared statements
- XSS protection via HTML encoding
- RBAC via AuthMiddleware
- Audit logging for compliance

✅ **Recommendations:**
- Use HTTPS in production
- Implement rate limiting
- Monitor audit logs for anomalies
- Regular security updates

---

## Performance Guidelines

**Optimal Request Sizes:**
- Individual marks: Any size (auto-batched)
- Bulk import: ~50-200 records per file
- Export: Class size (typically <50 students)
- Statistics query: Instant (<100ms)

**Timeout Recommendations:**
- Read operations: 5 seconds
- Write operations: 10 seconds
- Bulk import: 30 seconds

---

## Integration Examples

### JavaScript/Fetch

```javascript
// Save as draft
fetch('/api/grading/save-draft', {
  method: 'POST',
  headers: {'Content-Type': 'application/json'},
  body: JSON.stringify({
    assessment_id: 15,
    class_id: 8,
    marks: {1: 85, 2: 92}
  })
})
.then(r => r.json())
.then(d => console.log(d.message));

// Export marks
fetch('/api/grading/export/15')
  .then(r => r.blob())
  .then(b => {
    const url = URL.createObjectURL(b);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'marks.csv';
    a.click();
  });

// Get statistics
fetch('/api/grading/statistics?class_id=5&term=1')
  .then(r => r.json())
  .then(d => console.log(d.statistics));
```

### jQuery

```javascript
// Save draft
$.post('/api/grading/save-draft', {
  assessment_id: 15,
  class_id: 8,
  marks: {1: 85, 2: 92}
}, function(data) {
  alert(data.message);
});
```

### cURL

```bash
# Save draft
curl -X POST http://localhost:8000/api/grading/save-draft \
  -H "Content-Type: application/json" \
  -d '{
    "assessment_id": 15,
    "class_id": 8,
    "marks": {"1": 85, "2": 92}
  }'

# Export marks
curl -X GET http://localhost:8000/api/grading/export/15 \
  -o marks.csv

# Get statistics
curl -X GET "http://localhost:8000/api/grading/statistics?class_id=5&term=1"
```

---

## Changelog

**Version 1.0.0** (November 14, 2026)
- Initial release
- 7 API endpoints
- Full audit logging
- Bulk import support
- Performance analytics

---

## Support

For API issues:
1. Check response status code
2. Review error message
3. Verify parameters
4. Check audit logs
5. Contact development team

---

**API Version:** 1.0.0  
**Last Updated:** November 14, 2026  
**Status:** ✅ Production Ready
