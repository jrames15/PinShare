<?php 
$page_title = "Friends"; 
include "includes/header.php"; 
checkLogin();

$current_user_id = $current_user['id'];

// Get pending friend requests
$pending_query = "SELECT f.*, u.username, u.full_name, u.id as user_id FROM friendships f 
                  JOIN users u ON f.requester_id = u.id 
                  WHERE f.receiver_id = $current_user_id AND f.status = 'pending'
                  ORDER BY f.created_at DESC";
$pending_result = mysqli_query($conn, $pending_query);

// Get accepted friends
$friends_query = "SELECT u.*, f.created_at as friend_since FROM users u 
                  JOIN friendships f ON (u.id = f.requester_id OR u.id = f.receiver_id)
                  WHERE (f.requester_id = $current_user_id OR f.receiver_id = $current_user_id)
                  AND f.status = 'accepted'
                  AND u.id != $current_user_id
                  ORDER BY f.created_at DESC";
$friends_result = mysqli_query($conn, $friends_query);
?>

<div class="main-content">
    <div style="max-width: 600px; margin: 0 auto;">
        <!-- Pending Requests -->
        <?php 
        $pending_count = mysqli_num_rows($pending_result);
        if ($pending_count > 0):
        ?>
            <div style="margin-bottom: 40px;">
                <h2 style="margin-bottom: 20px;">Friend Requests (<?php echo $pending_count; ?>)</h2>
                
                <?php 
                while ($request = mysqli_fetch_assoc($pending_result)):
                    $requester_id = (int)$request['user_id'];
                ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #fafafa; border-radius: 8px; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div class="pin-user-avatar" style="width: 40px; height: 40px;">
                                <?php echo strtoupper(substr($request['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight: 600;"><?php echo htmlspecialchars($request['username']); ?></div>
                                <div style="font-size: 12px; color: var(--secondary-color);"><?php echo htmlspecialchars($request['full_name'] ?: ''); ?></div>
                            </div>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <button class="btn-primary" style="padding: 8px 16px; font-size: 12px;" onclick="acceptFriendRequest(<?php echo $requester_id; ?>)">Accept</button>
                            <button class="btn-secondary" style="padding: 8px 16px; font-size: 12px;" onclick="rejectFriendRequest(<?php echo $requester_id; ?>)">Reject</button>
                        </div>
                    </div>
                <?php 
                endwhile;
                ?>
            </div>
        <?php 
        endif;
        ?>
        
        <!-- Friends List -->
        <div>
            <h2 style="margin-bottom: 20px;">Friends (<?php echo mysqli_num_rows($friends_result); ?>)</h2>
            
            <?php 
            if (mysqli_num_rows($friends_result) > 0):
                while ($friend = mysqli_fetch_assoc($friends_result)):
                    $friend_id = (int)$friend['id'];
                ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #fafafa; border-radius: 8px; margin-bottom: 12px;">
                        <a href="profile.php?id=<?php echo $friend_id; ?>" style="display: flex; align-items: center; gap: 12px; text-decoration: none; flex: 1;">
                            <div class="pin-user-avatar" style="width: 40px; height: 40px;">
                                <?php echo strtoupper(substr($friend['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight: 600; color: var(--text-color);"><?php echo htmlspecialchars($friend['username']); ?></div>
                                <div style="font-size: 12px; color: var(--secondary-color);"><?php echo htmlspecialchars($friend['full_name'] ?: ''); ?></div>
                            </div>
                        </a>
                        <button class="btn-secondary" style="padding: 8px 16px; font-size: 12px;" onclick="removeFriendFromList(<?php echo $friend_id; ?>)">Remove</button>
                    </div>
                <?php 
                endwhile;
            else:
            ?>
                <p style="color: var(--secondary-color); text-align: center;">No friends yet. Add some!</p>
            <?php 
            endif;
            ?>
        </div>
    </div>
</div>

<script>
    function acceptFriendRequest(userId) {
        fetch('ajax/accept-friend-request.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'requester_id=' + userId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed'));
            }
        });
    }

    function rejectFriendRequest(userId) {
        fetch('ajax/reject-friend-request.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'requester_id=' + userId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.message || 'Failed'));
            }
        });
    }

    function removeFriendFromList(userId) {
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
                    alert('Error: ' + (data.message || 'Failed'));
                }
            });
        }
    }
</script>

<?php include "includes/footer.php"; ?>
