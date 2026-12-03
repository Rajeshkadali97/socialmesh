import { Head, Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { StatStrip } from '@/components/agency/stat-strip';
import { FilterTabs } from '@/components/common/filter-tabs';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    attentionReasons,
    type ClientFilter,
    type ClientHealth,
    type ClientOverviewRow,
    countByHealth,
    filterClients,
    formatNextPost,
    HEALTH_LABEL,
} from '@/lib/clients/overview';
import { switchWorkspace } from '@/lib/workspaces/switch-workspace';

type Props = {
    clients: ClientOverviewRow[];
};

const HEALTH_BADGE: Record<
    ClientHealth,
    'destructive' | 'warning' | 'success' | 'secondary'
> = {
    attention: 'destructive',
    empty: 'warning',
    no_accounts: 'secondary',
    ok: 'success',
};

function initials(name: string): string {
    return (
        name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((word) => word[0]?.toUpperCase())
            .join('') || '?'
    );
}

export default function ClientsIndex({ clients }: Props) {
    const [filter, setFilter] = useState<ClientFilter>('all');
    const [search, setSearch] = useState('');
    const [viewMode, setViewMode] = useState<'grid' | 'list'>('grid');
    const [openingId, setOpeningId] = useState<string | null>(null);

    const counts = countByHealth(clients);
    const visible = useMemo(() => {
        const byHealth = filterClients(clients, filter);
        const q = search.trim().toLowerCase();
        if (!q) return byHealth;
        return byHealth.filter((c) => c.name.toLowerCase().includes(q));
    }, [clients, filter, search]);

    const openWorkspace = (id: string) => {
        setOpeningId(id);
        switchWorkspace(id);
    };

    return (
        <>
            <Head title="Clients" />

            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow="Agency CRM"
                    title="Clients"
                    description="Every client workspace you manage, with health, connected channels, and quick switching."
                    actions={
                        <Button size="sm" render={<Link href="/clients/create" />}>
                            Onboard client
                        </Button>
                    }
                />

                <StatStrip
                    items={[
                        { label: 'Total clients', value: clients.length },
                        {
                            label: 'Needs attention',
                            value: counts.attention,
                            tone: counts.attention > 0 ? 'danger' : 'default',
                        },
                        {
                            label: 'Empty queue',
                            value: counts.empty,
                            tone: counts.empty > 0 ? 'warning' : 'default',
                        },
                        { label: 'Healthy', value: counts.ok, tone: 'success' },
                    ]}
                />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <FilterTabs
                        value={filter}
                        onChange={(value) => setFilter(value as ClientFilter)}
                        tabs={[
                            { value: 'all', label: 'All', count: clients.length },
                            { value: 'attention', label: 'Needs attention', count: counts.attention },
                            { value: 'empty', label: 'Empty queue', count: counts.empty },
                            { value: 'no_accounts', label: 'No channels', count: counts.no_accounts },
                            { value: 'ok', label: 'Healthy', count: counts.ok },
                        ]}
                    />
                    <div className="flex items-center gap-2">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search clients..."
                            className="h-8 w-44 text-xs"
                        />
                        <div className="flex rounded-md border border-border/70 p-0.5 text-xs">
                            {(['grid', 'list'] as const).map((mode) => (
                                <button
                                    key={mode}
                                    type="button"
                                    onClick={() => setViewMode(mode)}
                                    className={`rounded px-2.5 py-1 capitalize transition-colors ${
                                        viewMode === mode
                                            ? 'bg-secondary font-medium text-foreground'
                                            : 'text-muted-foreground hover:text-foreground'
                                    }`}
                                >
                                    {mode}
                                </button>
                            ))}
                        </div>
                    </div>
                </div>

                {visible.length === 0 ? (
                    <div className="rounded-xl border border-border/80 bg-card px-6 py-12 text-center">
                        <p className="text-sm font-medium">No clients match this view</p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Try another filter or onboard a new client workspace.
                        </p>
                    </div>
                ) : viewMode === 'grid' ? (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {visible.map((client) => {
                            const reasons = attentionReasons(client);
                            const next = formatNextPost(client);
                            return (
                                <div
                                    key={client.id}
                                    className="flex flex-col justify-between rounded-xl border border-border/80 bg-card p-4 transition-colors hover:border-border"
                                >
                                    <div className="space-y-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="flex min-w-0 items-center gap-2.5">
                                                <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-semibold text-primary">
                                                    {initials(client.name)}
                                                </div>
                                                <div className="min-w-0">
                                                    <Link
                                                        href={`/clients/${client.id}`}
                                                        className="block truncate text-sm font-semibold hover:underline"
                                                    >
                                                        {client.name}
                                                    </Link>
                                                    <p className="text-xs text-muted-foreground">
                                                        {client.accounts.total} channels · {client.posts.scheduled} scheduled
                                                    </p>
                                                </div>
                                            </div>
                                            <Badge variant={HEALTH_BADGE[client.health]} className="shrink-0">
                                                {HEALTH_LABEL[client.health]}
                                            </Badge>
                                        </div>

                                        {reasons.length > 0 ? (
                                            <p className="text-xs text-destructive">
                                                {reasons.join(' · ')}
                                            </p>
                                        ) : (
                                            <p className="text-xs text-muted-foreground">
                                                Next post: {next ?? 'None scheduled'}
                                            </p>
                                        )}
                                    </div>

                                    <div className="mt-4 flex items-center justify-end gap-2 border-t border-border/60 pt-3">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            render={<Link href={`/clients/${client.id}`} />}
                                        >
                                            Command centre
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={openingId === client.id}
                                            onClick={() => openWorkspace(client.id)}
                                        >
                                            {openingId === client.id ? 'Opening...' : 'Switch'}
                                        </Button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="overflow-hidden rounded-xl border border-border/80 bg-card">
                        <ul className="divide-y divide-border/60">
                            {visible.map((client) => {
                                const reasons = attentionReasons(client);
                                const next = formatNextPost(client);
                                return (
                                    <li
                                        key={client.id}
                                        className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm hover:bg-muted/30"
                                    >
                                        <div className="flex min-w-0 items-center gap-3">
                                            <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-semibold text-primary">
                                                {initials(client.name)}
                                            </div>
                                            <div className="min-w-0">
                                                <Link
                                                    href={`/clients/${client.id}`}
                                                    className="font-medium hover:underline"
                                                >
                                                    {client.name}
                                                </Link>
                                                <p className="text-xs text-muted-foreground">
                                                    {client.accounts.total} channels · {client.posts.scheduled} scheduled · {reasons.length > 0 ? reasons.join(' · ') : `Next: ${next ?? 'None'}`}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={HEALTH_BADGE[client.health]}>
                                                {HEALTH_LABEL[client.health]}
                                            </Badge>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                render={<Link href={`/clients/${client.id}`} />}
                                            >
                                                Manage
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                disabled={openingId === client.id}
                                                onClick={() => openWorkspace(client.id)}
                                            >
                                                Switch
                                            </Button>
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    </div>
                )}
            </div>
        </>
    );
}
