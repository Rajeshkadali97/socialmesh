import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

import { AgencyHeader } from '@/components/agency/agency-header';
import { StatStrip } from '@/components/agency/stat-strip';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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

    const subtitle = [
        client.profile?.industry,
        client.profile?.location,
        client.timezone,
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <>
            <Head title={client.name} />
            <div className="mx-auto max-w-6xl space-y-6 px-4 pt-6 pb-16 sm:px-6">
                <AgencyHeader
                    eyebrow={`Client Command Centre · ${client.profile?.status ?? 'active'}`}
                    title={client.name}
                    description={subtitle || 'Dedicated client workspace'}
                    actions={
                        <>
                            <Button
                                variant="outline"
                                size="sm"
                                render={<Link href="/clients" />}
                            >
                                All clients
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                render={
                                    <Link href={`/clients/${client.id}/edit`} />
                                }
                            >
                                Edit details
                            </Button>
                            <Button
                                size="sm"
                                onClick={() => switchWorkspace(client.id)}
                            >
                                Switch into workspace
                            </Button>
                        </>
                    }
                />

                <StatStrip
                    items={[
                        { label: 'Connected channels', value: accounts.length },
                        { label: 'Published', value: postCounts.published },
                        { label: 'Scheduled', value: postCounts.scheduled },
                        { label: 'Drafts', value: postCounts.draft },
                        {
                            label: 'Failed',
                            value: postCounts.failed,
                            tone: postCounts.failed > 0 ? 'danger' : 'default',
                        },
                        { label: 'Campaigns', value: campaigns.length },
                    ]}
                />

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                        <div className="flex items-center justify-between border-b border-border/70 px-4 py-3">
                            <h2 className="text-sm font-semibold">
                                Connected social channels ({accounts.length})
                            </h2>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => switchWorkspace(client.id)}
                            >
                                Connect new
                            </Button>
                        </div>

                        <div className="space-y-4 p-4">
                            {accounts.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    No social channels assigned to this client
                                    yet.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/60 rounded-lg border border-border/70">
                                    {accounts.map((account) => (
                                        <li
                                            key={account.id}
                                            className="flex items-center justify-between gap-3 px-3.5 py-2.5 text-sm"
                                        >
                                            <div className="min-w-0">
                                                <span className="font-medium">
                                                    {account.display_name}
                                                </span>
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    @{account.handle}
                                                </span>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-1.5">
                                                <Badge
                                                    variant="outline"
                                                    className="text-[11px]"
                                                >
                                                    {account.platform_label}
                                                </Badge>
                                                <Badge
                                                    variant="secondary"
                                                    className="text-[11px] capitalize"
                                                >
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
                                    className="flex flex-wrap items-center gap-2 border-t border-border/60 pt-3"
                                >
                                    <select
                                        value={selectedAccountId}
                                        onChange={(e) =>
                                            setSelectedAccountId(e.target.value)
                                        }
                                        className="h-8 flex-1 rounded-md border border-border bg-background px-2.5 text-xs"
                                    >
                                        {assignableAccounts.map((acc) => (
                                            <option key={acc.id} value={acc.id}>
                                                {acc.platform_label} —{' '}
                                                {acc.display_name} (in{' '}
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
                                        {assigning ? 'Assigning...' : 'Assign'}
                                    </Button>
                                </form>
                            )}
                        </div>
                    </section>

                    <section className="overflow-hidden rounded-xl border border-border/80 bg-card">
                        <div className="flex items-center justify-between border-b border-border/70 px-4 py-3">
                            <h2 className="text-sm font-semibold">
                                Campaigns ({campaigns.length})
                            </h2>
                            <Button
                                size="sm"
                                variant="ghost"
                                render={<Link href="/campaigns" />}
                            >
                                Manage all
                            </Button>
                        </div>
                        <div className="p-4">
                            {campaigns.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    No campaigns yet for this client.
                                </p>
                            ) : (
                                <ul className="divide-y divide-border/60 rounded-lg border border-border/70">
                                    {campaigns.map((campaign) => (
                                        <li
                                            key={campaign.id}
                                            className="flex items-center justify-between px-3.5 py-2.5 text-sm"
                                        >
                                            <Link
                                                href={`/campaigns/${campaign.id}`}
                                                className="font-medium hover:underline"
                                            >
                                                {campaign.name}
                                            </Link>
                                            <Badge
                                                variant="secondary"
                                                className="text-[11px] capitalize"
                                            >
                                                {campaign.status}
                                            </Badge>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}
