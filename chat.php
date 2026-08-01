<?php
$pageTitle = 'Team Chat';
require_once __DIR__ . '/includes/header.php';

$chatEnabled = getSetting('enable_chat', '1') === '1';
$currentUser = currentUser();
$wsHost = getSetting('ws_host', 'localhost');
$wsPort = getSetting('ws_port', '8080');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-comments"></i> Team Chat</h1>
        <p class="page-subtitle">Real-time messaging with your team</p>
    </div>
</div>

<?php if (!$chatEnabled): ?>
<div class="card" style="text-align:center; padding:60px;">
    <i class="fas fa-comments" style="font-size:48px; color:var(--text-muted); margin-bottom:16px;"></i>
    <h3 style="color:var(--text-primary); margin-bottom:8px;">Chat is Disabled</h3>
    <p style="color:var(--text-secondary); margin-bottom:20px;">Enable chat in Settings > Features to start messaging your team.</p>
    <a href="settings.php?action=features" class="btn btn-primary"><i class="fas fa-cog"></i> Go to Settings</a>
</div>
<?php else: ?>
<div class="d-flex gap-2" style="height:calc(100vh - 180px); min-height:500px;">
    <!-- Chat Sidebar -->
    <div class="card" style="width:280px; min-width:280px; padding:0; display:flex; flex-direction:column;">
        <div style="padding:16px; border-bottom:1px solid var(--border);">
            <div class="search-bar" style="max-width:100%;">
                <i class="fas fa-search"></i>
                <input type="text" placeholder="Search conversations..." id="chatSearch" style="width:100%;">
            </div>
        </div>
        
        <!-- Channels -->
        <div style="padding:8px 12px;">
            <div style="font-size:11px; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; padding:8px 4px;">
                <i class="fas fa-hashtag"></i> Channels
            </div>
            <div id="channelList">
                <div class="chat-conversation active" data-channel="general" onclick="switchChannel('general')">
                    <i class="fas fa-comments" style="width:20px; text-align:center; color:var(--accent);"></i>
                    <div style="flex:1; overflow:hidden;">
                        <div style="font-weight:500; font-size:14px;">General</div>
                    </div>
                </div>
                <div class="chat-conversation" data-channel="projects" onclick="switchChannel('projects')">
                    <i class="fas fa-folder" style="width:20px; text-align:center; color:var(--success);"></i>
                    <div style="flex:1; overflow:hidden;">
                        <div style="font-weight:500; font-size:14px;">Projects</div>
                    </div>
                </div>
                <div class="chat-conversation" data-channel="tasks" onclick="switchChannel('tasks')">
                    <i class="fas fa-check-circle" style="width:20px; text-align:center; color:var(--info);"></i>
                    <div style="flex:1; overflow:hidden;">
                        <div style="font-weight:500; font-size:14px;">Tasks</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Direct Messages -->
        <div style="padding:8px 12px; flex:1; overflow-y:auto;">
            <div style="font-size:11px; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; padding:8px 4px;">
                <i class="fas fa-user"></i> Direct Messages
            </div>
            <div id="dmList">
                <!-- Populated by JS -->
            </div>
        </div>
        
        <!-- User Status -->
        <div style="padding:12px; border-top:1px solid var(--border);">
            <div class="d-flex align-center gap-1">
                <div style="width:10px; height:10px; border-radius:50%; background:var(--success);"></div>
                <span style="font-size:13px; color:var(--text-secondary);">You are online</span>
            </div>
        </div>
    </div>
    
    <!-- Chat Area -->
    <div class="card" style="flex:1; padding:0; display:flex; flex-direction:column;">
        <!-- Chat Header -->
        <div style="padding:16px 20px; border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between;">
            <div>
                <div style="font-weight:600; font-size:16px; color:var(--text-primary);" id="chatTitle">
                    <i class="fas fa-hashtag" style="color:var(--accent);"></i> General
                </div>
                <div style="font-size:12px; color:var(--text-muted);" id="chatSubtitle">Team-wide discussions</div>
            </div>
            <div id="onlineIndicator" style="font-size:12px; color:var(--text-muted);">
                <span id="onlineCount">0</span> online
            </div>
        </div>
        
        <!-- Messages -->
        <div id="chatMessages" style="flex:1; overflow-y:auto; padding:20px; display:flex; flex-direction:column; gap:4px;">
            <div class="empty-state" style="padding:40px;">
                <i class="fas fa-comments"></i>
                <h3>No messages yet</h3>
                <p>Start the conversation!</p>
            </div>
        </div>
        
        <!-- Typing Indicator -->
        <div id="typingIndicator" style="padding:0 20px; height:24px; font-size:12px; color:var(--text-muted); display:none;">
            <span id="typingText"></span>
        </div>
        
        <!-- Message Input -->
        <div style="padding:16px 20px; border-top:1px solid var(--border);">
            <form id="chatForm" onsubmit="sendMessage(event)" style="display:flex; gap:12px; align-items:flex-end;">
                <div style="flex:1;">
                    <textarea id="chatInput" class="form-control" placeholder="Type a message..." rows="1" 
                        onkeydown="handleChatKeydown(event)" oninput="autoResize(this); handleTyping();" 
                        style="resize:none; max-height:120px;"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" id="sendBtn" disabled>
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>
    
    <!-- Members Panel -->
    <div class="card" style="width:220px; min-width:220px; padding:16px; overflow-y:auto;">
        <div style="font-size:11px; font-weight:600; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin-bottom:12px;">
            Online — <span id="memberOnlineCount">0</span>
        </div>
        <div id="membersList" style="display:flex; flex-direction:column; gap:4px;">
            <!-- Populated by JS -->
        </div>
    </div>
</div>

<style>
.chat-conversation {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 8px;
    border-radius: var(--radius-sm);
    cursor: pointer;
    transition: var(--transition);
}
.chat-conversation:hover {
    background: var(--bg-hover);
}
.chat-conversation.active {
    background: var(--accent-light);
    color: var(--accent);
}
.chat-message {
    display: flex;
    gap: 12px;
    padding: 8px 0;
}
.chat-message:hover {
    background: var(--bg-hover);
    margin: 0 -12px;
    padding: 8px 12px;
    border-radius: var(--radius-sm);
}
.chat-message .msg-time {
    font-size: 11px;
    color: var(--text-muted);
    opacity: 0;
    transition: opacity 0.2s;
}
.chat-message:hover .msg-time {
    opacity: 1;
}
.chat-date-divider {
    display: flex;
    align-items: center;
    gap: 16px;
    margin: 16px 0;
    font-size: 12px;
    color: var(--text-muted);
}
.chat-date-divider::before,
.chat-date-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: var(--border);
}
#chatMessages::-webkit-scrollbar {
    width: 6px;
}
#chatMessages::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 3px;
}
</style>

<script>
const CHAT_USER_ID = <?= $currentUser['id'] ?>;
const CHAT_USER_NAME = '<?= addslashes($currentUser['name']) ?>';
const WS_HOST = '<?= $wsHost ?>';
const WS_PORT = <?= $wsPort ?>;
</script>
<script src="assets/js/chat.js"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
