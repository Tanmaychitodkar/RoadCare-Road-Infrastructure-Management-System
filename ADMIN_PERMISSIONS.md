# Admin Permissions & Restrictions

## 🔒 What Admin CAN and CANNOT Do

### ✅ What Admin CAN Do:

1. **Change Report Status**
   - Submitted → In Review
   - In Review → In Progress
   - In Progress → Resolved
   - Any status transition allowed

2. **Adjust Severity Level**
   - Can increase or decrease severity (1-10)
   - Based on admin's assessment of the situation
   - Helps prioritize urgent issues

3. **Create Work Orders**
   - Assign reports to repair crews
   - Set start and end dates
   - Track repair progress

4. **View All Information**
   - See all reports from all citizens
   - View uploaded images
   - See location on map
   - Access report history

5. **Manage Users**
   - View all registered users
   - See user details
   - Track user activity

6. **Manage Crews**
   - Add/edit repair crews
   - Assign staff to crews
   - Manage crew resources

---

### ❌ What Admin CANNOT Do:

1. **Change Issue Type**
   - ❌ CANNOT change what the citizen reported
   - If citizen reports "Pothole", admin cannot change it to "Streetlight"
   - Issue type is **READ-ONLY** for admin
   - **Reason:** Preserves citizen's original report integrity

2. **Modify Description**
   - ❌ CANNOT edit the citizen's description
   - Original text must remain unchanged
   - **Reason:** Maintains report authenticity and audit trail

3. **Delete Reports**
   - ❌ CANNOT delete citizen reports (not implemented)
   - Reports are permanent records
   - **Reason:** Accountability and transparency

4. **Change Report Submission Date**
   - ❌ CANNOT modify when report was submitted
   - Timestamp is automatic
   - **Reason:** Accurate historical record

5. **Edit Uploaded Images**
   - ❌ CANNOT change or delete citizen's photos
   - Images are evidence
   - **Reason:** Preserve original evidence

---

## 📋 Admin Edit Report Page

### Display Structure:

```
┌─────────────────────────────────────┐
│  CITIZEN'S ORIGINAL REPORT          │
│  (Read-Only - Cannot be changed)    │
├─────────────────────────────────────┤
│  Issue Type: [Pothole] (disabled)   │
│  Description: [...] (disabled)      │
│                                     │
├─────────────────────────────────────┤
│  ADMIN ACTIONS                      │
│  (Can be changed)                   │
├─────────────────────────────────────┤
│  Status: [dropdown]                 │
│  Severity: [slider 1-10]            │
│                                     │
│  [Update Status & Severity]         │
└─────────────────────────────────────┘
```

### What Changed in edit_report.php:

**BEFORE (Wrong):**
```php
// Admin could change everything
UPDATE Reports SET 
  issue_type_id = ?,      // ❌ Wrong - changes citizen's report
  status_id = ?, 
  severity = ?, 
  description = ?         // ❌ Wrong - changes citizen's words
```

**AFTER (Correct):**
```php
// Admin can only change status and severity
UPDATE Reports SET 
  status_id = ?,          // ✅ Correct - admin processes the report
  severity = ?            // ✅ Correct - admin assesses priority
// issue_type and description NOT in update
```

---

## 🎯 Why These Restrictions?

### 1. **Preserve Report Integrity**
- Citizens report what they see
- Admin should not alter the original observation
- Maintains trust in the system

### 2. **Audit Trail**
- Original report must be preserved
- Shows exactly what was reported and when
- Legal/accountability purposes

### 3. **Transparency**
- Citizens can verify their report wasn't changed
- Clear separation between "what was reported" and "how it's being handled"

### 4. **Data Accuracy**
- Issue type statistics remain accurate
- Can track what citizens actually report vs. what gets fixed
- Better analysis of road problems

---

## 🔄 Admin Workflow

### Correct Process:

1. **Citizen Reports Issue**
   - Selects issue type: "Pothole"
   - Describes: "Large pothole on Main Street"
   - Uploads photo
   - ✅ This is LOCKED and cannot be changed

2. **Admin Reviews Report**
   - Views the pothole report
   - Assesses severity (maybe increases from 5 to 8)
   - Changes status: Submitted → In Review
   - ✅ Admin processes without changing the original report

3. **Admin Creates Work Order**
   - Assigns to repair crew
   - Sets priority based on severity
   - ✅ Takes action on the report

4. **Status Updates**
   - Admin updates: In Review → In Progress
   - Crew starts work
   - Admin updates: In Progress → Resolved
   - ✅ Tracks progress without altering original report

---

## 🚫 What If Issue Type Is Wrong?

### Scenario: 
Citizen accidentally selects "Streetlight Issue" but describes a pothole.

### Current Solution:
1. Admin cannot change the issue type
2. Admin can adjust severity to reflect actual priority
3. Admin creates work order with correct assignment
4. Admin adds notes in work order about actual issue

### Future Enhancement (Optional):
- Add "Admin Notes" field to reports
- Admin can clarify without changing original
- Shows both citizen's report AND admin's assessment

---

## 📊 Database Field Permissions

| Field | Citizen Can | Admin Can | Notes |
|-------|------------|-----------|-------|
| `issue_type_id` | ✅ Create | ❌ Edit | Original report locked |
| `description` | ✅ Create | ❌ Edit | Citizen's words preserved |
| `severity` | ✅ Create | ✅ Edit | Admin can reassess |
| `status_id` | ✅ Create | ✅ Edit | Admin manages workflow |
| `image_path` | ✅ Create | ❌ Edit | Evidence preserved |
| `submitted_at` | 🔒 Auto | ❌ Edit | System timestamp |
| `latitude/longitude` | ✅ Create | ❌ Edit | Original location locked |

**Legend:**
- ✅ = Can create/edit
- ❌ = Cannot edit
- 🔒 = System-controlled

---

## 💡 Benefits of This Approach

### For Citizens:
- Trust that their report won't be altered
- Can verify what they submitted
- Accountability of the system

### For Admin:
- Clear separation of duties
- Focus on processing, not editing
- Reduced liability

### For System:
- Accurate historical data
- Better analytics
- Legal compliance
- Audit trail maintained

---

## 🧪 Testing the Fix

### Test Case 1: Try to Edit Issue Type
1. Login as admin
2. Go to any report
3. Click Edit
4. **Verify:** Issue type field is disabled/read-only
5. **Verify:** Cannot change from dropdown
6. ✅ Pass if field is not editable

### Test Case 2: Try to Edit Description
1. Login as admin
2. Go to any report
3. Click Edit
4. **Verify:** Description is disabled/read-only
5. **Verify:** Textbox is grayed out
6. ✅ Pass if cannot type in description

### Test Case 3: Can Change Status
1. Login as admin
2. Go to any report
3. Click Edit
4. Change status from "Submitted" to "In Review"
5. Save
6. **Verify:** Status changed successfully
7. ✅ Pass if status updates

### Test Case 4: Can Change Severity
1. Login as admin
2. Go to any report
3. Click Edit
4. Move severity slider
5. Save
6. **Verify:** Severity updated
7. ✅ Pass if severity changes

---

## 📝 Summary

**Admin Role = Process reports, NOT edit them**

✅ **Admin can:**
- Change status (workflow management)
- Adjust severity (priority assessment)
- Create work orders (take action)
- View all details (full visibility)

❌ **Admin cannot:**
- Change issue type (preserve citizen's report)
- Edit description (preserve original words)
- Modify images (preserve evidence)
- Change submission date (preserve timeline)

**This ensures data integrity while allowing admin to do their job!**

---

Last Updated: October 17, 2025
Version: 1.0
