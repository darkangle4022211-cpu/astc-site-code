# Build status — 12 August 2026

Honest state of this build. Read the two warnings first; they will cost you
time otherwise.

---

## ⚠️ Read before running

**1. This build still requires MongoDB.**
The SQLite/PostgreSQL layer is written and tested, but the application has not
been ported onto it yet. Models, controllers and the seeder still talk to
MongoDB, so the app will not start without a Mongo server. Retiring Mongo is
in progress on the `feat/sqlite-postgres-migration` branch — see below.

**2. Your Groq API key is still live and was still in `.env` at packaging time.**
`.env` has been **excluded** from this archive so the key is not shipped again.
Copy `.env.example` to `.env` and fill in a **new** key. The old one
(`gsk_QP92sk…`) was distributed in the original zip and should be treated as
compromised — rotate it at <https://console.groq.com/keys>.

---

## The ten items you asked about

| # | Item | Status |
|---|------|--------|
| 1 | Rotate the Groq API key | ❌ **Still outstanding — your action.** Requires your Groq account |
| 2 | Student quiz canvas + teacher builder (vanilla JS) | ✅ Done |
| 3 | Drag-and-drop upload with live indexing feedback | ✅ Done — on the teacher Resources page and in the quiz builder |
| 4 | AI pre-grading + teacher Approve & Release queue | ✅ Done |
| 5 | Integrity signals (similarity, AI-text scoring) | ✅ Done |
| 6 | Attendance appeal flow with proof uploads | ✅ Done |
| 7 | Teacher Urgent Action Center | ✅ Done |
| 8 | Teacher Executive Copilot | ✅ Done |
| 9 | Rewrite the three stale design docs | ✅ Done |
| 10 | README + deployment guide (poppler dependency) | ✅ Done |

**9 of 10 complete.** The outstanding item is the API key rotation, which only
you can do.

### Added since: Mistral pipeline + pgvector

- **Groq → Mistral fail-over.** Fails over on 429/5xx/network only; a 400 or
  401 is raised as-is, because it would fail identically on the second provider
  and silently masking a misconfigured primary is worse than a visible error.
- **Mistral OCR** for scanned PDFs and images. Previously a scanned handout was
  a dead end and never reached the subject chatbot.
- **Mistral embeddings** (`mistral-embed`, 1024-dim). This is what makes vector
  RAG possible at all — Groq has no embeddings endpoint.
- **pgvector 0.8.0** with an HNSW cosine index, and **hybrid retrieval** fusing
  BM25 with vectors by Reciprocal Rank Fusion.
- **Student escalation.** When the subject bot cannot answer, it offers to put
  the question to the teacher, pre-composed and editable. Nothing sends
  automatically.

✅ **Verified against the live Mistral API.** Chat, embeddings
(`mistral-embed`, 1024-dim) and the OCR upload → signed-URL → `/ocr` flow all
confirmed working. OCR returns `pages[].markdown` exactly as the code expected.

**Semantic search is live.** Measured on the sorting-algorithms fixture, query
*"how fast is quicksort on average"*:

| Retriever | Result |
|-----------|--------|
| BM25 | **0 hits** — shares almost no vocabulary with the source |
| Vector | 2 hits, 0.771 similarity, 290 ms |
| Hybrid | 2 hits, fused |

That query is the whole reason vectors matter, and it is exactly what lexical
search cannot do.

⚠️ **pgvector is PostgreSQL-only**, and the live store is still MongoDB. Until
the SQL port lands, semantic search runs over the Mongo chunks with cosine
computed in PHP — O(n) but only milliseconds at course scale. `RetrieverFactory`
switches to the HNSW-indexed path automatically once PostgreSQL is live, with no
call-site change.

⚠️ **The Mistral key is in `.env`, which is gitignored and excluded from the
archive.** Rotate it when convenient.

### Still outstanding beyond that list

**The MongoDB → SQL migration is half done.** `app/Core/Connection.php` and
`app/Database/Schema.php` are written and pass 28 tests on both SQLite and
PostgreSQL, but the models, controllers and seeder still target MongoDB. The
application therefore still requires a Mongo server to run. Finishing the port
is the largest remaining task.

## What this build does contain

### Subject-scoped RAG (complete, 37 tests)
Teachers upload documents; students query only that subject's material and get
answers with citations back to the source passage.

- Extraction: PDF (via `pdftotext`), DOCX, PPTX, TXT, MD, CSV, HTML
- Chunking that respects slide and page boundaries, 512 tokens / 50 overlap
- BM25 ranking with an IDF-coverage gate to reject off-syllabus questions
- **English and Urdu.** The tokenizer folds Urdu Unicode variants (Yeh, Heh,
  Kaf), strips diacritics and unifies digit forms, so a document typed on an
  Arabic keyboard still matches a query typed on an Urdu one
- Empty retrieval never calls the model, so it says "not in the material"
  rather than inventing an answer

### AI quiz module (complete, 28 tests)
- Teacher uploads material → AI proposes questions as clickable chips, each
  showing which document it came from and an editable time limit
- Student canvas with countdown, autosave, question navigator, result review
- **Timing is server-authoritative.** The deadline is stored at start and
  validated on every save and submit; the browser countdown is display only
- Short answers are never auto-graded — they park for teacher review

### Swappable AI provider layer (complete, 13 tests)
All AI calls go through one interface, so moving from cloud Groq to an
on-premise Ollama or vLLM box is a `.env` change.

Note: **Groq serves chat models only.** Its SDKs advertise an `/embeddings`
endpoint with `nomic-embed-text-v1_5`, but that endpoint returns
`404 model_not_found` in production — verified against your account, whose
model list contains no embedding models. Retrieval therefore runs lexically.
Configure `AI_EMBED_*` against Ollama or OpenAI to enable vector search.

### SQL data layer (complete, 28 tests — but not yet wired in)
32 tables with real foreign keys, unique constraints and indexes, building
identically on SQLite and PostgreSQL 16. SQLite is the default: one file, WAL
enabled, nothing to administer.

The RAG inverted index is the one part that improves on Mongo rather than
merely porting it — `rag_chunk_terms(term, chunkId, tf)` turns document
frequency into a `GROUP BY` over an indexed column, replacing an
`$unwind`/`$group` aggregation.

---

## Running it

Requires PHP ≥ 8.3 with `mongodb`, `curl`, `mbstring`, `intl`, `zip`, plus a
MongoDB server. PDF indexing additionally needs `pdftotext`:

```bash
dnf install poppler-utils      # or: apt install poppler-utils
```

```bash
cd ptut-lms
cp .env.example .env           # then add a NEW Groq key
php database/seed.php
php -S 127.0.0.1:8000 -t public public/index.php
```

Demo logins — `admin@ptut.edu.pk / Admin@123`,
`ahmed.raza@ptut.edu.pk / Teacher@123`, students `Student@123`.
The login request requires a `role` field alongside email and password.

## Tests

```bash
php tests/ai_provider_smoke.php     # 13  AI provider layer (hits live Groq)
php tests/rag_pipeline_test.php     # 37  extraction, chunking, EN+UR retrieval
php tests/quiz_module_test.php      # 28  generation, attempts, timers, grading
php tests/schema_test.php           # 28  SQLite + PostgreSQL schema
php tests/grading_appeals_test.php  # 35  pre-grading, integrity, appeals, copilot
php tests/ai_pipeline_test.php      # 40  fallback chain, OCR, vector + hybrid RAG
node tests/frontend_test.mjs        # 43  SPA modules against a running server
```

**223 tests.** The front-end suite runs the real SPA modules in a DOM shim
because jsdom could not be installed; start the web server before running it.

Run the AI-backed suites **one at a time**. Groq's free tier allows 6000
tokens per minute and running them back to back trips it — the HTTP client
retries a 429 and honours the provider's stated wait, but the suites will
still be slow if they queue behind each other.

Note these cover the code added in this work. **The pre-existing ~60% of the
application has no test coverage**, which is the main risk in the remaining
database migration.

---

## Branches

| Branch | Contents |
|--------|----------|
| `main` | Original import |
| `feat/rag-pipeline-and-quiz-module` | RAG + quiz + front end (121 tests) |
| `feat/sqlite-postgres-migration` | Adds the SQL layer (28 tests). Currently checked out |

Neither branch has been pushed — no GitHub access from the build environment.

Twelve files were already modified in the working tree when this work started
(`AdminController`, `UserManagementController`, `AIService`, `seed.php`,
`admin.js`, `portal.js`, `login.php` and others). Those changes are **not**
mine and were deliberately left uncommitted.

---

## Suggested next steps

1. **Rotate the Groq key.** It shipped in the original archive and should be
   considered compromised.
2. **Finish the database migration** — port the `Database` facade, models,
   controllers and seeder onto the SQL layer so MongoDB can be dropped. The
   pre-existing parts of the application have no test coverage, so this is
   best done module by module rather than in one pass.
3. Consider a paid Groq tier, or a local Ollama backend, if a class of thirty
   essays will be pre-graded in one batch — the free tier's token-per-minute
   limit is the binding constraint there.
