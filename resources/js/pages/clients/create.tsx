import { Head, Link, useForm } from '@inertiajs/react';

import InputError from '@/components/common/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type Props = {
    defaultTimezone: string;
};

export default function CreateClient({ defaultTimezone }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        timezone: defaultTimezone,
        industry: '',
        website: '',
        location: '',
        description: '',
        primary_contact_name: '',
        primary_contact_email: '',
        primary_contact_phone: '',
        brand_tone: '',
        target_audience: '',
        content_guidelines: '',
        restricted_topics: '',
        internal_notes: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/clients');
    };

    return (
        <>
            <Head title="Onboard Client" />
            <div className="mx-auto max-w-3xl space-y-6">
                <div className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-xl font-semibold tracking-tight">
                            Onboard client
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Create a dedicated client workspace under Ebin Tech.
                        </p>
                    </div>
                    <Button variant="outline" render={<Link href="/clients" />}>
                        Back to clients
                    </Button>
                </div>

                <form onSubmit={submit} className="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Business details
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="name">Client / Business name *</Label>
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) => setData('name', e.target.value)}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="industry">Industry</Label>
                                <Input
                                    id="industry"
                                    value={data.industry}
                                    onChange={(e) => setData('industry', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="website">Website</Label>
                                <Input
                                    id="website"
                                    type="url"
                                    placeholder="https://"
                                    value={data.website}
                                    onChange={(e) => setData('website', e.target.value)}
                                />
                                <InputError message={errors.website} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="location">Location</Label>
                                <Input
                                    id="location"
                                    value={data.location}
                                    onChange={(e) => setData('location', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="timezone">Timezone</Label>
                                <Input
                                    id="timezone"
                                    value={data.timezone}
                                    onChange={(e) => setData('timezone', e.target.value)}
                                />
                                <InputError message={errors.timezone} />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label htmlFor="description">Business description</Label>
                                <Textarea
                                    id="description"
                                    rows={3}
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Primary contact
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label htmlFor="primary_contact_name">Contact name</Label>
                                <Input
                                    id="primary_contact_name"
                                    value={data.primary_contact_name}
                                    onChange={(e) =>
                                        setData('primary_contact_name', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="primary_contact_email">Email</Label>
                                <Input
                                    id="primary_contact_email"
                                    type="email"
                                    value={data.primary_contact_email}
                                    onChange={(e) =>
                                        setData('primary_contact_email', e.target.value)
                                    }
                                />
                                <InputError message={errors.primary_contact_email} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="primary_contact_phone">Phone</Label>
                                <Input
                                    id="primary_contact_phone"
                                    value={data.primary_contact_phone}
                                    onChange={(e) =>
                                        setData('primary_contact_phone', e.target.value)
                                    }
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Brand & guidelines
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <div className="space-y-1.5">
                                <Label htmlFor="brand_tone">Tone of voice</Label>
                                <Input
                                    id="brand_tone"
                                    value={data.brand_tone}
                                    onChange={(e) => setData('brand_tone', e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="target_audience">Target audience</Label>
                                <Textarea
                                    id="target_audience"
                                    rows={2}
                                    value={data.target_audience}
                                    onChange={(e) =>
                                        setData('target_audience', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="content_guidelines">Content guidelines</Label>
                                <Textarea
                                    id="content_guidelines"
                                    rows={2}
                                    value={data.content_guidelines}
                                    onChange={(e) =>
                                        setData('content_guidelines', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="restricted_topics">Restricted topics</Label>
                                <Textarea
                                    id="restricted_topics"
                                    rows={2}
                                    value={data.restricted_topics}
                                    onChange={(e) =>
                                        setData('restricted_topics', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="internal_notes">Internal notes</Label>
                                <Textarea
                                    id="internal_notes"
                                    rows={2}
                                    value={data.internal_notes}
                                    onChange={(e) =>
                                        setData('internal_notes', e.target.value)
                                    }
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <div className="flex justify-end gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            render={<Link href="/clients" />}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Onboarding...' : 'Onboard client'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
