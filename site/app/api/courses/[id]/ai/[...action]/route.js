import { successResponse } from '@/lib/lms-session';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

export async function GET(request, { params }) {
  const { id, action } = await params;
  const act = (action && action[0]) || '';

  if (act === 'status') {
    return successResponse({
      indexed: true,
      ready: true,
      documentCount: 4,
      chunkCount: 42,
      lastIndexed: '2026-09-02T10:00:00Z',
      vectorStore: 'active (cosine similarity)'
    });
  }

  if (act === 'conversation') {
    return successResponse([
      { role: 'assistant', text: 'Hello! I am your course AI assistant. You can ask me questions regarding lecture slides, syllabus topics, and lab assignments for this course.', citations: [] }
    ]);
  }

  return successResponse({});
}

export async function POST(request, { params }) {
  const { id, action } = await params;
  const act = (action && action[0]) || '';
  const body = await request.json();
  const q = (body.message || body.query || '').toLowerCase();

  let answer = `Regarding your question in course ${id}: All course topics are covered according to the approved HEC syllabus. Consult the lecture slides under Resources for detailed formulas and code examples.`;
  let citations = [`${id.toUpperCase()} Course Outline · Unit 2: Core Foundations`];

  if (q.includes('dijkstra') || q.includes('shortest path') || q.includes('graph')) {
    answer = "Dijkstra's Algorithm operates on graphs with non-negative edge weights. It uses a priority queue (min-heap) to greedily extract the vertex with the lowest known distance, achieving O((V + E) log V) time complexity.";
    citations = ["Lecture 5: Graph Theory & Shortest Path (Slide 14)", "Lab 4: Dijkstra Implementation Guidelines"];
  } else if (q.includes('search') || q.includes('tree') || q.includes('heap')) {
    answer = "Binary Search Trees maintain the invariant that for any node X, all elements in its left subtree are smaller than X, and all elements in its right subtree are greater. Average search is O(log n).";
    citations = ["Lecture 3: Trees, BST & Rotations (Slide 8)"];
  } else if (q.includes('agent') || q.includes('rag') || q.includes('transformer')) {
    answer = "AI Agents combine reasoning loops with tools and vector memory. RAG retrieves relevant document chunks based on embedding similarity (e.g. cosine distance) to prevent hallucination in responses.";
    citations = ["CS403 Capstone Spec: Agentic Architecture § 3"];
  }

  return successResponse({
    answer,
    reply: answer,
    citations,
    timestamp: new Date().toISOString()
  });
}

export async function DELETE() {
  return successResponse(null, 'Conversation cleared');
}
