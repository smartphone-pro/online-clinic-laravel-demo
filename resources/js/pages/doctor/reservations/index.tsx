import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index, show } from '@/routes/doctor/reservations';
import type { DoctorDay } from '@/types';

export default function DoctorReservationsIndex({
    days,
}: {
    days: DoctorDay[];
}) {
    return (
        <>
            <Head title="担当の予約" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="担当の予約"
                    description="本日以降にあなたが担当する予約です（取り消し済みは表示しません）。"
                />

                {days.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        担当の予約はありません。
                    </p>
                )}

                {days.map((day) => (
                    <Card key={day.date}>
                        <CardHeader>
                            <CardTitle>{day.label}</CardTitle>
                        </CardHeader>
                        <CardContent className="divide-y">
                            {day.reservations.map((reservation) => (
                                <Link
                                    key={reservation.id}
                                    href={show(reservation.id)}
                                    className="flex flex-wrap items-center justify-between gap-3 py-3 hover:bg-accent/50"
                                >
                                    <div className="flex items-center gap-4">
                                        <span className="font-medium tabular-nums">
                                            {reservation.time}
                                        </span>
                                        <span>{reservation.patient}</span>
                                    </div>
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
                                        <Badge variant="outline">
                                            {reservation.has_questionnaire
                                                ? '問診あり'
                                                : '問診 未提出'}
                                        </Badge>
                                    </div>
                                </Link>
                            ))}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}

DoctorReservationsIndex.layout = {
    breadcrumbs: [{ title: '担当の予約', href: index() }],
};
