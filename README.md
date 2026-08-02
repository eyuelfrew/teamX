<![CDATA[<div align="center">

# 🚀 ProjectTracker

### The Ultimate All-in-One Project Management System

**Built with PHP, MySQL, and Modern Web Technologies**

---

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-3.x-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![WebSocket](https://img.shields.io/badge/WebSocket-Real--time-FF6B6B?style=for-the-badge)](https://developer.mozilla.org/en-US/docs/Web/API/WebSockets_API)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

[![Stars](https://img.shields.io/github/stars/yourusername/projecttracker?style=for-the-badge)](https://github.com/yourusername/projecttracker/stargazers)
[![Forks](https://img.shields.io/github/forks/yourusername/projecttracker?style=for-the-badge)](https://github.com/yourusername/projecttracker/network/members)
[![Issues](https://img.shields.io/github/issues/yourusername/projecttracker?style=for-the-badge)](https://github.com/yourusername/projecttracker/issues)

---

<p align="center">
  <strong>A powerful, modular, and scalable project management platform</strong><br>
  Manage projects, tasks, teams, finances, and departments — all in one place.
</p>

<p align="center">
  <a href="#-quick-start">Quick Start</a> •
  <a href="#-features">Features</a> •
  <a href="#-demo">Demo</a> •
  <a href="#-documentation">Docs</a> •
  <a href="#-contributing">Contributing</a>
</p>

---

</div>

## ✨ Why ProjectTracker?

| Feature | Description |
|---------|-------------|
| 🎯 **All-in-One** | Projects, tasks, team management, finance, and more |
| 🔌 **Modular Architecture** | Enable/disable features as needed |
| 🔐 **Role-Based Access** | Granular permissions for admins, managers, and team |
| ⚡ **Real-Time Updates** | WebSocket-powered live notifications |
| 📊 **Advanced Reports** | Analytics dashboards for projects, tasks, and teams |
| 🏢 **Org Structure** | Departments, hierarchies, and org charts |
| 💰 **Finance Tracking** | Budgets, invoices, and financial transactions |
| 🏃 **Agile Support** | Sprints, backlogs, and burndown charts |
| 🎨 **Modern UI** | Dark theme with Tailwind CSS and smooth animations |
| 🔒 **Secure** | SQL injection protection, CSRF tokens, password hashing |

---

## 📸 Demo

<div align="center">

### 🌙 Dashboard
![Dashboard](https://via.placeholder.com/1200x600/0f172a/6366f1?text=Dashboard+View)

### 📋 Projects
![Projects](https://via.placeholder.com/1200x600/0f172a/6366f1?text=Projects+Management)

### 📊 Reports
![Reports](https://via.placeholder.com/1200x600/0f172a/6366f1?text=Analytics+%26+Reports)

</div>

---

## 🚀 Quick Start

### Prerequisites

- **PHP 8.0+** with extensions: PDO, MySQL, JSON, mbstring
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Web Server** (Apache/Nginx) or PHP built-in server
- **Composer** (optional, for autoloading)

### 1️⃣ Clone the Repository

```bash
git clone https://github.com/yourusername/projecttracker.git
cd projecttracker
```

### 2️⃣ Configure Database

Edit `config/database.php` and update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'projecttracker');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
```

### 3️⃣ Run the Installer

Open in your browser:

```
http://localhost/projecttracker/setup.php
```

This will:
- ✅ Create the database
- ✅ Set up all tables
- ✅ Create the admin account
- ✅ Configure system settings

### 4️⃣ Start Using!

**Login** with your admin credentials and start managing your projects!

> 💡 **Tip:** For real-time features, start the WebSocket server:
> ```bash
> php ws_server.php
> ```

---

## 📦 Features

### 🎯 Project Management
- Create and manage unlimited projects
- Track project status (Active, On Hold, Completed)
- Assign team members to projects
- Set project priorities and deadlines
- View project progress and statistics

### ✅ Task Management
- Full CRUD operations for tasks
- Priority levels (Urgent, High, Medium, Low)
- Task assignments with notifications
- Due date tracking with calendar view
- Task dependencies and blocking
- Story points for agile workflows

### 👥 Team Management
- Member profiles with roles and departments
- Reporting structure (who reports to whom)
- Online/offline status indicators
- Activity tracking and history

### 🏢 Department Structure
- Hierarchical department organization
- Department budgets and spending
- Org chart visualization
- Manager and head assignments

### 💰 Finance Module
- Track income and expenses
- Manage invoices with line items
- Budget vs actual spending analysis
- Department-level budget tracking
- Expense categorization

### 🏃 Sprint Management (Agile/Scrum)
- Create and manage sprints
- Sprint board with drag-and-drop
- Backlog management
- Burndown charts
- Story point tracking

### 📊 Reports & Analytics
- Project completion rates
- Task status distribution
- Team performance metrics
- Department reports
- Export to CSV

### 🔔 Real-Time Notifications
- WebSocket-powered live updates
- Task assignment notifications
- Project status changes
- Mentions and comments
- Notification preferences

### 🔐 Security Features
- Role-based access control (RBAC)
- 32 granular permissions
- Password hashing (bcrypt)
- CSRF protection on all forms
- SQL injection prevention
- Secure session handling

---

## 🏗️ Architecture

```
projecttracker/
├── app/Core/                    # 🔧 Framework Core
│   ├── App.php                  # Service container
│   ├── Router.php               # URL routing
│   ├── Database.php             # Database abstraction
│   ├── Module.php               # Base module class
│   ├── ModuleManager.php        # Module management
│   └── Session.php              # Session handling
│
├── modules/                     # 📦 Feature Modules
│   ├── projects/                # Project management
│   ├── tasks/                   # Task management
│   ├── finance/                 # Finance & invoicing
│   ├── departments/             # Org structure
│   └── reports/                 # Analytics
│
├── public/                      # 🌐 Web Root
│   └── index.php                # Front controller
│
├── config/                      # ⚙️ Configuration
│   ├── app.php                  # App settings
│   ├── database.php             # Database + schema
│   └── modules.php              # Module toggles
│
├── includes/                    # 📁 Shared Code
│   ├── auth.php                 # Authentication
│   ├── helpers.php              # Global functions
│   └── header.php               # Navigation
│
└── assets/                      # 🎨 Frontend
    ├── css/style.css            # Styles
    └── js/app.js                # JavaScript
```

---

## 🎛️ Module System

ProjectTracker uses a modular architecture. Enable/disable features as needed!

### Available Modules

| Module | Description | Status |
|--------|-------------|--------|
| 📁 **Projects** | Project management | ✅ Built-in |
| ✅ **Tasks** | Task tracking & assignments | ✅ Built-in |
| 👥 **Team** | Member management | ✅ Built-in |
| 🏢 **Departments** | Org structure | ✅ Built-in |
| 💰 **Finance** | Budgets & invoicing | ✅ Built-in |
| 🏃 **Sprints** | Agile/Scrum workflows | ✅ Built-in |
| 📊 **Reports** | Analytics dashboard | ✅ Built-in |

### Creating Custom Modules

```php
<?php
namespace App\Modules\MyFeature;

use App\Core\Module;

class Module extends Module {
    protected $name = 'myfeature';
    protected $version = '1.0.0';
    protected $description = 'My custom feature';
    
    public function install($pdo) {
        // Create tables, add permissions, etc.
    }
    
    public function register() {
        // Register routes, permissions, menu items
    }
}
```

---

## 🔐 Permissions System

### Default Roles

| Role | Access Level |
|------|--------------|
| **Admin** | Full system access |
| **Member** | Projects, tasks, team (configurable) |
| **Custom** | Create unlimited custom roles |

### Permission Categories

- 📁 Projects: view, create, edit, delete
- ✅ Tasks: view, create, edit, delete, assign
- 👥 Team: view, create, edit, delete
- 🏢 Departments: view, create, edit, delete, orgchart
- 💰 Finance: view, create, edit, delete, invoices, budget
- 📊 Reports: view, project, task, team
- 🏃 Sprints: view, create, edit, delete
- ⚙️ Settings: view, edit, users

---

## ⚙️ Configuration

### Database Settings

```php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'projecttracker');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### WebSocket Settings

```php
// Configured via Settings > General
WS Host: localhost
WS Port: 8080
```

### Module Settings

```php
// config/modules.php
return [
    'projects' => true,
    'tasks' => true,
    'finance' => true,
    'departments' => true,
    'reports' => true,
];
```

---

## 🛠️ Tech Stack

| Technology | Purpose |
|------------|---------|
| **PHP 8.x** | Backend logic |
| **MySQL 8.x** | Database |
| **Tailwind CSS** | Styling |
| **Chart.js** | Data visualization |
| **WebSocket** | Real-time updates |
| **Font Awesome** | Icons |
| **Inter Font** | Typography |

---

## 📚 API Endpoints

### Projects
```
GET    /api/projects              # List projects
POST   /api/projects              # Create project
PUT    /api/projects/{id}         # Update project
DELETE /api/projects/{id}         # Delete project
```

### Tasks
```
GET    /api/tasks                 # List tasks
POST   /api/tasks                 # Create task
PUT    /api/tasks/{id}            # Update task
DELETE /api/tasks/{id}            # Delete task
```

### Reports
```
GET    /api/reports/projects      # Project reports
GET    /api/reports/tasks         # Task reports
GET    /api/reports/team          # Team reports
```

### Sprints
```
GET    /api/sprints               # List sprints
POST   /api/sprints               # Create sprint
GET    /api/sprints/{id}/board    # Get sprint board
```

---

## 🤝 Contributing

Contributions are welcome! Here's how:

1. **Fork** the repository
2. **Create** a feature branch (`git checkout -b feature/amazing`)
3. **Commit** your changes (`git commit -m 'Add amazing feature'`)
4. **Push** to the branch (`git push origin feature/amazing`)
5. **Open** a Pull Request

### Development Setup

```bash
# Clone your fork
git clone https://github.com/yourusername/projecttracker.git

# Start PHP built-in server
php -S localhost:8000

# Access the application
open http://localhost:8000
```

---

## 📝 License

This project is licensed under the **MIT License** - see the [LICENSE](LICENSE) file for details.

---

## 🙏 Acknowledgments

- [Tailwind CSS](https://tailwindcss.com) - Utility-first CSS framework
- [Chart.js](https://chartjs.org) - Beautiful charts
- [Font Awesome](https://fontawesome.com) - Amazing icons
- [PHP](https://php.net) - The backbone
- [MySQL](https://mysql.com) - Reliable database

---

## 📧 Contact

**Your Name** - your.email@example.com

Project Link: [https://github.com/yourusername/projecttracker](https://github.com/yourusername/projecttracker)

---

<div align="center">

### ⭐ Star this repo if you find it useful!

**Made with ❤️ by developers, for developers**

</div>
]]>