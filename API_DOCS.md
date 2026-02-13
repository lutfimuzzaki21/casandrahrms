# 🔌 API DOCUMENTATION - CASANDRA HRMS

Base URL: `http://localhost:8080/api`

---

## 🔐 Authentication

### Login
```http
POST /auth/login
Content-Type: application/json

{
  "username": "string",
  "password": "string"
}

Response:
{
  "token": "string",
  "user": {
    "id": 1,
    "nip": "PEG-0001",
    "email": "user@example.com",
    "full_name": "John Doe",
    "role": "employee"
  }
}
```

### Logout
```http
POST /auth/logout
Authorization: Bearer {token}

Response:
{
  "message": "Successfully logged out"
}
```

### Get Current User
```http
GET /auth/me
Authorization: Bearer {token}

Response:
{
  "id": 1,
  "nip": "PEG-0001",
  "email": "user@example.com",
  "full_name": "John Doe",
  "role": "employee",
  ...
}
```

---

## 👥 Employees

### List Employees
```http
GET /employees?page=1&limit=10&search=&department_id=
Authorization: Bearer {token}

Response:
{
  "data": [...],
  "pagination": {
    "total": 100,
    "page": 1,
    "limit": 10,
    "pages": 10
  }
}
```

### Get Employee
```http
GET /employees/{id}
Authorization: Bearer {token}
```

### Create Employee
```http
POST /employees
Authorization: Bearer {token}
Content-Type: application/json

{
  "nip": "PEG-0001",
  "email": "employee@example.com",
  "full_name": "John Doe",
  "phone": "08123456789",
  "department_id": 1,
  "position_id": 1,
  ...
}
```

### Update Employee
```http
PUT /employees/{id}
Authorization: Bearer {token}
```

### Delete Employee
```http
DELETE /employees/{id}
Authorization: Bearer {token}
```

---

## ⏰ Attendance

### Check In
```http
POST /attendance/check-in
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "location_id": 1,
  "latitude": -7.250445,
  "longitude": 112.768845,
  "photo": File,
  "face_descriptor": [...] // Array of numbers from face-api.js
}

Response:
{
  "message": "Check in successful",
  "attendance": {
    "id": 1,
    "date": "2026-02-03",
    "check_in": "2026-02-03 08:00:00",
    "status": "present"
  }
}
```

### Check Out
```http
POST /attendance/check-out
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "attendance_id": 1,
  "latitude": -7.250445,
  "longitude": 112.768845,
  "photo": File
}
```

### Get Attendance Record
```http
GET /attendance?start_date=2026-02-01&end_date=2026-02-28&user_id=
Authorization: Bearer {token}

Response:
{
  "data": [
    {
      "id": 1,
      "date": "2026-02-03",
      "check_in": "2026-02-03 08:00:00",
      "check_out": "2026-02-03 17:00:00",
      "work_hours": 9.0,
      "status": "present",
      "location": {...}
    }
  ]
}
```

### Sync Offline Attendance
```http
POST /attendance/sync
Authorization: Bearer {token}
Content-Type: application/json

{
  "attendances": [
    {
      "date": "2026-02-03",
      "check_in": "2026-02-03 08:00:00",
      "latitude": -7.250445,
      "longitude": 112.768845,
      ...
    }
  ]
}
```

---

## 📍 Locations

### List Locations
```http
GET /locations?status=active
Authorization: Bearer {token}
```

### Create Location
```http
POST /locations
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Kantor Pusat",
  "address": "Jl. Example No. 123",
  "latitude": -7.250445,
  "longitude": 112.768845,
  "radius": 100,
  "work_start": "08:00:00",
  "work_end": "17:00:00"
}
```

---

## 🌴 Leave Management

### Request Leave
```http
POST /leave/request
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "leave_type_id": 1,
  "start_date": "2026-02-10",
  "end_date": "2026-02-12",
  "total_days": 3,
  "reason": "Family matters",
  "attachment": File (optional)
}
```

### Approve/Reject Leave
```http
PUT /leave/{id}/approve
Authorization: Bearer {token}
Content-Type: application/json

{
  "status": "approved", // or "rejected"
  "approval_notes": "Approved"
}
```

### Get Leave Balance
```http
GET /leave/balance
Authorization: Bearer {token}

Response:
{
  "quota": 12,
  "used": 5,
  "remaining": 7
}
```

---

## 💰 Payroll

### Generate Payroll
```http
POST /payroll/generate
Authorization: Bearer {token}
Content-Type: application/json

{
  "period_month": 2,
  "period_year": 2026
}
```

### Get Payslips
```http
GET /payroll/payslips?period_month=2&period_year=2026
Authorization: Bearer {token}

Response:
{
  "data": [
    {
      "id": 1,
      "employee": {...},
      "period": "February 2026",
      "basic_salary": 5000000,
      "allowances": 1000000,
      "deductions": 500000,
      "net_salary": 5500000,
      ...
    }
  ]
}
```

### Download Payslip PDF
```http
GET /payroll/payslips/{id}/pdf
Authorization: Bearer {token}

Response: PDF file
```

---

## 📊 Reports

### Attendance Report
```http
GET /reports/attendance?start_date=2026-02-01&end_date=2026-02-28&department_id=
Authorization: Bearer {token}

Response:
{
  "summary": {
    "total_work_days": 20,
    "total_present": 18,
    "total_late": 2,
    "total_absent": 0,
    "attendance_rate": 90
  },
  "details": [...]
}
```

### Export to Excel
```http
GET /reports/attendance/export?start_date=2026-02-01&end_date=2026-02-28
Authorization: Bearer {token}

Response: Excel file
```

---

## 🔔 Notifications

### Get Notifications
```http
GET /notifications?is_read=false
Authorization: Bearer {token}

Response:
{
  "data": [
    {
      "id": 1,
      "type": "attendance_reminder",
      "title": "Reminder Presensi",
      "message": "Jangan lupa presensi hari ini",
      "is_read": false,
      "created_at": "2026-02-03 07:55:00"
    }
  ]
}
```

### Mark as Read
```http
PUT /notifications/{id}/read
Authorization: Bearer {token}
```

---

## ⚙️ Settings

### Get Settings
```http
GET /settings?group=general
Authorization: Bearer {token}

Response:
{
  "app_name": "Casandra HRMS",
  "company_name": "PT Example",
  "work_start": "08:00",
  "work_end": "17:00",
  ...
}
```

### Update Settings
```http
PUT /settings
Authorization: Bearer {token}
Content-Type: application/json

{
  "app_name": "New Name",
  "work_start": "09:00"
}
```

---

## 📝 Common Response Codes

- `200` - Success
- `201` - Created
- `400` - Bad Request (validation error)
- `401` - Unauthorized (invalid/expired token)
- `403` - Forbidden (insufficient permissions)
- `404` - Not Found
- `422` - Unprocessable Entity (validation failed)
- `500` - Internal Server Error

## Error Response Format
```json
{
  "error": {
    "code": 400,
    "message": "Validation failed",
    "details": {
      "email": ["Email is required"],
      "password": ["Password must be at least 8 characters"]
    }
  }
}
```

---

## 🔒 Authorization

All authenticated endpoints require Bearer token in header:
```
Authorization: Bearer {your-jwt-token}
```

## Rate Limiting

- 100 requests per minute per IP
- 1000 requests per hour per user

## Pagination

List endpoints support pagination:
```
?page=1&limit=10
```

Response includes pagination meta:
```json
{
  "data": [...],
  "pagination": {
    "total": 100,
    "page": 1,
    "limit": 10,
    "pages": 10
  }
}
```

---

**For more details, visit the interactive API documentation at:**
`http://localhost:8080/api/docs`
