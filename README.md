# SchoolFlow Mini System

A simple school management system built with PHP and MySQL. Perfect for beginners learning web development!

## 🚀 What is SchoolFlow?

SchoolFlow is a mini web application that helps schools manage:
- Students
- Teachers
- Payments
- Attendance
- User accounts

## 🎯 Who Can Use It?

The system has 4 types of users:

1. **Admin** - Full access to everything
2. **Registrar** - Manages student enrollment
3. **Teacher** - Manages classes and grades
4. **Cashier** - Handles payments

## 🛠️ How to Set It Up (Step by Step)

### Step 1: Install XAMPP
1. Download XAMPP from https://www.apachefriends.org/
2. Install it on your computer
3. Start Apache and MySQL from the XAMPP control panel

### Step 2: Get the Code
1. Copy all the PHP files to `C:\xampp\htdocs\web_system\`
2. Make sure you have these files:
   - `config.php` - Database connection
   - `login.php` - Login page
   - `admin_dashboard.php` - Admin main page
   - And all other `.php` files

### Step 3: Set Up the Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Create a new database called `schoolflow_mini`
3. Click "Import" and upload the `db_schema.sql` file
4. Or run: `http://localhost/web_system/setup_db.php`

### Step 4: Test the System
1. Go to: `http://localhost/web_system/login.php`
2. Login with these test accounts:

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | password |
| Registrar | registrar | password |
| Teacher | teacher | password |
| Cashier | cashier | password |

## 📁 File Structure (Easy to Understand)

```
web_system/
├── config.php              # Database connection settings
├── login.php               # Login page
├── index.php               # Redirects to login
├── logout.php              # Logout page
├── setup_db.php            # Creates database tables
├── db_schema.sql           # Database structure
│
├── admin_dashboard.php     # Admin main page
├── student_management.php  # Add/edit/delete students
├── get_student.php         # Gets student data (for editing)
│
├── registrar_dashboard.php # Registrar main page
├── teacher_dashboard.php   # Teacher main page
├── cashier_dashboard.php   # Cashier main page
│
├── sidebar_admin.php       # Admin menu
├── sidebar_registrar.php   # Registrar menu
├── sidebar_teacher.php     # Teacher menu
├── sidebar_cashier.php     # Cashier menu
│
└── README.md               # This file!
```

## 🎨 What Makes It Look Good?

- **Bootstrap** - Makes it look professional
- **Teal color theme** - Clean and modern
- **Responsive design** - Works on phones and computers
- **Icons** - Font Awesome icons make it easy to understand

## 🔧 How It Works (Simple Explanation)

### Login System
- Users enter username/password
- System checks if they exist in database
- Redirects to correct dashboard based on role

### Student Management (Admin)
- View all students in a table
- Click "Add New Student" to add students
- Click edit icon to change student info
- Click delete icon to remove students

### Database Tables
- `users` - Login accounts
- `students` - Student information
- `classes` - Class information
- `payments` - Payment records
- `grades` - Student grades
- `attendance` - Attendance records

## 🐛 Common Problems & Solutions

### "Page not found" error
- Make sure Apache is running in XAMPP
- Check file is in correct folder: `C:\xampp\htdocs\web_system\`

### "Database connection failed"
- Make sure MySQL is running in XAMPP
- Check database name is `schoolflow_mini`
- Run `setup_db.php` again

### Can't login
- Use the test accounts above
- Password is `password` for all test accounts

## 📚 Learning Points (For Beginners)

This project teaches you:
- **PHP basics** - Variables, loops, functions
- **MySQL database** - How to store and get data
- **HTML forms** - How users input data
- **CSS styling** - Making websites look good
- **Session management** - Keeping users logged in
- **Security** - Password hashing, role permissions

## 🚀 Next Steps (If You Want to Learn More)

1. **Add more features:**
   - Teacher management
   - Payment system
   - Grade book
   - Attendance tracking

2. **Improve the design:**
   - Add more colors
   - Better mobile layout
   - Dark mode

3. **Add security:**
   - Password reset
   - Two-factor authentication
   - Better error handling

## 📞 Need Help?

If something doesn't work:
1. Check the error messages carefully
2. Make sure XAMPP is running
3. Try the test accounts
4. Look at the browser developer tools (F12)

Remember: Every expert was once a beginner! Keep experimenting and learning. 🎉
