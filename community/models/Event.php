<?php
/**
 * Event Model - Handle community events
 */

require_once __DIR__ . '/BaseModel.php';

class Event extends BaseModel {
    protected $table = 'tbl_events';

    /**
     * Get upcoming events
     */
    public function getUpcoming($limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_events
            WHERE event_date >= NOW() AND is_published = ?
            ORDER BY event_date ASC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([true, $limit, $offset]);
        return $stmt->fetchAll();
    }

    /**
     * Get event details
     */
    public function getDetails($eventId) {
        $stmt = $this->db->prepare("
            SELECT e.*, COUNT(DISTINCT er.registration_id) as registered_count
            FROM tbl_events e
            LEFT JOIN tbl_event_registrations er ON e.event_id = er.event_id
            WHERE e.event_id = ? AND e.is_published = ?
            GROUP BY e.event_id
        ");
        $stmt->execute([$eventId, true]);
        return $stmt->fetch();
    }

    /**
     * Register member for event
     */
    public function register($eventId, $memberId) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO tbl_event_registrations (event_id, member_id, registered_at)
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$eventId, $memberId]);
            return $this->response(true, 'Successfully registered for event');
        } catch (Exception $e) {
            return $this->response(false, 'Already registered for this event');
        }
    }

    /**
     * Cancel registration
     */
    public function cancelRegistration($eventId, $memberId) {
        $stmt = $this->db->prepare("
            DELETE FROM tbl_event_registrations
            WHERE event_id = ? AND member_id = ?
        ");
        $stmt->execute([$eventId, $memberId]);
        return $this->response(true, 'Registration cancelled');
    }

    /**
     * Check if registered
     */
    public function isRegistered($eventId, $memberId) {
        $stmt = $this->db->prepare("
            SELECT 1 FROM tbl_event_registrations
            WHERE event_id = ? AND member_id = ? LIMIT 1
        ");
        $stmt->execute([$eventId, $memberId]);
        return $stmt->fetch() !== false;
    }

    /**
     * Get member's registrations
     */
    public function getMemberRegistrations($memberId, $limit = ITEMS_PER_PAGE, $offset = 0) {
        $stmt = $this->db->prepare("
            SELECT e.*, er.registered_at, er.registration_status
            FROM tbl_event_registrations er
            JOIN tbl_events e ON er.event_id = e.event_id
            WHERE er.member_id = ?
            ORDER BY e.event_date DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$memberId, $limit, $offset]);
        return $stmt->fetchAll();
    }
}
