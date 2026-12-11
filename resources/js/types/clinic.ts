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
    can_edit_questionnaire: boolean;
};

export type QuestionnaireAnswers = {
    chief_complaint: string;
    symptom_onset: string;
    allergies: string | null;
    current_medications: string | null;
    is_pregnant: boolean | null;
    submitted_at: string;
};

export type Option = { value: string; label: string };

export type DoctorDay = {
    date: string;
    label: string;
    reservations: {
        id: number;
        time: string;
        patient: string;
        status: ReservationStatus;
        status_label: string;
        has_questionnaire: boolean;
    }[];
};

export type DoctorReservationDetail = {
    id: number;
    date: string;
    time: string;
    patient: string;
    status: ReservationStatus;
    status_label: string;
    can_complete: boolean;
};

export type DoctorQuestionnaireView = {
    chief_complaint: string;
    symptom_onset: string;
    allergies: string | null;
    current_medications: string | null;
    is_pregnant: string;
    submitted_at: string;
};
