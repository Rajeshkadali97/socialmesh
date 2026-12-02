import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { switchWorkspace } from '@/lib/workspaces/switch-workspace';

type ClientProfile = {
    industry: string | null;
    website: string | null;
    location: string | null;
    primary_contact_name: string | null;
    primary_contact_email: string | null;
    brand_tone: string | null;
    status: string;
} | null;

type AccountRow = {
    id: string;
    platform: string;
    platform_label: string;
    handle: string;
    display_name: string;
    status: string;
};

type AssignableAccount = {
    id: string;
    platform_label: string;
    handle: string;
    display_name: string;
    current_workspace_name: string | null;
};

type CampaignRow = {
    id: string;
    name: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
};

type Props = {
    client: {
        id: string;
        name: string;
        timezone: string;
        profile: ClientProfile;
    };
    accounts: AccountRow[];
    assignableAccounts: AssignableAccount[];
    campaigns: CampaignRow[];
    postCounts: {
        published: number;
        scheduled: number;
        draft: number;
        failed: number;
    };
};

export default function ClientShow({
    client,
    accounts,
    assignableAccounts,
    campaigns,
    postCounts,
}: Props) {
    const [selectedAccountId, setSelectedAccountId] = useState(
        assignableAccounts[0]?.id ?? '',
    );
    const [assigning, setAssigning] = useState(false);

    const assignAccount = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedAccountId) return;
        setAssigning(true);
        router.post(
            `/clients/${client.id}/accounts/assign`,
            { connected_account_id: selectedAccountId },
            {
                preserveScroll: true,
                onFinish: () => setAssigning(false),
            },
        );
    };

    return (
        <>
            <Head title={client.name} />
            <div className="mx-auto max-w-5xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2.5">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {client.name}
                            </h1>
                            <Badge variant="secondary">
                                {client.profile?.status ?? 'active'}
                            </Badge>
                        </div>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {[
                                client.profile?.industry,
                                client.profile?.location,
                                client.timezone,
                            ]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            render={<Link href="/clients" />}
                        >
                            All clients
                        </Button>
                        <Button
                            onClick={() => switchWorkspace(client.id)}
                        >
                            Open workspace
                        </Button>
                    </div>
                </div>

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Card>
                        <CardContent className="pt-4">
                            <p className="text-xs text-muted-foreground">
                                Published
                            </p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums">
                                {postCounts.published}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <p className="text-xs text-muted-foreground">
                                Scheduled
                            </p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums">
                                {postCounts.scheduled}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <p className="text-xs text-muted-foreground">
                                Drafts
                            </p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums">
                                {postCounts.draft}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardContent className="pt-4">
                            <p className="text-xs text-muted-foreground">
                                Failed
                            </p>
                            <p className="mt-1 text-2xl font-semibold tabular-nums">
                                {postCounts.failed}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="text-base">
                            Connected social channels ({accounts.length})
                        </CardTitle>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => switchWorkspace(client.id)}
                        >
                            Connect new channel
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {accounts.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No social channels assigned to this client yet.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {accounts.map((account) => (
                                    <li
                                        key={account.id}
                                        className="flex items-center justify-between gap-3 px-4 py-2.5 text-sm"
                                    >
                                        <div>
                                            <span className="font-medium">
                                                {account.display_name}
                                            </span>
                                            <span className="ml-2 text-muted-foreground">
                                                @{account.handle}
                                            </span>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">
                                                {account.platform_label}
                                            </Badge>
                                            <Badge variant="secondary">
                                                {account.status}
                                            </Badge>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {assignableAccounts.length > 0 && (
                            <form
                                onSubmit={assignAccount}
                                className="flex flex-wrap items-center gap-2 pt-2"
                            >
                                <select
                                    value={selectedAccountId}
                                    onChange={(e) =>
                                        setSelectedAccountId(e.target.value)
                                    }
                                    className="h-9 flex-1 rounded-md border bg-background px-3 text-sm"
                                >
                                    {assignableAccounts.map((acc) => (
                                        <option key={acc.id} value={acc.id}>
                                            {acc.platform_label} —{' '}
                                            {acc.display_name} (currently in{' '}
                                            {acc.current_workspace_name ??
                                                'Unknown'}
                                            )
                                        </option>
                                    ))}
                                </select>
                                <Button
                                    type="submit"
                                    size="sm"
                                    disabled={assigning}
                                >
                                    {assigning
                                        ? 'Assigning...'
                                        : 'Assign to client'}
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Campaigns ({campaigns.length})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {campaigns.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No campaigns yet for this client.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-lg border">
                                {campaigns.map((campaign) => (
                                    <li
                                        key={campaign.id}
                                        className="flex items-center justify-between px-4 py-2.5 text-sm"
                                    >
                                        <span className="font-medium">
                                            {campaign.name}
                                        </span>
                                        <Badge variant="secondary">
                                            {campaign.status}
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
