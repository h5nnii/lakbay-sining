<?php
/**
 * UnifiedUserProfile Model
 * Provides unified user/artist profile management for both Community Portal and Artist Portal
 * Synchronizes data across both systems using the tbl_artists table
 */

require_once __DIR__ . '/BaseModel.php';

class UnifiedUserProfile extends BaseModel {
    protected $table = 'tbl_artists';

    /**
     * Get complete user profile with all fields
     */
    public function getFullProfile($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.role,
                    u.status,
                    u.created_at,
                    u.updated_at,
                    a.artist_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.contact_number,
                    a.address,
                    a.facebook_link,
                    a.instagram_link,
                    a.website_link,
                    a.interests,
                    a.bio,
                    a.verification_status,
                    a.number_of_artworks
                FROM tbl_users u
                LEFT JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE u.user_id = ?
            ");
            $stmt->execute([$userId]);
            $profile = $stmt->fetch();
            
            if (!$profile) {
                return $this->response(false, 'User not found');
            }
            
            return $this->response(true, 'Profile retrieved', $profile);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get profile by artist ID
     */
    public function getProfileByArtistId($artistId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.role,
                    u.status,
                    u.created_at,
                    u.updated_at,
                    a.artist_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.contact_number,
                    a.address,
                    a.facebook_link,
                    a.instagram_link,
                    a.website_link,
                    a.interests,
                    a.bio,
                    a.verification_status,
                    a.number_of_artworks
                FROM tbl_users u
                JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE a.artist_id = ?
            ");
            $stmt->execute([$artistId]);
            $profile = $stmt->fetch();
            
            if (!$profile) {
                return $this->response(false, 'Profile not found');
            }
            
            return $this->response(true, 'Profile retrieved', $profile);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Update user profile with all fields
     */
    public function updateProfile($artistId, $data) {
        $allowedFields = [
            'biography',
            'bio',
            'artistic_specialization',
            'contact_number',
            'address',
            'facebook_link',
            'instagram_link',
            'website_link',
            'interests',
            'profile_picture',
            'verification_status'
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
            $values[] = $artistId;

            $query = "UPDATE tbl_artists SET " . implode(', ', $set) . " WHERE artist_id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute($values);

            return $this->response(true, 'Profile updated successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Update user basic info
     */
    public function updateUserInfo($userId, $full_name = null, $email = null) {
        try {
            $updates = [];
            $params = [];

            if ($full_name !== null) {
                $updates[] = "full_name = ?";
                $params[] = $full_name;
            }

            if ($email !== null) {
                $updates[] = "email = ?";
                $params[] = $email;
            }

            if (empty($updates)) {
                return $this->response(false, 'No fields to update');
            }

            $updates[] = "updated_at = NOW()";
            $params[] = $userId;

            $query = "UPDATE tbl_users SET " . implode(', ', $updates) . " WHERE user_id = ?";
            $stmt = $this->db->prepare($query);
            $stmt->execute($params);

            return $this->response(true, 'User information updated successfully');
        } catch (Exception $e) {
            return $this->response(false, 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Get contact links for public display
     */
    public function getContactLinks($artistId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    facebook_link,
                    instagram_link,
                    website_link,
                    contact_number
                FROM tbl_artists
                WHERE artist_id = ?
            ");
            $stmt->execute([$artistId]);
            $links = $stmt->fetch();

            if (!$links) {
                return $this->response(false, 'No contact information found');
            }

            return $this->response(true, 'Contact links retrieved', $links);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Get all artists/users with profile information
     */
    public function getAllProfiles($limit = 10, $offset = 0, $filters = []) {
        try {
            $query = "
                SELECT 
                    u.user_id,
                    u.full_name,
                    u.email,
                    u.role,
                    u.status,
                    a.artist_id,
                    a.biography,
                    a.artistic_specialization,
                    a.profile_picture,
                    a.contact_number,
                    a.address,
                    a.facebook_link,
                    a.instagram_link,
                    a.website_link,
                    a.verification_status,
                    a.number_of_artworks
                FROM tbl_users u
                LEFT JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE 1=1
            ";

            if (!empty($filters['role'])) {
                $query .= " AND u.role = '" . $this->db->quote($filters['role']) . "'";
            }

            if (!empty($filters['status'])) {
                $query .= " AND u.status = '" . $this->db->quote($filters['status']) . "'";
            }

            if (!empty($filters['search'])) {
                $search = '%' . $this->db->quote($filters['search']) . '%';
                $query .= " AND (u.full_name LIKE $search OR u.email LIKE $search OR a.biography LIKE $search)";
            }

            $query .= " ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";

            $stmt = $this->db->query($query);
            $profiles = $stmt->fetchAll();

            return $this->response(true, 'Profiles retrieved', $profiles);
        } catch (Exception $e) {
            return $this->response(false, 'Error: ' . $e->getMessage());
        }
    }

    /**
     * Synchronize profiles between systems
     */
    public function syncProfiles() {
        try {
            $syncCount = 0;
            
            // Find users without artist profiles
            $stmt = $this->db->query("
                SELECT u.user_id
                FROM tbl_users u
                LEFT JOIN tbl_artists a ON u.user_id = a.user_id
                WHERE a.artist_id IS NULL
                AND u.role IN ('Artist', 'Community Member')
            ");
            
            $orphanedUsers = $stmt->fetchAll();

            foreach ($orphanedUsers as $user) {
                $insert = $this->db->prepare("
                    INSERT INTO tbl_artists (user_id, created_at)
                    VALUES (?, NOW())
                ");
                $insert->execute([$user['user_id']]);
                $syncCount++;
            }

            return $this->response(true, "Synchronization complete. Created $syncCount new profiles.", [
                'synced_count' => $syncCount
            ]);
        } catch (Exception $e) {
            return $this->response(false, 'Sync failed: ' . $e->getMessage());
        }
    }
}
