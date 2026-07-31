# 🔐 SecureVault - Modern Password Manager

A world-class, modern PHP-based password manager and secure notes application with a sleek **Tailwind CSS** dark theme. Store encrypted passwords, usernames, and notes with enterprise-grade security and beautiful design.

![SecureVault](/images/securevault-banner.png)

## ✨ Features

### Core Features
- 🔐 **Secure Registration & Authentication** - User registration with secure password storage
- 🔒 **AES Encryption** - End-to-end encryption for all sensitive data
- 📝 **Password Management** - Store and organize passwords, usernames, and notes
- ✏️ **Full CRUD Operations** - Create, read, update, and delete vault entries
- 👁️ **Password Visibility Toggle** - Easily show/hide passwords with one click
- 📱 **Responsive Design** - Works seamlessly on desktop, tablet, and mobile

### Modern UI/UX
- 🎨 **Dark Theme with Tailwind CSS** - Professional gradient design with blue-cyan accents
- ⚡ **Smooth Animations** - Hover effects, transitions, and scale animations
- 🌓 **High Contrast** - Optimized readability and accessibility
- 📊 **Grid Dashboard** - Responsive card layout for vault entries
- 🎯 **Intuitive Navigation** - Clean navbar with quick access to all features

## 🚀 Requirements

### Must Have
- **PHP 8.1 or newer**
- **SQLite Extension** (PDO support)

### Optional (for development)
- **Python 3.11+** (for backend scripting/automation)
- **Composer** (for PHP dependency management)

## 📦 Installation

### Quick Start

1. **Clone or Download**
   ```bash
   git clone <repository-url>
   cd SecureVault
   ```

2. **Verify PHP Installation**
   ```bash
   php -v
   ```

3. **Run the Application**
   ```bash
   php -S localhost:8000
   ```

4. **Access in Browser**
   - Open: `http://localhost:8000`
   - You'll see the beautiful modern login page

### With XAMPP (Recommended)

1. Place the `SecureVault` folder in `C:\xampp\htdocs\`
2. Start Apache via XAMPP Control Panel
3. Navigate to: `http://localhost/SecureVault`

## 🎯 Usage Guide

### First Time Setup

1. **Register Account**
   - Click "Register" on the login page
   - Choose a username and secure password
   - Click "Register" to create your account

2. **Login**
   - Enter your credentials
   - Click "Login"

3. **Add Entry to Vault**
   - Click "Add Entry" in the navbar
   - Fill in:
     - **Entry Title** (e.g., "Gmail Account") - Required
     - **Username/Email** (optional)
     - **Password** (optional)
     - **Notes** (optional)
   - Click "Add Entry"

4. **View & Manage Entries**
   - Dashboard displays all your entries in a grid
   - Click the eye icon to show/hide passwords
   - Use "Edit" button to modify entries
   - Use "Delete" button to remove entries (with confirmation)

5. **Logout**
   - Click "Logout" button in the top-right navbar

## 📁 Project Structure

```
SecureVault/
├── src/
│   ├── Database.php      # SQLite database connection & table creation
│   ├── Encryption.php    # AES-256 encryption/decryption utilities
│   ├── User.php          # User registration, login, authentication
│   └── Entry.php         # Vault entry CRUD operations
├── views/
│   ├── layout.php        # Main layout with Tailwind CSS & navbar
│   ├── login.php         # Modern login page (responsive card design)
│   ├── register.php      # Registration page (modern form styling)
│   ├── dashboard.php     # Vault dashboard (responsive grid layout)
│   ├── add.php           # Add entry form (modern card with validation)
│   └── edit.php          # Edit entry form (with pre-filled data)
├── data/                 # SQLite database storage (auto-created)
├── composer.json         # PHP dependency configuration
├── index.php             # Main application controller
├── README.md             # This file
├── .gitignore            # Git ignore patterns
└── python-installer.exe  # Python installer (optional)
```

## 🔧 Technical Details

### Architecture

- **Frontend**: HTML5 with Tailwind CSS v3 (CDN)
- **Backend**: PHP 8.1+
- **Database**: SQLite (file-based, no external DB needed)
- **Encryption**: AES-256 for data encryption
- **Security**: Session-based authentication

### File Overview

| File | Purpose |
|------|---------|
| `index.php` | Main router & controller - handles all requests |
| `Database.php` | SQLite connection, table creation, migrations |
| `Encryption.php` | AES encryption/decryption with secure keys |
| `User.php` | User authentication & session management |
| `Entry.php` | Password entry management & encryption |

### Database Schema

The complete database schema is defined in [`schema.sql`](schema.sql) and is auto-created by `src/Database.php` on first connection.

**Users Table**
```sql
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  two_factor_secret VARCHAR(64) NULL,
  two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0,
  two_factor_recovery_codes TEXT NULL,
  two_factor_confirmed_at TIMESTAMP NULL DEFAULT NULL,
  last_login_at TIMESTAMP NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Categories Table**
```sql
CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  icon VARCHAR(50) NOT NULL DEFAULT 'fa-folder',
  color VARCHAR(20) NOT NULL DEFAULT 'gray',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY user_category_unique (user_id, name),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Entries Table**
```sql
CREATE TABLE entries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  username TEXT NULL,        -- Encrypted (AES-256-CBC)
  password TEXT NULL,        -- Encrypted (AES-256-CBC)
  notes TEXT NULL,           -- Encrypted (AES-256-CBC)
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```
>>>>>>>


## 🎨 UI/UX Highlights

### Color Scheme
- **Background**: Gradient slate (slate-900 to slate-800)
- **Primary**: Blue-cyan gradient (buttons & accents)
- **Text**: White & slate-300 for contrast
- **Cards**: slate-800 with subtle borders

### Components
- **Navbar**: Dark header with gradient logo and navigation links
- **Forms**: Centered card design with smooth focus states
- **Buttons**: Gradient backgrounds with scale hover effects
- **Cards**: Grid layout on dashboard with hover animations
- **Alerts**: Color-coded error/success messages

## 🔐 Security Features

### Data Protection
- ✅ **AES-256 Encryption** for all sensitive data
- ✅ **Password Hashing** using PHP's built-in functions
- ✅ **SQL Injection Prevention** with prepared statements
- ✅ **XSS Protection** with HTML escaping
- ✅ **Session Security** with proper timeout

### Best Practices Implemented
- Input validation on all forms
- Prepared statements for all database queries
- Proper error handling without exposing sensitive info
- Secure session management

⚠️ **Important**: Change the encryption key in `index.php` (line with `setKey()`) before production deployment!

## 🐍 Optional: Python Integration

Python 3.11.9 has been installed for potential future features like:
- Data export/import utilities
- Backup automation
- Analytics
- Advanced reporting

### Use Python
```powershell
& "C:\Program Files\Python311\python.exe" --version
```

## 📝 Configuration

### Change Encryption Key (IMPORTANT)
Edit `index.php` line:
```php
App\Encryption::setKey('your-secret-key-here'); // Change this!
```

### Database Location
Database is auto-created in `data/securevault.db`

## 🚀 Deployment Checklist

- [ ] Change encryption key in `index.php`
- [ ] Use HTTPS in production
- [ ] Set appropriate file permissions (644 for files, 755 for directories)
- [ ] Backup database regularly
- [ ] Keep PHP dependencies updated
- [ ] Monitor error logs
- [ ] Implement rate limiting for login attempts
- [ ] Use strong passwords for user accounts

## 📚 Technologies Used

| Technology | Version | Purpose |
|-----------|---------|---------|
| PHP | 8.1+ | Backend runtime |
| SQLite | 3.x | Database |
| Tailwind CSS | 3.x | Styling (CDN) |
| HTML5 | Latest | Markup |
| JavaScript | ES6+ | Interactivity |

## 🐛 Troubleshooting

### Issue: "PHP not found"
**Solution**: Ensure PHP is in your PATH or use full path: `php -S localhost:8000`

### Issue: "SQLite extension not enabled"
**Solution**: Check `php.ini` and uncomment: `extension=pdo_sqlite`

### Issue: Database permissions error
**Solution**: Ensure `data/` directory is writable: `chmod 755 data/`

### Issue: Encryption key error
**Solution**: Set a valid encryption key in `index.php` before first use

## 📄 License

MIT License - Feel free to use and modify

## 🤝 Contributing

Contributions welcome! Please feel free to submit pull requests.

## 📧 Support

For issues, questions, or suggestions, please open an issue in the repository.

---

**SecureVault** - Your passwords, securely managed. 🔐

## Security Notes

- Data is encrypted using AES-256-CBC.
- Passwords are hashed using PHP's `password_hash`.
- The encryption key is currently hardcoded (change in `index.php` for production).
- Use HTTPS in production.
- Regularly backup the `data/` directory.

## Usage

1. Register a new account or login with existing credentials.
2. Add entries with titles, usernames, passwords, and notes.
3. View, edit, or delete entries from the dashboard.
4. Passwords are hidden by default; click "Show" to reveal.

## Development

The application uses pure PHP with no external dependencies. The database is SQLite for simplicity.

To extend:
- Modify encryption key derivation (e.g., from user password).
- Add more fields to entries.
- Implement password strength checking.
- Add export/import functionality.
