import { Form, Head, Link, usePage } from '@inertiajs/react';
import AlertError from '@/components/alert-error';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { index as reservationsIndex } from '@/routes/reservations';
import { update } from '@/routes/reservations/questionnaire';
import type { Option, QuestionnaireAnswers } from '@/types';

type Props = {
    reservation: { id: number; date: string; time: string; doctor: string };
    questionnaire: QuestionnaireAnswers | null;
    editable: boolean;
    onsetOptions: Option[];
};

const textareaClass =
    'border-input placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 aria-invalid:border-destructive flex min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:opacity-60';

const pregnancyOptions: {
    value: string;
    label: string;
    checked: (v: boolean | null) => boolean;
}[] = [
    { value: '', label: '該当しない・答えない', checked: (v) => v === null },
    { value: '0', label: 'いいえ', checked: (v) => v === false },
    { value: '1', label: 'はい', checked: (v) => v === true },
];

export default function QuestionnaireEdit({
    reservation,
    questionnaire,
    editable,
    onsetOptions,
}: Props) {
    const { errors: pageErrors } = usePage().props;

    return (
        <>
            <Head title="問診" />
            <div className="flex max-w-2xl flex-1 flex-col gap-6 p-4">
                <Heading
                    title="問診"
                    description={`${reservation.date} ${reservation.time}（${reservation.doctor}）の診察前にご回答ください。`}
                />

                {pageErrors.reservation && (
                    <AlertError
                        title="送信できませんでした"
                        errors={[pageErrors.reservation]}
                    />
                )}

                {!editable && (
                    <p className="text-sm text-muted-foreground">
                        この予約の問診は変更できません（診察の開始後、または取り消し・診察済み）。
                    </p>
                )}

                {questionnaire && (
                    <p className="text-sm text-muted-foreground">
                        最終送信: {questionnaire.submitted_at}
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>質問</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...update.form(reservation.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-6"
                        >
                            {({ processing, errors }) => (
                                <fieldset
                                    disabled={!editable || processing}
                                    className="space-y-6"
                                >
                                    <div className="grid gap-2">
                                        <Label htmlFor="chief_complaint">
                                            今日はどうされましたか（必須）
                                        </Label>
                                        <textarea
                                            id="chief_complaint"
                                            name="chief_complaint"
                                            maxLength={1000}
                                            defaultValue={
                                                questionnaire?.chief_complaint ??
                                                ''
                                            }
                                            placeholder="例: 3日前から喉が痛く、熱が37.5度あります。"
                                            className={textareaClass}
                                            aria-invalid={
                                                !!errors.chief_complaint
                                            }
                                        />
                                        <InputError
                                            message={errors.chief_complaint}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label>
                                            症状はいつからですか（必須）
                                        </Label>
                                        <div className="flex flex-wrap gap-4">
                                            {onsetOptions.map((option) => (
                                                <label
                                                    key={option.value}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="symptom_onset"
                                                        value={option.value}
                                                        defaultChecked={
                                                            questionnaire?.symptom_onset ===
                                                            option.value
                                                        }
                                                    />
                                                    {option.label}
                                                </label>
                                            ))}
                                        </div>
                                        <InputError
                                            message={errors.symptom_onset}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="allergies">
                                            アレルギー（食べ物・薬など）
                                        </Label>
                                        <textarea
                                            id="allergies"
                                            name="allergies"
                                            maxLength={500}
                                            defaultValue={
                                                questionnaire?.allergies ?? ''
                                            }
                                            placeholder="なければ空欄で構いません"
                                            className={textareaClass}
                                        />
                                        <InputError
                                            message={errors.allergies}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="current_medications">
                                            服用中の薬
                                        </Label>
                                        <textarea
                                            id="current_medications"
                                            name="current_medications"
                                            maxLength={500}
                                            defaultValue={
                                                questionnaire?.current_medications ??
                                                ''
                                            }
                                            placeholder="なければ空欄で構いません"
                                            className={textareaClass}
                                        />
                                        <InputError
                                            message={errors.current_medications}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label>妊娠の可能性</Label>
                                        <div className="flex flex-wrap gap-4">
                                            {pregnancyOptions.map((option) => (
                                                <label
                                                    key={option.value}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="is_pregnant"
                                                        value={option.value}
                                                        defaultChecked={option.checked(
                                                            questionnaire?.is_pregnant ??
                                                                null,
                                                        )}
                                                    />
                                                    {option.label}
                                                </label>
                                            ))}
                                        </div>
                                        <InputError
                                            message={errors.is_pregnant}
                                        />
                                    </div>

                                    <div className="flex items-center gap-3">
                                        {editable && (
                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                {questionnaire
                                                    ? '修正して送信'
                                                    : '送信する'}
                                            </Button>
                                        )}
                                        <Button asChild variant="ghost">
                                            <Link href={reservationsIndex()}>
                                                予約一覧へ戻る
                                            </Link>
                                        </Button>
                                    </div>
                                </fieldset>
                            )}
                        </Form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

QuestionnaireEdit.layout = {
    breadcrumbs: [
        { title: '予約一覧', href: reservationsIndex() },
        { title: '問診', href: '#' },
    ],
};
