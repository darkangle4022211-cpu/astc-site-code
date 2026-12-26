-- ============================================================================
-- ASTC backend schema
--
-- Run this once in the Supabase SQL editor (Dashboard → SQL Editor → New query).
-- It is idempotent, so re-running it is safe.
--
-- Row Level Security is ON for every table and NO public policies are created.
-- That is deliberate: the site talks to these tables only through the service
-- role key, which lives in a server-side env var and bypasses RLS. The anon key
-- is never used and never shipped to the browser, so even if someone finds the
-- project URL they get nothing.
-- ============================================================================

-- ---------------------------------------------------------------- courses
create table if not exists public.courses (
  id            text primary key,
  title         text not null,
  tier          text not null check (tier in ('short','micro','nano')),
  tier_label    text not null,
  duration      text not null,
  fee           integer,                 -- null = tiered short-course pricing
  accent        text not null default 'blue',
  topic         text not null default 'General',
  description   text not null default '',
  recognition   text not null default '',
  objectives    jsonb not null default '[]'::jsonb,
  modules       jsonb not null default '[]'::jsonb,
  intake        text not null default '',
  published     boolean not null default false,
  sort_order    integer not null default 0,
  created_at    timestamptz not null default now(),
  updated_at    timestamptz not null default now()
);

-- ------------------------------------------------------------ internships
create table if not exists public.internships (
  id               text primary key,
  title            text not null,
  team             text not null default '',
  type             text not null default 'Paid' check (type in ('Paid','Unpaid')),
  stipend          text not null default '',
  duration         text not null default '',
  mode             text not null default '',
  openings         integer not null default 1,
  deadline         text not null default '',
  summary          text not null default '',
  skills           jsonb not null default '[]'::jsonb,
  responsibilities jsonb not null default '[]'::jsonb,
  published        boolean not null default false,
  sort_order       integer not null default 0,
  created_at       timestamptz not null default now(),
  updated_at       timestamptz not null default now()
);

-- ------------------------------------------------------------ submissions
create table if not exists public.submissions (
  id          uuid primary key default gen_random_uuid(),
  kind        text not null check (kind in ('enrolment','internship')),
  status      text not null default 'new' check (status in ('new','read','archived')),
  name        text not null,
  email       text not null,
  phone       text not null default '',
  target_id   text not null default '',   -- course id or internship id
  target_name text not null default '',
  fee         text not null default '',
  payload     jsonb not null default '{}'::jsonb,  -- everything else the form collected
  created_at  timestamptz not null default now()
);

create index if not exists submissions_created_idx on public.submissions (created_at desc);
create index if not exists submissions_status_idx  on public.submissions (status);
create index if not exists courses_published_idx     on public.courses (published);
create index if not exists internships_published_idx on public.internships (published);

-- ------------------------------------------------------------------- RLS
-- Locked by default. No policies = no access for anon/authenticated roles.
-- The service role bypasses RLS entirely and is the only path the app uses.
alter table public.courses     enable row level security;
alter table public.internships enable row level security;
alter table public.submissions enable row level security;

-- keep updated_at honest
create or replace function public.touch_updated_at()
returns trigger language plpgsql as $$
begin new.updated_at = now(); return new; end $$;

drop trigger if exists courses_touch on public.courses;
create trigger courses_touch before update on public.courses
  for each row execute function public.touch_updated_at();

drop trigger if exists internships_touch on public.internships;
create trigger internships_touch before update on public.internships
  for each row execute function public.touch_updated_at();
