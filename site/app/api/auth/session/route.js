import { json, guard, isAdmin, setupState } from '@/lib/api';

export const runtime = 'nodejs';
export const dynamic = 'force-dynamic';

/** Lets the admin page decide what to render before showing the gate. */
export const GET = guard(async () => json({ admin: await isAdmin(), setup: setupState() }));
