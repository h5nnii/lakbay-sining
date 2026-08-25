# API Reference (Future Implementation)

## Cultural Preservation Platform - REST API

### Base URL
```
https://api.cultural-platform.com/v1
```

### Authentication
All API endpoints require Bearer token authentication:
```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### POST /auth/login
Authenticate user and get access token

**Request:**
```json
{
  "email": "admin@cultural.local",
  "password": "password123"
}
```

**Response (200):**
```json
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "user_id": 1,
    "fullname": "Administrator",
    "email": "admin@cultural.local",
    "role": "Super Administrator"
  },
  "expires_in": 3600
}
```

### POST /auth/logout
Invalidate current token

**Response (200):**
```json
{
  "success": true,
  "message": "Logout successful"
}
```

---

## User Management Endpoints

### GET /users
List all users with pagination

**Query Parameters:**
- `page` (integer) - Page number, default: 1
- `limit` (integer) - Records per page, default: 10
- `search` (string) - Search by fullname or email
- `role` (string) - Filter by role

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "user_id": 1,
      "fullname": "Administrator",
      "email": "admin@cultural.local",
      "role": "Super Administrator",
      "status": "Active",
      "created_at": "2024-01-01T10:00:00Z"
    }
  ],
  "pagination": {
    "page": 1,
    "limit": 10,
    "total": 50,
    "pages": 5
  }
}
```

### GET /users/{user_id}
Get specific user details

**Response (200):**
```json
{
  "success": true,
  "data": {
    "user_id": 1,
    "fullname": "Administrator",
    "email": "admin@cultural.local",
    "role": "Super Administrator",
    "status": "Active",
    "phone_number": "+63 (0)2 1234 5678",
    "created_at": "2024-01-01T10:00:00Z",
    "updated_at": "2024-01-02T10:00:00Z"
  }
}
```

### POST /users
Create new user

**Request:**
```json
{
  "fullname": "New Artist",
  "email": "artist@cultural.local",
  "password": "SecurePassword123!",
  "role": "Artist",
  "status": "Active",
  "phone_number": "+63 (0)2 9876 5432"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "User created successfully",
  "user_id": 2
}
```

### PUT /users/{user_id}
Update user information

**Request:**
```json
{
  "fullname": "Updated Name",
  "role": "Super Administrator",
  "status": "Active"
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "User updated successfully"
}
```

### DELETE /users/{user_id}
Delete user

**Response (200):**
```json
{
  "success": true,
  "message": "User deleted successfully"
}
```

---

## Artwork Endpoints

### GET /artworks
List artworks with filtering

**Query Parameters:**
- `page` (integer)
- `limit` (integer)
- `status` (string) - Pending, Approved, Rejected, Featured
- `artist_id` (integer)
- `category_id` (integer)

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "artwork_id": 1,
      "title": "Artwork Title",
      "artist_name": "Artist Name",
      "category_name": "Paintings",
      "status": "Pending",
      "upload_date": "2024-01-01T10:00:00Z",
      "view_count": 45
    }
  ],
  "pagination": {
    "page": 1,
    "limit": 10,
    "total": 150,
    "pages": 15
  }
}
```

### GET /artworks/{artwork_id}
Get specific artwork

**Response (200):**
```json
{
  "success": true,
  "data": {
    "artwork_id": 1,
    "artist_id": 1,
    "title": "San Juan Heritage",
    "description": "A beautiful representation...",
    "category_id": 1,
    "image_path": "/uploads/artworks/artwork_1.jpg",
    "medium": "Oil on Canvas",
    "dimensions": "60x80 cm",
    "price": 5000.00,
    "status": "Approved",
    "is_featured": true,
    "upload_date": "2024-01-01T10:00:00Z",
    "approval_date": "2024-01-02T10:00:00Z",
    "view_count": 150
  }
}
```

### POST /artworks/{artwork_id}/approve
Approve pending artwork

**Response (200):**
```json
{
  "success": true,
  "message": "Artwork approved successfully"
}
```

### POST /artworks/{artwork_id}/reject
Reject artwork

**Request:**
```json
{
  "reason": "Quality does not meet standards"
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Artwork rejected successfully"
}
```

### POST /artworks/{artwork_id}/feature
Feature artwork

**Response (200):**
```json
{
  "success": true,
  "message": "Artwork featured successfully"
}
```

---

## Artist Endpoints

### GET /artists
List all artists

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "artist_id": 1,
      "fullname": "Artist Name",
      "email": "artist@cultural.local",
      "status": "Active",
      "artwork_count": 15,
      "created_at": "2024-01-01T10:00:00Z"
    }
  ]
}
```

### POST /artists/{artist_id}/approve
Approve pending artist

**Response (200):**
```json
{
  "success": true,
  "message": "Artist approved successfully"
}
```

---

## Archive Endpoints

### GET /archive
List archive entries

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "archive_id": 1,
      "title": "Historical Photo",
      "category_name": "Photography",
      "media_type": "Image",
      "is_published": true,
      "created_at": "2024-01-01T10:00:00Z"
    }
  ]
}
```

### POST /archive
Create archive entry

**Request:**
```json
{
  "title": "San Juan Traditional Craft",
  "category_id": 5,
  "description": "Documentation of traditional weaving...",
  "media_type": "Document",
  "tags": "weaving,traditional,craft"
}
```

**Response (201):**
```json
{
  "success": true,
  "archive_id": 1,
  "message": "Archive entry created successfully"
}
```

---

## Event Endpoints

### GET /events
List upcoming events

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "event_id": 1,
      "event_name": "San Juan Cultural Festival",
      "venue": "Town Plaza",
      "event_date": "2024-02-15T10:00:00Z",
      "capacity": 500,
      "current_registrations": 250
    }
  ]
}
```

### POST /events
Create event

**Request:**
```json
{
  "event_name": "Art Exhibition",
  "description": "Exhibition of local artworks",
  "venue": "Cultural Center",
  "event_date": "2024-02-20T09:00:00Z",
  "organizer": "Cultural Department",
  "capacity": 1000
}
```

**Response (201):**
```json
{
  "success": true,
  "event_id": 1,
  "message": "Event created successfully"
}
```

---

## Feedback Endpoints

### GET /feedback
List feedback submissions

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "feedback_id": 1,
      "user_name": "Visitor Name",
      "subject": "Great Platform",
      "message": "I love this platform...",
      "rating": 5,
      "status": "New",
      "submitted_date": "2024-01-15T10:00:00Z"
    }
  ]
}
```

### POST /feedback/{feedback_id}/respond
Respond to feedback

**Request:**
```json
{
  "response": "Thank you for your feedback. We appreciate your support."
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Response added successfully"
}
```

---

## Reports Endpoints

### GET /reports
List generated reports

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "report_id": 1,
      "report_type": "Artist",
      "report_title": "Monthly Artist Report",
      "generated_by": "Administrator",
      "export_format": "PDF",
      "created_at": "2024-01-15T10:00:00Z"
    }
  ]
}
```

### POST /reports/generate
Generate new report

**Request:**
```json
{
  "report_type": "Artwork",
  "date_from": "2024-01-01",
  "date_to": "2024-01-31",
  "export_format": "PDF"
}
```

**Response (201):**
```json
{
  "success": true,
  "report_id": 1,
  "download_url": "/reports/download/1",
  "message": "Report generated successfully"
}
```

---

## Audit Logs Endpoints

### GET /audit-logs
List audit logs

**Query Parameters:**
- `module` (string) - Filter by module
- `action` (string) - Filter by action
- `date_from` (date)
- `date_to` (date)

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "log_id": 1,
      "administrator": "Administrator",
      "action": "Approve Artwork",
      "module": "Artwork Management",
      "description": "Approved artwork ID: 1",
      "timestamp": "2024-01-15T10:30:00Z"
    }
  ]
}
```

---

## Error Responses

### 400 Bad Request
```json
{
  "success": false,
  "error": "Invalid request parameters",
  "errors": {
    "email": "Invalid email format"
  }
}
```

### 401 Unauthorized
```json
{
  "success": false,
  "error": "Unauthorized. Invalid or missing token."
}
```

### 403 Forbidden
```json
{
  "success": false,
  "error": "Forbidden. Insufficient permissions."
}
```

### 404 Not Found
```json
{
  "success": false,
  "error": "Resource not found"
}
```

### 500 Internal Server Error
```json
{
  "success": false,
  "error": "Internal server error. Please try again later."
}
```

---

## Rate Limiting
- 100 requests per minute per API key
- 10,000 requests per hour per API key

---

## Pagination
All list endpoints support pagination:
```
GET /endpoint?page=1&limit=20
```

Response includes:
```json
"pagination": {
  "page": 1,
  "limit": 20,
  "total": 150,
  "pages": 8
}
```

---

**API Version:** 1.0.0 (Future)
**Base URL:** https://api.cultural-platform.com/v1
**Documentation Last Updated:** 2024