import { Head, Link, router, usePage } from '@inertiajs/react';
import AlertError from '@/components/alert-error';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { complete, index } from '@/routes/doctor/reservations';
import type { DoctorQuestionnaireView, DoctorReservationDetail } from '@/types';

type Props = {
    reservation: DoctorReservationDetail;
    questionnaire: DoctorQuestionnaireView | null;
};

function Row({ label, value }: { label: string; value: string | null }) {
    return (
        <div className="grid gap-1 sm:grid-cols-[12rem_1fr]">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-sm whitespace-pre-wrap">{value || 'なし'}</dd>
        </div>
    );
}

export default function DoctorReservationShow({
    reservation,
    questionnaire,
}: Props) {
    const { errors } = usePage().props;

    const markCompleted = () => {
        if (!window.confirm('この予約を「診察済み」にしますか？')) {
            return;
        }

        router.patch(
            complete.url(reservation.id),
            {},
            { preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="予約の詳細" />
            <div className="flex max-w-3xl flex-1 flex-col gap-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={`${reservation.patient} さん`}
                        description={`${reservation.date} ${reservation.time}`}
                    />
                    <div className="flex items-center gap-2">
                        <Badge
                            variant={
                                reservation.status === 'booked'
                                    ? 'default'
                                    : 'secondary'
                            }
                        >
                            {reservation.status_label}
                        </Badge>
                        {reservation.can_complete && (
                            <Button size="sm" onClick={markCompleted}>
                                診察済みにする
                            </Button>
                        )}
                    </div>
                </div>

                {errors.reservation && (
                    <AlertError
                        title="変更できませんでした"
                        errors={[errors.reservation]}
                    />
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>問診</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {questionnaire ? (
                            <dl className="space-y-4">
                                <Row
                                    label="今日はどうされましたか"
                                    value={questionnaire.chief_complaint}
                                />
                                <Row
                                    label="症状はいつからですか"
                                    value={questionnaire.symptom_onset}
                                />
                                <Row
                                    label="アレルギー"
                                    value={questionnaire.allergies}
                                />
                                <Row
                                    label="服用中の薬"
                                    value={questionnaire.current_medications}
                                />
                                <Row
                                    label="妊娠の可能性"
                                    value={questionnaire.is_pregnant}
                                />
                                <Row
                                    label="送信日時"
                                    value={questionnaire.submitted_at}
                                />
                            </dl>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                問診はまだ提出されていません。
                            </p>
                        )}
                    </CardContent>
                </Card>

                <p className="text-xs text-muted-foreground">
                    問診の閲覧と「診察済み」への変更は、操作した医師・日時とともに記録されます。
                </p>

                <div>
                    <Button asChild variant="ghost">
                        <Link href={index()}>担当の予約へ戻る</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

DoctorReservationShow.layout = {
    breadcrumbs: [
        { title: '担当の予約', href: index() },
        { title: '予約の詳細', href: '#' },
    ],
};
