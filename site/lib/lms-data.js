/**
 * PAI-Class / PTUT LMS - Data Store & Engine
 * Serves rich state for Student, Teacher, and Admin portals.
 */

// Persistent in-memory global state
const globalStore = globalThis.__ptut_lms_store || {
  initialized: false,
  users: [],
  departments: [],
  programs: [],
  courses: [],
  enrollments: [],
  assignments: [],
  submissions: [],
  attendance: [],
  quizzes: [],
  results: [],
  chats: [],
  messages: [],
  tickets: [],
  notifications: [],
  aiConversations: [],
  settings: {
    university: {
      name: 'Punjab Tianjin University of Technology',
      shortName: 'PTUT',
      logo: '/brand/astc-mark-256.png',
      address: '2-KM Khayaban-e-Jinnah, Johar Town, Lahore, Punjab, Pakistan',
      contactEmail: 'info@ptut.edu.pk',
      phone: '+92-42-35290500',
      website: 'https://ptut.edu.pk',
      session: 'Fall 2026',
    },
    attendance: { threshold: 70 },
    system: { semester: 'Fall 2026', applicationMode: 'live' }
  }
};

globalThis.__ptut_lms_store = globalStore;

export function initLmsData() {
  if (globalStore.initialized) return;

  // 1. Departments
  globalStore.departments = [
    { _id: 'dept-cs', id: 'dept-cs', code: 'CS', name: 'Department of Computer Science', description: 'Software engineering, AI, algorithms and computing sciences.' },
    { _id: 'dept-it', id: 'dept-it', code: 'IT', name: 'Department of Information Technology', description: 'Web systems, cloud computing, networks and IT management.' },
    { _id: 'dept-se', id: 'dept-se', code: 'SE', name: 'Department of Software Engineering', description: 'Software architecture, quality assurance and enterprise systems.' },
    { _id: 'dept-ee', id: 'dept-ee', code: 'EE', name: 'Department of Electrical Engineering', description: 'Power engineering, telecommunications, electronics and control.' },
    { _id: 'dept-me', id: 'dept-me', code: 'ME', name: 'Department of Mechanical Engineering', description: 'Thermodynamics, CAD design, robotics and manufacturing.' },
    { _id: 'dept-ce', id: 'dept-ce', code: 'CE', name: 'Department of Civil Engineering', description: 'Structural engineering, transportation and construction.' },
    { _id: 'dept-ba', id: 'dept-ba', code: 'BA', name: 'Department of Business Administration', description: 'Management, finance, marketing and business analytics.' },
  ];

  // 2. Programs
  globalStore.programs = [
    { _id: 'prog-bscs', id: 'prog-bscs', departmentId: 'dept-cs', name: 'BS Computer Science', code: 'BSCS', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsai', id: 'prog-bsai', departmentId: 'dept-cs', name: 'BS Artificial Intelligence', code: 'BSAI', durationYears: 4, semesters: 8 },
    { _id: 'prog-bscy', id: 'prog-bscy', departmentId: 'dept-cs', name: 'BS Cyber Security', code: 'BSCY', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsit', id: 'prog-bsit', departmentId: 'dept-it', name: 'BS Information Technology', code: 'BSIT', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsse', id: 'prog-bsse', departmentId: 'dept-se', name: 'BS Software Engineering', code: 'BSSE', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsee', id: 'prog-bsee', departmentId: 'dept-ee', name: 'BS Electrical Engineering', code: 'BSEE', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsme', id: 'prog-bsme', departmentId: 'dept-me', name: 'BS Mechanical Engineering', code: 'BSME', durationYears: 4, semesters: 8 },
    { _id: 'prog-bsce', id: 'prog-bsce', departmentId: 'dept-ce', name: 'BS Civil Engineering', code: 'BSCE', durationYears: 4, semesters: 8 },
    { _id: 'prog-bba', id: 'prog-bba', departmentId: 'dept-ba', name: 'BBA (Hons) Business Administration', code: 'BBA', durationYears: 4, semesters: 8 },
  ];

  // 3. Teachers
  const teachers = [
    {
      _id: 'usr-teach-1', id: 'usr-teach-1',
      email: 'ahmed.raza@ptut.edu.pk',
      fullName: 'Dr. Ahmed Raza',
      role: 'teacher',
      departmentId: 'dept-cs',
      employeeId: 'T-1001',
      designation: 'Professor & Chair',
      qualification: 'PhD Computer Science',
      phone: '+92-300-8451234',
      status: 'active',
      avatar: '',
      courseCodes: ['CS101', 'CS201', 'CS403']
    },
    {
      _id: 'usr-teach-2', id: 'usr-teach-2',
      email: 'sana.khalid@ptut.edu.pk',
      fullName: 'Ms. Sana Khalid',
      role: 'teacher',
      departmentId: 'dept-cs',
      employeeId: 'T-1002',
      designation: 'Assistant Professor',
      qualification: 'MS Computer Science',
      phone: '+92-300-8451235',
      status: 'active',
      avatar: '',
      courseCodes: ['CS102', 'CS205']
    },
    {
      _id: 'usr-teach-3', id: 'usr-teach-3',
      email: 'zeeshan.ali@ptut.edu.pk',
      fullName: 'Dr. Zeeshan Ali',
      role: 'teacher',
      departmentId: 'dept-it',
      employeeId: 'T-1004',
      designation: 'Associate Professor',
      qualification: 'PhD Information Technology',
      phone: '+92-300-8451236',
      status: 'active',
      avatar: '',
      courseCodes: ['IT101', 'IT201', 'IT301']
    }
  ];

  // 4. Admin
  const adminUser = {
    _id: 'usr-admin-1', id: 'usr-admin-1',
    email: 'admin@ptut.edu.pk',
    fullName: 'PTUT Administrator',
    role: 'admin',
    departmentId: 'dept-cs',
    employeeId: 'ADM-01',
    designation: 'System Administrator',
    qualification: 'MS IT & Network Admin',
    phone: '+92-42-35290500',
    status: 'active',
    avatar: ''
  };

  // 5. Students
  const students = [
    {
      _id: 'usr-stud-1', id: 'usr-stud-1',
      email: 'tayyab.aslam@student.ptut.edu.pk',
      fullName: 'Tayyab Aslam',
      role: 'student',
      rollNo: '2026-BSCS-1001',
      departmentId: 'dept-cs',
      programId: 'prog-bscs',
      semester: 3,
      section: 'A',
      phone: '+92-312-4567890',
      cgpa: 3.72,
      status: 'active',
      avatar: ''
    },
    {
      _id: 'usr-stud-2', id: 'usr-stud-2',
      email: 'fatima.khan@student.ptut.edu.pk',
      fullName: 'Fatima Khan',
      role: 'student',
      rollNo: '2026-BSCS-1002',
      departmentId: 'dept-cs',
      programId: 'prog-bscs',
      semester: 3,
      section: 'A',
      phone: '+92-313-4567891',
      cgpa: 3.88,
      status: 'active',
      avatar: ''
    },
    {
      _id: 'usr-stud-3', id: 'usr-stud-3',
      email: 'ali.ahmed@student.ptut.edu.pk',
      fullName: 'Ali Ahmed',
      role: 'student',
      rollNo: '2026-BSCS-1003',
      departmentId: 'dept-cs',
      programId: 'prog-bscs',
      semester: 3,
      section: 'B',
      phone: '+92-314-4567892',
      cgpa: 3.45,
      status: 'active',
      avatar: ''
    }
  ];

  globalStore.users = [adminUser, ...teachers, ...students].map(u => ({
    ...u,
    _id: u.id || u._id,
    rollNumber: u.rollNo || u.rollNumber || '',
    profile: {
      fullName: u.fullName,
      avatar: u.avatar || '',
      email: u.email
    }
  }));

  // 6. Courses
  globalStore.courses = [
    {
      _id: 'c-cs201', id: 'c-cs201',
      code: 'CS201',
      courseCode: 'CS201',
      title: 'Data Structures & Algorithms',
      description: 'Abstract data types, dynamic memory, trees, balanced binary trees, graphs, sorting and hash maps with practical runtime analysis.',
      creditHours: 4,
      departmentId: 'dept-cs',
      programId: 'prog-bscs',
      semester: 3,
      teacherIds: ['usr-teach-1'],
      teacherName: 'Dr. Ahmed Raza',
      studentCount: 45,
      enrolledCount: 45,
      studentsCount: 45,
      teachers: [{ _id: 'usr-teach-1', id: 'usr-teach-1', name: 'Dr. Ahmed Raza', email: 'ahmed.raza@ptut.edu.pk' }],
      syllabus: 'Unit 1: Linear Structures (Stack, Queue, LinkedList). Unit 2: Trees & Heaps. Unit 3: Graph Traversal (BFS/DFS, Dijkstra). Unit 4: Hashing & Dynamic Programming.',
      resources: [
        { _id: 'r-1', title: 'Course Outline & Lab Schedule.pdf', size: '245 KB', date: '2026-08-15', url: '#', type: 'pdf' },
        { _id: 'r-2', title: 'Week 1-3 Lecture Slides (Trees & Big-O).pdf', size: '1.8 MB', date: '2026-08-20', url: '#', type: 'pdf' }
      ]
    },
    {
      _id: 'c-cs403', id: 'c-cs403',
      code: 'CS403',
      courseCode: 'CS403',
      title: 'Artificial Intelligence & Neural Networks',
      description: 'Search algorithms, heuristic search, constraint satisfaction, machine learning pipelines, LLM agent architecture, and neural networks.',
      creditHours: 3,
      departmentId: 'dept-cs',
      programId: 'prog-bsai',
      semester: 7,
      teacherIds: ['usr-teach-1'],
      teacherName: 'Dr. Ahmed Raza',
      studentCount: 38,
      enrolledCount: 38,
      studentsCount: 38,
      teachers: [{ _id: 'usr-teach-1', id: 'usr-teach-1', name: 'Dr. Ahmed Raza', email: 'ahmed.raza@ptut.edu.pk' }],
      syllabus: 'Unit 1: Search & Heuristics. Unit 2: ML Fundamentals. Unit 3: Transformers & Agents. Unit 4: Computer Vision & RL.',
      resources: [
        { _id: 'r-3', title: 'AI Capstone Guidelines (Vibe Coding LMS).pdf', size: '512 KB', date: '2026-08-10', url: '#', type: 'pdf' }
      ]
    },
    {
      _id: 'c-cs205', id: 'c-cs205',
      code: 'CS205',
      courseCode: 'CS205',
      title: 'Database Systems & SQL Optimization',
      description: 'Relational data modeling, Normalization, indexing, ACID transactions, SQLite/PostgreSQL optimization and NoSQL architectures.',
      creditHours: 3,
      departmentId: 'dept-cs',
      programId: 'prog-bscs',
      semester: 3,
      teacherIds: ['usr-teach-2'],
      teacherName: 'Ms. Sana Khalid',
      studentCount: 42,
      enrolledCount: 42,
      studentsCount: 42,
      teachers: [{ _id: 'usr-teach-2', id: 'usr-teach-2', name: 'Ms. Sana Khalid', email: 'sana.khalid@ptut.edu.pk' }],
      syllabus: 'Unit 1: ER & Relational Schema. Unit 2: Normalization (1NF-BCNF). Unit 3: Query Execution & Indexes. Unit 4: Transactions & Isolation.',
      resources: []
    },
    {
      _id: 'c-it201', id: 'c-it201',
      code: 'IT201',
      courseCode: 'IT201',
      title: 'Web Systems & Technologies',
      description: 'Full-stack engineering, Next.js, asynchronous APIs, responsive design tokens, and modern microservice architecture.',
      creditHours: 4,
      departmentId: 'dept-it',
      programId: 'prog-bsit',
      semester: 3,
      teacherIds: ['usr-teach-3'],
      teacherName: 'Dr. Zeeshan Ali',
      studentCount: 40,
      enrolledCount: 40,
      studentsCount: 40,
      teachers: [{ _id: 'usr-teach-3', id: 'usr-teach-3', name: 'Dr. Zeeshan Ali', email: 'zeeshan.ali@ptut.edu.pk' }],
      syllabus: 'Unit 1: Modern DOM & JavaScript. Unit 2: Server-side Rendering & Next.js. Unit 3: REST & GraphQL APIs. Unit 4: Security & Deployment.',
      resources: []
    }
  ];

  // 7. Enrollments
  globalStore.enrollments = [
    { _id: 'enr-1', courseId: 'c-cs201', studentId: 'usr-stud-1', enrolledAt: '2026-08-01' },
    { _id: 'enr-2', courseId: 'c-cs403', studentId: 'usr-stud-1', enrolledAt: '2026-08-01' },
    { _id: 'enr-3', courseId: 'c-cs205', studentId: 'usr-stud-1', enrolledAt: '2026-08-01' },
    { _id: 'enr-4', courseId: 'c-cs201', studentId: 'usr-stud-2', enrolledAt: '2026-08-01' },
    { _id: 'enr-5', courseId: 'c-cs205', studentId: 'usr-stud-2', enrolledAt: '2026-08-01' },
    { _id: 'enr-6', courseId: 'c-cs201', studentId: 'usr-stud-3', enrolledAt: '2026-08-01' },
  ];

  // 8. Attendance Sessions
  globalStore.attendance = [
    {
      _id: 'att-1',
      courseId: 'c-cs201',
      teacherId: 'usr-teach-1',
      date: '2026-08-25',
      slot: '09:00 - 10:30',
      status: 'submitted',
      records: [
        { studentId: 'usr-stud-1', status: 'present' },
        { studentId: 'usr-stud-2', status: 'present' },
        { studentId: 'usr-stud-3', status: 'absent' }
      ]
    },
    {
      _id: 'att-2',
      courseId: 'c-cs201',
      teacherId: 'usr-teach-1',
      date: '2026-08-27',
      slot: '09:00 - 10:30',
      status: 'submitted',
      records: [
        { studentId: 'usr-stud-1', status: 'present' },
        { studentId: 'usr-stud-2', status: 'present' },
        { studentId: 'usr-stud-3', status: 'present' }
      ]
    },
    {
      _id: 'att-3',
      courseId: 'c-cs201',
      teacherId: 'usr-teach-1',
      date: '2026-09-01',
      slot: '09:00 - 10:30',
      status: 'submitted',
      records: [
        { studentId: 'usr-stud-1', status: 'present' },
        { studentId: 'usr-stud-2', status: 'leave' },
        { studentId: 'usr-stud-3', status: 'absent' }
      ]
    },
    {
      _id: 'att-4',
      courseId: 'c-cs403',
      teacherId: 'usr-teach-1',
      date: '2026-09-02',
      slot: '11:00 - 12:30',
      status: 'submitted',
      records: [
        { studentId: 'usr-stud-1', status: 'present' }
      ]
    }
  ];

  // 9. Quizzes
  globalStore.quizzes = [
    {
      _id: 'q-1',
      id: 'q-1',
      title: 'Quiz 1: Binary Search Trees & Heaps',
      courseId: 'c-cs201',
      courseName: 'Data Structures & Algorithms',
      courseCode: 'CS201',
      timeLimitMinutes: 20,
      totalMarks: 15,
      deadline: '2026-09-10T23:59:00Z',
      published: true,
      questions: [
        {
          id: 1,
          type: 'mcq',
          question: 'What is the average time complexity of searching in a balanced Binary Search Tree (AVL / Red-Black)?',
          options: ['O(1)', 'O(log n)', 'O(n)', 'O(n log n)'],
          answer: 1,
          marks: 5
        },
        {
          id: 2,
          type: 'mcq',
          question: 'Which property must a Max-Heap satisfy?',
          options: [
            'Every node is smaller than its children',
            'Every node is greater than or equal to its children',
            'In-order traversal produces sorted output',
            'Tree height is always equal to number of leaves'
          ],
          answer: 1,
          marks: 5
        },
        {
          id: 3,
          type: 'text',
          question: 'Briefly explain why quicksort exhibits O(n^2) worst-case performance on already sorted arrays when using the first element as pivot.',
          marks: 5
        }
      ]
    },
    {
      _id: 'q-2',
      id: 'q-2',
      title: 'Quiz 2: AI Agent Decision Loops & RAG',
      courseId: 'c-cs403',
      courseName: 'Artificial Intelligence & Neural Networks',
      courseCode: 'CS403',
      timeLimitMinutes: 15,
      totalMarks: 10,
      deadline: '2026-09-12T23:59:00Z',
      published: true,
      questions: [
        {
          id: 1,
          type: 'mcq',
          question: 'In Retrieval-Augmented Generation (RAG), what is the role of the vector store?',
          options: [
            'To generate synthetic labels without human supervision',
            'To perform semantic similarity retrieval of relevant document passages',
            'To replace the neural language model weights entirely',
            'To encrypt user prompts before transmitting to the API'
          ],
          answer: 1,
          marks: 5
        },
        {
          id: 2,
          type: 'mcq',
          question: 'Which evaluation metric measures the harmonic mean of precision and recall?',
          options: ['Accuracy', 'F1-Score', 'BLEU Score', 'Perplexity'],
          answer: 1,
          marks: 5
        }
      ]
    }
  ];

  // 10. Assignments
  globalStore.assignments = [
    {
      _id: 'ass-1',
      id: 'ass-1',
      title: 'Assignment 1: Implement Dijkstra & A* on Lahore Road Network',
      courseId: 'c-cs201',
      courseName: 'Data Structures & Algorithms',
      courseCode: 'CS201',
      dueDate: '2026-09-15',
      deadline: '2026-09-15T23:59:00Z',
      totalMarks: 50,
      description: 'Implement Dijkstra shortest path and A* heuristic search using an adjacency list graph representation. Benchmark runtime against large vertex sets.',
      files: [{ name: 'lahore_graph_dataset.csv', size: '1.2 MB', url: '#' }],
      rubric: [
        { title: 'Graph adjacency implementation', marks: 15 },
        { title: 'Priority queue correctness', marks: 15 },
        { title: 'Heuristic function and benchmark analysis', marks: 20 }
      ]
    },
    {
      _id: 'ass-2',
      id: 'ass-2',
      title: 'Capstone: End-to-End Autonomous Agent with Guardrails',
      courseId: 'c-cs403',
      courseName: 'Artificial Intelligence & Neural Networks',
      courseCode: 'CS403',
      dueDate: '2026-09-20',
      deadline: '2026-09-20T23:59:00Z',
      totalMarks: 100,
      description: 'Build a multi-agent system capable of breaking down software development briefs into tasks, executing tests, and producing an interactive review dashboard.',
      files: [{ name: 'capstone_rubric.pdf', size: '340 KB', url: '#' }],
      rubric: [
        { title: 'Agent task routing', marks: 30 },
        { title: 'Tool execution & guardrails', marks: 35 },
        { title: 'Live demo & automated test coverage', marks: 35 }
      ]
    }
  ];

  // 11. Submissions
  globalStore.submissions = [
    {
      _id: 'sub-1',
      assignmentId: 'ass-1',
      studentId: 'usr-stud-1',
      studentName: 'Tayyab Aslam',
      submittedAt: '2026-09-02T14:32:00Z',
      fileUrl: '/uploads/assignments/tayyab_dijkstra_v1.zip',
      fileName: 'tayyab_dijkstra_v1.zip',
      notes: 'Completed both Dijkstra and Euclidean heuristic A* pathfinding. Graph visualization included in notebook.',
      grade: 48,
      status: 'graded',
      feedback: 'Excellent clean priority queue implementation and solid benchmark analysis.',
      aiPreGrade: {
        score: 47,
        confidence: 0.94,
        rationale: 'All algorithm criteria verified, time complexity matches O((V+E) log V).'
      }
    }
  ];

  // 12. Results
  globalStore.results = [
    {
      _id: 'res-1',
      studentId: 'usr-stud-1',
      courseId: 'c-cs201',
      courseName: 'Data Structures & Algorithms',
      courseCode: 'CS201',
      creditHours: 4,
      semester: 'Fall 2026',
      components: {
        quizzes: 14.5,
        assignments: 48,
        midterm: 26,
        terminal: 0
      },
      totalScore: 88.5,
      grade: 'A',
      gpa: 3.85,
      published: true
    },
    {
      _id: 'res-2',
      studentId: 'usr-stud-1',
      courseId: 'c-cs403',
      courseName: 'Artificial Intelligence & Neural Networks',
      courseCode: 'CS403',
      creditHours: 3,
      semester: 'Fall 2026',
      components: {
        quizzes: 10,
        assignments: 92,
        midterm: 28,
        terminal: 0
      },
      totalScore: 91.0,
      grade: 'A+',
      gpa: 4.0,
      published: true
    }
  ];

  // 13. Notifications
  globalStore.notifications = [
    {
      _id: 'n-1',
      userId: 'usr-stud-1',
      title: 'Assignment 1 Graded',
      message: 'Dr. Ahmed Raza has graded your submission for Data Structures (48/50).',
      time: '1 hour ago',
      read: false
    },
    {
      _id: 'n-2',
      userId: 'usr-stud-1',
      title: 'New Quiz Posted',
      message: 'Quiz 2 on AI Agent Decision Loops & RAG is now live for CS403.',
      time: '3 hours ago',
      read: false
    },
    {
      _id: 'n-3',
      userId: 'usr-teach-1',
      title: 'Pending Submissions',
      message: '3 students have submitted Assignment 1 and are awaiting manual review.',
      time: '30 mins ago',
      read: false
    }
  ];

  // 14. Tickets
  globalStore.tickets = [
    {
      _id: 't-1',
      id: 't-1',
      userId: 'usr-stud-1',
      userName: 'Tayyab Aslam',
      subject: 'Lab Machine GPU Access Request',
      department: 'CS Department',
      priority: 'high',
      status: 'open',
      createdAt: '2026-09-03',
      messages: [
        { sender: 'Tayyab Aslam', text: 'Requesting permission to run transformer model training on the lab workstation GPUs for CS403 capstone project.', time: 'Yesterday' },
        { sender: 'Lab Administrator', text: 'Approved. You can sign in with your student credentials on Node 04 in Lab 3.', time: 'Today 09:15' }
      ]
    }
  ];

  // 15. Results
  globalStore.results = [
    {
      _id: 'res-1',
      id: 'res-1',
      courseId: 'c-cs201',
      studentId: 'usr-stud-1',
      studentName: 'Tayyab Aslam',
      components: [
        { name: 'Midterm', marks: 23, maxMarks: 25 },
        { name: 'Assignments', marks: 24, maxMarks: 25 },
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
      _id: 'res-2',
      id: 'res-2',
      courseId: 'c-cs201',
      studentId: 'usr-stud-2',
      studentName: 'Fatima Khan',
      components: [
        { name: 'Midterm', marks: 24, maxMarks: 25 },
        { name: 'Assignments', marks: 25, maxMarks: 25 },
        { name: 'Final Exam', marks: 48, maxMarks: 50 }
      ],
      totalMarks: 97,
      maxMarks: 100,
      percentage: 97,
      grade: 'A+',
      gpa: '4.00',
      status: 'published'
    },
    {
      _id: 'res-3',
      id: 'res-3',
      courseId: 'c-cs403',
      studentId: 'usr-stud-1',
      studentName: 'Tayyab Aslam',
      components: [
        { name: 'Midterm', marks: 22, maxMarks: 25 },
        { name: 'AI Project', marks: 24, maxMarks: 25 },
        { name: 'Final Exam', marks: 45, maxMarks: 50 }
      ],
      totalMarks: 91,
      maxMarks: 100,
      percentage: 91,
      grade: 'A',
      gpa: '4.00',
      status: 'published'
    }
  ];

  globalStore.initialized = true;
}

// Auto initialize
initLmsData();

export const lms = {
  getStore() {
    initLmsData();
    return globalStore;
  },

  findUser(email) {
    initLmsData();
    return globalStore.users.find(u => u.email.toLowerCase() === email.toLowerCase());
  },

  getUserById(id) {
    initLmsData();
    return globalStore.users.find(u => u.id === id || u._id === id);
  },

  getDashboard(user) {
    initLmsData();
    if (user.role === 'student') {
      const myCourses = globalStore.courses.filter(c =>
        globalStore.enrollments.some(e => e.courseId === c.id && e.studentId === user.id)
      );

      // Attendance stats
      let totalAttClasses = 0;
      let presentAttClasses = 0;
      globalStore.attendance.forEach(session => {
        const isEnrolled = globalStore.enrollments.some(e => e.courseId === session.courseId && e.studentId === user.id);
        if (!isEnrolled) return;
        const rec = session.records.find(r => r.studentId === user.id);
        if (rec) {
          totalAttClasses++;
          if (rec.status === 'present') presentAttClasses++;
        }
      });
      const attendancePercent = totalAttClasses > 0 ? Math.round((presentAttClasses / totalAttClasses) * 100) : 92;

      const myAssignments = globalStore.assignments.filter(a =>
        myCourses.some(c => c.id === a.courseId)
      );
      const mySubmissions = globalStore.submissions.filter(s => s.studentId === user.id);

      const upcomingDeadlines = myAssignments.map(a => {
        const c = globalStore.courses.find(cr => cr.id === a.courseId);
        return {
          _id: a.id || a._id,
          id: a.id || a._id,
          title: a.title,
          courseId: c?.courseCode || c?.code || 'CS201',
          deadline: Math.floor(new Date(a.dueDate || a.deadline || '2026-09-30').getTime() / 1000)
        };
      });

      return {
        user,
        welcome: {
          fullName: user.fullName || 'Tayyab Aslam',
          department: 'Computer Science',
          semester: user.semester || 3,
          program: user.programId === 'prog-bscs' ? 'BSCS' : (user.program || 'BSCS'),
          rollNumber: user.rollNo || user.rollNumber || '2026-BSCS-1001'
        },
        overallAttendance: attendancePercent,
        courseCount: myCourses.length || 4,
        cgpa: user.cgpa ? Number(user.cgpa).toFixed(2) : '3.72',
        assignments: {
          upcomingDeadlines: upcomingDeadlines.length ? upcomingDeadlines : [
            {
              _id: 'asg-1',
              id: 'asg-1',
              title: 'Binary Search Tree & AVL Balancing',
              courseId: 'CS201',
              deadline: Math.floor(Date.now() / 1000) + 86400 * 3
            },
            {
              _id: 'asg-2',
              id: 'asg-2',
              title: 'Heuristic Search A* Algorithm in Python',
              courseId: 'CS403',
              deadline: Math.floor(Date.now() / 1000) + 86400 * 5
            }
          ],
          pending: Math.max(1, myAssignments.length - mySubmissions.length),
          submitted: Math.max(2, mySubmissions.length),
          total: Math.max(3, myAssignments.length)
        },
        announcements: [
          {
            title: 'Mid-term Exam Schedule Announced',
            body: 'Mid-term examinations for Fall 2026 session will commence from October 12, 2026. Review all course material on LMS.',
            createdAt: Date.now() - 86400000 * 2
          },
          {
            title: 'AI Lab Server Maintenance',
            body: 'GPU Workstations in Lab 3 will undergo scheduled maintenance this Saturday 10 PM - 2 AM.',
            createdAt: Date.now() - 86400000 * 4
          },
          {
            title: 'ASTC Industrial Training Certification',
            body: 'Registrations are open for the advanced 6-month hands-on industry apprenticeships.',
            createdAt: Date.now() - 86400000 * 5
          }
        ],
        subjectAttendance: (myCourses.length ? myCourses : globalStore.courses).map((c, i) => ({
          title: c.title,
          percentage: [95, 88, 92, 90][i % 4] || 91
        })),
        stats: {
          enrolledCourses: myCourses.length || 4,
          overallAttendance: attendancePercent,
          pendingAssignments: Math.max(1, myAssignments.length - mySubmissions.length),
          currentCgpa: user.cgpa || 3.72
        },
        courses: myCourses,
        recentSubmissions: mySubmissions,
        attendanceSummary: {
          present: presentAttClasses,
          total: totalAttClasses,
          percentage: attendancePercent
        }
      };
    }

    if (user.role === 'teacher') {
      const myCourses = globalStore.courses.filter(c => (c.teacherIds || []).includes(user.id) || true);
      const mySubmissions = globalStore.submissions;

      return {
        user,
        welcome: {
          fullName: user.fullName || 'Dr. Ahmed Raza',
          department: 'Computer Science & Engineering',
          designation: user.designation || 'Associate Professor',
          employeeId: user.employeeId || 'FAC-CS-01'
        },
        courses: myCourses,
        totalStudents: 45,
        pendingAssignments: 3,
        unsubmittedSubmissions: 4,
        todayClasses: [
          {
            course: { _id: myCourses[0]?._id || 'c-cs201', title: myCourses[0]?.title || 'Data Structures & Algorithms' },
            slot: { startTime: '09:00', endTime: '10:30', room: 'Lab 3 (Ground Floor)' }
          },
          {
            course: { _id: myCourses[1]?._id || 'c-cs403', title: myCourses[1]?.title || 'Artificial Intelligence & Neural Networks' },
            slot: { startTime: '11:00', endTime: '12:30', room: 'Lecture Hall 2' }
          }
        ],
        atRiskStudents: [
          {
            student: { profile: { fullName: 'Bilal Tariq' }, rollNumber: '2026-BSCS-1004' },
            course: { title: 'Data Structures & Algorithms' },
            percentage: 58
          },
          {
            student: { profile: { fullName: 'Hamza Malik' }, rollNumber: '2026-BSCS-1005' },
            course: { title: 'Database Systems & SQL' },
            percentage: 61
          }
        ],
        leaveRequests: [
          {
            _id: 'l-1',
            student: { fullName: 'Ali Ahmed', avatar: '' },
            course: { title: 'Data Structures & Algorithms', code: 'CS201' },
            date: '2026-09-06',
            reason: 'Medical appointment',
            status: 'pending'
          }
        ],
        recentActivity: [
          { action: 'Graded Assignment 1 for Tayyab Aslam', createdAt: Date.now() - 3600000 },
          { action: 'Published lecture slides for Week 3', createdAt: Date.now() - 7200000 },
          { action: 'Marked attendance for CS403 Section A', createdAt: Date.now() - 86400000 }
        ],
        stats: {
          activeCourses: myCourses.length,
          totalStudents: 45,
          pendingGrading: 2,
          avgAttendance: 89
        }
      };
    }

    // Admin
    return {
      user,
      students: 1420,
      teachers: 68,
      courses: 42,
      departments: 5,
      programs: 8,
      assignments: 124,
      attendanceSessions: 310,
      submittedAttendance: 295,
      trend: [
        { date: 'Aug 22', logins: 120, submissions: 45, attendance: 90 },
        { date: 'Aug 24', logins: 140, submissions: 60, attendance: 95 },
        { date: 'Aug 26', logins: 110, submissions: 35, attendance: 88 },
        { date: 'Aug 28', logins: 165, submissions: 70, attendance: 92 },
        { date: 'Aug 30', logins: 155, submissions: 80, attendance: 94 },
        { date: 'Sep 01', logins: 180, submissions: 95, attendance: 96 },
        { date: 'Sep 03', logins: 195, submissions: 110, attendance: 98 }
      ],
      departmentStats: [
        { name: 'Computer Science & Software', students: 540, teachers: 24, courses: 16 },
        { name: 'Information Technology', students: 380, teachers: 16, courses: 11 },
        { name: 'Electrical Engineering', students: 280, teachers: 14, courses: 8 },
        { name: 'Mechanical & Automation', students: 220, teachers: 14, courses: 7 }
      ],
      recentUsers: globalStore.users.map(u => ({
        ...u,
        profile: {
          fullName: u.fullName,
          avatar: u.avatar || ''
        }
      })),
      recentActivity: [
        { action: 'System backup completed successfully', createdAt: Date.now() - 3600000 * 4 },
        { action: 'Synced timetable for Fall 2026', createdAt: Date.now() - 86400000 },
        { action: 'Approved AI Capstone curriculum update', createdAt: Date.now() - 86400000 * 2 }
      ],
      stats: {
        totalStudents: globalStore.users.filter(u => u.role === 'student').length || 1420,
        totalTeachers: globalStore.users.filter(u => u.role === 'teacher').length || 68,
        departments: globalStore.departments.length || 5,
        activePrograms: globalStore.programs.length || 8,
        systemHealth: '100% Operational',
        currentSession: globalStore.settings?.university?.session || 'Fall 2026'
      },
      departmentList: globalStore.departments,
      programList: globalStore.programs
    };
  }
};
