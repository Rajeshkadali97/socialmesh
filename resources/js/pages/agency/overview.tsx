import { Head, Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { StatStrip } from '@/components/agency/stat-strip';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type ClientRow = {
    id: string;
    name: string;
    status: string;
    platforms: string[];
    needs_attention_accounts: number;
    published_count: number;
    scheduled_count: number;
    failed_count: number;
};

type Props = {
    portfolio: {
        active_clients: number;
        connected_accounts: number;
        published_this_month: number;
        scheduled_posts: number;
        failed_posts: number;
        active_campaigns: number;
    };
    clients: ClientRow[];
    attention: {
        failed_posts: Array<{
            id: string;
            client_name: string | null;
            excerpt: string;
        }>;
        disconnected_accounts: Array<{
            id: string;
            client_name: string | null;
            platform: string;
            display_name: string;
        }>;
    };
};

function initials(name: string): string {
    return (
        name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((w) => w[0]?.toUpperCase())
            .join('') || '?'
    );
}

export default function AgencyOverview({
    portfolio,
    clients,
    attention,
}: Props) {
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'paused' | 'archived'>('all');

    const filteredClients = useMemo(() => {
        const q = search.trim().toLowerCase();
        return clients.filter((c) => {
            if (statusFilter !== 'all' && c.status !== statusFilter) {
                return false;
            }
            if (q && !c.name.toLowerCase().includes(q)) {
                return false;
            }
            return true;
        });
    }, [clients, search, statusFilter]);

    const totalAttention =
        attention.failed_posts.length + attention.disconnected_accounts.length;

    return (
        <>
            <Head title="Agency Overview" />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow="Ebin Tech · Agency Command Centre"
                    title="Agency Overview"
                    description="Live operational status across all managed client workspaces."
                    actions={
                        <>
                            <Button variant="outline" size="sm" render={<Link href="/agency/calendar" />}>
                                Calendar
                            </Button>
                            <Button variant="outline" size="sm" render={<Link href="/agency/analytics" />}>
                                Analytics
                            </Button>
                            <Button size="sm" render={<Link href="/clients/create" />}>
                                Onboard client
                            </Button>
                        </>
                    }
                />

                <StatStrip
                    items={[
                        { label: 'Active clients', value: portfolio.active_clients },
                        { label: 'Connected channels', value: portfolio.connected_accounts },
                        { label: 'Published (month)', value: portfolio.published_this_month },
                        { label: 'Scheduled', value: portfolio.scheduled_posts },
                        {
                            label: 'Failed jobs',
                            value: portfolio.failed_posts,
                            tone: portfolio.failed_posts > 0 ? 'danger' : 'default',
                        },
                        { label: 'Active campaigns', value: portfolio.active_campaigns },
                    ]}
                />

                {totalAttention > 0 && (
                    <section className="rounded-xl border border-destructive/30 bg-destructive/5 p-4">
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-sm font-semibold text-destructive">
                                Attention required ({totalAttention})
                            </h2>
                            <span className="text-xs text-muted-foreground">
                                Resolve before next scheduled publish
                            </span>
                        </div>
                        <div className="space-y-2 text-sm">
                            {attention.disconnected_accounts.map((acc) => (
                                <div
                                    key={acc.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border/70 bg-card px-3.5 py-2"
                                >
                                    <span className="truncate">
                                        <strong className="font-medium">{acc.client_name}</strong>
                                        <span className="mx-1.5 text-muted-foreground">·</span>
                                        {acc.platform} ({acc.display_name})
                                    </span>
                                    <Badge variant="destructive">Needs attention</Badge>
                                </div>
                            ))}
                            {attention.failed_posts.map((post) => (
                                <div
                                    key={post.id}
                                    className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border/70 bg-card px-3.5 py-2"
                                >
                                    <Link
                                        href={`/posts/${post.id}`}
                                        className="truncate hover:underline"
                                    >
                                        <strong className="font-medium">{post.client_name}</strong>
                                        <span className="mx-1.5 text-muted-foreground">·</span>
                                        {post.excerpt || 'Untitled post'}
                                    </Link>
                                    <Badge variant="destructive">Failed</Badge>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 px-4 py-3">
                        <div>
                            <h2 className="text-sm font-semibold">
                                Client portfolio
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                {filteredClients.length} of {clients.length} client workspaces
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search clients..."
                                className="h-8 w-48 text-xs"
                            />
                            <div className="flex rounded-md border border-border/70 p-0.5 text-xs">
                                {(['all', 'active', 'paused', 'archived'] as const).map((st) => (
                                    <button
                                        key={st}
                                        type="button"
                                        onClick={() => setStatusFilter(st)}
                                        className={`rounded px-2 py-1 capitalize transition-colors ${
                                            statusFilter === st
                                                ? 'bg-secondary font-medium text-foreground'
                                                : 'text-muted-foreground hover:text-foreground'
                                        }`}
                                    >
                                        {st}
                                    </button>
                                ))}
                            </div>
                        </div>
                    </div>

                    {filteredClients.length === 0 ? (
                        <div className="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center">
                            <p className="text-sm font-medium">
                                {clients.length === 0
                                    ? 'No client workspaces onboarded yet'
                                    : 'No clients match your filter'}
                            </p>
                            <p className="max-w-sm text-xs text-muted-foreground">
                                {clients.length === 0
                                    ? 'Create your first client workspace to isolate social accounts, campaigns, and content.'
                                    : 'Try clearing the search query or switching status filter.'}
                            </p>
                            {clients.length === 0 && (
                                <Button size="sm" className="mt-2" render={<Link href="/clients/create" />}>
                                    Onboard first client
                                </Button>
                            )}
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border/70 bg-muted/30 text-left text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                        <th className="px-4 py-2.5">Client</th>
                                        <th className="px-4 py-2.5">Status</th>
                                        <th className="px-4 py-2.5">Channels</th>
                                        <th className="px-4 py-2.5 text-right">Published</th>
                                        <th className="px-4 py-2.5 text-right">Scheduled</th>
                                        <th className="px-4 py-2.5 text-right">Failed</th>
                                        <th className="px-4 py-2.5 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border/60">
                                    {filteredClients.map((c) => (
                                        <tr
                                            key={c.id}
                                            className="transition-colors hover:bg-muted/30"
                                        >
                                            <td className="px-4 py-3">
                                                <div className="flex items-center gap-2.5">
                                                    <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-semibold text-primary">
                                                        {initials(c.name)}
                                                    </div>
                                                    <Link
                                                        href={`/clients/${c.id}`}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {c.name}
                                                    </Link>
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Badge variant="secondary" className="capitalize">
                                                    {c.status}
                                                </Badge>
                                            </td>
                                            <td className="px-4 py-3">
                                                {c.platforms.length === 0 ? (
                                                    <span className="text-xs text-muted-foreground">
                                                        No channels
                                                    </span>
                                                ) : (
                                                    <div className="flex flex-wrap gap-1">
                                                        {c.platforms.map((p) => (
                                                            <Badge
                                                                key={p}
                                                                variant="outline"
                                                                className="text-[11px] capitalize"
                                                            >
                                                                {p}
                                                            </Badge>
                                                        ))}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {c.published_count}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {c.scheduled_count}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                <span
                                                    className={
                                                        c.failed_count > 0
                                                            ? 'font-medium text-destructive'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {c.failed_count}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    render={<Link href={`/clients/${c.id}`} />}
                                                >
                                                    Manage
                                                </Button>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
