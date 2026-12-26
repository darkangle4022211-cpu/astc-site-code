import { successResponse } from '@/lib/lms-session';
import { lms } from '@/lib/lms-data';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

function generateAssistantResponse(msg = '') {
  const query = msg.toLowerCase();

  if (query.includes('attendance') || query.includes('percent') || query.includes('threshold') || query.includes('fine')) {
    return {
      reply: "PTUT attendance policy requires a minimum of **70% attendance** across all registered theory and lab courses. If your attendance drops below 70%, the system flags you as 'At-Risk', preventing you from appearing in the terminal examination without an approved appeal. You can file an attendance appeal under the **Attendance** tab with supporting medical/official documents.",
      citations: ["PTUT Academic Handbook § 4.2: Attendance Regulations (Fall 2026)"]
    };
  }

  if (query.includes('quicksort') || query.includes('binary search') || query.includes('tree') || query.includes('dijkstra') || query.includes('algorithm') || query.includes('cs201')) {
    return {
      reply: "**Data Structures & Algorithms (CS201):**\n\n• **Dijkstra's Algorithm:** Solves the single-source shortest path problem on weighted graphs with non-negative edge weights in O((V + E) log V) using a priority queue.\n• **Binary Search Trees:** Average lookup is O(log n), but degrades to O(n) if unbalanced (resolved by AVL or Red-Black balance rotations).\n• **Assignment 1:** Make sure to benchmark your priority queue implementation on the provided Lahore road network dataset before the deadline.",
      citations: ["CS201 Lecture 4: Graph Traversals & Priority Queues", "CS201 Lab Manual: Algorithm Benchmarking"]
    };
  }

  if (query.includes('capstone') || query.includes('agent') || query.includes('rag') || query.includes('ai') || query.includes('neural')) {
    return {
      reply: "**Artificial Intelligence (CS403):**\n\nIn our capstone project, agents utilize a perception-decision-action loop with guardrails. Retrieval-Augmented Generation (RAG) fuses dense vector embeddings (cosine similarity) with BM25 keyword matching to supply grounded syllabus contexts directly to the prompt context before inference.",
      citations: ["CS403 Syllabus: Agent Architectures & RAG Pipeline Specifications"]
    };
  }

  if (query.includes('gpa') || query.includes('grade') || query.includes('cgpa')) {
    return {
      reply: "Grades at PTUT are calculated on a 4.0 scale. 85%+ earns an A (4.00), 80-84% is A- (3.70), and 75-79% is B+ (3.30). Your current cumulative GPA is **3.72**. All published mid-term and quiz components can be inspected in the **Results** section.",
      citations: ["PTUT Examination Policy: Semester Grading Criteria"]
    };
  }

  return {
    reply: `Thank you for asking: "${msg}". As your PTUT Course & Syllabus AI Assistant, I can answer questions regarding course syllabi (CS101, CS201, CS403), attendance rules, assignment deadlines, and quiz materials. Let me know what specific topic you would like help with!`,
    citations: ["PTUT LMS Knowledge Base"]
  };
}

export async function POST(request) {
  const body = await request.json();
  const text = body.message || body.query || body.text || '';
  const result = generateAssistantResponse(text);

  return successResponse({
    answer: result.reply,
    message: result.reply,
    citations: result.citations,
    timestamp: new Date().toISOString()
  });
}
