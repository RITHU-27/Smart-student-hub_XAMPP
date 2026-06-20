# Installation Guide - Student Achievement Management System

## Quick Start Guide

Follow these steps to get the application running on your local machine.

### Prerequisites
- XAMPP (or WAMP/MAMP) installed
- Modern web browser (Chrome, Firefox, Safari, Edge)

---

## Step 1: Start XAMPP Services

1. Open XAMPP Control Panel
2. Start **Apache** service
3. Start **MySQL** service
4. Both services should show a green checkmark

---

## Step 2: Create Database

### Method 1: Using phpMyAdmin (Recommended)

1. Open your web browser
2. Go to: `http://localhost/phpmyadmin`
3. Click on **"Databases"** tab
4. Under "Create database", enter: `smart_hub`
5. Click **"Create"** button
6. Select the newly created database
7. Click **"Import"** tab
8. Click **"Choose File"** and navigate to:
   ```
   d:\SmartHub\student_achievement_system\database\schema.sql
   ```
9. Click **"Go"** at the bottom
10. You should see "Import has been successfully finished"

### Method 2: Using MySQL Command Line

1. Open Command Prompt
2. Navigate to XAMPP MySQL bin directory:
   ```
   cd C:\xampp\mysql\bin
   ```
3. Login to MySQL:
   ```
   mysql -u root -p
   ```
4. Create database:
   ```sql
   CREATE DATABASE smart_hub;
   USE smart_hub;
   SOURCE d:/SmartHub/student_achievement_system/database/schema.sql;
   ```
5. Type `exit;` to quit

---

## Step 3: Configure Application

1. Navigate to project folder:
   ```
   d:\SmartHub\student_achievement_system\
   ```

2. Open `config\database.php` in a text editor
3. Verify database settings (should match default XAMPP settings):
   ```php
   private $host = "localhost";
   private $username = "root";
   private $password = "";
   private $database = "student_achievement_system";
   ```

---

## Step 4: Set File Permissions

1. Create uploads directory if it doesn't exist:
   ```
   d:\SmartHub\student_achievement_system\uploads\certificates\
   ```

2. Right-click on `uploads` folder → Properties
3. Go to Security tab
4. Ensure "IIS_IUSRS" and "Everyone" have write permissions
5. Click Apply → OK

---

## Step 5: Access the Application

1. Open your web browser
2. Navigate to: `http://localhost/student_achievement_system`
3. You should be redirected to the login page

---

## Default Login Credentials

### Administrator Account
- **Username**: `admin`
- **Password**: `admin123`
- **Role**: Administrator

### Test the System

1. **Login as Admin**:
   - Use admin credentials above
   - Explore the admin dashboard
   - View system statistics

2. **Register New Users**:
   - Click "Register here"
   - Create student and faculty accounts
   - Test different user roles

3. **Test Student Features**:
   - Login as a student
   - Add achievements
   - Upload certificates

4. **Test Faculty Features**:
   - Login as faculty
   - Review pending achievements
   - Approve/reject submissions

---

## Troubleshooting

### Common Issues and Solutions

#### 1. "Connection failed" Error
**Problem**: Database connection error
**Solution**:
- Check XAMPP services are running
- Verify database name is correct
- Check credentials in `config/database.php`

#### 2. "404 Not Found" Error
**Problem**: Page not found
**Solution**:
- Ensure files are in correct XAMPP htdocs folder
- Check URL spelling
- Verify Apache is running

#### 3. "Access Denied" Error
**Problem**: File permissions issue
**Solution**:
- Check folder permissions for uploads directory
- Run XAMPP as Administrator
- Restart Apache service

#### 4. "Cannot upload files" Error
**Problem**: Upload directory not writable
**Solution**:
- Create `uploads/certificates/` folder
- Set proper write permissions
- Check PHP upload limits in php.ini

#### 5. "Session not working" Error
**Problem**: Login issues
**Solution**:
- Clear browser cookies
- Check session.save_path in php.ini
- Restart Apache service

---

## Configuration Files Reference

### Database Configuration
**File**: `config/database.php`
```php
class Database {
    private $host = "localhost";      // Database server
    private $username = "root";        // Database username
    private $password = "";            // Database password
    private $database = "student_achievement_system"; // Database name
}
```

### PHP Settings (Optional)
**File**: `xampp\php\php.ini`
```ini
upload_max_filesize = 10M      // Max file upload size
post_max_size = 10M            // Max POST request size
max_execution_time = 300       // Script execution time
memory_limit = 512M            // Memory limit
```

---

## Quick Verification Checklist

After installation, verify:

- [ ] XAMPP Apache and MySQL are running
- [ ] Database `smart_hub` exists
- [ ] All tables are created (5 tables total)
- [ ] Admin login works (admin/admin123)
- [ ] Registration page loads
- [ ] File uploads directory is writable
- [ ] Dashboard loads for each user type
- [ ] Charts and statistics display correctly

---

## Next Steps

Once installation is complete:

1. **Create User Accounts**: Register students and faculty
2. **Test Workflow**: Complete full achievement submission cycle
3. **Customize**: Modify colors, logos, and content as needed
4. **Backup**: Regular database backups recommended
5. **Security**: Change default admin password in production

---

## Support

If you encounter issues:

1. Check XAMPP error logs:
   - Apache: `C:\xampp\apache\logs\error.log`
   - PHP: `C:\xampp\php\logs\php_error_log`

2. Verify all installation steps were followed correctly

3. Test with different browsers if needed

The system should now be fully operational!
