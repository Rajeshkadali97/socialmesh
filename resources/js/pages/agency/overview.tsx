import { Head, Link } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Props = {
    portfolio: {
        active_clients: number;
        connected_accounts: number;
        published_this_month: number;
        scheduled_posts: number;
        failed_posts: number;
        active_campaigns: number;
    };
    clients: Array<{
        id: string;
        name: string;
        status: string;
        platforms: string[];
        needs_attention_accounts: number;
        published_count: number;
        scheduled_count: number;
        failed_count: number;
    }>;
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

export default function AgencyOverview({
    portfolio,
    clients,
    attention,
}: Props) {
    return (
        <>
            <Head title="Agency Overview" />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Agency Overview
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Portfolio operations across all Ebin Tech clients.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" render={<Link href="/agency/calendar" />}>
                            Agency Calendar
                        </Button>
                        <Button variant="outline" render={<Link href="/agency/analytics" />}>
                            Agency Analytics
                        </Button>
                        <Button render={<Link href="/clients/create" />}>
                            Onboard client
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    {[
                        ['Active clients', portfolio.active_clients],
                        ['Connected accounts', portfolio.connected_accounts],
                        ['Published (month)', portfolio.published_this_month],
                        ['Scheduled', portfolio.scheduled_posts],
                        ['Failed jobs', portfolio.failed_posts],
                        ['Active campaigns', portfolio.active_campaigns],
                    ].map(([label, value]) => (
                        <Card key={String(label)}>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-1 text-2xl font-semibold tabular-nums">
                                    {value}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Client portfolio ({clients.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {clients.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No client workspaces onboarded yet.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b text-left text-xs text-muted-foreground">
                                            <th className="py-2 pr-4">Client</th>
                                            <th className="py-2 pr-4">Status</th>
                                            <th className="py-2 pr-4">Platforms</th>
                                            <th className="py-2 pr-4">Published</th>
                                            <th className="py-2 pr-4">Scheduled</th>
                                            <th className="py-2">Failed</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {clients.map((c) => (
                                            <tr key={c.id}>
                                                <td className="py-2.5 pr-4 font-medium">
                                                    <Link
                                                        href={`/clients/${c.id}`}
                                                        className="hover:underline"
                                                    >
                                                        {c.name}
                                                    </Link>
                                                </td>
                                                <td className="py-2.5 pr-4">
                                                    <Badge variant="secondary">
                                                        {c.status}
                                                    </Badge>
                                                </td>
                                                <td className="py-2.5 pr-4 text-muted-foreground">
                                                    {c.platforms.join(', ') || 'None'}
                                                </td>
                                                <td className="py-2.5 pr-4 tabular-nums">
                                                    {c.published_count}
                                                </td>
                                                <td className="py-2.5 pr-4 tabular-nums">
                                                    {c.scheduled_count}
                                                </td>
                                                <td className="py-2.5 tabular-nums">
                                                    {c.failed_count}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {(attention.failed_posts.length > 0 ||
                    attention.disconnected_accounts.length > 0) && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Attention required
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {attention.disconnected_accounts.map((acc) => (
                                <div
                                    key={acc.id}
                                    className="flex items-center justify-between rounded-md border px-3 py-2"
                                >
                                    <span>
                                        <strong>{acc.client_name}</strong> —{' '}
                                        {acc.platform} ({acc.display_name})
                                    </span>
                                    <Badge variant="destructive">
                                        Needs attention
                                    </Badge>
                                </div>
                            ))}
                            {attention.failed_posts.map((post) => (
                                <div
                                    key={post.id}
                                    className="flex items-center justify-between rounded-md border px-3 py-2"
                                >
                                    <span>
                                        <strong>{post.client_name}</strong> —{' '}
                                        {post.excerpt || 'Untitled post'}
                                    </span>
                                    <Badge variant="destructive">Failed</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
