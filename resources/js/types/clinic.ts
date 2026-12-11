export type Role = 'patient' | 'doctor';

export type SlotDay = {
    date: string;
    label: string;
    doctors: {
        id: number;
        name: string;
        slots: { id: number; time: string }[];
    }[];
};

export type ReservationStatus = 'booked' | 'cancelled' | 'completed';

export type PatientReservation = {
    id: number;
    date: string;
    time: string;
    doctor: string;
    status: ReservationStatus;
    status_label: string;
    has_questionnaire: boolean;
    can_cancel: boolean;
};
