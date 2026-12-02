import { Head, Link, router } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Props = {
    campaign: {
        id: string;
        name: string;
        objective: string | null;
        description: string | null;
        status: string;
        workspace?: { id: string; name: string } | null;
        posts: Array<{ id: string; base_text: string | null; status: string }>;
    };
};

export default function CampaignShow({ campaign }: Props) {
    return (
        <>
            <Head title={campaign.name} />
            <div className="mx-auto max-w-4xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {campaign.name}
                            </h1>
                            <Badge variant="secondary">{campaign.status}</Badge>
                        </div>
                        {campaign.workspace && (
                            <p className="text-sm text-muted-foreground">
                                Client: {campaign.workspace.name}
                            </p>
                        )}
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            render={<Link href="/campaigns" />}
                        >
                            All campaigns
                        </Button>
                        {campaign.status !== 'archived' && (
                            <Button
                                variant="destructive"
                                onClick={() =>
                                    router.post(`/campaigns/${campaign.id}/archive`)
                                }
                            >
                                Archive
                            </Button>
                        )}
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Associated posts ({campaign.posts.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {campaign.posts.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No posts linked to this campaign yet.
                            </p>
                        ) : (
                            <ul className="divide-y text-sm">
                                {campaign.posts.map((p) => (
                                    <li
                                        key={p.id}
                                        className="flex items-center justify-between py-2.5"
                                    >
                                        <Link
                                            href={`/posts/${p.id}`}
                                            className="truncate hover:underline"
                                        >
                                            {p.base_text || 'Untitled post'}
                                        </Link>
                                        <Badge variant="outline">
                                            {p.status}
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
