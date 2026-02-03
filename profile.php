<?php
$page_title = 'Profile';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$profile_id = (int)$_GET['id'];
$profile_user = getUserById($profile_id);

if (!$profile_user) {
    header('Location: index.php');
    exit();
}

$pins_query = "SELECT * FROM pins WHERE user_id = $profile_id ORDER BY created_at DESC";
$pins_result = mysqli_query($conn, $pins_query);
$pins_count = mysqli_num_rows($pins_result);
?>

<div class="main-content">
    <div class="profile-header">
        <?php 
            $first_letter = strtoupper(substr($profile_user['username'], 0, 1));
            $is_online = isUserOnline($profile_id);
        ?>
        <div class="profile-avatar-wrapper">
            <div class="profile-avatar profile-avatar-initial">
                <?php echo $first_letter; ?>
            </div>
            <?php if ($is_online): ?>
                <div style="position: absolute; bottom: 0; right: 0; width: 16px; height: 16px; background: #31a24c; border: 3px solid white; border-radius: 50%;"></div>
            <?php endif; ?>
        </div>
        
        <h1 class="profile-name">
            <?php echo htmlspecialchars($profile_user['full_name'] ?: $profile_user['username']); ?>
        </h1>
        
        <div class="profile-username">@<?php echo htmlspecialchars($profile_user['username']); ?></div>
        
        <div style="font-size: 12px; color: <?php echo $is_online ? '#31a24c' : 'var(--secondary-color)'; ?>; margin-bottom: 8px; font-weight: 500;">
            <?php echo getLastSeenTime($profile_id); ?>
        </div>
        
        <?php if ($profile_user['bio']): ?>
            <div class="profile-bio"><?php echo nl2br(htmlspecialchars($profile_user['bio'])); ?></div>
        <?php endif; ?>
        
        <div class="profile-stats">
            <div class="stat">
                <div class="stat-number"><?php echo $pins_count; ?></div>
                <div class="stat-label">Pins</div>
            </div>
        </div>
        
        <?php if ($current_user && $current_user['id'] == $profile_id): ?>
            <a href="edit-profile.php" class="btn-secondary">Edit Profile</a>
        <?php elseif ($current_user): ?>
            <div style="display: flex; gap: 10px;">
                <a href="messages.php?user_id=<?php echo $profile_id; ?>" class="btn-primary">Message</a>
                <?php 
                    $friendship_status = getFriendshipStatus($current_user['id'], $profile_id);
                    if ($friendship_status === 'accepted'):
                ?>
                    <button class="btn-secondary" onclick="removeFriend(<?php echo $profile_id; ?>)">Remove Friend</button>
                <?php elseif ($friendship_status === 'pending'): ?>
                    <button class="btn-secondary" disabled>Friend Request Sent</button>
                <?php else: ?>
                    <button class="btn-primary" onclick="sendFriendRequest(<?php echo $profile_id; ?>)">Add Friend</button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function sendFriendRequest(userId) {
            fetch('ajax/send-friend-request.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'receiver_id=' + userId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Failed to send friend request'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to send friend request');
            });
        }

        function removeFriend(userId) {
            if (confirm('Remove this friend?')) {
                fetch('ajax/remove-friend.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'friend_id=' + userId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to remove friend'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to remove friend');
                });
            }
        }
    </script>
    </div>
    
    <?php if ($pins_count > 0): ?>
        <div class="masonry-grid">
            <?php while ($pin = mysqli_fetch_assoc($pins_result)): ?>
                <div class="pin-card" onclick="window.location='pin.php?id=<?php echo $pin['id']; ?>'">
                    <?php 
                        $img_src = (strpos($pin['image_url'], 'http') === 0) 
                            ? htmlspecialchars($pin['image_url']) 
                            : 'uploads/pins/' . htmlspecialchars($pin['image_url']);
                    ?>
                    <img src="<?php echo $img_src; ?>" 
                         alt="<?php echo htmlspecialchars($pin['title']); ?>" 
                         class="pin-image">
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-thumbtack"></i>
            <h2>No pins yet</h2>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
