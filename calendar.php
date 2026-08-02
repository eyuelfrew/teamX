<?php
$pageTitle = 'Calendar';
require_once __DIR__ . '/includes/header.php';

$userId = $_SESSION['user_id'];

// Get current user's member ID
$memberStmt = $pdo->prepare("SELECT id FROM members WHERE user_id = ?");
$memberStmt->execute([$userId]);
$userMember = $memberStmt->fetch();
$userMemberId = $userMember ? $userMember['id'] : 0;
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Calendar</h1>
        <p class="page-subtitle">View all task due dates</p>
    </div>
    <div class="d-flex gap-1">
        <button onclick="toggleView('all')" class="btn btn-sm view-btn active" id="btn-all">All Tasks</button>
        <button onclick="toggleView('mine')" class="btn btn-sm view-btn" id="btn-mine">My Tasks Only</button>
    </div>
</div>

<div class="card" style="padding:20px;">
    <div id="calendar"></div>
</div>

<!-- Task Detail Modal -->
<div id="taskModal" class="modal-overlay" style="display:none;">
    <div class="modal-content card" style="max-width:500px; margin:10vh auto;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <span class="card-title" id="modal-title">Task Details</span>
            <button onclick="closeModal()" style="background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:18px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding:20px 0;">
            <div style="margin-bottom:12px;">
                <strong>Project:</strong> <span id="modal-project"></span>
            </div>
            <div style="margin-bottom:12px;">
                <strong>Status:</strong> <span id="modal-status"></span>
            </div>
            <div style="margin-bottom:12px;">
                <strong>Priority:</strong> <span id="modal-priority"></span>
            </div>
            <div style="margin-bottom:12px;">
                <strong>Due Date:</strong> <span id="modal-due"></span>
            </div>
            <div style="margin-bottom:12px;">
                <strong>Assigned To:</strong> <span id="modal-assignee"></span>
            </div>
            <div style="margin-bottom:12px;" id="modal-desc-wrap">
                <strong>Description:</strong>
                <p id="modal-desc" style="color:var(--text-secondary); margin-top:4px;"></p>
            </div>
        </div>
        <div class="form-actions">
            <a href="#" id="modal-link" class="btn btn-primary btn-sm">
                <i class="fas fa-edit"></i> Edit Task
            </a>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>

<script>
let calendar;
let currentView = 'all';
const userMemberId = <?= $userMemberId ?>;

const priorityColors = {
    'critical': '#e74c3c',
    'high': '#e67e22',
    'medium': '#0984e3',
    'low': '#6b6f82'
};

const statusColors = {
    'todo': '#6b6f82',
    'in_progress': '#00b894',
    'review': '#0984e3',
    'done': '#6c5ce7'
};

document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    
    calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'
        },
        height: 'auto',
        events: function(info, successCallback, failureCallback) {
            fetch('api/calendar.php?view=' + currentView + '&start=' + info.startStr + '&end=' + info.endStr)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        successCallback(data.events);
                    } else {
                        failureCallback(data.error || 'Failed to load events');
                    }
                })
                .catch(err => failureCallback(err));
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            showTaskModal(info.event);
        },
        eventDidMount: function(info) {
            info.el.style.cursor = 'pointer';
            info.el.title = info.event.title;
        },
        dayMaxEvents: 3,
        nowIndicator: true,
        weekends: true,
        navLinks: true
    });

    calendar.render();
});

function toggleView(view) {
    currentView = view;
    document.getElementById('btn-all').classList.toggle('active', view === 'all');
    document.getElementById('btn-mine').classList.toggle('active', view === 'mine');
    calendar.refetchEvents();
}

function showTaskModal(event) {
    const data = event.extendedProps;
    document.getElementById('modal-title').textContent = event.title;
    document.getElementById('modal-project').textContent = data.project_name || 'N/A';
    document.getElementById('modal-status').innerHTML = '<span class="badge badge-' + data.status + '">' + data.status_label + '</span>';
    document.getElementById('modal-priority').innerHTML = '<span class="badge badge-' + data.priority + '">' + data.priority_label + '</span>';
    document.getElementById('modal-due').textContent = event.start ? event.start.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) : 'No due date';
    document.getElementById('modal-assignee').textContent = data.assignee || 'Unassigned';
    
    const descWrap = document.getElementById('modal-desc-wrap');
    if (data.description) {
        document.getElementById('modal-desc').textContent = data.description;
        descWrap.style.display = 'block';
    } else {
        descWrap.style.display = 'none';
    }
    
    document.getElementById('modal-link').href = 'task_edit.php?id=' + event.id;
    document.getElementById('taskModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('taskModal').style.display = 'none';
}

document.getElementById('taskModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

<style>
.view-btn {
    background: var(--bg-card);
    color: var(--text-secondary);
    border: 1px solid var(--border);
}
.view-btn.active {
    background: var(--accent);
    color: white;
    border-color: var(--accent);
}
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
}
.modal-content {
    max-height: 80vh;
    overflow-y: auto;
    animation: modalSlide 0.2s ease;
}
@keyframes modalSlide {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
/* FullCalendar theme overrides */
.fc {
    --fc-border-color: var(--border);
    --fc-button-bg-color: var(--bg-card);
    --fc-button-border-color: var(--border);
    --fc-button-hover-bg-color: var(--accent);
    --fc-button-hover-border-color: var(--accent);
    --fc-button-active-bg-color: var(--accent);
    --fc-button-active-border-color: var(--accent);
    --fc-today-bg-color: rgba(108, 92, 231, 0.08);
    --fc-page-bg-color: transparent;
    --fc-neutral-bg-color: var(--bg-input);
    --fc-list-event-hover-bg-color: var(--bg-input);
    font-family: 'Inter', sans-serif;
}
.fc .fc-daygrid-day-number,
.fc .fc-col-header-cell-cushion {
    color: var(--text-primary);
    text-decoration: none;
}
.fc .fc-toolbar-title {
    color: var(--text-primary);
    font-size: 18px;
    font-weight: 600;
}
.fc .fc-button {
    font-size: 13px;
    padding: 6px 12px;
    border-radius: var(--radius-sm);
    font-weight: 500;
}
.fc .fc-button-primary:not(:disabled).fc-button-active,
.fc .fc-button-primary:not(:disabled):hover {
    background-color: var(--accent);
    border-color: var(--accent);
}
.fc .fc-event {
    border: none;
    border-radius: 4px;
    padding: 2px 6px;
    font-size: 12px;
    font-weight: 500;
}
.fc .fc-daygrid-day.fc-day-today {
    background: rgba(108, 92, 231, 0.08);
}
.fc .fc-daygrid-day-number {
    padding: 6px 8px;
}
.fc .fc-col-header-cell {
    padding: 10px 0;
}
.fc .fc-col-header-cell-cushion {
    font-weight: 600;
    font-size: 13px;
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
