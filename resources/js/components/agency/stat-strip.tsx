import { cn } from '@/lib/utils';

export type StatItem = {
    label: string;
    value: string | number;
    tone?: 'default' | 'warning' | 'danger' | 'success';
    hint?: string;
};

export function StatStrip({ items }: { items: StatItem[] }) {
    return (
        <div
            className="grid gap-px overflow-hidden rounded-xl border border-border/80 bg-border/60"
            style={{
                gridTemplateColumns: `repeat(auto-fit, minmax(140px, 1fr))`,
            }}
        >
            {items.map((item) => (
                <div
                    key={item.label}
                    className="flex flex-col justify-between bg-card px-4 py-3.5"
                >
                    <span className="text-xs font-medium text-muted-foreground">
                        {item.label}
                    </span>
                    <div className="mt-1.5 flex items-baseline gap-2">
                        <span
                            className={cn(
                                'text-2xl font-semibold tracking-tight tabular-nums',
                                item.tone === 'danger' && 'text-destructive',
                                item.tone === 'warning' && 'text-amber-500',
                                item.tone === 'success' && 'text-emerald-500',
                            )}
                        >
                            {item.value}
                        </span>
                        {item.hint && (
                            <span className="text-[11px] text-muted-foreground">
                                {item.hint}
                            </span>
                        )}
                    </div>
                </div>
            ))}
        </div>
    );
}
