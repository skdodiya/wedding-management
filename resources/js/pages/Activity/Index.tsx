import { Head, router } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Pagination } from '@/components/Pagination';
import { useT } from '@/hooks/useT';
import { formatDateTime } from '@/lib/utils';

export default function ActivityIndex({ activities, filters }: any) {
    const t = useT();

    return (
        <AppLayout title={t('nav.activity')}>
            <Head title={t('nav.activity')} />
            <Input
                className="mb-4"
                placeholder={t('common.search')}
                defaultValue={filters.search || ''}
                onKeyDown={(e) => e.key === 'Enter' && router.get('/activity', { search: (e.target as HTMLInputElement).value })}
            />
            <div className="space-y-3">
                {activities.data.length === 0 && <p className="text-sm text-ink/60">{t('common.empty')}</p>}
                {activities.data.map((item: any) => (
                    <Card key={item.id}>
                        <p className="font-semibold">{item.user?.name || t('activity.system')}</p>
                        <p className="text-sm">{t(`activity.${item.action}`) === `activity.${item.action}` ? item.action : t(`activity.${item.action}`)}</p>
                        <p className="mt-1 text-xs text-ink/60">{formatDateTime(item.created_at)}</p>
                    </Card>
                ))}
            </div>
            <Pagination links={activities.links} />
        </AppLayout>
    );
}
