# Crew Management System - Complete Admin Feature

## Overview
The **Crew Management System** allows administrators to create, edit, and manage repair crews. Each crew can have multiple staff members assigned to handle work orders.

---

## Features Implemented ✅

### 1. **View All Crews** (`admin/crews.php`)
- List all repair crews with key details
- Shows member count, equipment, contact information
- Action buttons: View, Edit, Manage Members, Delete
- Empty state with "Create First Crew" CTA

### 2. **Create New Crew** (`admin/create_crew.php`)
- Form fields:
  - **Crew Name** (required, unique)
  - **Contact Person** (required)
  - **Contact Phone** (required, validated format)
  - **Equipment & Resources** (optional, textarea)
- Validation:
  - Duplicate crew name check
  - Phone number format validation
  - Real-time JavaScript validation with visual feedback
- After creation: Redirects to "Manage Members" page

### 3. **Edit Crew** (`admin/edit_crew.php`)
- Update crew details
- Same validation as create
- Cannot duplicate existing crew names

### 4. **Manage Crew Members** (`admin/manage_crew_members.php`)
- **Add Members**: Select from dropdown of available staff
- **Remove Members**: Remove staff from crew
- Shows current members with full details (name, username, email, phone)
- Sidebar with crew info and quick actions
- Only shows staff who are not already in the crew

### 5. **View Crew** (`admin/view_crew.php`)
- Read-only view of crew details
- Lists all crew members
- Shows recent work orders (last 10) assigned to this crew
- Quick action buttons for editing

### 6. **Delete Crew** (`admin/crews.php?delete=1&id=X`)
- Safety check: Cannot delete crew with active work orders
- Cascade deletes crew members
- Confirmation dialog before deletion

---

## Database Tables

### Repair_Crews
```sql
CREATE TABLE `Repair_Crews` (
  `crew_id` INT PRIMARY KEY AUTO_INCREMENT,
  `crew_name` VARCHAR(100) NOT NULL UNIQUE,
  `contact_person` VARCHAR(100),
  `contact_phone` VARCHAR(20),
  `equipment` TEXT
);
```

### Crew_Members (Junction Table)
```sql
CREATE TABLE `Crew_Members` (
  `crew_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  PRIMARY KEY (`crew_id`, `user_id`),
  FOREIGN KEY (`crew_id`) REFERENCES `Repair_Crews`(`crew_id`),
  FOREIGN KEY (`user_id`) REFERENCES `Users`(`user_id`)
);
```

---

## Workflow Example

### Creating "Emergency Repair Team" with 3 Staff Members

#### Step 1: Create Crew
1. Navigate to **Manage Crews** → **Create New Crew**
2. Fill in:
   - **Crew Name**: Emergency Repair Team
   - **Contact Person**: John Smith
   - **Contact Phone**: +1-555-0100
   - **Equipment**: Excavator, 2 Dump Trucks, Asphalt Paver, Safety Cones, Road Marking Machine
3. Click **Create Crew**
4. System redirects to "Manage Members" page

#### Step 2: Add Staff Members
1. Select **staff1** from dropdown → Click "Add to Crew"
2. Select **staff2** from dropdown → Click "Add to Crew"
3. Select **staff3** from dropdown → Click "Add to Crew"
4. Team now has 3 members!

#### Step 3: Assign Work Orders
1. When creating work orders, select "Emergency Repair Team" from crew dropdown
2. All 3 staff members can now see and update this work order

---

## Validation Rules

### Crew Name
- ✅ Required
- ✅ Must be unique
- ✅ Minimum 3 characters

### Contact Person
- ✅ Required
- ✅ Text only

### Contact Phone
- ✅ Required
- ✅ Pattern: `[0-9\s\-\+\(\)]{10,15}`
- ✅ Examples: `+1-234-567-8900`, `(555) 123-4567`

### Equipment
- ⚪ Optional
- ⚪ Multi-line text area

### Staff Assignment
- ✅ Cannot add same staff twice to one crew
- ✅ Staff can only be in one crew at a time
- ✅ Only users with role="staff" can be added

---

## Security Features

### Authorization
- ✅ Only **admins** can access crew management pages
- ✅ `requireAdmin()` check on all pages
- ✅ Staff members can only view their own crew details

### Data Integrity
- ✅ Cannot delete crew with active work orders
- ✅ Cascade delete of crew members when crew is deleted
- ✅ Prepared statements prevent SQL injection
- ✅ Input sanitization on all form submissions

### User Experience
- ✅ Confirmation dialogs before deletion
- ✅ Success/error messages for all actions
- ✅ Real-time validation feedback
- ✅ Breadcrumb navigation
- ✅ Empty states with helpful CTAs

---

## Navigation

### Admin Menu (Header)
```
Dashboard | Reports | Users | Crews | Profile | Logout
```

### Crews Submenu Actions
- **View** (eye icon) → `view_crew.php?id=X`
- **Edit** (pencil icon) → `edit_crew.php?id=X`
- **Manage Members** (users icon) → `manage_crew_members.php?id=X`
- **Delete** (trash icon) → `crews.php?delete=1&id=X`

---

## Integration with Work Orders

### Work Order Creation
When admin creates a work order:
1. Crew dropdown shows all available crews
2. Validation ensures crew has at least one member
3. Once assigned, all crew members can access the work order

### Staff Dashboard
When staff member logs in:
- Sees work orders assigned to their crew
- Can update work order progress
- Cannot see work orders for other crews

---

## Benefits

### For Admins
- ✅ **Centralized Management**: All crew info in one place
- ✅ **Flexible Teams**: Create temporary or permanent crews
- ✅ **Easy Reassignment**: Move staff between crews easily
- ✅ **Equipment Tracking**: Keep track of crew resources

### For Staff
- ✅ **Clear Assignment**: Know which crew they belong to
- ✅ **Team Visibility**: See other crew members
- ✅ **Equipment Access**: Know what tools are available

### For System
- ✅ **Better Organization**: Structured team management
- ✅ **Scalability**: Can add unlimited crews
- ✅ **Audit Trail**: Track which crew did which work

---

## Files Created/Modified

### New Files
1. `admin/create_crew.php` - Create new crew form
2. `admin/edit_crew.php` - Edit existing crew
3. `admin/manage_crew_members.php` - Assign/remove staff
4. `admin/view_crew.php` - Read-only crew details
5. `CREW_MANAGEMENT.md` - This documentation

### Modified Files
1. `admin/crews.php` - Enhanced with full CRUD actions

---

## Testing Checklist

### Create Crew
- [ ] Create crew with all fields filled
- [ ] Create crew with only required fields
- [ ] Try creating duplicate crew name (should fail)
- [ ] Try invalid phone number (should show error)
- [ ] Test real-time validation

### Edit Crew
- [ ] Edit crew name
- [ ] Update contact information
- [ ] Change equipment description
- [ ] Try changing to duplicate name (should fail)

### Manage Members
- [ ] Add staff member to crew
- [ ] Remove staff member from crew
- [ ] Try adding same staff twice (should show error)
- [ ] Add multiple staff members

### Delete Crew
- [ ] Delete crew with no work orders
- [ ] Try deleting crew with active work orders (should prevent)
- [ ] Confirm cascade delete of crew members

### View Crew
- [ ] View crew with members
- [ ] View crew without members
- [ ] View crew with work orders
- [ ] View crew without work orders

---

## Example Crews

### 1. Emergency Repair Team
- **Members**: 3 staff
- **Equipment**: Excavator, Dump Trucks, Asphalt Paver
- **Focus**: Critical infrastructure repairs
- **Response Time**: Immediate

### 2. Highway Maintenance Crew
- **Members**: 4 staff
- **Equipment**: Road Sweeper, Line Marker, Traffic Cones
- **Focus**: Regular highway maintenance
- **Response Time**: 24-48 hours

### 3. Pothole Repair Unit
- **Members**: 2 staff
- **Equipment**: Asphalt Mix, Compactor, Small Truck
- **Focus**: Quick pothole patches
- **Response Time**: Same day

---

## Future Enhancements

### Potential Features
1. **Crew Availability Calendar**: Mark when crews are on/off duty
2. **Equipment Inventory**: Track equipment usage and maintenance
3. **Performance Metrics**: Track crew productivity and completion rates
4. **Crew Certification**: Track staff certifications and training
5. **GPS Tracking**: Real-time crew location tracking
6. **Shift Management**: Assign crews to specific shifts
7. **Budget Tracking**: Track costs per crew
8. **Crew Chat**: Internal messaging system for crew members

---

## Troubleshooting

### Issue: "No crews found"
- **Solution**: Create your first crew using "Create New Crew" button

### Issue: "Cannot add staff member"
- **Check**: Staff already in another crew?
- **Check**: User has role="staff"?

### Issue: "Cannot delete crew"
- **Check**: Crew has active work orders?
- **Solution**: Complete or reassign all work orders first

### Issue: "Duplicate crew name"
- **Solution**: Choose a unique crew name

---

## Related Documentation
- [Work Order Validation](WORK_ORDER_VALIDATION.md) - Work order creation rules
- [Admin Permissions](ADMIN_PERMISSIONS.md) - Admin access control
- [Status Workflow](STATUS_WORKFLOW.md) - Report status transitions

---

**Project:** RoadCare - Road Maintenance Reporting System  
**Institution:** B.Tech 5th Semester DBMS Project  
**Feature:** Crew Management System  
**Version:** 1.0  
**Date:** October 2025
