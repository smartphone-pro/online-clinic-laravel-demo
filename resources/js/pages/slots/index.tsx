import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AlertError from '@/components/alert-error';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { store } from '@/routes/reservations';
import { index as slotsIndex } from '@/routes/slots';
import type { SlotDay } from '@/types';

export default function SlotsIndex({ days }: { days: SlotDay[] }) {
    const { errors } = usePage().props;
    const [bookingId, setBookingId] = useState<number | null>(null);

    const book = (
        day: SlotDay,
        doctorName: string,
        slot: { id: number; time: string },
    ) => {
        if (
            !window.confirm(
                `${day.label} ${slot.time}〜（${doctorName}）で予約しますか？`,
            )
        ) {
            return;
        }

        router.post(
            store.url(),
            { time_slot_id: slot.id },
            {
                preserveScroll: true,
                onStart: () => setBookingId(slot.id),
                onFinish: () => setBookingId(null),
            },
        );
    };

    return (
        <>
            <Head title="予約する" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="予約する"
                    description="今後7日間の空き枠です。時刻を選ぶと予約できます（1枠30分）。"
                />

                {Object.keys(errors).length > 0 && (
                    <AlertError
                        title="予約できませんでした"
                        errors={Object.values(errors)}
                    />
                )}

                {days.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        現在、予約できる枠はありません。
                    </p>
                )}

                {days.map((day) => (
                    <Card key={day.date}>
                        <CardHeader>
                            <CardTitle>{day.label}</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {day.doctors.map((doctor) => (
                                <div key={doctor.id} className="space-y-2">
                                    <p className="text-sm font-medium">
                                        {doctor.name}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {doctor.slots.map((slot) => (
                                            <Button
                                                key={slot.id}
                                                variant="outline"
                                                size="sm"
                                                disabled={bookingId !== null}
                                                onClick={() =>
                                                    book(day, doctor.name, slot)
                                                }
                                            >
                                                {slot.time}
                                            </Button>
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}

SlotsIndex.layout = {
    breadcrumbs: [{ title: '予約する', href: slotsIndex() }],
};
