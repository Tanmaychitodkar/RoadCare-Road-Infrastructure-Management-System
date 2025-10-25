# Status Workflow System

## Overview
The RoadCare system implements a **strict status workflow** to ensure data integrity and prevent inappropriate status changes. Once a report reaches certain statuses, backward transitions are prevented.

## Status Transition Rules

### Status Flow Diagram
```
Submitted → In Review → In Progress → Resolved → Closed
                ↓
            Rejected (Final)
```

### Detailed Rules

#### 1. **Submitted** (Initial Status)
- **Can move to:**
  - In Review
  - Rejected
- **Description:** Report submitted by citizen, awaiting review

#### 2. **In Review** (Under Assessment)
- **Can move to:**
  - In Progress (if work order created)
  - Rejected (if invalid)
  - Submitted (if sent back for more info)
- **Description:** Admin is reviewing the report

#### 3. **In Progress** (Active Work)
- **Can move to:**
  - Resolved (when work completed)
  - In Review (if reassessment needed)
- **Description:** Repair crew is working on the issue

#### 4. **Resolved** (Work Complete - Restricted)
- **Can move to:**
  - ✅ **Closed** (final verification complete)
  - ❌ **Cannot move backward** to Submitted, In Review, or In Progress
- **Description:** Work completed, awaiting final verification
- **Restriction:** One-way progress to prevent reopening completed work

#### 5. **Closed** (Final Status - Locked)
- **Can move to:**
  - ❌ **CANNOT CHANGE** - This is a final status
- **Description:** Report fully resolved and verified
- **Restriction:** Locked - prevents any modifications

#### 6. **Rejected** (Final Status - Locked)
- **Can move to:**
  - ❌ **CANNOT CHANGE** - This is a final status
- **Description:** Report rejected as invalid or duplicate
- **Restriction:** Locked - prevents any modifications

---

## Implementation Details

### Backend Validation (`admin/edit_report.php`)

#### PHP Validation (Lines 42-75)
```php
// Get current status name
$current_status_query = "SELECT status_name FROM Statuses WHERE status_id = ?";
$current_status_stmt = $conn->prepare($current_status_query);
$current_status_stmt->bind_param("i", $current_status_id);
$current_status_stmt->execute();
$current_status_result = $current_status_stmt->get_result();
$current_status = $current_status_result->fetch_assoc();
$current_status_name = $current_status['status_name'];

// Get new status name
$new_status_query = "SELECT status_name FROM Statuses WHERE status_id = ?";
$new_status_stmt = $conn->prepare($new_status_query);
$new_status_stmt->bind_param("i", $status_id);
$new_status_stmt->execute();
$new_status_result = $new_status_stmt->get_result();
$new_status = $new_status_result->fetch_assoc();
$new_status_name = $new_status['status_name'];

// Workflow validation
if ($current_status_name == 'Resolved') {
    // From Resolved: Only allow Closed
    if ($new_status_name != 'Resolved' && $new_status_name != 'Closed') {
        showError('Report is Resolved. You can only move it to Closed status, not back to earlier statuses.');
        exit;
    }
}

if ($current_status_name == 'Closed') {
    // From Closed: Cannot change
    if ($new_status_name != 'Closed') {
        showError('Report is Closed. This status cannot be reopened. This is a final status.');
        exit;
    }
}

if ($current_status_name == 'Rejected') {
    // From Rejected: Cannot change
    if ($new_status_name != 'Rejected') {
        showError('Report is Rejected. This status cannot be changed. This is a final status.');
        exit;
    }
}
```

### Frontend UI Controls

#### 1. Status Dropdown (Lines 143-176)
- **Disabled Options:** Invalid status transitions are disabled in the dropdown
- **Visual Indicator:** Shows "(Not allowed)" next to disabled options
- **Logic:**
  - If current status is **Resolved**: Only Resolved and Closed are enabled
  - If current status is **Closed**: Only Closed is enabled (effectively locked)
  - If current status is **Rejected**: Only Rejected is enabled (effectively locked)

#### 2. Status Workflow Alert (Lines 121-142)
- **Color-coded badges:**
  - 🟢 Green: Closed (success)
  - 🔴 Red: Rejected (danger)
  - 🔵 Blue: Resolved (primary)
  - 🟡 Yellow: Other statuses (warning)
- **Next Action Indicator:**
  - Shows allowed next status or "Final Status" badge
  - Provides visual guidance for workflow

#### 3. Contextual Help Text (Lines 171-175)
- **Dynamic messages based on current status:**
  - Resolved: "Resolved reports can only be moved to Closed"
  - Closed: "Closed is a final status and cannot be changed"
  - Rejected: "Rejected is a final status and cannot be changed"
  - Others: Normal progress message

---

## Security & Data Integrity

### Why These Restrictions?

1. **Prevent Work Reopening:**
   - Once work is resolved, it shouldn't be moved back to "In Progress"
   - Ensures completed work stays completed
   - Prevents confusion for repair crews

2. **Final Status Protection:**
   - Closed reports represent verified completion
   - Rejected reports are permanent decisions
   - Prevents accidental or malicious status changes

3. **Audit Trail:**
   - Status can only progress forward (mostly)
   - Creates clear timeline of report lifecycle
   - Helps with reporting and analytics

### Validation Layers

| Layer | Location | Purpose |
|-------|----------|---------|
| **HTML Disabled Attribute** | `<option disabled>` | Prevents client-side selection |
| **PHP Server Validation** | Lines 42-75 | Server-side enforcement (primary security) |
| **Visual Indicators** | Alert boxes, help text | User guidance and clarity |

---

## Testing Workflow

### Test Case 1: Resolved → Closed (Valid)
1. Open report in "Resolved" status
2. Change status to "Closed"
3. Submit form
4. ✅ **Expected:** Success message, status updated to Closed

### Test Case 2: Resolved → In Progress (Invalid)
1. Open report in "Resolved" status
2. Try to select "In Progress" in dropdown
3. ✅ **Expected:** Option is disabled, cannot be selected

### Test Case 3: Closed → Any Status (Invalid)
1. Open report in "Closed" status
2. Try to change status
3. ✅ **Expected:** All other options disabled, form cannot change status

### Test Case 4: Rejected → Any Status (Invalid)
1. Open report in "Rejected" status
2. Try to change status
3. ✅ **Expected:** All other options disabled, form cannot change status

### Test Case 5: Bypassing Client Validation (Security Test)
1. Use browser console to enable a disabled option
2. Submit form with invalid transition
3. ✅ **Expected:** PHP validation catches it, shows error message

---

## Error Messages

| Scenario | Error Message | User Action |
|----------|---------------|-------------|
| Resolved → Earlier Status | "Report is Resolved. You can only move it to Closed status, not back to earlier statuses." | Change to Closed or keep Resolved |
| Closed → Any Change | "Report is Closed. This status cannot be reopened. This is a final status." | Cannot change - locked |
| Rejected → Any Change | "Report is Rejected. This status cannot be changed. This is a final status." | Cannot change - locked |

---

## Database Schema Reference

### Statuses Table
```sql
CREATE TABLE Statuses (
    status_id INT PRIMARY KEY AUTO_INCREMENT,
    status_name VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO Statuses (status_name) VALUES
('Submitted'),    -- status_id = 1
('In Review'),    -- status_id = 2
('In Progress'),  -- status_id = 3
('Resolved'),     -- status_id = 4
('Closed'),       -- status_id = 5
('Rejected');     -- status_id = 6
```

---

## Future Enhancements

### Potential Improvements
1. **Status Change History:**
   - Create `Status_History` table to track all status changes
   - Record timestamp, admin who made change, and reason

2. **Email Notifications:**
   - Notify citizen when status changes to Resolved or Closed
   - Send alerts to admin when status transitions occur

3. **Conditional Workflow:**
   - Allow "Resolved → In Progress" only if citizen disputes resolution
   - Implement "Reopen Request" feature with approval workflow

4. **Analytics Dashboard:**
   - Show status transition times (time from Submitted to Closed)
   - Identify bottlenecks in the workflow

---

## Related Documentation
- [Work Order Validation](WORK_ORDER_VALIDATION.md) - Validation for creating work orders
- [Admin Permissions](ADMIN_PERMISSIONS.md) - Admin permission restrictions
- [Fix Admin Edit](FIX_ADMIN_EDIT.md) - Admin edit functionality fixes

---

## Staff Workflow Implementation

### Staff Update Work Order (`staff/update_work_order.php`)

Staff members also follow the **same forward-only workflow** when updating work orders.

#### Backend Validation (Lines 41-114)
```php
// Get current status
$current_status_query = $conn->prepare("SELECT status_name FROM Statuses WHERE status_id = ?");
$current_status_query->bind_param("i", $wo['report_status_id']);
$current_status_query->execute();
$current_status_name = $current_status_query->get_result()->fetch_assoc()['status_name'];

// Validate status transition with same rules as admin
$status_hierarchy = [
    'Submitted' => 1,
    'In Review' => 2,
    'In Progress' => 3,
    'Resolved' => 4,
    'Closed' => 5,
    'Rejected' => 99
];

// Prevent backward transitions
if ($new_level < $current_level && $new_status_name !== 'Rejected') {
    showError('Cannot move status backward...');
    exit;
}
```

#### UI Controls (Lines 165-235)
- **Disabled Options**: Invalid transitions shown as "(Not allowed)"
- **Alert Box**: Warning about forward-only workflow
- **Help Text**: Shows current status and allowed transitions
- **Same Rules**: Identical to admin workflow

#### Key Difference
- Staff updates **work order status**, which syncs to **report status**
- Admin updates **report status**, which syncs to **work order status**
- Both maintain consistency and follow same rules

---

## Workflow Enforcement Summary

| Role | File | What They Update | Workflow Applied |
|------|------|------------------|------------------|
| **Admin** | `admin/edit_report.php` | Report Status → Work Order Status | ✅ Forward-Only |
| **Staff** | `staff/update_work_order.php` | Work Order Status → Report Status | ✅ Forward-Only |
| **Citizen** | `citizen/my_reports.php` | View Only | ❌ No Edit Access |

---

## Change Log

| Date | Change | Developer |
|------|--------|-----------|
| 2024 | Initial status workflow implementation | GitHub Copilot |
| 2024 | Added Resolved → Closed only restriction | GitHub Copilot |
| 2024 | Locked Closed and Rejected as final statuses | GitHub Copilot |
| 2024 | Added UI indicators and disabled options | GitHub Copilot |
| 2024 | Implemented staff forward-only workflow | GitHub Copilot |
| 2024 | Added work order status sync with report | GitHub Copilot |

---

**Project:** RoadCare - Road Maintenance Reporting System  
**Institution:** B.Tech 5th Semester DBMS Project  
**Files:** `admin/edit_report.php`, `staff/update_work_order.php`  
**Validation Type:** Status Workflow Management
