<?php
$pageTitle = 'Dependency Graph';
require_once __DIR__ . '/includes/header.php';
requirePermission('tasks.view');

$userId = $_SESSION['user_id'];
$projectId = intval($_GET['project_id'] ?? 0);
$sprintId = intval($_GET['sprint_id'] ?? 0);

// Get all projects for filter
$projects = $pdo->query("SELECT id, name FROM projects ORDER BY name")->fetchAll();

// Get active sprints
$sprints = $pdo->query("
    SELECT s.id, s.name, s.status, p.name as project_name 
    FROM sprints s 
    JOIN projects p ON s.project_id = p.id 
    WHERE s.status IN ('active', 'planned')
    ORDER BY s.start_date DESC
")->fetchAll();
?>

<style>
.graph-container {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    height: 600px;
    position: relative;
    overflow: hidden;
}
.graph-toolbar {
    position: absolute;
    top: 16px;
    right: 16px;
    z-index: 10;
    display: flex;
    gap: 8px;
}
.graph-toolbar button {
    background: var(--bg-input);
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 8px 12px;
    cursor: pointer;
    transition: var(--transition);
    color: var(--text-primary);
}
.graph-toolbar button:hover {
    border-color: var(--accent);
    background: rgba(108, 92, 231, 0.1);
}
.legend {
    display: flex;
    gap: 20px;
    padding: 16px;
    background: var(--bg-input);
    border-radius: var(--radius-sm);
    border: 1px solid var(--border);
    flex-wrap: wrap;
}
.legend-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--text-secondary);
}
.legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}
.legend-shape {
    width: 12px;
    height: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.filter-group {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}
.filter-group label {
    font-size: 13px;
    color: var(--text-secondary);
}
</style>

<div class="page-header">
    <div>
        <h1 class="page-title"><i class="fas fa-project-diagram"></i> Dependency Graph</h1>
        <p class="page-subtitle">Visualize task dependencies and blocked workflows</p>
    </div>
    <div class="d-flex gap-1">
        <a href="tasks.php" class="btn btn-outline btn-sm"><i class="fas fa-list"></i> Task List</a>
        <a href="sprints.php" class="btn btn-outline btn-sm"><i class="fas fa-running"></i> Sprints</a>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:24px;">
    <div style="padding:16px;">
        <div class="filter-group">
            <label>Project:</label>
            <select id="projectFilter" onchange="loadGraph()" class="form-control" style="width:200px;">
                <option value="">Select Project</option>
                <?php foreach ($projects as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $projectId == $p['id'] ? 'selected' : '' ?>><?= sanitize($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            
            <label>Sprint:</label>
            <select id="sprintFilter" onchange="loadGraph()" class="form-control" style="width:200px;">
                <option value="">Select Sprint</option>
                <?php foreach ($sprints as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $sprintId == $s['id'] ? 'selected' : '' ?>><?= sanitize($s['name']) ?> (<?= $s['project_name'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="stats-grid" style="margin-bottom:24px;" id="graphStats">
    <div class="stat-card">
        <div class="stat-value" id="totalTasks">-</div>
        <div class="stat-label">Total Tasks</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" id="totalDeps">-</div>
        <div class="stat-label">Dependencies</div>
    </div>
    <div class="stat-card">
        <div class="stat-value" id="blockedTasks" style="color:var(--danger);">-</div>
        <div class="stat-label">Blocked Tasks</div>
    </div>
</div>

<!-- Legend -->
<div class="legend" style="margin-bottom:24px;">
    <div class="legend-item">
        <div class="legend-dot" style="background:#6b7280;"></div>
        <span>To Do</span>
    </div>
    <div class="legend-item">
        <div class="legend-dot" style="background:#3b82f6;"></div>
        <span>In Progress</span>
    </div>
    <div class="legend-item">
        <div class="legend-dot" style="background:#f59e0b;"></div>
        <span>Review</span>
    </div>
    <div class="legend-item">
        <div class="legend-dot" style="background:#10b981;"></div>
        <span>Done</span>
    </div>
    <div class="legend-item" style="margin-left:20px;">
        <div class="legend-shape">
            <svg width="12" height="12"><polygon points="6,0 12,12 0,12" fill="#f59e0b"/></svg>
        </div>
        <span>Critical Priority</span>
    </div>
    <div class="legend-item">
        <div class="legend-shape">
            <svg width="12" height="12"><polygon points="6,0 12,12 0,12" fill="#3b82f6"/></svg>
        </div>
        <span>High Priority</span>
    </div>
    <div class="legend-item">
        <div class="legend-shape">
            <svg width="12" height="12"><circle cx="6" cy="6" r="5" fill="#6b7280"/></svg>
        </div>
        <span>Medium Priority</span>
    </div>
    <div class="legend-item">
        <div class="legend-shape">
            <svg width="12" height="12"><rect x="1" y="1" width="10" height="10" fill="#6b7280"/></svg>
        </div>
        <span>Low Priority</span>
    </div>
    <div class="legend-item" style="margin-left:20px;">
        <svg width="30" height="12">
            <line x1="0" y1="6" x2="25" y2="6" stroke="#ef4444" stroke-width="2"/>
            <polygon points="25,2 30,6 25,10" fill="#ef4444"/>
        </svg>
        <span>Blocks</span>
    </div>
</div>

<!-- Graph Container -->
<div class="graph-container">
    <div class="graph-toolbar">
        <button onclick="fitGraph()" title="Fit to screen"><i class="fas fa-expand"></i></button>
        <button onclick="togglePhysics()" id="physicsBtn" title="Toggle physics"><i class="fas fa-atom"></i></button>
        <button onclick="exportGraph()" title="Export as PNG"><i class="fas fa-download"></i></button>
    </div>
    <div id="loadingState" style="display:none; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; color:var(--text-muted);">
        <i class="fas fa-spinner fa-spin" style="font-size:32px; margin-bottom:12px;"></i>
        <p>Loading dependency graph...</p>
    </div>
    <div id="dependencyGraph" style="width:100%; height:100%;"></div>
    <div id="emptyState" style="display:none; text-align:center; padding:60px; color:var(--text-muted);">
        <i class="fas fa-project-diagram" style="font-size:48px; margin-bottom:16px;"></i>
        <h3>No Dependencies Found</h3>
        <p>Select a project or sprint with task dependencies to visualize the graph.</p>
    </div>
</div>

<!-- Task Details Modal -->
<div id="taskModal" class="modal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="card" style="max-width:400px; width:90%; max-height:80vh; overflow-y:auto;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
            <span class="card-title" id="modalTitle">Task Details</span>
            <button onclick="closeModal()" style="background:none; border:none; color:var(--text-muted); cursor:pointer; font-size:18px;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div style="padding:16px;" id="modalContent">
            <!-- Task details will be loaded here -->
        </div>
    </div>
</div>

<!-- Vis.js CDN -->
<script src="https://unpkg.com/vis-network/standalone/umd/vis-network.min.js"></script>

<script>
let network = null;
let graphData = { nodes: [], edges: [] };
let physicsEnabled = true;

document.addEventListener('DOMContentLoaded', function() {
    loadGraph();
});

function loadGraph() {
    const projectId = document.getElementById('projectFilter').value;
    const sprintId = document.getElementById('sprintFilter').value;
    
    if (!projectId && !sprintId) {
        showEmptyState(true);
        hideLoading();
        return;
    }
    
    showLoading();
    showEmptyState(false);
    
    const params = new URLSearchParams();
    if (projectId) params.append('project_id', projectId);
    if (sprintId) params.append('sprint_id', sprintId);
    
    fetch(`api/dependency_graph.php?${params}`)
        .then(r => r.json())
        .then(data => {
            hideLoading();
            if (data.error) {
                alert(data.error);
                return;
            }
            
            graphData = data;
            updateStats(data.stats);
            renderGraph(data);
        })
        .catch(err => {
            hideLoading();
            console.error('Failed to load graph:', err);
            alert('Failed to load dependency graph');
        });
}

function showLoading() {
    document.getElementById('loadingState').style.display = 'block';
    document.getElementById('dependencyGraph').style.display = 'none';
}

function hideLoading() {
    document.getElementById('loadingState').style.display = 'none';
}

function renderGraph(data) {
    const container = document.getElementById('dependencyGraph');
    
    if (!data.nodes.length) {
        showEmptyState(true);
        return;
    }
    
    showEmptyState(false);
    
    const nodes = new vis.DataSet(data.nodes.map(node => ({
        ...node,
        font: {
            color: '#e2e8f0',
            size: 12,
            face: 'Inter, sans-serif'
        },
        borderWidth: 2,
        shadow: {
            enabled: true,
            color: 'rgba(0,0,0,0.2)',
            size: 10
        }
    })));
    
    const edges = new vis.DataSet(data.edges.map(edge => ({
        ...edge,
        font: {
            color: '#94a3b8',
            size: 10,
            align: 'middle'
        },
        smooth: {
            type: 'cubicBezier',
            forceDirection: 'none',
            roundness: 0.4
        }
    })));
    
    const options = {
        physics: {
            enabled: physicsEnabled,
            solver: 'forceAtlas2Based',
            forceAtlas2Based: {
                gravitationalConstant: -40,
                centralGravity: 0.005,
                springLength: 150,
                springConstant: 0.08,
                damping: 0.4
            },
            stabilization: {
                iterations: 200
            }
        },
        interaction: {
            hover: true,
            tooltipDelay: 200,
            zoomView: true,
            dragView: true,
            multiselect: true,
            navigationButtons: false
        },
        nodes: {
            shape: 'dot',
            size: 20,
            font: {
                size: 12,
                color: '#e2e8f0'
            },
            shadow: true
        },
        edges: {
            arrows: {
                to: {
                    enabled: true,
                    scaleFactor: 0.8
                }
            },
            smooth: {
                enabled: true
            }
        },
        layout: {
            hierarchical: {
                enabled: false,
                direction: 'UD',
                sortMethod: 'directed'
            }
        }
    };
    
    if (network) {
        network.destroy();
    }
    
    network = new vis.Network(container, { nodes, edges }, options);
    
    // Event listeners
    let clickTimer = null;
    
    network.on('click', function(params) {
        if (params.nodes.length > 0) {
            const nodeId = params.nodes[0];
            
            // Clear existing timer
            if (clickTimer) {
                clearTimeout(clickTimer);
                clickTimer = null;
                return;
            }
            
            // Set timer for single click
            clickTimer = setTimeout(function() {
                clickTimer = null;
                showTaskDetails(nodeId);
            }, 250);
        }
    });
    
    network.on('doubleClick', function(params) {
        if (params.nodes.length > 0) {
            const nodeId = params.nodes[0];
            // Clear single click timer and navigate directly
            if (clickTimer) {
                clearTimeout(clickTimer);
                clickTimer = null;
            }
            window.location.href = `task_edit.php?id=${nodeId}`;
        }
    });
}

function updateStats(stats) {
    document.getElementById('totalTasks').textContent = stats.total_tasks;
    document.getElementById('totalDeps').textContent = stats.total_dependencies;
    document.getElementById('blockedTasks').textContent = stats.blocked_tasks;
}

function showEmptyState(show) {
    document.getElementById('dependencyGraph').style.display = show ? 'none' : 'block';
    document.getElementById('emptyState').style.display = show ? 'block' : 'none';
}

function fitGraph() {
    if (network) {
        network.fit({ animation: { duration: 500, easingFunction: 'easeInOutQuad' } });
    }
}

function togglePhysics() {
    physicsEnabled = !physicsEnabled;
    if (network) {
        network.setOptions({ physics: { enabled: physicsEnabled } });
    }
    const btn = document.getElementById('physicsBtn');
    btn.style.background = physicsEnabled ? 'rgba(108, 92, 231, 0.2)' : '';
}

function exportGraph() {
    if (!network) return;
    
    const container = document.getElementById('dependencyGraph');
    const canvas = container ? container.querySelector('canvas') : null;
    if (!canvas) {
        alert('Graph not ready for export. Please wait for the graph to load.');
        return;
    }
    
    try {
        const link = document.createElement('a');
        link.download = 'dependency-graph.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    } catch (e) {
        alert('Failed to export graph: ' + e.message);
    }
}

function showTaskDetails(taskId) {
    const node = graphData.nodes.find(n => n.id === taskId);
    if (!node) return;
    
    // Find connected tasks
    const blocks = graphData.edges.filter(e => e.from === taskId).map(e => graphData.nodes.find(n => n.id === e.to));
    const blockedBy = graphData.edges.filter(e => e.to === taskId).map(e => graphData.nodes.find(n => n.id === e.from));
    
    let html = `
        <div style="margin-bottom:12px;">
            <span style="font-size:11px; color:var(--text-muted);">#${node.id}</span>
            <h4 style="margin:4px 0; color:var(--text-primary);">${escapeHtml(node.label)}</h4>
        </div>
        <div style="display:flex; gap:8px; margin-bottom:16px;">
            <span style="background:${node.color}; padding:4px 10px; border-radius:12px; font-size:11px; color:white;">
                ${node.status.replace('_', ' ').toUpperCase()}
            </span>
            <span style="background:var(--bg-input); padding:4px 10px; border-radius:12px; font-size:11px;">
                ${node.priority.toUpperCase()}
            </span>
        </div>
    `;
    
    if (node.assignee) {
        html += `<p style="font-size:13px; color:var(--text-secondary); margin-bottom:12px;"><i class="fas fa-user"></i> ${escapeHtml(node.assignee)}</p>`;
    }
    
    if (blockedBy.length > 0) {
        html += `<div style="margin-bottom:12px;"><strong style="font-size:12px; color:var(--danger);">Blocked By:</strong><ul style="margin:4px 0; padding-left:20px; font-size:12px;">`;
        blockedBy.forEach(t => {
            if (t) html += `<li style="color:var(--text-secondary);">#${t.id} ${escapeHtml(t.label.split(' ').slice(1).join(' '))}</li>`;
        });
        html += `</ul></div>`;
    }
    
    if (blocks.length > 0) {
        html += `<div style="margin-bottom:12px;"><strong style="font-size:12px; color:var(--warning);">Blocks:</strong><ul style="margin:4px 0; padding-left:20px; font-size:12px;">`;
        blocks.forEach(t => {
            if (t) html += `<li style="color:var(--text-secondary);">#${t.id} ${escapeHtml(t.label.split(' ').slice(1).join(' '))}</li>`;
        });
        html += `</ul></div>`;
    }
    
    html += `<a href="task_edit.php?id=${node.id}" class="btn btn-primary btn-sm" style="width:100%; margin-top:12px;"><i class="fas fa-edit"></i> Edit Task</a>`;
    
    document.getElementById('modalTitle').textContent = 'Task Details';
    document.getElementById('modalContent').innerHTML = html;
    document.getElementById('taskModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('taskModal').style.display = 'none';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal on outside click
document.getElementById('taskModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
