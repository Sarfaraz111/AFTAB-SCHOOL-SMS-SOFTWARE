# 🏫 School Management System

A fully functional, modern School Management System built with PHP, MySQL, HTML, CSS, and JavaScript. Features a beautiful responsive design with advanced animations, smart filters, and comprehensive management capabilities.

## ✨ Features

### 🔐 Authentication & Security
- **Modern Login System** with beautiful gradient design and animations
- **Session-based authentication** with secure password hashing
- **Admin-only access** with proper authorization checks

### 📊 Dashboard
- **Interactive Dashboard** with real-time statistics
- **Gradient smart cards** displaying key metrics
- **Chart.js integration** for data visualization
- **Keyboard shortcuts** for quick navigation
- **Responsive design** for all screen sizes

### 👨‍🎓 Student Management
- **Complete student records** with all required fields
- **Auto-incrementing GR numbers** with database validation
- **Smart data validation** (CNIC format, phone numbers)
- **Student promotion/demotion** functionality
- **Left students tracking** with reasons
- **Advanced search and filters**
- **Image upload** for student photos
- **Conditional formatting** and form validation

### 👨‍🏫 Teacher Management
- **Teacher profiles** with contact information
- **Subject assignment** and salary management
- **Active/Inactive status** management
- **Advanced filtering** by subject and status

### 💰 Financial Management
- **Fees structure** management for all classes
- **Auto-fetch fees** based on class selection
- **Admission fees** tracking
- **Financial reports** and summaries

### 🎯 Additional Features
- **Tree-structured navigation** with submenus
- **Modern UI/UX** with gradients and animations
- **Responsive design** for mobile and desktop
- **Keyboard shortcuts** for power users
- **Smart filters** and search functionality
- **Data validation** and error handling
- **File upload** capabilities
- **Export functionality** (ready for implementation)

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Libraries**: Chart.js, Font Awesome
- **Server**: XAMPP (Apache + MySQL)
- **Design**: Modern gradients, animations, responsive layout

## 📋 Requirements

- **XAMPP** (or similar local server stack)
- **PHP 7.4** or higher
- **MySQL 5.7** or higher
- **Modern web browser** with JavaScript enabled

## 🚀 Installation & Setup

### Step 1: Download and Extract
1. Download the project files
2. Extract to your XAMPP `htdocs` folder:
   ```
   C:\xampp\htdocs\SMS\
   ```

### Step 2: Start XAMPP
1. Open XAMPP Control Panel
2. Start **Apache** and **MySQL** services
3. Ensure both services are running (green status)

### Step 3: Database Setup
1. Open your browser and navigate to:
   ```
   http://localhost/SMS/database/config.php
   ```
2. This will automatically:
   - Create the database `school_management`
   - Create all required tables
   - Insert default admin user
   - Set up initial fees structure

### Step 4: Access the System
1. Navigate to:
   ```
   http://localhost/SMS/
   ```
2. You'll be redirected to the admin login page

### Step 5: Login Credentials
- **Username**: `admin`
- **Password**: `admin123`

## 📁 Project Structure

```
SMS/
├── database/
│   └── config.php              # Database configuration and setup
├── admin/
│   ├── login.php               # Admin login page
│   ├── dashboard.php           # Main dashboard
│   ├── students.php            # Students management
│   ├── add_student.php         # Add new student form
│   ├── left_students.php       # Left students tracking
│   ├── teachers.php            # Teachers management
│   ├── fees_structure.php      # Fees management
│   └── logout.php              # Logout functionality
├── uploads/
│   └── students/               # Student photos storage
├── index.php                   # Main entry point
└── README.md                   # This file
```

## 🎮 Usage Guide

### Dashboard Navigation
- **Ctrl + 1**: Go to Dashboard
- **Ctrl + 2**: Go to Students
- **Ctrl + 3**: Go to Teachers
- **Ctrl + ?**: Show keyboard shortcuts

### Student Management
1. **Add Student**: Click "Add New Student" button
2. **View Students**: Navigate to Students panel
3. **Edit Student**: Click edit button on student row
4. **Promote/Demote**: Use action buttons in student table
5. **Mark as Left**: Click "Left" button and provide reason
6. **Delete Student**: Use delete button (irreversible)

### Teacher Management
1. **Add Teacher**: Navigate to Teachers panel
2. **Edit Teacher**: Click edit button
3. **Activate/Deactivate**: Use status buttons
4. **Delete Teacher**: Use delete button

### Fees Management
1. **View Fees**: Navigate to Fees Structure
2. **Edit Fees**: Click "Edit Fees" on any class card
3. **Auto-fetch**: Fees automatically populate when selecting class

## 🔧 Customization

### Adding New Features
1. Create new PHP files in the `admin/` directory
2. Follow the existing code structure and styling
3. Add database tables as needed
4. Update navigation menu in dashboard

### Styling Changes
- Main styles are in each PHP file's `<style>` section
- Use CSS variables for consistent theming
- Follow the existing gradient and animation patterns

### Database Modifications
- All database operations use prepared statements
- Follow the existing table structure patterns
- Add foreign key constraints for data integrity

## 🛡️ Security Features

- **SQL Injection Protection**: All queries use prepared statements
- **XSS Protection**: Output is properly escaped
- **Session Security**: Secure session management
- **Password Hashing**: bcrypt password hashing
- **Input Validation**: Comprehensive form validation
- **File Upload Security**: Restricted file types and sizes

## 📱 Responsive Design

The system is fully responsive and works on:
- **Desktop computers** (1920x1080 and above)
- **Laptops** (1366x768 and above)
- **Tablets** (768px and above)
- **Mobile phones** (320px and above)

## 🔄 Future Enhancements

### Planned Features
- [ ] **Attendance Management** with QR codes
- [ ] **Exam Management** system
- [ ] **Library Management** module
- [ ] **Transport Management** system
- [ ] **Parent Portal** with login
- [ ] **Student Portal** with login
- [ ] **Email Notifications** system
- [ ] **SMS Integration** for notifications
- [ ] **Report Generation** (PDF/Excel)
- [ ] **Backup and Restore** functionality
- [ ] **Multi-language** support
- [ ] **Dark Mode** theme

### Technical Improvements
- [ ] **API Development** for mobile apps
- [ ] **Real-time Notifications** using WebSockets
- [ ] **Advanced Analytics** and reporting
- [ ] **Data Export** in multiple formats
- [ ] **Automated Backups** to cloud storage

## 🐛 Troubleshooting

### Common Issues

**1. Database Connection Error**
- Ensure MySQL is running in XAMPP
- Check database credentials in `config.php`
- Verify database name exists

**2. Page Not Found (404)**
- Ensure files are in correct XAMPP htdocs folder
- Check Apache is running
- Verify file permissions

**3. Login Issues**
- Clear browser cache and cookies
- Check session configuration
- Verify admin credentials

**4. File Upload Issues**
- Check upload directory permissions
- Verify file size limits in PHP configuration
- Ensure upload directory exists

### Performance Optimization
- Enable PHP OPcache
- Optimize MySQL queries
- Use CDN for external libraries
- Compress images before upload

## 📞 Support

For support and questions:
1. Check this README file
2. Review the code comments
3. Check browser console for JavaScript errors
4. Verify XAMPP logs for server errors

## 📄 License

This project is open source and available under the MIT License.

## 🤝 Contributing

Contributions are welcome! Please:
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

---

**Built with ❤️ for educational institutions**

*Last updated: December 2024* 