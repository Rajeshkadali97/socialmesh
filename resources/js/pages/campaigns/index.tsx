import { Head, Link, useForm } from '@inertiajs/react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type Props = {
    campaigns: Array<{
        id: string;
        client_name: string | null;
        name: string;
        objective: string | null;
        status: string;
        posts_count: number;
    }>;
};

export default function CampaignsIndex({ campaigns }: Props) {
    const { data, setData, post, processing, reset } = useForm({
        name: '',
        objective: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/campaigns', { onSuccess: () => reset() });
    };

    return (
        <>
            <Head title="Campaigns" />
            <div className="mx-auto max-w-5xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <h1 className="text-2xl font-semibold tracking-tight">
                    Campaigns
                </h1>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Create campaign
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="flex flex-wrap gap-2"
                        >
                            <Input
                                placeholder="Campaign name"
                                value={data.name}
                                onChange={(e) =>
                                    setData('name', e.target.value)
                                }
                                className="flex-1"
                                required
                            />
                            <Input
                                placeholder="Objective (optional)"
                                value={data.objective}
                                onChange={(e) =>
                                    setData('objective', e.target.value)
                                }
                                className="flex-1"
                            />
                            <Button type="submit" disabled={processing}>
                                Create
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            All campaigns ({campaigns.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {campaigns.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No campaigns yet.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {campaigns.map((c) => (
                                    <li
                                        key={c.id}
                                        className="flex items-center justify-between py-3 text-sm"
                                    >
                                        <div>
                                            <Link
                                                href={`/campaigns/${c.id}`}
                                                className="font-medium hover:underline"
                                            >
                                                {c.name}
                                            </Link>
                                            <span className="ml-2 text-xs text-muted-foreground">
                                                {c.client_name} ·{' '}
                                                {c.posts_count} posts
                                            </span>
                                        </div>
                                        <Badge variant="secondary">
                                            {c.status}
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
