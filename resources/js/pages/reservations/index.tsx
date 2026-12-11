import { Head, Link, router, usePage } from '@inertiajs/react';
import AlertError from '@/components/alert-error';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { cancel, index as reservationsIndex } from '@/routes/reservations';
import { edit as questionnaireEdit } from '@/routes/reservations/questionnaire';
import { index as slotsIndex } from '@/routes/slots';
import type { PatientReservation, ReservationStatus } from '@/types';

const statusVariant: Record<
    ReservationStatus,
    'default' | 'secondary' | 'outline'
> = {
    booked: 'default',
    completed: 'secondary',
    cancelled: 'outline',
};

export default function ReservationsIndex({
    reservations,
}: {
    reservations: PatientReservation[];
}) {
    const { errors } = usePage().props;

    const cancelReservation = (reservation: PatientReservation) => {
        if (
            !window.confirm(
                `${reservation.date} ${reservation.time} の予約を取り消しますか？`,
            )
        ) {
            return;
        }

        router.patch(cancel.url(reservation.id), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="予約一覧" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="予約一覧"
                        description="あなたの予約です。開始前の予約は取り消せます。"
                    />
                    <Button asChild>
                        <Link href={slotsIndex()}>新しく予約する</Link>
                    </Button>
                </div>

                {Object.keys(errors).length > 0 && (
                    <AlertError
                        title="操作できませんでした"
                        errors={Object.values(errors)}
                    />
                )}

                {reservations.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        予約はまだありません。
                    </p>
                )}

                <div className="space-y-3">
                    {reservations.map((reservation) => (
                        <Card key={reservation.id}>
                            <CardContent className="flex flex-wrap items-center justify-between gap-4">
                                <div className="space-y-1">
                                    <p className="font-medium">
                                        {reservation.date} {reservation.time}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {reservation.doctor}
                                    </p>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    <Badge
                                        variant={
                                            statusVariant[reservation.status]
                                        }
                                    >
                                        {reservation.status_label}
                                    </Badge>
                                    {reservation.status !== 'cancelled' && (
                                        <Badge variant="outline">
                                            {reservation.has_questionnaire
                                                ? '問診 提出済み'
                                                : '問診 未提出'}
                                        </Badge>
                                    )}
                                    {reservation.status !== 'cancelled' &&
                                        (reservation.can_edit_questionnaire ||
                                            reservation.has_questionnaire) && (
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link
                                                    href={questionnaireEdit(
                                                        reservation.id,
                                                    )}
                                                >
                                                    {reservation.can_edit_questionnaire
                                                        ? reservation.has_questionnaire
                                                            ? '問診を修正'
                                                            : '問診を入力'
                                                        : '問診を見る'}
                                                </Link>
                                            </Button>
                                        )}
                                    {reservation.can_cancel && (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                cancelReservation(reservation)
                                            }
                                        >
                                            取り消す
                                        </Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}

ReservationsIndex.layout = {
    breadcrumbs: [{ title: '予約一覧', href: reservationsIndex() }],
};
