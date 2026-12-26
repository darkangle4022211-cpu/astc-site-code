# PAI Class — Student Portal Master Tutorial

Welcome to **PAI Class**! This guide walks students through every feature available in the student portal, including using the **Subject AI Tutor**, submitting assignments, tracking attendance, appealing attendance records, taking quizzes, and checking academic transcripts.

---

## 📑 Table of Contents

1. [Logging In to PAI Class](#1-logging-in-to-pai-class)
2. [Student Dashboard & Academic Health](#2-student-dashboard--academic-health)
3. [My Subjects & Course Resources](#3-my-subjects--course-resources)
4. [Using the Subject AI Tutor (RAG Chatbot)](#4-using-the-subject-ai-tutor-rag-chatbot)
5. [Tracking Attendance & Warnings](#5-tracking-attendance--warnings)
6. [Submitting Attendance Appeals](#6-submitting-attendance-appeals)
7. [Assignment Submissions](#7-assignment-submissions)
8. [Taking Online Quizzes](#8-taking-online-quizzes)
9. [Viewing Results & Transcripts](#9-viewing-results--transcripts)
10. [Student AI Copilot (24/7 Assistant)](#10-student-ai-copilot-247-assistant)
11. [Messaging Your Teachers](#11-messaging-your-teachers)
12. [Helpdesk Support Tickets](#12-helpdesk-support-tickets)

---

## 1. Logging In to PAI Class

1. Open your web browser: [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login)
2. Select the **Student** role tab.
3. Enter your login credentials:
   - **Email**: `ziakhank@gmail.com` (or your student email, e.g., `tayyab.aslam@student.ptut.edu.pk`)
   - **Password**: `Student@123`
4. Click **Sign In** to open your **Student Portal** (`/student#dashboard`).

---

## 2. Student Dashboard & Academic Health

Your dashboard displays your complete academic status in one glance:

```
┌─────────────────────────────────────────────────────────────┐
│  Welcome back, Tayyab Aslam! 👋                             │
│  BS Computer Science · Semester 3                           │
├──────────────┬──────────────┬──────────────┬────────────────┤
│ 📅 Attendance│ 📝 Deadlines │ 🎓 CGPA      │ 📚 Enrolled    │
│    86.4%     │  2 Pending   │    3.65      │   5 Courses    │
└──────────────┴──────────────┴──────────────┴────────────────┘
```

- **Overall Attendance Gauge**: Visual progress ring showing institutional compliance (keep above 75%!).
- **Upcoming Deadlines**: Countdown to pending assignment and quiz deadlines.
- **Recent Grades**: Latest published exam and assignment scores.

---

## 3. My Subjects & Course Resources

Navigate to **Subjects** (`/student#subjects`):

1. Shows all courses you are currently enrolled in for this semester.
2. Click any course card to open the **Subject Hub**:
   - **Syllabus & Units**: Course outline and learning objectives.
   - **Lecture Resources**: Download teacher-uploaded slides, handouts, and PDFs.
   - **Course Instructor**: Teacher contact details.

---

## 4. Using the Subject AI Tutor (RAG Chatbot)

Every course includes a dedicated **AI Subject Tutor** grounded in your teacher's lecture slides:

```
┌─────────────────────────────────────────────────────────────┐
│  🤖 Subject AI Tutor — Programming Fundamentals             │
├─────────────────────────────────────────────────────────────┤
│  🧑‍🎓 Student: Explain how pointers work with arrays?        │
│                                                             │
│  🤖 AI Tutor:                                               │
│  In C++, an array name acts as a constant pointer to its    │
│  first element. According to Lecture 4 (Slide 12):          │
│  *(arr + i) is equivalent to arr[i].                        │
├─────────────────────────────────────────────────────────────┤
│  [ Ask anything about your course lectures...        ] [ ➤ ]│
└─────────────────────────────────────────────────────────────┘
```

### How to Use:
1. Open any course and click on the **Subject AI** tab.
2. Type any question about your lectures or assignments.
3. **Bilingual Support**: Ask in English or Urdu (`اردو`). The AI responds accurately with reference to your course materials.

---

## 5. Tracking Attendance & Warnings

Navigate to **Attendance** (`/student#attendance`):

- View your **attendance percentage per course**.
- Review session history (dates, status: *Present*, *Absent*, or *Leave*).
- **Attendance Warnings**: If your attendance drops below 75%, an alert badge is displayed with guidance to prevent exam debarment.

---

## 6. Submitting Attendance Appeals

If you were marked absent incorrectly or were on approved leave/medical emergency:

1. On the **Attendance** page, click the **`Appeal Correction`** button.
2. Select the specific Course and Date of the missed session.
3. Enter your reason (e.g., *Medical leave with submitted certificate*).
4. Optionally attach supporting evidence (image or PDF).
5. Click **Submit Appeal**. Your teacher will review it and update your attendance status upon approval!

---

## 7. Assignment Submissions

Navigate to **Assignments** (`/student#assignments`):

1. View all active, submitted, and graded assignments.
2. Click on an active assignment to view instructions, max points, and download prompt attachments.
3. **Submitting Work**:
   - Click **`Submit Assignment`**.
   - Upload your PDF, DOCX, or ZIP submission file.
   - Add optional notes and click **Submit**.
4. Once graded, your score and teacher/AI feedback will appear directly on this card.

---

## 8. Taking Online Quizzes

Navigate to **Quizzes** (`/student#quizzes`):

1. Click **`Start Quiz`** on any published course quiz.
2. Answer the multiple-choice questions within the allotted timer.
3. Click **Submit Quiz**.
4. Immediate result feedback will display your score, correct answers, and explanations.

---

## 9. Viewing Results & Transcripts

Navigate to **Results** (`/student#results`):

- **Semester Breakdown**: View component scores (Midterm, Final, Quizzes, Assignments).
- **GPA & Grade**: See your awarded letter grade (`A+`, `A`, `B+`, etc.) and Course GPA.
- **Cumulative CGPA**: Track your ongoing cumulative GPA across all completed semesters.

---

## 10. Student AI Copilot (24/7 Assistant)

Navigate to **Student AI Copilot** (`/student#copilot`):

Your personal university AI assistant is ready to help 24/7:
- *"What is my overall attendance percentage?"*
- *"Show my upcoming assignment deadlines."*
- *"What is my class timetable for today?"*
- *"Which subjects am I currently enrolled in?"*

---

## 11. Messaging Your Teachers

Navigate to **Messages** (`/student#messages`):

1. In the sidebar, select any of your course teachers.
2. Ask questions about coursework, request office hour appointments, or follow up on grades.
3. Messages update in real-time.

---

## 12. Helpdesk Support Tickets

Navigate to **Tickets** (`/student#tickets`):

If you encounter technical, administrative, or fee-related issues:
1. Click **`+ New Ticket`**.
2. Choose a category (e.g., *Technical Issue*, *Enrollment Query*, *Academic Dispute*).
3. Describe your problem and submit.
4. University administrators will review and respond directly to your ticket.
