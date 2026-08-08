function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    sidebar.classList.toggle('open');
}

document.addEventListener('DOMContentLoaded', function() {
    const flash = document.getElementById('flashMessage');
    if (flash) {
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transform = 'translateX(100%)';
            setTimeout(() => flash.remove(), 300);
        }, 4000);
    }

    const searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const q = this.value.trim();
                if (q) {
                    window.location.href = 'projects.php?search=' + encodeURIComponent(q);
                }
            }
        });
    }

    document.querySelectorAll('.task-check:not(.checked)').forEach(check => {
        check.addEventListener('click', function() {
            this.classList.add('checked');
            const title = this.closest('.task-item')?.querySelector('.task-title');
            if (title) title.style.textDecoration = 'line-through';
        });
    });

    document.querySelectorAll('.task-check.checked').forEach(check => {
        check.addEventListener('click', function() {
            this.classList.remove('checked');
            const title = this.closest('.task-item')?.querySelector('.task-title');
            if (title) title.style.textDecoration = 'none';
        });
    });

    const animateCounters = () => {
        document.querySelectorAll('.stat-value').forEach(el => {
            const text = el.textContent;
            if (/^\d+%?$/.test(text)) {
                const target = parseInt(text);
                if (target === 0) return;
                let current = 0;
                const suffix = text.includes('%') ? '%' : '';
                const step = Math.max(1, Math.floor(target / 30));
                const timer = setInterval(() => {
                    current += step;
                    if (current >= target) {
                        current = target;
                        clearInterval(timer);
                    }
                    el.textContent = current + suffix;
                }, 20);
            }
        });
    };
    animateCounters();

    // Scroll reveal with stagger for grid cards
    const revealTargets = document.querySelectorAll('.stat-card, .project-card, .member-card');
    if ('IntersectionObserver' in window) {
        revealTargets.forEach((el, i) => {
            el.classList.add('reveal');
            el.style.transitionDelay = (i % 6) * 70 + 'ms';
        });
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
        revealTargets.forEach(el => revealObserver.observe(el));
    } else {
        revealTargets.forEach(el => el.classList.add('visible'));
    }

    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // Load notifications
    loadNotifications();
});

// Notification dropdown
function toggleNotifDropdown() {
    const dropdown = document.getElementById('notifDropdown');
    if (dropdown) {
        dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
}

document.addEventListener('click', function(e) {
    const bell = document.getElementById('notifBell');
    const dropdown = document.getElementById('notifDropdown');
    if (bell && dropdown && !bell.contains(e.target)) {
        dropdown.style.display = 'none';
    }
});

async function loadNotifications() {
    try {
        const res = await fetch('api/notifications.php?action=list&limit=10');
        const data = await res.json();
        
        const list = document.getElementById('notifList');
        const badge = document.getElementById('notifBadge');
        
        if (badge) {
            badge.textContent = data.unread_count;
            badge.style.display = data.unread_count > 0 ? 'flex' : 'none';
        }
        
        if (list) {
            if (data.notifications.length === 0) {
                list.innerHTML = '<div class="notif-empty">No notifications yet</div>';
            } else {
                list.innerHTML = data.notifications.map(n => {
                    const icon = n.entity_type === 'task' ? 'fa-check-circle' : n.entity_type === 'project' ? 'fa-folder' : n.entity_type === 'member' ? 'fa-user' : 'fa-bell';
                    const color = n.is_read == 0 ? 'var(--accent)' : 'var(--text-muted)';
                    const time = new Date(n.created_at).toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
                    return `<div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" onclick="markNotifRead(${n.id})">
                        <div class="notif-icon" style="background:rgba(108,92,231,0.1); color:${color};"><i class="fas ${icon}"></i></div>
                        <div class="notif-content">
                            <div class="notif-title">${n.title}</div>
                            <div class="notif-message">${n.message || ''}</div>
                            <div class="notif-time">${time}</div>
                        </div>
                    </div>`;
                }).join('');
            }
        }
    } catch (e) {
        console.error('Failed to load notifications:', e);
    }
}

async function markNotifRead(id) {
    try {
        await fetch(`api/notifications.php?action=read&id=${id}`, { method: 'POST' });
        loadNotifications();
        if (window.realtime) window.realtime.markNotificationRead(id);
    } catch (e) {}
}

async function markAllNotifsRead() {
    try {
        await fetch('api/notifications.php?action=read_all', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'} });
        loadNotifications();
        if (window.realtime) window.realtime.markAllNotificationsRead();
    } catch (e) {}
}
