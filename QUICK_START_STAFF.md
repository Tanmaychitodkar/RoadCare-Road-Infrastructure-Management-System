# Quick Guide: Adding Staff to Repair Crews

## Step-by-Step Process

### Step 1: Create Staff Users
1. Navigate to **Admin Dashboard** → **Manage Users**
2. Click the **"Create New User"** button (green button, top right)
3. Fill in the form:
   - **Username**: e.g., `john_staff` (must be unique, 3+ characters)
   - **Password**: e.g., `password123` (minimum 6 characters)
   - **First Name**: e.g., `John`
   - **Last Name**: e.g., `Smith`
   - **Email**: e.g., `john.smith@roadcare.com` (must be unique)
   - **Phone Number**: e.g., `+1-555-0123` (optional)
   - **User Type**: Select **"Staff"** (important!)
4. Click **"Create User"**
5. ✅ Success! The staff user is created

### Step 2: Create a Repair Crew
1. Navigate to **Admin Dashboard** → **Manage Crews**
2. Click **"Create New Crew"** button
3. Fill in crew details:
   - **Crew Name**: e.g., `Emergency Repair Team`
   - **Contact Person**: e.g., `John Supervisor`
   - **Contact Phone**: e.g., `+1-555-9999`
   - **Equipment**: e.g., `Excavator, 2 Dump Trucks, Asphalt Paver`
4. Click **"Create Crew"**
5. ✅ You'll be redirected to "Manage Members" page

### Step 3: Add Staff to Crew
1. On the **"Manage Members"** page (or navigate via Crews → Manage Members)
2. In the right sidebar, under **"Add Staff Member"**:
   - Select the staff user from dropdown (e.g., `John Smith (john_staff)`)
3. Click **"Add to Crew"**
4. ✅ Staff member is now part of the crew!

### Step 4: Assign Work Orders
1. Navigate to **Reports** and open a report
2. Click **"Create Work Order"**
3. Select your crew from the **"Assigned Crew"** dropdown
4. Fill in other details (start date, estimated cost)
5. Click **"Create Work Order"**
6. ✅ All crew members can now see and update this work order!

---

## Example: Creating "Emergency Repair Team" with 3 Staff

### Create 3 Staff Users

**Staff 1:**
- Username: `mike_staff`
- Password: `password123`
- Name: Mike Johnson
- Email: `mike.j@roadcare.com`
- Type: **Staff**

**Staff 2:**
- Username: `sarah_staff`
- Password: `password123`
- Name: Sarah Williams
- Email: `sarah.w@roadcare.com`
- Type: **Staff**

**Staff 3:**
- Username: `david_staff`
- Password: `password123`
- Name: David Brown
- Email: `david.b@roadcare.com`
- Type: **Staff**

### Create Crew
- **Crew Name**: Emergency Repair Team
- **Contact Person**: Mike Johnson
- **Contact Phone**: +1-555-0100
- **Equipment**: Excavator, 2 Dump Trucks, Asphalt Paver, Safety Equipment

### Add Members to Crew
1. Add Mike Johnson → ✅
2. Add Sarah Williams → ✅
3. Add David Brown → ✅

**Result:** Emergency Repair Team now has 3 members!

---

## Quick Reference Table

| Action | Location | Button/Link |
|--------|----------|-------------|
| **Create Staff User** | Admin → Users | "Create New User" (green button) |
| **Create Crew** | Admin → Crews | "Create New Crew" (green button) |
| **Add Member to Crew** | Crews → Manage Members | Select from dropdown, "Add to Crew" |
| **View Crew Details** | Crews → Eye icon | Shows members and work orders |
| **Edit Crew** | Crews → Pencil icon | Update crew information |
| **Assign Work Order** | Reports → View Report | "Create Work Order" button |

---

## Common Issues & Solutions

### Issue: "No staff available to add"
**Cause:** All staff users are already in the crew, or no staff users exist  
**Solution:** Create more staff users via "Manage Users" → "Create New User" with type "Staff"

### Issue: "Cannot add staff to crew"
**Cause:** User is not a staff type, or already in another crew  
**Solution:** 
1. Check user type in "Manage Users" - must be "Staff"
2. Remove user from other crew first if applicable

### Issue: "Crew dropdown is empty when creating work order"
**Cause:** No crews have been created yet  
**Solution:** Create at least one crew via "Manage Crews" → "Create New Crew"

### Issue: "Created user but can't see them in crew dropdown"
**Cause:** User type is not "Staff" (might be "Citizen" or "Admin")  
**Solution:** Only users with type "Staff" can be added to crews

---

## User Login Credentials

After creating staff users, they can login with:
- **Username**: The username you created (e.g., `mike_staff`)
- **Password**: The password you set (e.g., `password123`)

**Staff Dashboard Access:**
- Staff can see work orders assigned to their crew
- Staff can update work order progress
- Staff cannot see other crews' work orders
- Staff cannot access admin functions

---

## Tips & Best Practices

### Naming Conventions
- **Usernames**: Use format `firstname_staff` (e.g., `john_staff`, `sarah_staff`)
- **Crew Names**: Be descriptive (e.g., "Emergency Repair Team", "Highway Maintenance Crew")
- **Passwords**: Minimum 6 characters (recommend stronger for production)

### Crew Organization
- **Small Issues**: 2-3 staff per crew
- **Major Projects**: 4-6 staff per crew
- **Equipment**: List all available tools and vehicles
- **Contact**: Use crew supervisor's phone number

### Security
- Don't share admin credentials with staff
- Each staff member should have their own account
- Use strong passwords in production
- Regularly review user access

---

## Workflow Diagram

```
Admin Actions:
1. Create Staff Users (Manage Users)
   ↓
2. Create Repair Crew (Manage Crews)
   ↓
3. Add Staff to Crew (Manage Members)
   ↓
4. Create Work Order (From Report)
   ↓
5. Assign Crew to Work Order

Staff Actions:
1. Login with credentials
   ↓
2. View assigned work orders
   ↓
3. Update work order progress
   ↓
4. Mark as complete
```

---

## Quick Commands Summary

```bash
# As Admin
1. Users → Create New User → Fill form → Select "Staff" → Create
2. Crews → Create New Crew → Fill details → Create
3. Crews → Manage Members → Select Staff → Add to Crew
4. Reports → View Report → Create Work Order → Select Crew → Create

# As Staff (after creation)
1. Login with username/password
2. Dashboard → Work Orders → View assigned orders
3. Update progress and status
```

---

**Project:** RoadCare - Road Maintenance Reporting System  
**Feature:** Staff & Crew Management  
**Last Updated:** October 2025  
**Quick Start Time:** 5-10 minutes to create first crew with staff
