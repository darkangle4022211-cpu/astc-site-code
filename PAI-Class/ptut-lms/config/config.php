<?php
/**
 * PTUT LMS - Global configuration
 */

declare(strict_types=1);

return [

    'app' => [
        'name'        => 'PAI Class',
        'university'  => 'Punjab Tianjin University of Technology',
        'env'         => getenv('APP_ENV') ?: 'production',
        'url'         => getenv('APP_URL') ?: 'http://localhost:8000',
        'timezone'    => 'Asia/Karachi',
        'debug'       => (getenv('APP_DEBUG') ?: 'false') === 'true',
        'attendanceThreshold' => 70.0,
    ],

    'database' => [
        'dsn'       => getenv('MONGO_URI') ?: 'mongodb://127.0.0.1:27017',
        'name'      => getenv('MONGO_DB') ?: 'ptut_lms',
        'options'   => [
            'serverSelectionTimeoutMS' => 3000,
        ],

        /*
         * SQL backend. MongoDB is being retired: it needs a server process and
         * a PECL-built extension, which is a real burden for on-premise
         * university IT.
         *
         *   sqlite  Default. One file, nothing to administer, WAL enabled.
         *           Right for a single-server department deployment.
         *   pgsql   For deployments that outgrow SQLite's single-writer model
         *           (a large cohort submitting a quiz in the same minute).
         *
         * Switching between them is a .env change; no code depends on either.
         */
        'driver' => getenv('DB_DRIVER') ?: 'sqlite',

        'sqlite' => [
            'path' => getenv('DB_SQLITE_PATH') ?: STORAGE_PATH . '/database/ptut.sqlite',
        ],

        'pgsql' => [
            'host'     => getenv('DB_HOST') ?: '127.0.0.1',
            'port'     => (int) (getenv('DB_PORT') ?: 5432),
            'database' => getenv('DB_NAME') ?: 'ptut_lms',
            'username' => getenv('DB_USER') ?: 'ptut',
            'password' => getenv('DB_PASS') ?: '',
        ],
    ],

    'session' => [
        'name'    => 'ptut_sess',
        'lifetime'=> 60 * 60 * 8,          // 8 hours
        'path'    => STORAGE_PATH . '/sessions',
        'cookie'  => [
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => false,
        ],
    ],

    'security' => [
        'passwordCost' => 12,
        'resetTokenTtl'=> 60 * 30,          // 30 minutes
        'maxLoginAttempts' => 5,
        'lockoutMinutes'   => 15,
        'csrf' => true,
    ],

    'upload' => [
        'dir'     => STORAGE_PATH . '/uploads',
        'maxSize' => 10 * 1024 * 1024,      // 10 MB
        'allowed' => [
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            // Presentations. The brief calls for indexing PPTs, and lecture
            // slides are the most common upload of all, but these MIME types
            // were missing from the allow-list so every .pptx was rejected.
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'application/vnd.oasis.opendocument.presentation' => 'odp',
            'text/plain' => 'txt',
            'text/markdown' => 'md',
            'text/csv' => 'csv',
            'text/html' => 'html',
            'application/zip' => 'zip',
            'application/vnd.rar' => 'rar',
            'application/vnd.oasis.opendocument.text' => 'odt',
            'application/octet-stream' => 'bin',
        ],
    ],

    'mail' => [
        'defaultTransport' => getenv('MAIL_TRANSPORT') ?: 'log',   // 'log' | 'smtp'
        'fromAddress'      => getenv('MAIL_FROM') ?: 'no-reply@ptut.edu.pk',
        'fromName'         => 'PTUT LMS',
        'smtp' => [
            'host'     => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
            'port'     => (int)(getenv('SMTP_PORT') ?: 587),
            'username' => getenv('SMTP_USER') ?: '',
            'password' => getenv('SMTP_PASS') ?: '',
            'secure'   => getenv('SMTP_SECURE') ?: 'tls',          // '' | 'tls' | 'ssl'
        ],
    ],

    'ai' => [
        /*
         * Legacy flat keys. Still read by the original AIService; kept so
         * existing .env files and installs keep working unchanged. New code
         * should go through App\Services\AI\AI instead.
         */
        'engine' => getenv('AI_ENGINE') ?: 'local',   // 'local' | 'external'
        'apiKey' => getenv('AI_API_KEY') ?: '',
        'apiUrl' => getenv('AI_API_URL') ?: '',
        'model'  => getenv('AI_MODEL') ?: 'grok-1',

        /*
         * Text generation. Any OpenAI-compatible endpoint works, so moving
         * from cloud Groq to an on-premise Ollama or vLLM box is a .env edit:
         *
         *   Groq    AI_CHAT_BASE_URL=https://api.groq.com/openai/v1
         *           AI_CHAT_MODEL=llama-3.1-8b-instant
         *   Ollama  AI_CHAT_BASE_URL=http://127.0.0.1:11434/v1
         *           AI_CHAT_MODEL=llama3.1:8b            (no API key needed)
         *   vLLM    AI_CHAT_BASE_URL=http://127.0.0.1:8000/v1
         *
         * Falls back to the legacy AI_API_* values when the new keys are unset.
         */
        'chat' => [
            'label'   => getenv('AI_CHAT_LABEL') ?: 'groq',
            'baseUrl' => getenv('AI_CHAT_BASE_URL') ?: (getenv('AI_API_URL') ?: ''),
            'apiKey'  => getenv('AI_CHAT_API_KEY') ?: (getenv('AI_API_KEY') ?: ''),
            'model'   => getenv('AI_CHAT_MODEL') ?: (getenv('AI_MODEL') ?: 'llama-3.1-8b-instant'),
            'timeout' => (int) (getenv('AI_CHAT_TIMEOUT') ?: 30),
        ],

        /*
         * Embeddings for the RAG pipeline. Disabled by default.
         *
         * Groq serves chat models only — it has no /embeddings route, so this
         * CANNOT point at the Groq base URL. Until a provider is configured,
         * retrieval runs in lexical mode (weaker on paraphrased questions).
         *
         *   Ollama  AI_EMBED_BASE_URL=http://127.0.0.1:11434/v1
         *           AI_EMBED_MODEL=bge-m3                   AI_EMBED_DIMENSIONS=1024
         *   OpenAI  AI_EMBED_BASE_URL=https://api.openai.com/v1
         *           AI_EMBED_MODEL=text-embedding-3-small   AI_EMBED_DIMENSIONS=1536
         */
        'embeddings' => [
            // Set to 'openai-compat' once an embedding key is present.
            // Mistral: baseUrl https://api.mistral.ai/v1, model mistral-embed,
            // 1024 dimensions — which is what the pgvector column is sized to.
            'provider'   => getenv('AI_EMBED_PROVIDER') ?: (getenv('MISTRAL_API_KEY') ? 'openai-compat' : 'none'),
            'label'      => getenv('AI_EMBED_LABEL') ?: 'embeddings',
            'baseUrl'    => getenv('AI_EMBED_BASE_URL') ?: (getenv('MISTRAL_API_KEY') ? 'https://api.mistral.ai/v1' : ''),
            'apiKey'     => getenv('AI_EMBED_API_KEY') ?: (getenv('MISTRAL_API_KEY') ?: ''),
            'model'      => getenv('AI_EMBED_MODEL') ?: (getenv('MISTRAL_API_KEY') ? 'mistral-embed' : ''),
            'dimensions' => (int) (getenv('AI_EMBED_DIMENSIONS') ?: 1024),
            'batchSize'  => (int) (getenv('AI_EMBED_BATCH_SIZE') ?: 64),
            'timeout'    => (int) (getenv('AI_EMBED_TIMEOUT') ?: 60),
        ],

        /*
         * Fallback chat provider.
         *
         * Groq is faster per token; Mistral's free tier allows far more
         * throughput. Groq's 6000 tokens/minute is the binding limit in
         * practice — a batch pre-grade of thirty essays trips it in seconds —
         * so Mistral catches the overflow. Fail-over happens only on 429,
         * 5xx and network errors; a 400 or 401 is raised as-is, because it
         * would fail identically on the second provider and silently masking
         * a misconfigured primary is worse than a visible error.
         *
         * Mistral's chat and embeddings endpoints are OpenAI-compatible, so
         * the same provider class serves both vendors.
         */
        'fallback' => [
            'label'   => getenv('AI_FALLBACK_LABEL') ?: 'mistral',
            'baseUrl' => getenv('AI_FALLBACK_BASE_URL') ?: 'https://api.mistral.ai/v1',
            'apiKey'  => getenv('AI_FALLBACK_API_KEY') ?: (getenv('MISTRAL_API_KEY') ?: ''),
            'model'   => getenv('AI_FALLBACK_MODEL') ?: 'mistral-small-latest',
            'timeout' => (int) (getenv('AI_FALLBACK_TIMEOUT') ?: 45),
        ],

        /*
         * OCR for scanned documents.
         *
         * pdftotext only reads PDFs that carry a text layer; a photographed
         * handout yields nothing. Mistral OCR handles those, which is the
         * difference between a scanned chapter being searchable by students
         * and being invisible to the subject chatbot.
         *
         * This endpoint is NOT OpenAI-compatible — see App\Services\AI\MistralOcr.
         */
        'ocr' => [
            'enabled' => (getenv('AI_OCR_ENABLED') ?: 'true') !== 'false',
            'baseUrl' => getenv('AI_OCR_BASE_URL') ?: 'https://api.mistral.ai/v1',
            'apiKey'  => getenv('AI_OCR_API_KEY') ?: (getenv('MISTRAL_API_KEY') ?: ''),
            'model'   => getenv('AI_OCR_MODEL') ?: 'mistral-ocr-latest',
        ],

        /*
         * RAG retrieval tuning. Chunk size follows RULE.MD (512 / 50 overlap).
         */
        'rag' => [
            'chunkTokens'  => (int) (getenv('RAG_CHUNK_TOKENS') ?: 512),
            'chunkOverlap' => (int) (getenv('RAG_CHUNK_OVERLAP') ?: 50),
            'topK'         => (int) (getenv('RAG_TOP_K') ?: 6),
            // 'auto' uses vectors when embeddings AND pgvector are both
            // available, hybrid-fuses them with BM25, and falls back to
            // lexical alone otherwise. Force with 'lexical' or 'vector'.
            'mode'         => getenv('RAG_MODE') ?: 'auto',
            'minScore'     => (float) (getenv('RAG_MIN_SCORE') ?: 0.15),
        ],
    ],

    'cors' => [
        'enabled' => false,
        'origins' => [],
    ],
];
