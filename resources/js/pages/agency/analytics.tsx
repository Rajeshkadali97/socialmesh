import { Head, router } from '@inertiajs/react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { StatStrip } from '@/components/agency/stat-strip';

type Props = {
    summary: {
        published_count: number;
        impressions: number | null;
        likes: number | null;
        comments: number | null;
        shares: number | null;
    };
    clientComparison: Array<{
        id: string;
        name: string;
        published_count: number;
        impressions: number | null;
        likes: number | null;
        comments: number | null;
    }>;
    clients: Array<{ id: string; name: string }>;
    selectedClientId: string;
};

function fmt(value: number | null): string {
    return value === null ? '—' : value.toLocaleString();
}

export default function AgencyAnalytics({
    summary,
    clientComparison,
    clients,
    selectedClientId,
}: Props) {
    return (
        <>
            <Head title="Agency Analytics" />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow="Performance & Reporting"
                    title="Agency Analytics"
                    description="Aggregated metrics from stored platform snapshots. Em-dash (—) indicates no captured metrics yet."
                    actions={
                        <select
                            value={selectedClientId}
                            onChange={(e) =>
                                router.get(
                                    '/agency/analytics',
                                    { client_id: e.target.value },
                                    { preserveState: true },
                                )
                            }
                            className="h-9 rounded-md border border-border bg-card px-3 text-xs"
                        >
                            <option value="">All clients</option>
                            {clients.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.name}
                                </option>
                            ))}
                        </select>
                    }
                />

                <StatStrip
                    items={[
                        { label: 'Published posts', value: summary.published_count },
                        { label: 'Impressions', value: fmt(summary.impressions) },
                        { label: 'Likes', value: fmt(summary.likes) },
                        { label: 'Comments', value: fmt(summary.comments) },
                        { label: 'Reposts / Shares', value: fmt(summary.shares) },
                    ]}
                />

                <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                    <div className="border-b border-border/70 px-4 py-3">
                        <h2 className="text-sm font-semibold">
                            Client performance comparison
                        </h2>
                    </div>

                    {clientComparison.length === 0 ? (
                        <div className="px-6 py-12 text-center">
                            <p className="text-sm font-medium">No client workspaces yet</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Onboard clients and publish posts to compare performance here.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-border/70 bg-muted/30 text-left text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                                        <th className="px-4 py-2.5">Client</th>
                                        <th className="px-4 py-2.5 text-right">Published</th>
                                        <th className="px-4 py-2.5 text-right">Impressions</th>
                                        <th className="px-4 py-2.5 text-right">Likes</th>
                                        <th className="px-4 py-2.5 text-right">Comments</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border/60">
                                    {clientComparison.map((row) => (
                                        <tr key={row.id} className="transition-colors hover:bg-muted/30">
                                            <td className="px-4 py-3 font-medium">
                                                {row.name}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {row.published_count}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {fmt(row.impressions)}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {fmt(row.likes)}
                                            </td>
                                            <td className="px-4 py-3 text-right tabular-nums">
                                                {fmt(row.comments)}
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
