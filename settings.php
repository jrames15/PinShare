<?php
$page_title = "Settings";
include "includes/header.php";
checkLogin();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'account';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $query = "SELECT password FROM users WHERE id = $user_id";
        $result = mysqli_query($conn, $query);
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($current_password, $user['password'])) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = $user_id";
            
            if (mysqli_query($conn, $update_query)) {
                $success = 'Password changed successfully!';
            } else {
                $error = 'Failed to update password.';
            }
        } else {
            $error = 'Current password is incorrect.';
        }
    }
}
?>

<div class="main-content" style="display: flex; gap: 32px; max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <!-- Sidebar -->
    <div style="width: 240px; flex-shrink: 0;">
        <div style="position: sticky; top: 100px;">
            <h2 style="margin: 0 0 16px 0; font-size: 16px; font-weight: 600; color: var(--text-color);">Settings</h2>
            <nav style="display: flex; flex-direction: column; gap: 8px;">
                <a href="?tab=account" class="settings-nav-item" style="<?php echo $active_tab === 'account' ? 'background: #f0f0f0; font-weight: 600;' : ''; ?>">
                    <i class="fas fa-user-circle"></i> Account
                </a>
                <a href="?tab=notifications" class="settings-nav-item" style="<?php echo $active_tab === 'notifications' ? 'background: #f0f0f0; font-weight: 600;' : ''; ?>">
                    <i class="fas fa-bell"></i> Notifications
                </a>
                <a href="?tab=privacy" class="settings-nav-item" style="<?php echo $active_tab === 'privacy' ? 'background: #f0f0f0; font-weight: 600;' : ''; ?>">
                    <i class="fas fa-lock"></i> Privacy
                </a>
                <a href="?tab=security" class="settings-nav-item" style="<?php echo $active_tab === 'security' ? 'background: #f0f0f0; font-weight: 600;' : ''; ?>">
                    <i class="fas fa-shield-alt"></i> Security
                </a>
            </nav>
        </div>
    </div>
    
    <!-- Main Content -->
    <div style="flex: 1; max-width: 600px;">
        <?php if ($success): ?>
            <div style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Account Settings -->
        <?php if ($active_tab === 'account'): ?>
            <div>
                <h1 style="margin: 0 0 24px 0; font-size: 24px;">Account</h1>
                
                <!-- Change Password -->
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 32px; margin-bottom: 32px;">
                    <h3 style="margin: 0 0 16px 0; font-size: 16px; font-weight: 600;">Change Password</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px;">Current Password</label>
                            <input type="password" name="current_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 16px;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px;">New Password</label>
                            <input type="password" name="new_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px;">Confirm New Password</label>
                            <input type="password" name="confirm_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                        </div>
                        
                        <button type="submit" class="btn-primary" style="width: 100%;">Save Password</button>
                    </form>
                </div>
                
                <!-- Delete Account -->
                <div>
                    <h3 style="margin: 0 0 16px 0; font-size: 16px; font-weight: 600; color: #dc3545;">Deactivate Account</h3>
                    <p style="color: var(--secondary-color); font-size: 14px; margin-bottom: 16px;">Once you deactivate your account, there is no going back. Please be certain.</p>
                    <button type="button" class="btn-secondary" onclick="document.getElementById('deleteModal').style.display='block'" style="background: #dc3545; color: white; border: none; cursor: pointer; padding: 10px 20px;">
                        Deactivate Account
                    </button>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Notifications Settings -->
        <?php if ($active_tab === 'notifications'): ?>
            <div>
                <h1 style="margin: 0 0 24px 0; font-size: 24px;">Notifications</h1>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_notifications">
                    
                    <!-- Likes & Comments -->
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Likes and comments</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Get notified when someone likes or comments on your pins</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="likes_comments" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Followers -->
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">New followers</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Get notified when someone follows you</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="followers" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Messages -->
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Messages</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Get notified when you receive new messages</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="messages" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Weekly Summary -->
                    <div style="padding-bottom: 20px; margin-bottom: 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Weekly digest</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Receive a weekly summary of your activity</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="weekly_digest">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%;">Save Settings</button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Privacy Settings -->
        <?php if ($active_tab === 'privacy'): ?>
            <div>
                <h1 style="margin: 0 0 24px 0; font-size: 24px;">Privacy</h1>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_privacy">
                    
                    <!-- Public Profile -->
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Public profile</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Make your profile visible to everyone</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="public_profile" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Show Activity -->
                    <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Show my activity</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Let others see what you're saving and pinning</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="show_activity" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Allow Messages -->
                    <div style="padding-bottom: 20px; margin-bottom: 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Allow messages</h3>
                                <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Let anyone send you messages</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="allow_messages" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn-primary" style="width: 100%;">Save Settings</button>
                </form>
            </div>
        <?php endif; ?>
        
        <!-- Security Settings -->
        <?php if ($active_tab === 'security'): ?>
            <div>
                <h1 style="margin: 0 0 24px 0; font-size: 24px;">Security</h1>
                
                <!-- Login Activity -->
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                    <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 600;">Recent login activity</h3>
                    <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; font-size: 13px; color: var(--secondary-color);">
                        <p style="margin: 0;">Last login: Today at <?php echo date('g:i A'); ?></p>
                    </div>
                </div>
                
                <!-- Connected Apps -->
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 20px;">
                    <h3 style="margin: 0 0 16px 0; font-size: 14px; font-weight: 600;">Connected apps</h3>
                    <p style="font-size: 13px; color: var(--secondary-color);">No connected apps</p>
                </div>
                
                <!-- Two-Factor Authentication -->
                <div style="border-bottom: 1px solid var(--border-color); padding-bottom: 20px; margin-bottom: 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 style="margin: 0 0 4px 0; font-size: 14px; font-weight: 600;">Two-factor authentication</h3>
                            <p style="margin: 0; font-size: 13px; color: var(--secondary-color);">Add an extra layer of security to your account</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="two_factor">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Account Modal -->
<div id="deleteModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
    <div style="background-color: white; margin: 50px auto; padding: 32px; border-radius: 12px; width: 90%; max-width: 500px;">
        <h2 style="margin: 0 0 16px 0;">Deactivate Account?</h2>
        <p style="color: var(--secondary-color); margin-bottom: 16px;">This action cannot be undone. All your pins, likes, and saved pins will be permanently deleted.</p>
        <p style="color: var(--secondary-color); margin-bottom: 20px;">Type <strong>DELETE</strong> to confirm:</p>
        
        <form method="POST" action="">
            <input type="hidden" name="action" value="delete_account">
            <input type="text" name="confirm_delete" placeholder="Type DELETE to confirm" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 20px; box-sizing: border-box;">
            
            <div style="display: flex; gap: 12px;">
                <button type="submit" class="btn-secondary" style="background: #dc3545; color: white; border: none; cursor: pointer; flex: 1;">Deactivate</button>
                <button type="button" class="btn-primary" onclick="document.getElementById('deleteModal').style.display='none'" style="flex: 1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<style>
.settings-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 8px;
    color: var(--text-color);
    text-decoration: none;
    font-size: 14px;
    transition: background 0.2s;
    cursor: pointer;
}

.settings-nav-item:hover {
    background: #f0f0f0;
}

.toggle-switch {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
    cursor: pointer;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: 0.3s;
    border-radius: 24px;
}

.toggle-slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 2px;
    bottom: 2px;
    background-color: white;
    transition: 0.3s;
    border-radius: 50%;
}

input:checked + .toggle-slider {
    background-color: var(--primary-color);
}

input:checked + .toggle-slider:before {
    transform: translateX(20px);
}
</style>

<?php include "includes/footer.php"; ?>

