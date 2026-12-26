# PAI Class — Administrator Portal Master Tutorial

This step-by-step manual covers all administrative features in **PAI Class**, from managing campus records and utilizing the **Smart AI CSV Importer** to broadcasting announcements and configuring university settings.

---

## 📑 Table of Contents

1. [Logging In as Administrator](#1-logging-in-as-administrator)
2. [Admin Dashboard & Overview](#2-admin-dashboard--overview)
3. [Department Management](#3-department-management)
4. [Degree Programs Management](#4-degree-programs-management)
5. [Courses & Curriculum Management](#5-courses--curriculum-management)
6. [Student Management & Smart AI Bulk CSV Import](#6-student-management--smart-ai-bulk-csv-import)
7. [Faculty & Teacher Management](#7-faculty--teacher-management)
8. [Executive AI Assistant](#8-executive-ai-assistant)
9. [Announcements & Campus Broadcasts](#9-announcements--campus-broadcasts)
10. [Helpdesk & Support Tickets](#10-helpdesk--support-tickets)
11. [University Settings & Custom Branding](#11-university-settings--custom-branding)

---

## 1. Logging In as Administrator

1. Open your browser and navigate to: [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login)
2. Select the **Admin** role tab (or enter your admin email directly).
3. Enter credentials:
   - **Email**: `admin@ptut.edu.pk`
   - **Password**: `Admin@123`
4. Click **Sign In**. You will be directed to the **Admin Dashboard** (`/admin#dashboard`).

---

## 2. Admin Dashboard & Overview

The Admin Dashboard provides real-time visibility across the entire institution:

```
┌────────────────────────────────────────────────────────────────────────┐
│  PAI Class Admin Dashboard                                      SA (👤)│
├──────────────┬──────────────┬──────────────┬───────────────────────────┤
│ 🧑‍🎓 Students │ 👩‍🏫 Faculty  │ 🏛️ Depts     │ 📚 Courses                │
│    199       │     9        │     6        │    16                     │
└──────────────┴──────────────┴──────────────┴───────────────────────────┘
```

### Key Elements:
- **Campus KPI Cards**: Instant summary of total active students, faculty, departments, and courses.
- **Attendance Watchlist**: Identifies students with attendance falling below the institutional requirement (< 75%).
- **Recent Activity Audit Log**: Real-time trail of administrative actions (account creations, syllabus updates, announcements).

---

## 3. Department Management

Navigate to **Departments** (`/admin#departments`) in the sidebar:

### How to Create a New Department:
1. Click the **`+ New Department`** button in the top right.
2. In the modal, fill in:
   - **Department Name**: e.g., `Department of Artificial Intelligence`
   - **Department Code**: e.g., `AI`
   - **Head of Department (HOD)**: e.g., `Dr. Sarah Ahmed`
   - **Description**: Brief overview of the department's academic focus.
3. Click **Create**.

### How to Edit or Delete a Department:
- Click the **Edit (✏️)** button on any department card to update HOD or description.
- Click the **Delete (🗑️)** button to remove a department (requires confirmation).

---

## 4. Degree Programs Management

Navigate to **Programs** (`/admin#programs`) in the sidebar:

### How to Add a Degree Program:
1. Click **`+ New Program`**.
2. Complete the program parameters:
   - **Program Code**: e.g., `BSAI`
   - **Program Name**: e.g., `Bachelor of Science in Artificial Intelligence`
   - **Department**: Select the parent department from the dropdown.
   - **Duration**: Duration in years (e.g., `4`).
   - **Total Semesters**: Number of academic semesters (e.g., `8`).
3. Click **Create Program**.

---

## 5. Courses & Curriculum Management

Navigate to **Courses** (`/admin#courses`):

### How to Create a Course:
1. Click **`+ New Course`**.
2. Enter the course parameters:
   - **Course Code**: e.g., `AI201`
   - **Title**: e.g., `Machine Learning Fundamentals`
   - **Credit Hours**: e.g., `3` (or `4` with lab)
   - **Semester**: e.g., `3`
   - **Department & Program**: Select the matching academic body.
   - **Assigned Instructors**: Check the checkboxes next to the faculty members teaching this course.
   - **Syllabus / Outline**: Enter unit breakdown and objectives.
3. Click **Create**.

### Enrolling Students into Courses:
1. Click on any course card to open the **Course Detail View**.
2. Click **`Enroll Student`**.
3. Select the student from the searchable dropdown and click **Enroll**.

---

## 6. Student Management & Smart AI Bulk CSV Import

Navigate to **Students** (`/admin#students`):

### Option A: Bulk Upload Students with the Smart AI CSV Importer

The **Smart AI Layer** accepts any CSV file without requiring exact column names:

1. Click **`📥 Import CSV`** in the top action bar.
2. Drag and drop your `.csv` file into the upload zone or click to browse.
3. Click **`Import`**.

```
┌────────────────────────────────────────────────────────────┐
│                  Import Students (CSV)                     │
│                                                            │
│   ┌────────────────────────────────────────────────────┐   │
│   │               📤 Drag & Drop CSV File               │   │
│   └────────────────────────────────────────────────────┘   │
│                                                            │
│   ℹ️ Smart AI automatically maps columns like:             │
│      "Student Name", "Email Address", "Roll No", "Dept"    │
│                                                            │
│                   [ Cancel ]   [ 📥 Import ]               │
└────────────────────────────────────────────────────────────┘
```

#### How Smart AI Mapping Works:
- **Name**: Matches `Student Name`, `Full Name`, `Name`, `User_Name`
- **Email**: Matches `Email`, `Email Address`, `Mail`, `User_Email`
- **Roll Number**: Matches `Roll No.`, `Roll Number`, `Reg_No`, `Student_ID`
- **Department**: Automatically resolves department names or codes (e.g., `"Computer Science"` -> `CS`).
- **Missing Data Fallback**: Missing emails, roll numbers, or passwords are automatically generated (default password: `Student@123`).

### Option B: Create a Single Student Manually:
1. Click **`+ New Student`**.
2. Enter full name, email, roll number, department, program, and starting semester.
3. Click **Create Account**.

### Managing Student Status:
- Use the **Suspend / Activate** toggle button in the table to instantly freeze or restore student access.

---

## 7. Faculty & Teacher Management

Navigate to **Teachers** (`/admin#teachers`):

### How to Add a Faculty Member:
1. Click **`+ New Teacher`**.
2. Provide details:
   - **Full Name**: e.g., `Dr. Tariq Mahmood`
   - **Email**: e.g., `tariq.mahmood@ptut.edu.pk`
   - **Employee ID**: e.g., `T-1008`
   - **Designation**: e.g., `Associate Professor` / `Lecturer`
   - **Department**: Select academic department.
   - **Initial Password**: Set password (e.g., `Teacher@123`).
3. Click **Save**.

---

## 8. Executive AI Assistant

Navigate to **AI Assistant** (`/admin#assistant`):

The Executive Copilot allows administrators to query campus operations using natural language:

### Example Prompts:
- *"Which courses currently have average attendance below 70%?"*
- *"Summarize faculty workload distribution across Computer Science."*
- *"List all pending support tickets opened this week."*

---

## 9. Announcements & Campus Broadcasts

Navigate to **Announcements** (`/admin#announcements`):

1. Click **`+ New Announcement`**.
2. Enter:
   - **Title**: e.g., `Midterm Examination Schedule Released`
   - **Target Audience**: Choose `All University`, `Students Only`, or `Faculty Only`.
   - **Content**: Announcement body with formatting.
3. Click **Publish**. A notification is pushed to all designated users.

---

## 10. Helpdesk & Support Tickets

Navigate to **Tickets** (`/admin#tickets`):

1. Review pending tickets submitted by students and faculty.
2. Click on a ticket to view conversation history and attachments.
3. Type an administrative response and set status to **In Progress** or **Resolved**.

---

## 11. University Settings & Custom Branding

Navigate to **Settings** (`/admin#settings`):

1. **University Name**: Update university title (e.g., `Punjab Tianjin University of Technology`).
2. **App Branding**: Update system name (default: `PAI Class`).
3. **Attendance Threshold**: Configure low-attendance alert percentage (default: `75%`).
4. **Logo Upload**: Upload custom institution logo to display on login screens and navigation headers.
5. Click **Save Settings**.
