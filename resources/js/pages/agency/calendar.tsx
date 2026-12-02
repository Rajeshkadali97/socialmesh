import { Head, Link, router } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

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
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Agency Content Calendar
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        <select
                            value={filters.client_id}
                            onChange={(e) =>
                                updateFilter('client_id', e.target.value)
                            }
                            className="h-9 rounded-md border bg-background px-3 text-sm"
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
                            className="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="">All statuses</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                            <option value="failed">Failed</option>
                        </select>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Scheduled & published content ({posts.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {posts.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No matching posts found.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {posts.map((post) => (
                                    <li
                                        key={post.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center gap-2">
                                                <Badge variant="outline">
                                                    {post.client_name}
                                                </Badge>
                                                {post.campaign_name && (
                                                    <Badge variant="secondary">
                                                        {post.campaign_name}
                                                    </Badge>
                                                )}
                                                <span className="text-xs text-muted-foreground">
                                                    {post.platforms.join(', ')}
                                                </span>
                                            </div>
                                            <Link
                                                href={`/posts/${post.id}`}
                                                className="mt-1 block truncate font-medium hover:underline"
                                            >
                                                {post.excerpt || 'Untitled post'}
                                            </Link>
                                        </div>
                                        <Badge variant="secondary">
                                            {post.status}
                                        </Badge>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
