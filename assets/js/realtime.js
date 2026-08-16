/**
 * ProjectTracker Real-time Client
 * Handles WebSocket connection, notifications, and presence
 */

class RealtimeClient {
    constructor() {
        this.ws = null;
        this.userId = null;
        this.userName = null;
        this.connected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 10;
        this.reconnectDelay = 1000;
        this.listeners = {};
        this.pingInterval = null;
        
        this.init();
    }
    
    init() {
        // Get user info from page
        const userEl = document.getElementById('rt-user-id');
        const nameEl = document.getElementById('rt-user-name');
        const tokenEl = document.getElementById('rt-session-token');
        
        if (userEl && nameEl) {
            this.userId = parseInt(userEl.value);
            this.userName = nameEl.value;
        }
        this.token = tokenEl ? tokenEl.value : '';
        
        if (!this.userId) return;
        
        this.connect();
    }
    
    connect() {
        const wsHost = window.WS_HOST || 'localhost';
        const wsPort = window.WS_PORT || 8080;
        
        try {
            this.ws = new WebSocket(`ws://${wsHost}:${wsPort}`);
            
            this.ws.onopen = () => {
                console.log('[Realtime] Connected to WebSocket server');
                this.connected = true;
                this.reconnectAttempts = 0;
                
                // Authenticate
                this.send({
                    type: 'auth',
                    user_id: this.userId,
                    token: this.token,
                    user_agent: navigator.userAgent
                });
                
                // Start ping interval
                this.startPing();
                
                this.emit('connected');
                this.updateConnectionStatus(true);
            };
            
            this.ws.onmessage = (event) => {
                try {
                    const data = JSON.parse(event.data);
                    this.handleMessage(data);
                } catch (e) {
                    console.error('[Realtime] Failed to parse message:', e);
                }
            };
            
            this.ws.onclose = () => {
                console.log('[Realtime] Disconnected');
                this.connected = false;
                this.stopPing();
                this.emit('disconnected');
                this.updateConnectionStatus(false);
                this.attemptReconnect();
            };
            
            this.ws.onerror = (error) => {
                console.error('[Realtime] WebSocket error');
                this.updateConnectionStatus(false);
            };
        } catch (e) {
            console.error('[Realtime] Connection failed:', e);
            this.attemptReconnect();
        }
    }
    
    attemptReconnect() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts) {
            console.log('[Realtime] Max reconnection attempts reached');
            return;
        }
        
        this.reconnectAttempts++;
        const delay = this.reconnectDelay * Math.pow(1.5, this.reconnectAttempts - 1);
        
        console.log(`[Realtime] Reconnecting in ${Math.round(delay/1000)}s (attempt ${this.reconnectAttempts})`);
        
        setTimeout(() => this.connect(), delay);
    }
    
    send(data) {
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(JSON.stringify(data));
        }
    }
    
    handleMessage(data) {
        switch (data.type) {
            case 'connected':
                console.log('[Realtime] Server acknowledged connection');
                break;
                
            case 'auth_success':
                console.log('[Realtime] Authenticated as user', data.user_id);
                break;
                
            case 'kicked':
                showToast('Session replaced', 'You logged in from another tab.', 'warning');
                break;
                
            case 'notification':
                this.handleNotification(data);
                break;
                
            case 'notification_count':
                this.updateNotificationBadge(data.count);
                break;
                
            case 'chat_message':
                this.emit('chat_message', data);
                break;
                
            case 'typing':
                this.emit('typing', data);
                break;
                
            case 'presence_list':
                this.emit('presence_list', data.users);
                break;
                
            case 'pong':
                // Heartbeat response
                break;
                
            default:
                this.emit(data.type, data);
        }
    }
    
    handleNotification(data) {
        // Show toast notification
        showToast(data.title, data.message, 'info');
        
        // Update badge
        const badge = document.getElementById('notifBadge');
        if (badge) {
            const count = parseInt(badge.textContent || '0') + 1;
            badge.textContent = count;
            badge.style.display = 'flex';
        }
        
        // Play notification sound
        this.playNotificationSound();
        
        this.emit('notification', data);
    }
    
    updateNotificationBadge(count) {
        const badge = document.getElementById('notifBadge');
        if (badge) {
            badge.textContent = count;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
        
        // Update page title
        if (count > 0) {
            document.title = `(${count}) ${document.title.replace(/^\(\d+\)\s*/, '')}`;
        } else {
            document.title = document.title.replace(/^\(\d+\)\s*/, '');
        }
    }
    
    playNotificationSound() {
        try {
            const audio = new Audio('data:audio/wav;base64,UklGRl9vT19teleXAVlbW5VZAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
            audio.volume = 0.3;
            audio.play().catch(() => {});
        } catch (e) {}
    }
    
    updateConnectionStatus(connected) {
        const el = document.getElementById('connectionStatus');
        if (el) {
            el.className = connected ? 'status-dot online' : 'status-dot offline';
            el.title = connected ? 'Connected' : 'Disconnected';
        }
    }
    
    startPing() {
        this.pingInterval = setInterval(() => {
            this.send({ type: 'ping' });
        }, 30000);
    }
    
    stopPing() {
        if (this.pingInterval) {
            clearInterval(this.pingInterval);
            this.pingInterval = null;
        }
    }
    
    // Event system
    on(event, callback) {
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(callback);
    }
    
    off(event, callback) {
        if (!this.listeners[event]) return;
        this.listeners[event] = this.listeners[event].filter(cb => cb !== callback);
    }
    
    emit(event, data) {
        if (!this.listeners[event]) return;
        this.listeners[event].forEach(cb => cb(data));
    }
    
    // Public methods
    markNotificationRead(id) {
        this.send({ type: 'mark_notification_read', notification_id: id });
    }
    
    markAllNotificationsRead() {
        this.send({ type: 'mark_all_read' });
    }
    
    sendChat(channel, message, receiverId = null) {
        this.send({
            type: 'chat',
            channel: channel,
            message: message,
            receiver_id: receiverId
        });
    }
    
    sendTyping(channel) {
        this.send({
            type: 'typing',
            channel: channel
        });
    }
}

// Toast notification function
function showToast(title, message, type = 'info') {
    const container = document.getElementById('toastContainer') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-icon">
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;
    
    container.appendChild(toast);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toastContainer';
    container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:10000;display:flex;flex-direction:column;gap:8px;max-width:380px;';
    document.body.appendChild(container);
    return container;
}

// Initialize
let realtime;
document.addEventListener('DOMContentLoaded', () => {
    realtime = new RealtimeClient();
    window.realtime = realtime;
});
