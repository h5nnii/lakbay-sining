<?php

// ============================================
// Dashboard Model
// ============================================

require_once __DIR__ . '/BaseModel.php';

class Dashboard extends BaseModel {

    // ============================================
    // Get Dashboard Statistics
    // ============================================
    public function getDashboardStats() {
        try {
            return [
                'total_artists'    => $this->getTotalArtists(),
                'total_artworks'   => $this->getTotalArtworks(),
                'pending_artworks' => $this->getPendingArtworks(),
                'pending_artists'  => $this->getPendingArtists(),
                'approved_artworks'=> $this->getApprovedArtworks(),
                'total_archive'    => $this->getTotalArchive(),
                'upcoming_events'  => $this->getUpcomingEvents(),
                'total_feedback'   => $this->getTotalFeedback(),
                'total_visitors'   => $this->getTotalVisitors(),
                'total_users'      => $this->getTotalUsers(),
            ];
        } catch (Exception $e) {
            $this->logError('Dashboard stats error: ' . $e->getMessage());
            return [];
        }
    }

    // ============================================
    // Get Total Artists
    // ============================================
    private function getTotalArtists() {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count
                FROM tbl_artists ar
                JOIN tbl_users u ON ar.user_id = u.user_id
                WHERE ar.verification_status = 'Verified'
                  AND u.status = 'Active'
            ");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Total Artworks
    // ============================================
    private function getTotalArtworks() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_artworks");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Pending Artworks
    // ============================================
    private function getPendingArtworks() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_artworks WHERE status = 'Pending'");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Pending Artist Applications
    // ============================================
    private function getPendingArtists() {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count
                FROM tbl_artists ar
                JOIN tbl_users u ON ar.user_id = u.user_id
                WHERE ar.verification_status = 'Pending'
                  AND u.status = 'Active'
            ");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Approved Artworks
    // ============================================
    private function getApprovedArtworks() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_artworks WHERE status = 'Approved'");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Total Archive
    // ============================================
    private function getTotalArchive() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_archive WHERE is_published = TRUE");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Upcoming Events
    // ============================================
    private function getUpcomingEvents() {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count FROM tbl_events 
                WHERE event_date > NOW() AND status != 'Cancelled'
            ");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Total Feedback
    // ============================================
    private function getTotalFeedback() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_feedback");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Total Visitors
    // ============================================
    private function getTotalVisitors() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_users WHERE role = 'Visitor'");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Total Users (all roles)
    // ============================================
    private function getTotalUsers() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM tbl_users");
            $stmt->execute();
            return $stmt->fetch()['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    // ============================================
    // Get Monthly Upload Trends
    // ============================================
    public function getMonthlyUploadTrends($months = 12) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    DATE_FORMAT(created_at, '%Y-%m') as month,
                    COUNT(*) as count
                FROM tbl_artworks
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                ORDER BY month ASC
            ");
            $stmt->execute([$months]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    // ============================================
    // Get Most Active Artists
    // ============================================
    public function getMostActiveArtists($limit = 10) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    art.artist_id,
                    u.full_name,
                    COUNT(a.artwork_id) as artwork_count
                FROM tbl_artists art
                LEFT JOIN tbl_users u ON art.user_id = u.user_id
                LEFT JOIN tbl_artworks a ON art.artist_id = a.artist_id
                GROUP BY art.artist_id
                ORDER BY artwork_count DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    // ============================================
    // Get Artwork Categories Stats
    // ============================================
    public function getArtworkCategoriesStats() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    c.category_name,
                    COUNT(a.artwork_id) as count
                FROM tbl_categories c
                LEFT JOIN tbl_artworks a ON c.category_id = a.category_id
                WHERE c.category_type = 'Artwork'
                GROUP BY c.category_id
                ORDER BY count DESC
            ");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
}
