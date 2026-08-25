<?php
/**
 * CommunityMember Model - Manage community member/artist profiles
 * UNIFIED: Uses tbl_artists for both artists and community members
 */

require_once __DIR__ . '/BaseModel.php';

class CommunityMember extends BaseModel {
    protected $table = 'tbl_artists';

    /**
     * Get member profile with user info
     * Unified: Now uses tbl_artists instead of tbl_community_members
     */
    public function getProfile($memberId) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name, u.email, u.role, u.created_at as member_since
            FROM tbl_artists a
            JOIN tbl_users u ON a.user_id = u.user_id
            WHERE a.artist_id = ?
        ");
        $stmt->execute([$memberId]);
        return $stmt->fetch();
    }

    /**
     * Update member profile
     * UNIFIED: Now supports artist fields + community member fields
     */
    public function updateProfile($memberId, $data) {
        // Fields supported by both artist portal and community portal
        $allowedFields = [
            'contact_number',
            'address',
            'interests',
            'bio',
            'biography',
            'profile_picture',
            'artistic_specialization',
            'facebook_link',
            'instagram_link',
            'website_link'
        ];
        
        $updateData = [];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return $this->response(false, 'No valid fields to update');
        }

        try {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $set = array_map(function($key) { return "$key = ?"; }, array_keys($updateData));
            $values = array_values($updateData);
            $values[] = $memberId;

            $query = "UPDATE {$this->table} SET " . implode(',', $set) . " WHERE artist_id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute($values);

            return $this->response(true, 'Profile updated successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Upload profile picture
     */
    public function uploadProfilePicture($memberId, $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->response(false, 'File upload error');
        }

        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExt, ALLOWED_EXTENSIONS)) {
            return $this->response(false, 'Invalid file format. Allowed: JPG, PNG, WEBP');
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            return $this->response(false, 'File too large. Maximum 5MB');
        }

        try {
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            $fileName = 'profile_' . $memberId . '_' . time() . '.' . $fileExt;
            $filePath = UPLOAD_DIR . $fileName;

            if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                return $this->response(false, 'Failed to upload file');
            }

            $stmt = $this->db->prepare("UPDATE tbl_artists SET profile_picture = ?, updated_at = NOW() WHERE artist_id = ?");
            $stmt->execute([$fileName, $memberId]);

            return $this->response(true, 'Profile picture uploaded successfully', [
                'image_url' => UPLOAD_URL . $fileName
            ]);
        } catch (Exception $e) {
            return $this->response(false, 'Upload failed: ' . $e->getMessage());
        }
    }

    /**
     * Get member statistics
     */
    public function getStatistics($memberId) {
        $stats = [
            'favorites' => 0,
            'comments' => 0,
            'likes' => 0,
            'events_registered' => 0
        ];

        try {
            // Favorites
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_favorites WHERE member_id = ?");
            $stmt->execute([$memberId]);
            $stats['favorites'] = $stmt->fetch()['total'] ?? 0;

            // Comments
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_comments WHERE member_id = ?");
            $stmt->execute([$memberId]);
            $stats['comments'] = $stmt->fetch()['total'] ?? 0;

            // Likes
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_likes WHERE member_id = ?");
            $stmt->execute([$memberId]);
            $stats['likes'] = $stmt->fetch()['total'] ?? 0;

            // Events registered
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tbl_event_registrations WHERE member_id = ?");
            $stmt->execute([$memberId]);
            $stats['events_registered'] = $stmt->fetch()['total'] ?? 0;

            return $stats;
        } catch (Exception $e) {
            return $stats;
        }
    }
}
