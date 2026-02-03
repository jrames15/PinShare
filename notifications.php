<?php 
$page_title = "Notifications"; 
include "includes/header.php"; 
checkLogin();

$current_user_id = $current_user['id'];
$query = "SELECT n.*, u.username, u.id as actor_id, p.title as pin_title
          FROM notifications n
          JOIN users u ON n.actor_id = u.id
          LEFT JOIN pins p ON n.pin_id = p.id
          WHERE n.user_id = $current_user_id
          ORDER BY n.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<div class="main-content">
    <div style="max-width: 800px; margin: 40px auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1 style="margin: 0;">Notifications</h1>
            <?php 
            $count_query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = $current_user_id AND is_read = FALSE";
            $count_result = mysqli_query($conn, $count_query);
            $unread_count = mysqli_fetch_assoc($count_result)['count'];
            
            if ($unread_count > 0):
            ?>
                <button onclick="markAllAsRead()" class="btn-primary" style="padding: 10px 20px;">Mark all as read</button>
            <?php endif; ?>
        </div>
        
        <?php if (mysqli_num_rows($result) > 0): ?>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php while ($notif = mysqli_fetch_assoc($result)): 
                    $actor = getUserById($notif['actor_id']);
                    $is_read = $notif['is_read'];
                    $bg_color = $is_read ? 'transparent' : '#f5f5f5';
                ?>
                    <div style="padding: 16px; background: <?php echo $bg_color; ?>; border: 1px solid var(--border-color); border-radius: 8px; display: flex; gap: 12px; align-items: flex-start;">
                        <a href="profile.php?id=<?php echo $notif['actor_id']; ?>">
                            <div class="pin-user-avatar" style="width: 48px; height: 48px; flex-shrink: 0;">
                                <?php echo strtoupper(substr($actor['username'], 0, 1)); ?>
                            </div>
                        </a>
                        
                        <div style="flex: 1; min-width: 0;">
                            <div style="margin-bottom: 4px;">
                                <a href="profile.php?id=<?php echo $notif['actor_id']; ?>" style="font-weight: 600; color: var(--text-color); text-decoration: none;">
                                    <?php echo htmlspecialchars($actor['username']); ?>
                                </a>
                                
                                <?php 
                                $action_text = '';
                                $link = '';
                                
                                switch($notif['type']) {
                                    case 'like_pin':
                                        $action_text = 'liked your pin';
                                        $link = 'pin.php?id=' . $notif['pin_id'];
                                        break;
                                    case 'comment_pin':
                                        $action_text = 'commented on your pin';
                                        $link = 'pin.php?id=' . $notif['pin_id'];
                                        break;
                                    case 'reply_comment':
                                        $action_text = 'replied to your comment';
                                        $link = 'pin.php?id=' . $notif['pin_id'];
                                        break;
                                    case 'like_comment':
                                        $action_text = 'liked your comment';
                                        $link = 'pin.php?id=' . $notif['pin_id'];
                                        break;
                                    case 'message':
                                        $action_text = 'sent you a message';
                                        $link = 'messages.php?user_id=' . $notif['actor_id'];
                                        break;
                                    case 'friend_request':
                                        $action_text = 'sent you a friend request';
                                        $link = 'friends.php';
                                        break;
                                    case 'friend_accepted':
                                        $action_text = 'accepted your friend request';
                                        $link = 'profile.php?id=' . $notif['actor_id'];
                                        break;
                                    default:
                                        $action_text = 'interacted with you';
                                }
                                ?>
                                
                                <span style="color: var(--text-color);"><?php echo $action_text; ?></span>
                                
                                <?php if ($notif['pin_title']): ?>
                                    <a href="<?php echo $link; ?>" style="color: var(--primary-color); text-decoration: none;">
                                        "<?php echo htmlspecialchars(substr($notif['pin_title'], 0, 50)); ?><?php echo strlen($notif['pin_title']) > 50 ? '...' : ''; ?>"
                                    </a>
                                <?php elseif ($link): ?>
                                    <a href="<?php echo $link; ?>" style="color: var(--primary-color); text-decoration: none;">View</a>
                                <?php endif; ?>
                            </div>
                            
                            <div style="font-size: 12px; color: var(--secondary-color);">
                                <?php echo timeAgo($notif['created_at']); ?>
                            </div>
                        </div>
                        
                        <?php if (!$is_read): ?>
                            <button onclick="markAsRead(<?php echo $notif['id']; ?>)" style="padding: 6px 12px; background: var(--primary-color); color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px;">Mark as read</button>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 60px 20px;">
                <i class="fas fa-bell" style="font-size: 64px; color: var(--secondary-color); margin-bottom: 20px;"></i>
                <h2 style="color: var(--secondary-color);">No notifications yet</h2>
                <p style="color: var(--secondary-color);">When someone interacts with your pins, you'll see it here</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
    function markAsRead(notificationId) {
        fetch('ajax/mark-notification-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'notification_id=' + notificationId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        })
        .catch(error => console.error('Error:', error));
    }
    
    function markAllAsRead() {
        fetch('ajax/mark-all-notifications-read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        })
        .catch(error => console.error('Error:', error));
    }
</script>

<?php include "includes/footer.php"; ?>
