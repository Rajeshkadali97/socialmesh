import { Head, Link, router } from '@inertiajs/react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { Badge } from '@/components/ui/badge';

type Props = {
    posts: Array<{
        id: string;
        client_id: string;
        client_name: string | null;
        campaign_name: string | null;
        excerpt: string;
        status: string;
        scheduled_at: string | null;
        platforms: string[];
    }>;
    clients: Array<{ id: string; name: string }>;
    filters: {
        client_id: string;
        status: string;
        platform: string;
    };
};

export default function AgencyCalendar({ posts, clients, filters }: Props) {
    const updateFilter = (key: string, value: string) => {
        router.get(
            '/agency/calendar',
            { ...filters, [key]: value },
            { preserveState: true },
        );
    };

    return (
        <>
            <Head title="Agency Content Calendar" />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow="Agency Operations"
                    title="Agency Content Calendar"
                    description="Unified scheduled and published content across authorized client workspaces."
                    actions={
                        <>
                            <select
                                value={filters.client_id}
                                onChange={(e) =>
                                    updateFilter('client_id', e.target.value)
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
                            <select
                                value={filters.status}
                                onChange={(e) =>
                                    updateFilter('status', e.target.value)
                                }
                                className="h-9 rounded-md border border-border bg-card px-3 text-xs"
                            >
                                <option value="">All statuses</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                                <option value="failed">Failed</option>
                            </select>
                        </>
                    }
                />

                <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                    <div className="border-b border-border/70 px-4 py-3">
                        <h2 className="text-sm font-semibold">
                            Content timeline ({posts.length})
                        </h2>
                    </div>

                    {posts.length === 0 ? (
                        <div className="px-6 py-12 text-center">
                            <p className="text-sm font-medium">No matching posts</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Adjust client or status filters, or schedule content inside a client workspace.
                            </p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-border/60">
                            {posts.map((post) => (
                                <li
                                    key={post.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm transition-colors hover:bg-muted/30"
                                >
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <Badge variant="outline" className="text-[11px]">
                                                {post.client_name}
                                            </Badge>
                                            {post.campaign_name && (
                                                <Badge variant="secondary" className="text-[11px]">
                                                    {post.campaign_name}
                                                </Badge>
                                            )}
                                            {post.platforms.map((p) => (
                                                <span
                                                    key={p}
                                                    className="text-[11px] text-muted-foreground capitalize"
                                                >
                                                    {p}
                                                </span>
                                            ))}
                                        </div>
                                        <Link
                                            href={`/posts/${post.id}`}
                                            className="block truncate font-medium hover:underline"
                                        >
                                            {post.excerpt || 'Untitled post'}
                                        </Link>
                                    </div>
                                    <Badge variant="secondary" className="capitalize">
                                        {post.status}
                                    </Badge>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
