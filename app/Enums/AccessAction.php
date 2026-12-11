<?php

namespace App\Enums;

/**
 * アクセス記録（access_logs）に残す操作の種類。記録するのは「誰が・何に・何をしたか」だけで、内容は残さない。
 */
enum AccessAction: string
{
    case QuestionnaireViewed = 'questionnaire.viewed';
    case ConsultationCompleted = 'consultation.completed';
}
