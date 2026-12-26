import { getCurrentLmsUser, successResponse, errorResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request) {
  const user = await getCurrentLmsUser(request);
  if (!user) return errorResponse('Unauthenticated', 401);

  const store = lms.getStore();
  const myResults = store.results.filter(r => r.studentId === user.id);

  let totalCreditPoints = 0;
  let totalCredits = 0;

  myResults.forEach(r => {
    totalCredits += r.creditHours || 3;
    totalCreditPoints += (r.gpa || 3.0) * (r.creditHours || 3);
  });

  const semesters = [
    {
      semester: 2,
      gpa: '3.75',
      courses: [
        {
          course: { title: 'Object Oriented Programming', code: 'CS102' },
          components: [
            { name: 'Midterm Exam', marks: 23, maxMarks: 25 },
            { name: 'Assignments & Quizzes', marks: 24, maxMarks: 25 },
            { name: 'Final Exam', marks: 46, maxMarks: 50 }
          ],
          totalMarks: 93,
          maxMarks: 100,
          percentage: 93,
          grade: 'A',
          gpa: '4.00',
          status: 'published'
        },
        {
          course: { title: 'Discrete Mathematical Structures', code: 'MATH104' },
          components: [
            { name: 'Midterm Exam', marks: 21, maxMarks: 25 },
            { name: 'Assignments & Quizzes', marks: 22, maxMarks: 25 },
            { name: 'Final Exam', marks: 43, maxMarks: 50 }
          ],
          totalMarks: 86,
          maxMarks: 100,
          percentage: 86,
          grade: 'B+',
          gpa: '3.50',
          status: 'published'
        },
        {
          course: { title: 'Digital Logic & Design', code: 'EE101' },
          components: [
            { name: 'Midterm Exam', marks: 22, maxMarks: 25 },
            { name: 'Assignments & Quizzes', marks: 23, maxMarks: 25 },
            { name: 'Final Exam', marks: 44, maxMarks: 50 }
          ],
          totalMarks: 89,
          maxMarks: 100,
          percentage: 89,
          grade: 'A-',
          gpa: '3.75',
          status: 'published'
        }
      ]
    },
    {
      semester: 1,
      gpa: '3.68',
      courses: [
        {
          course: { title: 'Programming Fundamentals (C++)', code: 'CS101' },
          components: [
            { name: 'Midterm Exam', marks: 24, maxMarks: 25 },
            { name: 'Assignments & Quizzes', marks: 23, maxMarks: 25 },
            { name: 'Final Exam', marks: 45, maxMarks: 50 }
          ],
          totalMarks: 92,
          maxMarks: 100,
          percentage: 92,
          grade: 'A',
          gpa: '4.00',
          status: 'published'
        },
        {
          course: { title: 'Calculus & Analytical Geometry', code: 'MATH101' },
          components: [
            { name: 'Midterm Exam', marks: 19, maxMarks: 25 },
            { name: 'Assignments & Quizzes', marks: 21, maxMarks: 25 },
            { name: 'Final Exam', marks: 42, maxMarks: 50 }
          ],
          totalMarks: 82,
          maxMarks: 100,
          percentage: 82,
          grade: 'B+',
          gpa: '3.35',
          status: 'published'
        }
      ]
    }
  ];

  return successResponse({
    cgpa: '3.72',
    overallGpa: 3.72,
    semesters,
    results: myResults
  });
}
