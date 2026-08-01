/**
 * ProjectTracker Chat Client
 * Handles chat UI, messaging, and real-time updates
 */

class ChatClient {
    constructor() {
        this.currentChannel = 'general';
        this.currentDM = null;
        this.messages = {};
        this.typingTimeout = null;
        this.lastTypingSent = 0;
        
        this.init();
    }
    
    init() {
        this.setupEventListeners();
        this.loadChannels();
        this.loadDMUsers();
        this.loadMessages('general');
        
        // Listen for real-time chat messages
        if (window.realtime) {
            window.realtime.on('chat_message', (data) => this.onNewMessage(data));
            window.realtime.on('typing', (data) => this.onTyping(data));
            window.realtime.on('presence_list', (users) => this.onPresenceUpdate(users));
        }
    }
    
    setupEventListeners() {
        const input = document.getElementById('chatInput');
        if (input) {
            input.addEventListener('input', () => {
                this.autoResize(input);
                const sendBtn = document.getElementById('sendBtn');
                if (sendBtn) sendBtn.disabled = !input.value.trim();
            });
        }
    }
    
    autoResize(el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 120) + 'px';
    }
    
    switchChannel(channel) {
        this.currentChannel = channel;
        this.currentDM = null;
        
        // Update UI
        document.querySelectorAll('.chat-conversation').forEach(el => el.classList.remove('active'));
        document.querySelector(`[data-channel="${channel}"]`)?.classList.add('active');
        document.querySelectorAll('.dm-user').forEach(el => el.classList.remove('active'));
        
        // Update header
        const titles = {
            'general': { icon: 'fa-comments', name: 'General', sub: 'Team-wide discussions' },
            'projects': { icon: 'fa-folder', name: 'Projects', sub: 'Project discussions' },
            'tasks': { icon: 'fa-check-circle', name: 'Tasks', sub: 'Task-related conversations' }
        };
        
        const info = titles[channel] || { icon: 'fa-hashtag', name: channel, sub: '' };
        document.getElementById('chatTitle').innerHTML = `<i class="fas ${info.icon}" style="color:var(--accent);"></i> ${info.name}`;
        document.getElementById('chatSubtitle').textContent = info.sub;
        
        this.loadMessages(channel);
    }
    
    switchDM(userId, userName) {
        this.currentChannel = 'direct';
        this.currentDM = { id: userId, name: userName };
        
        // Update UI
        document.querySelectorAll('.chat-conversation, .dm-user').forEach(el => el.classList.remove('active'));
        document.querySelector(`[data-dm="${userId}"]`)?.classList.add('active');
        
        // Update header
        document.getElementById('chatTitle').innerHTML = `<i class="fas fa-user" style="color:var(--accent);"></i> ${userName}`;
        document.getElementById('chatSubtitle').textContent = 'Direct Message';
        
        this.loadMessages('direct', userId);
        
        // Mark as read
        fetch(`api/chat.php?action=mark_read&sender_id=${userId}`, { method: 'POST' });
    }
    
    async loadChannels() {
        try {
            const res = await fetch('api/chat.php?action=channels');
            const data = await res.json();
            // Channels are already in the HTML
        } catch (e) {
            console.error('Failed to load channels:', e);
        }
    }
    
    async loadDMUsers() {
        try {
            const res = await fetch('api/chat.php?action=direct_users');
            const data = await res.json();
            
            const container = document.getElementById('dmList');
            if (!container) return;
            
            container.innerHTML = data.users.map(user => `
                <div class="chat-conversation dm-user ${this.currentDM?.id == user.id ? 'active' : ''}" 
                     data-dm="${user.id}" onclick="chat.switchDM(${user.id}, '${this.escapeHtml(user.name)}')">
                    <div style="position:relative;">
                        <div class="avatar" style="background:${user.avatar_color}; width:32px; height:32px; font-size:11px;">
                            ${this.getInitials(user.name)}
                        </div>
                        <div class="presence-dot ${user.online_status}" style="position:absolute; bottom:-1px; right:-1px;"></div>
                    </div>
                    <div style="flex:1; overflow:hidden;">
                        <div style="font-weight:500; font-size:13px; display:flex; justify-content:space-between;">
                            <span>${this.escapeHtml(user.name)}</span>
                            ${user.unread_count > 0 ? `<span style="background:var(--accent); color:white; border-radius:10px; padding:2px 6px; font-size:10px; min-width:18px; text-align:center;">${user.unread_count}</span>` : ''}
                        </div>
                        <div style="font-size:11px; color:var(--text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                            ${user.last_message ? this.escapeHtml(user.last_message.message.substring(0, 40)) : 'No messages yet'}
                        </div>
                    </div>
                </div>
            `).join('');
        } catch (e) {
            console.error('Failed to load DM users:', e);
        }
    }
    
    async loadMessages(channel, withUser = null) {
        try {
            let url = `api/chat.php?action=messages&channel=${channel}`;
            if (withUser) url += `&with_user=${withUser}`;
            
            const res = await fetch(url);
            const data = await res.json();
            
            const container = document.getElementById('chatMessages');
            if (!container) return;
            
            if (data.messages.length === 0) {
                container.innerHTML = `
                    <div class="empty-state" style="padding:40px;">
                        <i class="fas fa-comments"></i>
                        <h3>No messages yet</h3>
                        <p>Start the conversation!</p>
                    </div>
                `;
                return;
            }
            
            container.innerHTML = data.messages.map(msg => this.renderMessage(msg)).join('');
            container.scrollTop = container.scrollHeight;
        } catch (e) {
            console.error('Failed to load messages:', e);
        }
    }
    
    renderMessage(msg) {
        const isOwn = msg.sender_id == CHAT_USER_ID;
        const time = new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        return `
            <div class="chat-message ${isOwn ? 'own' : ''}">
                <div class="avatar" style="background:${msg.sender_avatar || '#6c5ce7'}; width:36px; height:36px; font-size:12px; flex-shrink:0;">
                    ${this.getInitials(msg.sender_name)}
                </div>
                <div style="flex:1; min-width:0;">
                    <div style="display:flex; align-items:baseline; gap:8px; margin-bottom:2px;">
                        <span style="font-weight:600; font-size:13px; color:${isOwn ? 'var(--accent)' : 'var(--text-primary)'};">${this.escapeHtml(msg.sender_name)}</span>
                        <span class="msg-time">${time}</span>
                    </div>
                    <div style="font-size:14px; color:var(--text-secondary); line-height:1.5; word-wrap:break-word;">${this.escapeHtml(msg.message)}</div>
                </div>
            </div>
        `;
    }
    
    sendMessage(event) {
        event.preventDefault();
        
        const input = document.getElementById('chatInput');
        const message = input.value.trim();
        
        if (!message || !window.realtime) return;
        
        if (this.currentDM) {
            window.realtime.sendChat('direct', message, this.currentDM.id);
        } else {
            window.realtime.sendChat(this.currentChannel, message);
        }
        
        input.value = '';
        input.style.height = 'auto';
        document.getElementById('sendBtn').disabled = true;
    }
    
    handleKeydown(event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            this.sendMessage(event);
        }
    }
    
    handleTyping() {
        if (!window.realtime) return;
        
        const now = Date.now();
        if (now - this.lastTypingSent > 2000) {
            window.realtime.sendTyping(this.currentChannel);
            this.lastTypingSent = now;
        }
    }
    
    onNewMessage(data) {
        const channel = data.channel;
        const isActive = (channel === this.currentChannel) || 
                         (channel === 'direct' && this.currentDM && data.sender_id == this.currentDM.id);
        
        if (isActive) {
            const container = document.getElementById('chatMessages');
            if (container) {
                // Remove empty state if present
                const emptyState = container.querySelector('.empty-state');
                if (emptyState) emptyState.remove();
                
                container.insertAdjacentHTML('beforeend', this.renderMessage(data));
                container.scrollTop = container.scrollHeight;
            }
        } else {
            // Show unread indicator
            const dmEl = document.querySelector(`[data-dm="${data.sender_id}"]`);
            if (dmEl) {
                const badge = dmEl.querySelector('.unread-badge');
                if (badge) {
                    badge.textContent = parseInt(badge.textContent || '0') + 1;
                } else {
                    dmEl.querySelector('div:first-child div:last-child').insertAdjacentHTML('afterend', 
                        `<span class="unread-badge" style="background:var(--accent); color:white; border-radius:10px; padding:2px 6px; font-size:10px;">1</span>`);
                }
            }
        }
    }
    
    onTyping(data) {
        if (data.user_id == CHAT_USER_ID) return;
        
        const indicator = document.getElementById('typingIndicator');
        const text = document.getElementById('typingText');
        
        if (indicator && text) {
            text.textContent = `${data.user_name} is typing...`;
            indicator.style.display = 'block';
            
            clearTimeout(this.typingTimeout);
            this.typingTimeout = setTimeout(() => {
                indicator.style.display = 'none';
            }, 3000);
        }
    }
    
    onPresenceUpdate(users) {
        // Update member list
        const container = document.getElementById('membersList');
        if (container) {
            container.innerHTML = users.filter(u => u.status === 'online').map(u => `
                <div class="d-flex align-center gap-1" style="padding:6px 4px;">
                    <div style="position:relative;">
                        <div class="avatar" style="background:#6c5ce7; width:28px; height:28px; font-size:10px;">
                            ${this.getInitials(u.user_name)}
                        </div>
                        <div class="presence-dot online" style="position:absolute; bottom:-1px; right:-1px; width:10px; height:10px; border:2px solid var(--bg-card);"></div>
                    </div>
                    <span style="font-size:13px; color:var(--text-secondary);">${this.escapeHtml(u.user_name)}</span>
                </div>
            `).join('');
        }
        
        const countEl = document.getElementById('onlineCount');
        const memberCountEl = document.getElementById('memberOnlineCount');
        const onlineCount = users.filter(u => u.status === 'online').length;
        
        if (countEl) countEl.textContent = onlineCount;
        if (memberCountEl) memberCountEl.textContent = onlineCount;
    }
    
    getInitials(name) {
        return name.split(' ').map(w => w[0]).join('').substring(0, 2).toUpperCase();
    }
    
    escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
}

// Initialize
let chat;
document.addEventListener('DOMContentLoaded', () => {
    chat = new ChatClient();
    window.chat = chat;
});

// Global functions for onclick handlers
function switchChannel(channel) { chat.switchChannel(channel); }
function sendMessage(event) { chat.sendMessage(event); }
function handleChatKeydown(event) { chat.handleKeydown(event); }
function handleTyping() { chat.handleTyping(); }
function autoResize(el) { chat.autoResize(el); }
