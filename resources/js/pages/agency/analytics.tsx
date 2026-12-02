import { Head, router } from '@inertiajs/react';

import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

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
    return value === null ? 'Unavailable' : value.toLocaleString();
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
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Agency Analytics
                    </h1>
                    <select
                        value={selectedClientId}
                        onChange={(e) =>
                            router.get(
                                '/agency/analytics',
                                { client_id: e.target.value },
                                { preserveState: true },
                            )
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
                </div>

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-5">
                    {[
                        ['Published posts', summary.published_count],
                        ['Impressions', fmt(summary.impressions)],
                        ['Likes', fmt(summary.likes)],
                        ['Comments', fmt(summary.comments)],
                        ['Shares', fmt(summary.shares)],
                    ].map(([label, value]) => (
                        <Card key={String(label)}>
                            <CardContent className="pt-4">
                                <p className="text-xs text-muted-foreground">
                                    {label}
                                </p>
                                <p className="mt-1 text-xl font-semibold tabular-nums">
                                    {value}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Client performance comparison
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="py-2 pr-4">Client</th>
                                        <th className="py-2 pr-4">Published</th>
                                        <th className="py-2 pr-4">Impressions</th>
                                        <th className="py-2 pr-4">Likes</th>
                                        <th className="py-2">Comments</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {clientComparison.map((row) => (
                                        <tr key={row.id}>
                                            <td className="py-2.5 pr-4 font-medium">
                                                {row.name}
                                            </td>
                                            <td className="py-2.5 pr-4 tabular-nums">
                                                {row.published_count}
                                            </td>
                                            <td className="py-2.5 pr-4 tabular-nums">
                                                {fmt(row.impressions)}
                                            </td>
                                            <td className="py-2.5 pr-4 tabular-nums">
                                                {fmt(row.likes)}
                                            </td>
                                            <td className="py-2.5 tabular-nums">
                                                {fmt(row.comments)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
