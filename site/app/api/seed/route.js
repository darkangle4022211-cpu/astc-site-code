import { seedIfEmpty } from '@/lib/db';
import { json, requireAdmin } from '@/lib/api';
import seed from '@/content/site-data.json';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

/** One-shot: loads the twelve real programs and the internship offers into a
 *  fresh database. No-ops on tables that already have rows, so pressing it
 *  twice cannot duplicate or clobber anything. */
export const POST = requireAdmin(async () => json({ seeded: await seedIfEmpty(seed) }));
