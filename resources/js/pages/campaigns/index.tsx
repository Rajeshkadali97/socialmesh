import { Head, Link, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { StatStrip } from '@/components/agency/stat-strip';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type CampaignItem = {
    id: string;
    client_name: string | null;
    name: string;
    objective: string | null;
    status: string;
    posts_count: number;
};

type Props = {
    campaigns: CampaignItem[];
};

export default function CampaignsIndex({ campaigns }: Props) {
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'paused' | 'completed' | 'archived'>('all');
    const [search, setSearch] = useState('');
    const { data, setData, post, processing, reset } = useForm({
        name: '',
        objective: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/campaigns', { onSuccess: () => reset() });
    };

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        return campaigns.filter((c) => {
            if (statusFilter !== 'all' && c.status !== statusFilter) return false;
            if (
                q &&
                !c.name.toLowerCase().includes(q) &&
                !(c.client_name ?? '').toLowerCase().includes(q)
            ) {
                return false;
            }
            return true;
        });
    }, [campaigns, statusFilter, search]);

    const activeCount = campaigns.filter((c) => c.status === 'active').length;
    const totalPosts = campaigns.reduce((sum, c) => sum + c.posts_count, 0);

    return (
        <>
            <Head title="Campaigns" />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow="Content Operations"
                    title="Campaigns"
                    description="Plan, organize, and track multi-post client campaigns."
                />

                <StatStrip
                    items={[
                        { label: 'Total campaigns', value: campaigns.length },
                        { label: 'Active', value: activeCount, tone: 'success' },
                        { label: 'Linked posts', value: totalPosts },
                    ]}
                />

                <form
                    onSubmit={submit}
                    className="flex flex-wrap items-center gap-2 rounded-xl border border-border/80 bg-card p-3"
                >
                    <Input
                        placeholder="New campaign name..."
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className="h-9 min-w-[200px] flex-1"
                        required
                    />
                    <Input
                        placeholder="Objective (optional)"
                        value={data.objective}
                        onChange={(e) => setData('objective', e.target.value)}
                        className="h-9 min-w-[200px] flex-1"
                    />
                    <Button type="submit" size="sm" disabled={processing}>
                        {processing ? 'Creating...' : 'Create campaign'}
                    </Button>
                </form>

                <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border/70 px-4 py-3">
                        <h2 className="text-sm font-semibold">
                            All campaigns ({filtered.length})
                        </h2>
                        <div className="flex flex-wrap items-center gap-2">
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search campaigns..."
                                className="h-8 w-44 text-xs"
                            />
                            <div className="flex rounded-md border border-border/70 p-0.5 text-xs">
                                {(['all', 'active', 'paused', 'completed', 'archived'] as const).map((st) => (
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

                    {filtered.length === 0 ? (
                        <div className="px-6 py-12 text-center">
                            <p className="text-sm font-medium">No campaigns found</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Create a campaign above to group client posts and track execution.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border/70 bg-muted/30 text-left text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                        <th className="px-4 py-2.5">Campaign</th>
                                        <th className="px-4 py-2.5">Client</th>
                                        <th className="px-4 py-2.5">Objective</th>
                                        <th className="px-4 py-2.5 text-right">Posts</th>
                                        <th className="px-4 py-2.5 text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border/60">
                                    {filtered.map((c) => (
                                        <tr key={c.id} className="transition-colors hover:bg-muted/30">
                                            <td className="px-4 py-3 font-medium">
                                                <Link
                                                    href={`/campaigns/${c.id}`}
                                                    className="hover:underline"
                                                >
                                                    {c.name}
                                                </Link>
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {c.client_name ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-muted-foreground">
                                                {c.objective || '—'}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {c.posts_count}
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                <Badge variant="secondary" className="capitalize">
                                                    {c.status}
                                                </Badge>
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
