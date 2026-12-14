<?php
/**
 * Artist Portal Model
 * Handles all artist-specific database queries.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

class ArtistPortal {
    protected $db;

    public function __construct() {
        $this->db = getDB();
    }

    /* ------------------------------------------------
       ARTIST PROFILE
    ------------------------------------------------ */
    public function getArtistByUserId($userId) {
        $stmt = $this->db->prepare("
            SELECT ar.*, u.full_name, u.email, u.status AS user_status, u.created_at AS joined_at
            FROM tbl_artists ar
            JOIN tbl_users u ON ar.user_id = u.user_id
            WHERE ar.user_id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }

    public function ensureArtistRecord($userId) {
        $artist = $this->getArtistByUserId($userId);
        if (!$artist) {
            $stmt = $this->db->prepare("INSERT INTO tbl_artists (user_id, verification_status) VALUES (?, 'Pending')");
            $stmt->execute([$userId]);
            $artist = $this->getArtistByUserId($userId);
        }
        return $artist;
    }

    public function updateProfile($artistId, $userId, $data) {
        try {
            // Update tbl_users
            $stmt = $this->db->prepare("UPDATE tbl_users SET full_name = ? WHERE user_id = ?");
            $stmt->execute([$data['full_name'], $userId]);

            // Update tbl_artists
            $fields = ['biography','contact_information','portfolio_url'];
            $extra  = ['phone','specialization','facebook_url','instagram_url','messenger_url','profile_image','cover_photo','awards','exhibitions','years_experience','birthday'];
            $set = []; $vals = [];
            foreach (array_merge($fields, $extra) as $f) {
                if (array_key_exists($f, $data)) {
                    $set[]  = "$f = ?";
                    $vals[] = $data[$f];
                }
            }
            if (!empty($set)) {
                $vals[] = $artistId;
                $this->db->prepare("UPDATE tbl_artists SET " . implode(', ', $set) . " WHERE artist_id = ?")->execute($vals);
            }
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /* ------------------------------------------------
       ARTWORK STATS
    ------------------------------------------------ */
    public function getArtistStats($artistId) {
        $stats = [];
        $queries = [
            'total'    => "SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = ?",
            'pending'  => "SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = ? AND status = 'Pending'",
            'approved' => "SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = ? AND status IN ('Approved','Featured')",
            'featured' => "SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = ? AND status = 'Featured'",
        ];
        foreach ($queries as $key => $sql) {
            try {
                $s = $this->db->prepare($sql);
                $s->execute([$artistId]);
                $stats[$key] = (int)$s->fetchColumn();
            } catch (Exception $e) {
                $stats[$key] = 0;
            }
        }
        return $stats;
    }

    /* ------------------------------------------------
       ARTWORKS
    ------------------------------------------------ */
    public function getArtistArtworks($artistId, $status = '', $search = '', $categoryId = 0, $page = 1, $perPage = 12, $excludeRejected = false) {
        $offset = ($page - 1) * $perPage;
        $where  = ['a.artist_id = ?'];
        $params = [$artistId];

        if ($status && $status !== 'All') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        if ($excludeRejected) {
            $where[] = "a.status != 'Rejected'";
        }
        if ($search) {
            $where[] = 'a.title LIKE ?';
            $params[] = '%' . $search . '%';
        }
        if ($categoryId) {
            $where[] = 'a.category_id = ?';
            $params[] = (int)$categoryId;
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_artworks a $whereSQL");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $params[] = $perPage;
        $params[] = $offset;

        $stmt = $this->db->prepare("
            SELECT a.*, c.category_name
            FROM tbl_artworks a
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            $whereSQL
            ORDER BY a.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute($params);

        return [
            'artworks' => $stmt->fetchAll(),
            'total'    => $total,
            'pages'    => ceil($total / $perPage),
            'page'     => $page,
        ];
    }

    public function getArtwork($artworkId, $artistId) {
        $stmt = $this->db->prepare("
            SELECT a.*, c.category_name
            FROM tbl_artworks a
            LEFT JOIN tbl_categories c ON a.category_id = c.category_id
            WHERE a.artwork_id = ? AND a.artist_id = ?
        ");
        $stmt->execute([$artworkId, $artistId]);
        return $stmt->fetch();
    }

    public function submitArtwork($artistId, $data) {
        try {
            $fields = ['artist_id','title','description','category_id','image_url','status'];
            $extra  = ['medium','dimensions','artwork_shape','dim_width','dim_height','dim_diameter','story_behind','cultural_significance','tags','location','date_created','is_draft'];
            $cols = $fields;
            $plc  = ['?','?','?','?','?','?'];
            $vals = [
                $artistId,
                $data['title'] ?? '',
                $data['description'] ?? '',
                (int)($data['category_id'] ?? 0),
                $data['image_url'] ?? null,
                ($data['is_draft'] ?? 0) ? 'Pending' : 'Pending',
            ];
            foreach ($extra as $f) {
                if (array_key_exists($f, $data)) {
                    $cols[] = $f;
                    $plc[]  = '?';
                    $vals[] = $data[$f];
                }
            }
            $sql = "INSERT INTO tbl_artworks (" . implode(',', $cols) . ") VALUES (" . implode(',', $plc) . ")";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($vals);
            $newId = (int)$this->db->lastInsertId();

            // update artwork count
            $this->db->prepare("UPDATE tbl_artists SET number_of_artworks = (SELECT COUNT(*) FROM tbl_artworks WHERE artist_id = ?) WHERE artist_id = ?")->execute([$artistId, $artistId]);

            return ['success' => true, 'artwork_id' => $newId];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function updateArtwork($artworkId, $artistId, $data) {
        try {
            $fields = ['title','description','category_id','status'];
            $extra  = ['medium','dimensions','artwork_shape','dim_width','dim_height','dim_diameter','story_behind','cultural_significance','tags','location','date_created','is_draft'];
            if (!empty($data['image_url'])) $extra[] = 'image_url';
            if (array_key_exists('resubmitted_at', $data)) {
                // Column is normally created by the Artwork model; make sure it exists
                try { $this->db->exec("ALTER TABLE tbl_artworks ADD COLUMN resubmitted_at DATETIME DEFAULT NULL"); } catch (Exception $e) {}
                $extra[] = 'resubmitted_at';
            }

            $set  = []; $vals = [];
            foreach (array_merge($fields, $extra) as $f) {
                if (array_key_exists($f, $data)) {
                    $set[]  = "$f = ?";
                    $vals[] = $data[$f];
                }
            }
            $vals[] = $artworkId;
            $vals[] = $artistId;
            $this->db->prepare("UPDATE tbl_artworks SET " . implode(', ', $set) . " WHERE artwork_id = ? AND artist_id = ?")->execute($vals);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteArtwork($artworkId, $artistId) {
        try {
            $stmt = $this->db->prepare("DELETE FROM tbl_artworks WHERE artwork_id = ? AND artist_id = ?");
            $stmt->execute([$artworkId, $artistId]);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /* ------------------------------------------------
       CATEGORIES
    ------------------------------------------------ */
    public function getArtworkCategories() {
        try {
            $stmt = $this->db->prepare("SELECT * FROM tbl_categories WHERE category_type = 'Artwork' ORDER BY category_name");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /* ------------------------------------------------
       EVENTS
    ------------------------------------------------ */
    public function getUpcomingEvents($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM tbl_events
                WHERE status IN ('Published','Ongoing') AND event_date >= NOW()
                ORDER BY event_date ASC LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getPastEvents($limit = 6) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM tbl_events
                WHERE status = 'Completed' OR (event_date < NOW() AND status != 'Cancelled')
                ORDER BY event_date DESC LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function isRegisteredForEvent($userId, $eventId) {
        try {
            $stmt = $this->db->prepare("SELECT 1 FROM tbl_event_registrations WHERE user_id = ? AND event_id = ?");
            $stmt->execute([$userId, $eventId]);
            return (bool)$stmt->fetch();
        } catch (Exception $e) {
            return false;
        }
    }

    public function getRegistrationStatus($userId, $eventId) {
        try {
            $stmt = $this->db->prepare("SELECT status FROM tbl_event_registrations WHERE user_id = ? AND event_id = ?");
            $stmt->execute([$userId, $eventId]);
            $row = $stmt->fetch();
            return $row ? $row['status'] : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function getMyRegistrationDetails($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT er.event_id, er.status, er.notes, er.registered_at,
                       e.event_name, e.event_date, e.event_end_date, e.venue, e.status AS event_status
                FROM tbl_event_registrations er
                JOIN tbl_events e ON er.event_id = e.event_id
                WHERE er.user_id = ?
                ORDER BY e.event_date ASC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function registerForEvent($userId, $eventId) {
        try {
            $existing = $this->db->prepare("SELECT 1 FROM tbl_event_registrations WHERE user_id = ? AND event_id = ?");
            $existing->execute([$userId, $eventId]);
            if ($existing->fetch()) {
                return ['success' => false, 'message' => 'You have already submitted a registration for this event.'];
            }
            $stmt = $this->db->prepare("INSERT INTO tbl_event_registrations (user_id, event_id, status) VALUES (?, ?, 'Pending')");
            $stmt->execute([$userId, $eventId]);
            $this->db->prepare("UPDATE tbl_events SET current_registrations = current_registrations + 1 WHERE event_id = ?")->execute([$eventId]);
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /* ------------------------------------------------
       ANNOUNCEMENTS
    ------------------------------------------------ */
    public function getAnnouncements($limit = 5) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM tbl_announcements
                WHERE is_published = 1 AND (expires_at IS NULL OR expires_at > NOW())
                ORDER BY created_at DESC LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    /* ------------------------------------------------
       NOTIFICATIONS
    ------------------------------------------------ */
    public function getNotifications($userId, $limit = 20, $onlyUnread = false) {
        try {
            $where = 'WHERE user_id = ?';
            $params = [$userId];
            if ($onlyUnread) { $where .= ' AND is_read = 0'; }
            $params[] = $limit;
            $stmt = $this->db->prepare("SELECT * FROM tbl_notifications $where ORDER BY created_at DESC LIMIT ?");
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getUnreadCount($userId) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM tbl_notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$userId]);
            return (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function markRead($notifId, $userId) {
        try {
            $this->db->prepare("UPDATE tbl_notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?")->execute([$notifId, $userId]);
        } catch (Exception $e) {}
    }

    public function markAllRead($userId) {
        try {
            $this->db->prepare("UPDATE tbl_notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
        } catch (Exception $e) {}
    }

    /* ------------------------------------------------
       HELPER: create notification
    ------------------------------------------------ */
    public static function createNotification($userId, $title, $message, $type = 'system', $relatedId = null) {
        try {
            $db = getDB();
            $db->prepare("INSERT INTO tbl_notifications (user_id, title, message, type, related_id) VALUES (?,?,?,?,?)")
               ->execute([$userId, $title, $message, $type, $relatedId]);
        } catch (Exception $e) {}
    }
}
