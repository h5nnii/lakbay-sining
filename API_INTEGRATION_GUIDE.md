# 🔌 API & Integration Guide

## Overview

This guide explains how to extend the Cultural Preservation Platform with API endpoints and integrate with external systems.

---

## Table of Contents

1. [Creating API Endpoints](#creating-api-endpoints)
2. [Response Format](#response-format)
3. [Authentication](#authentication)
4. [Error Handling](#error-handling)
5. [Common Integrations](#common-integrations)
6. [Webhooks](#webhooks)
7. [Third-Party Services](#third-party-services)

---

## Creating API Endpoints

### Step 1: Create an API Controller

Create `api/users.php`:

```php
<?php
header('Content-Type: application/json');

session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Auth.php';
require_once __DIR__ . '/../models/User.php';

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Verify authentication
Auth::verifySession();

try {
    $user = new User();
    
    switch ($method) {
        case 'GET':
            handleGet($action, $user);
            break;
        case 'POST':
            handlePost($action, $user);
            break;
        case 'PUT':
            handlePut($action, $user);
            break;
        case 'DELETE':
            handleDelete($action, $user);
            break;
        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

function handleGet($action, $user) {
    if ($action === 'list') {
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 10;
        $result = $user->getAllUsers($page, $limit);
        echo json_encode($result);
    } elseif ($action === 'get') {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $userData = $user->getUserById($id);
            echo json_encode(['success' => true, 'data' => $userData]);
        }
    }
}

function handlePost($action, $user) {
    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    if ($action === 'create') {
        $result = $user->createUser($data);
        echo json_encode($result);
    }
}

function handlePut($action, $user) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'update') {
        $id = $data['id'] ?? null;
        if ($id) {
            $result = $user->updateUser($id, $data);
            echo json_encode($result);
        }
    }
}

function handleDelete($action, $user) {
    $id = $_GET['id'] ?? null;
    
    if ($action === 'delete' && $id) {
        $result = $user->deleteUser($id);
        echo json_encode($result);
    }
}
```

### Step 2: Call from JavaScript

```javascript
// GET request
async function getUsers(page = 1) {
    const response = await fetch(`api/users.php?action=list&page=${page}`);
    const data = await response.json();
    return data;
}

// POST request
async function createUser(userData) {
    const response = await fetch('api/users.php?action=create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(userData)
    });
    const data = await response.json();
    return data;
}

// PUT request
async function updateUser(id, userData) {
    const response = await fetch('api/users.php?action=update', {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({...userData, id})
    });
    const data = await response.json();
    return data;
}

// DELETE request
async function deleteUser(id) {
    const response = await fetch(`api/users.php?action=delete&id=${id}`, {
        method: 'DELETE'
    });
    const data = await response.json();
    return data;
}
```

---

## Response Format

### Successful Response

```json
{
    "success": true,
    "message": "Operation completed successfully",
    "data": {
        "users": [...],
        "pagination": {
            "page": 1,
            "limit": 10,
            "total": 50,
            "pages": 5
        }
    }
}
```

### Error Response

```json
{
    "success": false,
    "message": "Operation failed",
    "errors": {
        "email": "Email is required",
        "password": "Password must be at least 8 characters"
    }
}
```

---

## Authentication

### API Key Authentication

```php
// In your API endpoint
function validateApiKey($key) {
    // Check against stored API keys in database
    $stmt = $this->db->prepare("
        SELECT * FROM tbl_api_keys
        WHERE api_key = ? AND is_active = 1
    ");
    $stmt->execute([$key]);
    return $stmt->fetch();
}

// Check API key in request
$apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
$apiKeyData = validateApiKey($apiKey);

if (!$apiKeyData) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}
```

### OAuth2 Implementation

For external integrations:

```php
// Generate OAuth token
function generateOAuthToken($userId) {
    $token = bin2hex(random_bytes(32));
    $stmt = $this->db->prepare("
        INSERT INTO tbl_oauth_tokens (user_id, token, expires_at)
        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))
    ");
    $stmt->execute([$userId, hash('sha256', $token)]);
    return $token;
}

// Verify OAuth token
function verifyOAuthToken($token) {
    $hash = hash('sha256', $token);
    $stmt = $this->db->prepare("
        SELECT * FROM tbl_oauth_tokens
        WHERE token = ? AND expires_at > NOW()
    ");
    $stmt->execute([$hash]);
    return $stmt->fetch();
}
```

---

## Error Handling

### Standard Error Codes

```php
// 400 Bad Request
http_response_code(400);
echo json_encode(['error' => 'Invalid request parameters']);

// 401 Unauthorized
http_response_code(401);
echo json_encode(['error' => 'Authentication required']);

// 403 Forbidden
http_response_code(403);
echo json_encode(['error' => 'Access denied']);

// 404 Not Found
http_response_code(404);
echo json_encode(['error' => 'Resource not found']);

// 409 Conflict
http_response_code(409);
echo json_encode(['error' => 'Resource already exists']);

// 500 Server Error
http_response_code(500);
echo json_encode(['error' => 'Internal server error']);
```

### Validation Error Response

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "email": ["Email is required", "Email format is invalid"],
        "password": ["Password must be at least 8 characters"],
        "name": ["Name is required"]
    }
}
```

---

## Common Integrations

### Integration 1: Email Notifications

```php
// Send email when artwork is approved
function sendArtworkApprovalEmail($artworkId, $artistEmail) {
    $artwork = new Artwork();
    $artworkData = $artwork->getArtworkById($artworkId);
    
    $subject = "Your Artwork Has Been Approved!";
    $message = "
        Congratulations! Your artwork '{$artworkData['title']}' has been approved.
        You can now view it on our platform.
    ";
    
    mail($artistEmail, $subject, $message, [
        'From' => 'noreply@culturalplatform.ph',
        'Content-Type' => 'text/html; charset=UTF-8'
    ]);
}
```

### Integration 2: SMS Notifications

```php
// Using Twilio API
require_once 'vendor/autoload.php';
use Twilio\Rest\Client;

function sendSmsNotification($phoneNumber, $message) {
    $twilio = new Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);
    
    $twilio->messages->create(
        $phoneNumber,
        [
            'from' => TWILIO_PHONE_NUMBER,
            'body' => $message
        ]
    );
}
```

### Integration 3: Payment Processing

```php
// Stripe integration for event registration
require_once 'vendor/autoload.php';
\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

function processPayment($amount, $token) {
    try {
        $charge = \Stripe\Charge::create([
            'amount' => $amount * 100,  // Amount in cents
            'currency' => 'php',
            'source' => $token,
            'description' => 'Event Registration Fee'
        ]);
        
        return ['success' => true, 'charge_id' => $charge->id];
    } catch (\Stripe\Error\Card $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
```

### Integration 4: Social Media Sharing

```php
// Generate shareable URLs
function generateShareUrl($artworkId) {
    $artworkUrl = BASE_URL . "artwork/$artworkId";
    
    return [
        'facebook' => "https://www.facebook.com/sharer/sharer.php?u={$artworkUrl}",
        'twitter' => "https://twitter.com/intent/tweet?url={$artworkUrl}&text=Check%20out%20this%20artwork",
        'linkedin' => "https://www.linkedin.com/sharing/share-offsite/?url={$artworkUrl}",
        'whatsapp' => "https://wa.me/?text={$artworkUrl}"
    ];
}
```

### Integration 5: File Storage (Cloud)

```php
// AWS S3 integration
require_once 'vendor/autoload.php';
use Aws\S3\S3Client;

function uploadToS3($file) {
    $s3Client = new S3Client([
        'version' => 'latest',
        'region'  => 'us-east-1'
    ]);
    
    $result = $s3Client->putObject([
        'Bucket' => AWS_BUCKET,
        'Key'    => 'artworks/' . basename($file['name']),
        'Body'   => fopen($file['tmp_name'], 'r')
    ]);
    
    return $result['ObjectURL'];
}
```

---

## Webhooks

### Creating Webhooks

```php
// Store webhook configuration
function registerWebhook($event, $url, $secret) {
    $stmt = $this->db->prepare("
        INSERT INTO tbl_webhooks (event, url, secret, created_at)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$event, $url, hash('sha256', $secret)]);
}

// Trigger webhook
function triggerWebhook($event, $data) {
    $webhooks = $this->getWebhooksByEvent($event);
    
    foreach ($webhooks as $webhook) {
        $payload = json_encode(['event' => $event, 'data' => $data]);
        $signature = hash_hmac('sha256', $payload, $webhook['secret']);
        
        // Send POST request
        $ch = curl_init($webhook['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'X-Webhook-Signature: ' . $signature,
                'Content-Type: application/json'
            ]
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}
```

### Webhook Events

```php
// Trigger webhook when artwork is created
$artwork = new Artwork();
$result = $artwork->createArtwork($data);

if ($result['success']) {
    triggerWebhook('artwork.created', $result['data']);
}

// Trigger webhook when artwork is approved
triggerWebhook('artwork.approved', ['artwork_id' => $artworkId]);

// Trigger webhook when user is created
triggerWebhook('user.created', ['user_id' => $userId, 'email' => $userEmail]);
```

---

## Third-Party Services

### Email Service Integration

```php
// Using SendGrid
require_once 'vendor/autoload.php';
$sendgrid = new \SendGrid\Client();

function sendEmail($to, $subject, $body) {
    global $sendgrid;
    
    $email = new \SendGrid\Mail\Mail();
    $email->setFrom("noreply@culturalplatform.ph", "Cultural Platform");
    $email->setSubject($subject);
    $email->addTo($to);
    $email->addContent("text/html", $body);
    
    try {
        $response = $sendgrid->send($email);
        return true;
    } catch (Exception $e) {
        return false;
    }
}
```

### Analytics Integration

```php
// Google Analytics tracking
function trackEvent($category, $action, $label) {
    $trackingId = GOOGLE_ANALYTICS_ID;
    
    $data = [
        'v' => '1',
        'tid' => $trackingId,
        'cid' => session_id(),
        't' => 'event',
        'ec' => $category,
        'ea' => $action,
        'el' => $label
    ];
    
    $url = 'https://www.google-analytics.com/collect?' . http_build_query($data);
    file_get_contents($url);
}
```

### Search Integration (Elasticsearch)

```php
// Index artwork in Elasticsearch
function indexArtwork($artwork) {
    $client = Elasticsearch\ClientBuilder::create()
        ->setHosts(['localhost:9200'])
        ->build();
    
    $params = [
        'index' => 'artworks',
        'id' => $artwork['id'],
        'body' => [
            'title' => $artwork['title'],
            'description' => $artwork['description'],
            'artist' => $artwork['artist_name'],
            'category' => $artwork['category'],
            'date' => $artwork['created_at']
        ]
    ];
    
    return $client->index($params);
}
```

---

## API Documentation Template

Create `docs/API.md`:

```markdown
# API Documentation

## Authentication

All API requests require a valid session or API key.

## Endpoints

### GET /api/users.php?action=list
Get list of users
- Parameters: page, limit
- Returns: User list with pagination

### POST /api/users.php?action=create
Create new user
- Parameters: full_name, email, password, role
- Returns: User ID or error

### PUT /api/users.php?action=update
Update user
- Parameters: id, full_name, email, role, status
- Returns: Success or error

### DELETE /api/users.php?action=delete
Delete user
- Parameters: id
- Returns: Success or error

## Error Codes

- 400: Bad Request
- 401: Unauthorized
- 403: Forbidden
- 404: Not Found
- 500: Server Error

## Examples

### Example 1: Get Users
curl -X GET "http://localhost/api/users.php?action=list&page=1"

### Example 2: Create User
curl -X POST "http://localhost/api/users.php?action=create" \
  -H "Content-Type: application/json" \
  -d '{"full_name":"John","email":"john@example.com",...}'
```

---

## Rate Limiting

```php
// Implement rate limiting
function checkRateLimit($userId) {
    $key = "rate_limit:$userId";
    $requests = cache_get($key) ?? 0;
    
    if ($requests >= 100) {  // 100 requests per hour
        http_response_code(429);
        echo json_encode(['error' => 'Rate limit exceeded']);
        exit;
    }
    
    cache_set($key, $requests + 1, 3600);  // 1 hour TTL
}
```

---

## CORS Configuration

```php
// Enable CORS for API endpoints
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
```

---

## Testing APIs

### Using curl

```bash
# GET
curl http://localhost/api/users.php?action=list

# POST
curl -X POST http://localhost/api/users.php?action=create \
  -H "Content-Type: application/json" \
  -d '{"full_name":"Test","email":"test@example.com"}'

# PUT
curl -X PUT http://localhost/api/users.php?action=update \
  -H "Content-Type: application/json" \
  -d '{"id":1,"full_name":"Updated"}'

# DELETE
curl -X DELETE http://localhost/api/users.php?action=delete?id=1
```

### Using Postman

1. Create new request
2. Select method (GET, POST, etc.)
3. Enter URL
4. Add headers (Content-Type: application/json)
5. Add body (if POST/PUT)
6. Send request
7. View response

---

**Last Updated**: 2024
**Version**: 1.0.0

*Happy integrating! 🔌*
