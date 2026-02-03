<?php 
$page_title = "Messages"; 
include "includes/header.php"; 
checkLogin();

$current_user_id = $current_user['id'];
$conversations = getConversations($current_user_id);
$selected_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$selected_user = null;
$messages = null;

if ($selected_user_id) {
    $selected_user = getUserById($selected_user_id);
    if (!$selected_user) {
        header('Location: messages.php');
        exit();
    }
    $messages = getConversationMessages($current_user_id, $selected_user_id);
    
    // Mark messages as read
    mysqli_query($conn, "UPDATE messages SET is_read = TRUE WHERE sender_id = $selected_user_id AND receiver_id = $current_user_id");
}
?>

<div class="main-content">
    <div style="max-width: 1200px; margin: 0 auto; display: flex; height: calc(100vh - 200px); gap: 20px;">
        <!-- Conversations List -->
        <div style="width: 300px; border-right: 1px solid var(--border-color); padding-right: 20px; overflow-y: auto;">
            <h2 style="margin-bottom: 20px;">Messages</h2>
            
            <!-- Search Users -->
            <div style="margin-bottom: 20px;">
                <input type="text" id="user-search" placeholder="Search users..." 
                       style="width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px;">
                <div id="search-results" style="margin-top: 10px; display: none;">
                </div>
            </div>
            
            <h3 style="margin-bottom: 12px; font-size: 14px; color: var(--secondary-color);">Recent Conversations</h3>
            
            <?php 
            $conversation_count = mysqli_num_rows($conversations);
            if ($conversation_count > 0):
                while ($conv = mysqli_fetch_assoc($conversations)):
                    $other_user = getUserById($conv['other_user_id']);
                    $active_class = $selected_user_id === (int)$conv['other_user_id'] ? 'active' : '';
            ?>
                <a href="messages.php?user_id=<?php echo $conv['other_user_id']; ?>" 
                   style="display: block; padding: 12px; background: <?php echo $selected_user_id === (int)$conv['other_user_id'] ? '#f0f0f0' : 'transparent'; ?>; border-radius: 8px; text-decoration: none; margin-bottom: 8px; cursor: pointer; transition: background 0.2s;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 10px; flex: 1;">
                            <div class="pin-user-avatar" style="width: 40px; height: 40px;">
                                <?php echo strtoupper(substr($other_user['username'], 0, 1)); ?>
                            </div>
                            <div style="flex: 1; min-width: 0;">
                                <div style="font-weight: 600; color: var(--text-color);"><?php echo htmlspecialchars($other_user['username']); ?></div>
                                <div style="font-size: 12px; color: var(--secondary-color);"><?php echo timeAgo($conv['last_message_time']); ?></div>
                            </div>
                        </div>
                        <?php if ($conv['unread_count'] > 0): ?>
                            <div style="background: #ad081b; color: white; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 600;">
                                <?php echo $conv['unread_count']; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </a>
            <?php 
                endwhile;
            else:
            ?>
                <p style="color: var(--secondary-color); text-align: center; margin-top: 20px;">No conversations yet</p>
            <?php 
            endif;
            ?>
        </div>
        
        <!-- Chat Area -->
        <div style="flex: 1; display: flex; flex-direction: column;">
            <?php if ($selected_user): 
                $selected_user_online = isUserOnline($selected_user_id);
                $selected_user_status = getLastSeenTime($selected_user_id);
            ?>
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 16px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <h2 style="margin-bottom: 4px;"><?php echo htmlspecialchars($selected_user['username']); ?></h2>
                            <div style="font-size: 12px; color: <?php echo $selected_user_online ? '#31a24c' : 'var(--secondary-color)'; ?>; display: flex; align-items: center; gap: 6px;">
                                <?php if ($selected_user_online): ?>
                                    <span style="display: inline-block; width: 8px; height: 8px; background: #31a24c; border-radius: 50%;"></span>
                                <?php endif; ?>
                                <?php echo $selected_user_status; ?>
                            </div>
                        </div>
                    </div>
                    <a href="profile.php?id=<?php echo $selected_user['id']; ?>" style="font-size: 12px; color: var(--primary-color); text-decoration: none;">View profile</a>
                </div>
                
                <div id="messages-container" style="flex: 1; overflow-y: auto; margin-bottom: 16px; padding: 16px 0;">
                    <?php 
                    if (mysqli_num_rows($messages) > 0):
                        while ($msg = mysqli_fetch_assoc($messages)):
                            $is_sent = $msg['sender_id'] == $current_user_id;
                            $status = $msg['status'] ?? 'sent';
                    ?>
                        <div style="display: flex; justify-content: <?php echo $is_sent ? 'flex-end' : 'flex-start'; ?>; margin-bottom: 12px; align-items: flex-end; gap: 4px;">
                            <div style="max-width: 60%; background: <?php echo $is_sent ? '#ad081b' : 'var(--border-color)'; ?>; color: <?php echo $is_sent ? 'white' : 'var(--text-color)'; ?>; padding: 12px 16px; border-radius: 16px; word-wrap: break-word;">
                                <p style="margin: 0; font-size: 14px;"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                <div style="font-size: 11px; margin-top: 4px; opacity: 0.7;"><?php echo timeAgo($msg['created_at']); ?></div>
                            </div>
                            <?php if ($is_sent): ?>
                                <span style="font-size: 12px; color: var(--secondary-color); min-width: 60px; text-align: right;">
                                    <?php 
                                        if ($status === 'seen') {
                                            echo '✓✓';
                                        } elseif ($status === 'delivered') {
                                            echo '✓';
                                        } else {
                                            echo '✕';
                                        }
                                    ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php 
                        endwhile;
                    else:
                    ?>
                        <p style="color: var(--secondary-color); text-align: center;">No messages yet. Start a conversation!</p>
                    <?php 
                    endif;
                    ?>
                    <div id="typing-indicator" style="display: none; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 6px; color: var(--secondary-color); font-size: 12px;">
                            <span><?php echo htmlspecialchars($selected_user['username']); ?> is typing</span>
                            <span style="display: inline-flex; gap: 3px;">
                                <span style="width: 6px; height: 6px; background: var(--secondary-color); border-radius: 50%; animation: typing 1.4s infinite;">.</span>
                                <span style="width: 6px; height: 6px; background: var(--secondary-color); border-radius: 50%; animation: typing 1.4s infinite 0.2s;">.</span>
                                <span style="width: 6px; height: 6px; background: var(--secondary-color); border-radius: 50%; animation: typing 1.4s infinite 0.4s;">.</span>
                            </span>
                        </div>
                    </div>
                </div>
                
                <style>
                    @keyframes typing {
                        0%, 60%, 100% { opacity: 0.3; }
                        30% { opacity: 1; }
                    }
                </style>
                
                <form id="message-form" style="display: flex; gap: 8px;">
                    <textarea id="message-text" placeholder="Type a message..." required style="flex: 1; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; font-family: inherit; resize: vertical; min-height: 40px;"></textarea>
                    <button type="submit" class="btn-primary" style="padding: 10px 20px; align-self: flex-end;">Send</button>
                </form>
                
                <script>
                    let typingTimeout;
                    const selectedUserId = <?php echo $selected_user_id; ?>;
                    
                    // Check typing status every 500ms
                    setInterval(function() {
                        fetch('ajax/check-typing.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'other_user_id=' + selectedUserId
                        })
                        .then(response => response.json())
                        .then(data => {
                            const typingInd = document.getElementById('typing-indicator');
                            if (data.typing) {
                                typingInd.style.display = 'block';
                            } else {
                                typingInd.style.display = 'none';
                            }
                        });
                    }, 500);
                    
                    // Mark messages as seen when viewing conversation
                    window.addEventListener('focus', function() {
                        fetch('ajax/set-seen.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                            body: 'other_user_id=' + selectedUserId
                        });
                    });
                    
                    // Set typing status
                    document.getElementById('message-text').addEventListener('input', function() {
                        fetch('ajax/set-typing.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/x-www-form-urlencoded'}
                        });
                    });
                    
                    document.getElementById('message-form').addEventListener('submit', function(e) {
                        e.preventDefault();
                        const messageText = document.getElementById('message-text').value.trim();
                        
                        if (!messageText) {
                            alert('Message cannot be empty');
                            return;
                        }
                        
                        fetch('ajax/send-message.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                            },
                            body: 'receiver_id=' + selectedUserId + '&message=' + encodeURIComponent(messageText)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                location.reload();
                            } else {
                                alert('Error: ' + (data.message || 'Failed to send message'));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Failed to send message');
                        });
                    });
                </script>
            <?php else: ?>
                <div style="display: flex; align-items: center; justify-content: center; height: 100%;">
                    <div style="text-align: center;">
                        <i class="fas fa-comments" style="font-size: 64px; color: var(--secondary-color); margin-bottom: 20px;"></i>
                        <h2 style="color: var(--secondary-color);">Select a conversation</h2>
                        <p style="color: var(--secondary-color);">Choose a user to start messaging</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    document.getElementById('user-search').addEventListener('input', function(e) {
        const query = e.target.value.trim();
        const searchResults = document.getElementById('search-results');
        
        if (!query) {
            searchResults.style.display = 'none';
            return;
        }
        
        fetch('ajax/search-users.php?q=' + encodeURIComponent(query))
            .then(response => response.json())
            .then(data => {
                if (data.users && data.users.length > 0) {
                    let html = '';
                    data.users.forEach(user => {
                        html += `
                            <a href="messages.php?user_id=${user.id}" 
                               style="display: block; padding: 8px; background: var(--border-color); border-radius: 6px; margin-bottom: 6px; text-decoration: none; cursor: pointer;">
                                <div style="font-weight: 600; color: var(--text-color);">${user.username}</div>
                                <div style="font-size: 12px; color: var(--secondary-color);">${user.full_name || 'No name'}</div>
                            </a>
                        `;
                    });
                    searchResults.innerHTML = html;
                    searchResults.style.display = 'block';
                } else {
                    searchResults.innerHTML = '<p style="color: var(--secondary-color); font-size: 12px;">No users found</p>';
                    searchResults.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                searchResults.innerHTML = '<p style="color: #ad081b; font-size: 12px;">Search error</p>';
                searchResults.style.display = 'block';
            });
    });
</script>

<?php include "includes/footer.php"; ?>
