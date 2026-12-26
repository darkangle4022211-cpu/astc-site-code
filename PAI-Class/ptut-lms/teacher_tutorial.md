# PAI Class — Teacher Portal Master Tutorial

This comprehensive guide walks course instructors and professors through all features of the **PAI Class Teacher Portal**, including smart attendance taking, AI RAG lecture publishing, automated assignment grading, and attendance appeal resolution.

---

## 📑 Table of Contents

1. [Logging In as a Teacher](#1-logging-in-as-a-teacher)
2. [Teacher Dashboard & Overview](#2-teacher-dashboard--overview)
3. [My Courses & Subject Overview](#3-my-courses--subject-overview)
4. [Course Resources & AI RAG Knowledge Publishing](#4-course-resources--ai-rag-knowledge-publishing)
5. [Smart Attendance Taking (Swipe & 1-Tap Touch)](#5-smart-attendance-taking-swipe--1-tap-touch)
6. [Resolving Attendance Appeals](#6-resolving-attendance-appeals)
7. [Creating & Managing Assignments](#7-creating--managing-assignments)
8. [AI-Assisted Submission Grading & OCR Verification](#8-ai-assisted-submission-grading--ocr-verification)
9. [AI Quiz Builder & Canvas](#9-ai-quiz-builder--canvas)
10. [Results Entry & Gradebook Publishing](#10-results-entry--gradebook-publishing)
11. [Direct Student Messaging](#11-direct-student-messaging)
12. [Teacher AI Copilot](#12-teacher-ai-copilot)

---

## 1. Logging In as a Teacher

1. Open your browser: [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login)
2. Select the **Teacher** tab.
3. Enter credentials:
   - **Email**: `ahmed.raza@ptut.edu.pk` (or your faculty email)
   - **Password**: `Teacher@123`
4. Click **Sign In** to access the **Teacher Portal** (`/teacher#dashboard`).

---

## 2. Teacher Dashboard & Overview

The Teacher Dashboard summarizes your daily academic workflow:
- **My Classes**: Direct shortcut cards for your allocated subjects.
- **Pending Submissions**: Live badge counters for student assignments awaiting grading.
- **Attendance Shortcuts**: Quick 1-click access to today's class roll calls.
- **Upcoming Deadlines**: Active quizzes and assignments.

---

## 3. My Courses & Subject Overview

Navigate to **My Courses** (`/teacher#courses`):
- Displays **only the subjects you teach** (e.g., *Programming Fundamentals (CS101)*, *Data Structures (CS201)*).
- Clicking on any course opens the **Course Management Center**, displaying enrolled students, syllabus, resource library, and average attendance.

---

## 4. Course Resources & AI RAG Knowledge Publishing

Publishing lecture notes, slides, and handouts automatically empowers the **Subject AI Tutor** for your students:

```
┌─────────────────────────────────────────────────────────────┐
│                 Upload Course Resource                      │
│                                                             │
│  Course: [ CS101 - Programming Fundamentals            ▼ ]  │
│  Title:  [ Week 4 - Object Oriented Programming Concepts ]  │
│  Type:   [ Lecture Notes / Slides                      ▼ ]  │
│                                                             │
│  ┌───────────────────────────────────────────────────────┐  │
│  │     📄 Choose File: OOP_Lecture_Week4.pdf             │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                             │
│  [ Cancel ]                                  [ 🚀 Publish ] │
└─────────────────────────────────────────────────────────────┘
```

### How to Upload & Index Course Material:
1. Navigate to **Course Resources** (`/teacher#resources`).
2. Click **`+ Upload Resource`**.
3. Select your Course, enter a descriptive title (e.g., *Week 4 - Object Oriented Programming Concepts*).
4. Choose the PDF document and click **Publish**.
5. **AI RAG Pipeline**: The system automatically extracts text via `pdftotext`, builds semantic chunks, and updates the course's AI knowledge base. Students can immediately ask questions about the newly uploaded content!

---

## 5. Smart Attendance Taking (Swipe & 1-Tap Touch)

Navigate to **Attendance** (`/teacher#attendance`):

```
┌─────────────────────────────────────────────────────────────┐
│  CS101 · Programming Fundamentals — Session #14            │
├─────────────────────────────────────────────────────────────┤
│  🧑‍🎓 Ali Khan (CS-1001)                                    │
│  Overall Attendance: 88%                                    │
│                                                             │
│  ┌───────────────┬───────────────┬───────────────────────┐  │
│  │  [✓] Present  │  [✗] Absent   │  [🌴] Leave           │  │
│  └───────────────┴───────────────┴───────────────────────┘  │
│                                                             │
│       [ Save Draft ]            [ 🚀 Submit Attendance ]    │
└─────────────────────────────────────────────────────────────┘
```

### How to Conduct Attendance:
1. Select the course from the dropdown.
2. The interactive student sheet loads.
3. **Marking Attendance**:
   - **On Mobile**: Tap the large **Present**, **Absent**, or **Leave** touch buttons, or swipe the card right (Present) / left (Absent).
   - **On Desktop**: Use keyboard shortcuts (`P` for Present, `A` for Absent, `L` for Leave, `Space` for next).
4. **Submitting**: Click **Submit Attendance**. Real-time course percentages update instantly, and students below 75% receive automated warnings.

---

## 6. Resolving Attendance Appeals

When a student submits an attendance correction appeal (e.g., due to medical leave or university representation):

1. Navigate to **Attendance Appeals** (`/teacher#appeals`).
2. View pending student requests containing:
   - Student Name & Roll Number
   - Course & Date of missed session
   - Reason & Attached Evidence Document
3. Click **`Approve`** to accept the appeal (this automatically converts their record to *Leave* or *Present* and recalculates their attendance percentage) or **`Reject`** with a reason note.

---

## 7. Creating & Managing Assignments

Navigate to **Assignments** (`/teacher#assignments`):

### How to Post a New Assignment:
1. Click **`+ New Assignment`**.
2. Enter assignment details:
   - **Course**: Select subject.
   - **Title**: e.g., `Assignment 2: Binary Search Tree Implementation`
   - **Description & Instructions**: Detailed guidelines.
   - **Max Score**: e.g., `20` points.
   - **Due Date & Time**: Set submission deadline.
   - **Attachment**: Attach starter code or prompt PDF.
3. Click **Create Assignment**. All enrolled students are notified immediately.

---

## 8. AI-Assisted Submission Grading & OCR Verification

Navigate to **Grading** (`/teacher#grading`):

1. Click on any submitted assignment to open the **AI Grading Inspector**.
2. **Document Analysis**:
   - **AI Document Authenticity**: Scans submission text for AI-generated likelihood.
   - **Text Extraction**: Full OCR preview of the student's submitted document.
3. **AI Rubric Scoring**: Click **`Generate AI Feedback`** to let the AI evaluate the work against assignment objectives.
4. **Publishing Grade**: Review or adjust the suggested score (e.g. `18/20`), add custom remarks, and click **Publish Grade**.

---

## 9. AI Quiz Builder & Canvas

Navigate to **Quizzes** (`/teacher#quizzes`):

1. Click **`+ AI Quiz Generator`**.
2. Select the course and choose which uploaded lecture PDF to base the quiz on.
3. Set the number of MCQs (e.g., `5` or `10`) and difficulty level.
4. Click **Generate**. The AI drafts the questions, options, and correct answer keys.
5. Review and edit questions in the **Quiz Canvas**, set time limits, and click **Publish Quiz**.

---

## 10. Results Entry & Gradebook Publishing

Navigate to **Results** (`/teacher#results`):

1. Select your Course.
2. Enter marks for academic components:
   - **Quizzes** (15%)
   - **Assignments** (15%)
   - **Midterm Exam** (30%)
   - **Final Exam** (40%)
3. The system automatically computes total weighted marks, GPA (4.0 scale), and assigns letter grades.
4. Click **Publish Results** to release grades to student transcripts.

---

## 11. Direct Student Messaging

Navigate to **Messages** (`/teacher#messages`):

1. Your enrolled students appear in the left contacts sidebar.
2. Click any student to open the direct conversation.
3. Type text or attach files. Messages synchronize automatically via live polling.

---

## 12. Teacher AI Copilot

Navigate to **Executive Copilot** (`/teacher#copilot`):

Ask the AI assistant for instructional assistance:
- *"Draft a 4-week lesson plan for Database Normalization."*
- *"Generate 3 coding challenge prompts for recursion in C++."*
- *"Draft an announcement reminding students about the upcoming final project."*
