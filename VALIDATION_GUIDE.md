# Login and Registration Validation Guide

## Overview
Enhanced validation for the RoadCare Reporting System login and registration processes.

## Login Validation (auth/login.php)

### Username Validation
1. **Required**: Username cannot be empty
2. **Minimum Length**: At least 3 characters
3. **Format**: Only alphanumeric characters and underscores (a-z, A-Z, 0-9, _)
   - Pattern: `/^[a-zA-Z0-9_]+$/`
   - Examples: 
     - ✅ Valid: `john_doe`, `admin`, `user123`
     - ❌ Invalid: `jo`, `user@123`, `test user`

### Password Validation
1. **Required**: Password cannot be empty
2. **Minimum Length**: At least 6 characters
3. **Verification**: Uses `password_verify()` to check against stored hash

### Security Features
- **SQL Injection Protection**: Uses prepared statements
- **Password Security**: Passwords are hashed with `password_hash()` and verified with `password_verify()`
- **Generic Error Messages**: Returns "Invalid username or password" for both wrong username and wrong password (prevents username enumeration)
- **Session Management**: Sets user session variables on successful login
- **Login Tracking**: Records `last_login` timestamp in database

### Login Flow
1. User submits username and password
2. System validates input format
3. System checks if username exists in database
4. System verifies password against stored hash
5. On success: Creates session and redirects to dashboard
6. On failure: Shows generic error message

---

## Registration Validation (auth/register.php)

### Username Validation
1. **Required**: Cannot be empty
2. **Minimum Length**: At least 3 characters
3. **Format**: Only alphanumeric characters and underscores
   - Pattern: `/^[a-zA-Z0-9_]+$/`
4. **Uniqueness**: Must not already exist in database

### Password Validation
1. **Required**: Cannot be empty
2. **Minimum Length**: At least 6 characters
3. **Strength Requirements**:
   - Must contain at least one letter (A-Z or a-z)
   - Must contain at least one number (0-9)
   - Pattern: `/[A-Za-z]/` AND `/[0-9]/`
4. **Confirmation**: Must match `confirm_password` field

### Email Validation
1. **Required**: Cannot be empty
2. **Format**: Must be valid email format
   - Uses PHP's `FILTER_VALIDATE_EMAIL`
   - Examples:
     - ✅ Valid: `user@example.com`, `john.doe@company.org`
     - ❌ Invalid: `user@`, `@example.com`, `invalid.email`
3. **Uniqueness**: Must not already exist in database

### Name Validation (First Name & Last Name)
1. **Required**: Both cannot be empty
2. **Format**: Only letters, spaces, and hyphens
   - Pattern: `/^[a-zA-Z\s\-]+$/`
   - Examples:
     - ✅ Valid: `John`, `Mary Jane`, `O'Connor`, `Jean-Pierre`
     - ❌ Invalid: `John123`, `User@`, `Test_User`

### Phone Number Validation
1. **Optional**: Can be empty
2. **Format** (if provided): Numbers, spaces, hyphens, plus signs, parentheses
   - Pattern: `/^[0-9\-\+\(\)\s]+$/`
   - Examples:
     - ✅ Valid: `1234567890`, `+1-234-567-8900`, `(123) 456-7890`
     - ❌ Invalid: `phone123`, `call-me`

### Security Features
- **Password Hashing**: All passwords stored with `password_hash(PASSWORD_DEFAULT)`
- **SQL Injection Protection**: Uses prepared statements
- **Duplicate Prevention**: Checks for existing username/email before registration
- **Default Role**: New users automatically assigned 'citizen' role

### Registration Flow
1. User submits registration form
2. System validates all input fields
3. System checks username and email uniqueness
4. Password is hashed with `password_hash()`
5. User record inserted into database
6. Redirect to login page with success message

---

## Database Changes

### New Column: last_login
```sql
ALTER TABLE Users ADD COLUMN last_login DATETIME NULL AFTER password_hash;
CREATE INDEX idx_last_login ON Users(last_login);
```

**Purpose**: Track when users last logged in
**Type**: DATETIME (nullable)
**Updated**: Automatically on each successful login

---

## Error Messages

### Login Errors
- "Please fill in all fields" - Empty username or password
- "Username must be at least 3 characters long" - Username too short
- "Password must be at least 6 characters long" - Password too short
- "Username can only contain letters, numbers, and underscores" - Invalid username format
- "Invalid username or password" - Wrong credentials (generic for security)

### Registration Errors
- "Please fill in all required fields" - Missing required data
- "Username must be at least 3 characters long" - Username too short
- "Username can only contain letters, numbers, and underscores" - Invalid username format
- "Passwords do not match" - Password confirmation mismatch
- "Password must be at least 6 characters long" - Password too short
- "Password must contain at least one letter and one number" - Weak password
- "Please enter a valid email address" - Invalid email format
- "Please enter a valid phone number" - Invalid phone format (if provided)
- "Names can only contain letters, spaces, and hyphens" - Invalid name format
- "Username or email already exists" - Duplicate account

---

## Testing Credentials

### Test Users
After running `install_sample_data.php`:

1. **Admin Account**
   - Username: `admin`
   - Password: `password123`
   - Role: Administrator

2. **Citizen Account**
   - Username: `john_doe`
   - Password: `password123`
   - Role: Citizen

3. **Staff Account**
   - Username: `staff1`
   - Password: `password123`
   - Role: Staff

---

## Setup Instructions

### 1. Update Database Schema
Run the SQL migration in phpMyAdmin:
```bash
http://localhost:8080/phpmyadmin
```
Execute: `database/add_last_login.sql`

### 2. Test Login Validation
1. Go to: `http://localhost:8080/road/auth/login.php`
2. Try invalid inputs:
   - Short username (< 3 chars)
   - Username with special characters
   - Short password (< 6 chars)
   - Wrong credentials
3. Test successful login with valid credentials

### 3. Test Registration Validation
1. Go to: `http://localhost:8080/road/auth/register.php`
2. Try invalid inputs:
   - Weak password (no numbers)
   - Invalid email format
   - Mismatched passwords
   - Duplicate username/email
3. Test successful registration with valid data

### 4. Use Testing Tools
- **Test Login Tool**: `http://localhost:8080/road/test_login.php`
  - View all users
  - Test password verification
  - Reset passwords
  - Simulate login

---

## Security Best Practices Implemented

✅ **Password Security**
- Passwords hashed with bcrypt via `password_hash()`
- Minimum length requirement (6 characters)
- Strength requirement (letters + numbers)

✅ **SQL Injection Prevention**
- All queries use prepared statements
- User input sanitized with `sanitize()` function

✅ **Session Security**
- Secure session management
- Role-based access control
- Session timeout tracking

✅ **Input Validation**
- Client-side validation (HTML5 required attributes)
- Server-side validation (comprehensive checks)
- Format validation with regex patterns

✅ **Error Handling**
- Generic error messages for authentication
- Specific validation errors for registration
- No sensitive information leaked

✅ **Account Protection**
- Duplicate username/email prevention
- Username enumeration protection
- Login activity tracking

---

## Validation Regex Patterns Reference

| Field | Pattern | Description |
|-------|---------|-------------|
| Username | `/^[a-zA-Z0-9_]+$/` | Alphanumeric + underscore |
| Password (letter) | `/[A-Za-z]/` | At least one letter |
| Password (number) | `/[0-9]/` | At least one number |
| Name | `/^[a-zA-Z\s\-]+$/` | Letters, spaces, hyphens |
| Phone | `/^[0-9\-\+\(\)\s]+$/` | Numbers, +, -, (), spaces |
| Email | `FILTER_VALIDATE_EMAIL` | Valid email format |

---

## Troubleshooting

### Common Issues

**Issue**: "Invalid username or password" after correct login
- **Solution**: Run `test_login.php` to check password hashes
- Use "Reset Password" feature to regenerate hash

**Issue**: Cannot register with valid data
- **Solution**: Check if username/email already exists
- Try different username and email

**Issue**: Session not persisting after login
- **Solution**: Check `config.php` SITE_URL matches your port (8080)
- Clear browser cookies and try again

**Issue**: last_login column error
- **Solution**: Run `database/add_last_login.sql` in phpMyAdmin
- Or manually add column to Users table

---

## Future Enhancements

Potential improvements:
- [ ] Add CAPTCHA for brute force protection
- [ ] Implement account lockout after failed attempts
- [ ] Add password reset via email
- [ ] Implement two-factor authentication (2FA)
- [ ] Add "Remember Me" functionality
- [ ] Password strength meter on registration
- [ ] Email verification on registration
- [ ] Login history/audit log

---

Last Updated: October 17, 2025
Version: 1.0
