<?php
$page_title = 'Pin Details';
include 'includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$pin_id = (int)$_GET['id'];
$query = "SELECT p.*, u.username, u.profile_image, u.id as user_id
          FROM pins p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = $pin_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    header('Location: index.php');
    exit();
}

$pin = mysqli_fetch_assoc($result);
?>

<div class="main-content">
    <div style="max-width: 1000px; margin: 40px auto; background: white; border-radius: 24px; padding: 32px; box-shadow: var(--shadow-hover);">
        <div style="text-align: center; margin-bottom: 24px;">
            <?php 
                $img_src = (strpos($pin['image_url'], 'http') === 0) 
                    ? htmlspecialchars($pin['image_url']) 
                    : 'uploads/pins/' . htmlspecialchars($pin['image_url']);
            ?>
            <img src="<?php echo $img_src; ?>" 
                 alt="<?php echo htmlspecialchars($pin['title']); ?>"
                 style="max-width: 100%; max-height: 70vh; border-radius: 16px;">
            <div style="margin-top: 16px; display: flex; gap: 12px; justify-content: center;">
                <button class="btn-secondary" onclick="downloadImage(<?php echo $pin_id; ?>)" style="padding: 10px 20px; font-size: 14px;">
                    <i class="fas fa-download"></i> Download
                </button>
            </div>
        </div>
        
        <h1 style="margin-bottom: 16px;"><?php echo htmlspecialchars($pin['title']); ?></h1>
        
        <?php if ($pin['description']): ?>
            <p style="margin-bottom: 24px; line-height: 1.6;"><?php echo nl2br(htmlspecialchars($pin['description'])); ?></p>
        <?php endif; ?>
        
        <div style="display: flex; align-items: center; gap: 12px; padding: 16px 0; border-top: 1px solid var(--border-color); justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="profile.php?id=<?php echo $pin['user_id']; ?>">
                    <div class="pin-user-avatar">
                        <?php echo strtoupper(substr($pin['username'], 0, 1)); ?>
                    </div>
                </a>
                <div>
                    <a href="profile.php?id=<?php echo $pin['user_id']; ?>" style="font-weight: 600; color: var(--text-color); text-decoration: none;">
                        <?php echo htmlspecialchars($pin['username']); ?>
                    </a>
                    <div style="font-size: 14px; color: var(--secondary-color);">
                        <?php echo timeAgo($pin['created_at']); ?>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 12px;">
                <?php if ($current_user): ?>
                    <?php 
                        $is_liked = hasLiked($current_user['id'], $pin_id);
                        $like_count = getLikeCount($pin_id);
                        $like_style = $is_liked ? 'background-color: #ad081b;' : '';
                    ?>
                    <button class="btn-primary like-btn-<?php echo $pin_id; ?>" style="padding: 10px 20px; font-size: 14px; <?php echo $like_style; ?>" onclick="toggleLike(<?php echo $pin_id; ?>)">
                        <i class="fas fa-heart"></i> <span class="like-count-<?php echo $pin_id; ?>"><?php echo $like_count; ?></span>
                    </button>
                    <button class="btn-primary save-btn" onclick="toggleSave(<?php echo $pin_id; ?>)" style="padding: 10px 20px; font-size: 14px;">
                        <i class="fas fa-bookmark"></i> Save
                    </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Comments Section -->
        <div style="margin-top: 32px; border-top: 1px solid var(--border-color); padding-top: 32px;">
            <h2 style="margin-bottom: 24px;">Comments (<?php 
                $comment_count_query = "SELECT COUNT(*) as count FROM comments WHERE pin_id = $pin_id";
                $comment_count_result = mysqli_query($conn, $comment_count_query);
                $comment_count = mysqli_fetch_assoc($comment_count_result)['count'];
                echo $comment_count;
            ?>)</h2>
            
            <?php if ($current_user): ?>
                <form id="comment-form" style="margin-bottom: 24px;">
                    <div style="display: flex; gap: 12px;">
                        <textarea id="comment-text" name="comment" placeholder="Add a comment..." required style="flex: 1; padding: 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; font-family: inherit; resize: vertical; min-height: 60px;"></textarea>
                        <button type="submit" class="btn-primary" style="padding: 10px 20px; align-self: flex-start;">Post</button>
                    </div>
                </form>
            <?php endif; ?>
            
            <div id="comments-container" style="display: flex; flex-direction: column; gap: 16px;">
                <?php 
                    $comments_query = "SELECT c.*, u.username, u.id as user_id 
                                      FROM comments c 
                                      JOIN users u ON c.user_id = u.id 
                                      WHERE c.pin_id = $pin_id 
                                      ORDER BY c.created_at DESC";
                    $comments_result = mysqli_query($conn, $comments_query);
                    
                    if (mysqli_num_rows($comments_result) > 0):
                        while ($comment = mysqli_fetch_assoc($comments_result)):
                ?>
                    <div style="padding: 12px; background: #f5f5f5; border-radius: 8px;">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                            <div style="font-weight: 600;">
                                <a href="profile.php?id=<?php echo $comment['user_id']; ?>" style="color: var(--text-color); text-decoration: none;">
                                    <?php echo htmlspecialchars($comment['username']); ?>
                                </a>
                            </div>
                            <div style="font-size: 12px; color: var(--secondary-color);">
                                <?php echo timeAgo($comment['created_at']); ?>
                            </div>
                        </div>
                        <p style="margin: 0 0 12px 0; color: var(--text-color);"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></p>
                        
                        <!-- Comment Actions -->
                        <div style="display: flex; gap: 16px; align-items: center; margin-bottom: 12px;">
                            <?php if ($current_user): ?>
                                <?php 
                                    $is_liked = hasLikedComment($current_user['id'], $comment['id']);
                                    $like_count = getCommentLikeCount($comment['id']);
                                    $like_style = $is_liked ? 'color: #ad081b;' : 'color: var(--secondary-color);';
                                ?>
                                <button onclick="toggleCommentLike(<?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; <?php echo $like_style; ?> font-size: 12px; padding: 0;">
                                    <i class="fas fa-heart"></i> <span class="comment-like-count-<?php echo $comment['id']; ?>"><?php echo $like_count; ?></span>
                                </button>
                                <button onclick="toggleReplyForm(<?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; color: var(--secondary-color); font-size: 12px; padding: 0;">
                                    Reply
                                </button>
                            <?php else: ?>
                                <span style="font-size: 12px; color: var(--secondary-color);">
                                    <i class="fas fa-heart"></i> <?php echo getCommentLikeCount($comment['id']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($current_user && $current_user['id'] == $comment['user_id']): ?>
                                <button onclick="deleteComment(<?php echo $comment['id']; ?>, <?php echo $pin_id; ?>)" style="background: none; border: none; cursor: pointer; color: #ad081b; font-size: 12px; padding: 0;">
                                    Delete
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Reply Form -->
                        <?php if ($current_user): ?>
                            <div id="reply-form-<?php echo $comment['id']; ?>" style="display: none; margin-bottom: 12px; padding: 12px; background: white; border-radius: 6px;">
                                <textarea class="reply-text-<?php echo $comment['id']; ?>" placeholder="Write a reply..." style="width: 100%; padding: 8px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 12px; font-family: inherit; min-height: 40px; resize: vertical;"></textarea>
                                <div style="margin-top: 8px; display: flex; gap: 8px;">
                                    <button onclick="postReply(<?php echo $comment['id']; ?>, <?php echo $pin_id; ?>)" class="btn-primary" style="padding: 6px 12px; font-size: 12px;">Post</button>
                                    <button onclick="toggleReplyForm(<?php echo $comment['id']; ?>)" style="padding: 6px 12px; font-size: 12px; background: #f5f5f5; border: 1px solid var(--border-color); border-radius: 4px; cursor: pointer;">Cancel</button>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Replies -->
                        <div id="replies-<?php echo $comment['id']; ?>" style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #ddd;">
                            <?php 
                                $replies_result = getCommentReplies($comment['id']);
                                $reply_count = mysqli_num_rows($replies_result);
                                
                                if ($reply_count > 0):
                                    while ($reply = mysqli_fetch_assoc($replies_result)):
                            ?>
                                <div style="padding: 8px; background: white; border-radius: 4px; margin-bottom: 8px;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 4px;">
                                        <div style="font-weight: 600; font-size: 12px;">
                                            <a href="profile.php?id=<?php echo $reply['user_id']; ?>" style="color: var(--text-color); text-decoration: none;">
                                                <?php echo htmlspecialchars($reply['username']); ?>
                                            </a>
                                        </div>
                                        <div style="font-size: 11px; color: var(--secondary-color);">
                                            <?php echo timeAgo($reply['created_at']); ?>
                                        </div>
                                    </div>
                                    <p style="margin: 0 0 8px 0; color: var(--text-color); font-size: 12px;"><?php echo nl2br(htmlspecialchars($reply['reply'])); ?></p>
                                    
                                    <!-- Reply Actions -->
                                    <div style="display: flex; gap: 12px; align-items: center;">
                                        <?php if ($current_user): ?>
                                            <?php 
                                                $is_liked = hasLikedReply($current_user['id'], $reply['id']);
                                                $like_count = getReplyLikeCount($reply['id']);
                                                $like_style = $is_liked ? 'color: #ad081b;' : 'color: var(--secondary-color);';
                                            ?>
                                            <button onclick="toggleReplyLike(<?php echo $reply['id']; ?>, <?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; <?php echo $like_style; ?> font-size: 11px; padding: 0;">
                                                <i class="fas fa-heart"></i> <span class="reply-like-count-<?php echo $reply['id']; ?>"><?php echo $like_count; ?></span>
                                            </button>
                                            <button onclick="toggleNestedReplyForm(<?php echo $reply['id']; ?>, <?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; color: var(--secondary-color); font-size: 11px; padding: 0;">
                                                Reply
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size: 11px; color: var(--secondary-color);">
                                                <i class="fas fa-heart"></i> <?php echo getReplyLikeCount($reply['id']); ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <?php if ($current_user && $current_user['id'] == $reply['user_id']): ?>
                                            <button onclick="deleteReply(<?php echo $reply['id']; ?>, <?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; color: #ad081b; font-size: 11px; padding: 0;">
                                                Delete
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Nested Reply Form -->
                                    <?php if ($current_user): ?>
                                        <div id="nested-reply-form-<?php echo $reply['id']; ?>" style="display: none; margin-top: 8px; padding: 8px; background: #f9f9f9; border-radius: 4px;">
                                            <textarea class="nested-reply-text-<?php echo $reply['id']; ?>" placeholder="Write a reply..." style="width: 100%; padding: 6px; border: 1px solid var(--border-color); border-radius: 4px; font-size: 11px; font-family: inherit; min-height: 35px; resize: vertical;"></textarea>
                                            <div style="margin-top: 6px; display: flex; gap: 6px;">
                                                <button onclick="postNestedReply(<?php echo $reply['id']; ?>, <?php echo $comment['id']; ?>)" class="btn-primary" style="padding: 4px 10px; font-size: 11px;">Reply</button>
                                                <button onclick="toggleNestedReplyForm(<?php echo $reply['id']; ?>, <?php echo $comment['id']; ?>)" style="padding: 4px 10px; font-size: 11px; background: #f5f5f5; border: 1px solid var(--border-color); border-radius: 4px; cursor: pointer;">Cancel</button>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Nested Replies -->
                                    <div id="nested-replies-<?php echo $reply['id']; ?>" style="margin-top: 8px; padding-left: 12px; border-left: 2px solid #ddd;">
                                        <?php 
                                            // Get replies to this reply
                                            $nested_query = "SELECT r.*, u.username, u.id as user_id 
                                                           FROM comment_replies r 
                                                           JOIN users u ON r.user_id = u.id 
                                                           WHERE r.comment_id = $pin_id AND r.parent_reply_id = " . (int)$reply['id'] . " 
                                                           ORDER BY r.created_at ASC";
                                            $nested_result = @mysqli_query($conn, $nested_query);
                                            $nested_count = $nested_result ? mysqli_num_rows($nested_result) : 0;
                                            
                                            if ($nested_count > 0):
                                                while ($nested_reply = mysqli_fetch_assoc($nested_result)):
                                        ?>
                                            <div style="padding: 6px; background: #fafafa; border-radius: 3px; margin-bottom: 6px; font-size: 11px;">
                                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 3px;">
                                                    <div style="font-weight: 600;">
                                                        <a href="profile.php?id=<?php echo $nested_reply['user_id']; ?>" style="color: var(--text-color); text-decoration: none;">
                                                            <?php echo htmlspecialchars($nested_reply['username']); ?>
                                                        </a>
                                                    </div>
                                                    <div style="font-size: 10px; color: var(--secondary-color);">
                                                        <?php echo timeAgo($nested_reply['created_at']); ?>
                                                    </div>
                                                </div>
                                                <p style="margin: 0 0 4px 0; color: var(--text-color);"><?php echo nl2br(htmlspecialchars($nested_reply['reply'])); ?></p>
                                                <?php if ($current_user && $current_user['id'] == $nested_reply['user_id']): ?>
                                                    <button onclick="deleteReply(<?php echo $nested_reply['id']; ?>, <?php echo $comment['id']; ?>)" style="background: none; border: none; cursor: pointer; color: #ad081b; font-size: 10px; padding: 0;">
                                                        Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php 
                                                endwhile;
                                            endif;
                                        ?>
                                    </div>
                                </div>
                            <?php 
                                    endwhile;
                                else:
                            ?>
                                <p style="color: var(--secondary-color); font-size: 12px; margin: 0;">No replies yet</p>
                            <?php 
                                endif;
                            ?>
                        </div>
                    </div>
                <?php 
                        endwhile;
                    else:
                ?>
                    <p style="color: var(--secondary-color); text-align: center;">No comments yet. Be the first to comment!</p>
                <?php 
                    endif;
                ?>
            </div>
        </div>
        
        <script>
            function downloadImage(pinId) {
                window.location.href = 'download-image.php?pin_id=' + pinId;
            }
            
            function toggleLike(pinId) {
                fetch('ajax/toggle-like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'pin_id=' + pinId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const btn = document.querySelector('.like-btn-' + pinId);
                        const countSpan = document.querySelector('.like-count-' + pinId);
                        if (data.action === 'liked') {
                            btn.style.backgroundColor = '#ad081b';
                        } else {
                            btn.style.backgroundColor = 'var(--primary-color)';
                        }
                        countSpan.textContent = data.count;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to like pin');
                });
            }
            
            function toggleSave(pinId) {
                fetch('ajax/toggle-save.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'pin_id=' + pinId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const btn = document.querySelector('.save-btn');
                        if (data.action === 'saved') {
                            btn.style.backgroundColor = '#ad081b';
                            btn.innerHTML = '<i class="fas fa-bookmark"></i> Saved';
                        } else {
                            btn.style.backgroundColor = 'var(--primary-color)';
                            btn.innerHTML = '<i class="fas fa-bookmark"></i> Save';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to save pin');
                });
            }
            
            document.getElementById('comment-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const pinId = <?php echo $pin_id; ?>;
                const commentText = document.getElementById('comment-text').value;
                
                fetch('ajax/add-comment.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'pin_id=' + pinId + '&comment=' + encodeURIComponent(commentText)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('comment-text').value = '';
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to post comment'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to post comment');
                });
            });
            
            function deleteComment(commentId, pinId) {
                if (confirm('Are you sure you want to delete this comment?')) {
                    fetch('ajax/delete-comment.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'comment_id=' + commentId + '&pin_id=' + pinId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + (data.message || 'Failed to delete comment'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete comment');
                    });
                }
            }
            
            function toggleCommentLike(commentId) {
                fetch('ajax/toggle-comment-like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'comment_id=' + commentId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const countSpan = document.querySelector('.comment-like-count-' + commentId);
                        const btn = event.target.closest('button');
                        if (data.action === 'liked') {
                            btn.style.color = '#ad081b';
                        } else {
                            btn.style.color = 'var(--secondary-color)';
                        }
                        countSpan.textContent = data.count;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to like comment');
                });
            }
            
            function toggleReplyForm(commentId) {
                const form = document.getElementById('reply-form-' + commentId);
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
                if (form.style.display === 'block') {
                    document.querySelector('.reply-text-' + commentId).focus();
                }
            }
            
            function postReply(commentId, pinId) {
                const replyText = document.querySelector('.reply-text-' + commentId).value.trim();
                
                if (!replyText) {
                    alert('Reply cannot be empty');
                    return;
                }
                
                fetch('ajax/add-reply.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'comment_id=' + commentId + '&reply=' + encodeURIComponent(replyText)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to post reply'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to post reply');
                });
            }
            
            function deleteReply(replyId, commentId) {
                if (confirm('Are you sure you want to delete this reply?')) {
                    fetch('ajax/delete-reply.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'reply_id=' + replyId + '&comment_id=' + commentId
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + (data.message || 'Failed to delete reply'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete reply');
                    });
                }
            }
            
            function toggleReplyLike(replyId, commentId) {
                fetch('ajax/toggle-reply-like.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'reply_id=' + replyId + '&comment_id=' + commentId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const countSpan = document.querySelector('.reply-like-count-' + replyId);
                        const btn = event.target.closest('button');
                        if (data.action === 'liked') {
                            btn.style.color = '#ad081b';
                        } else {
                            btn.style.color = 'var(--secondary-color)';
                        }
                        countSpan.textContent = data.count;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to like reply');
                });
            }
            
            function toggleNestedReplyForm(replyId, commentId) {
                const form = document.getElementById('nested-reply-form-' + replyId);
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
                if (form.style.display === 'block') {
                    document.querySelector('.nested-reply-text-' + replyId).focus();
                }
            }
            
            function postNestedReply(replyId, commentId) {
                const replyText = document.querySelector('.nested-reply-text-' + replyId).value.trim();
                
                if (!replyText) {
                    alert('Reply cannot be empty');
                    return;
                }
                
                fetch('ajax/add-nested-reply.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'parent_reply_id=' + replyId + '&comment_id=' + commentId + '&reply=' + encodeURIComponent(replyText)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + (data.message || 'Failed to post reply'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to post reply');
                });
            }
        </script>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
