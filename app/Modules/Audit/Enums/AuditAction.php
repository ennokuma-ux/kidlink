<?php

namespace App\Modules\Audit\Enums;

enum AuditAction: string
{
    case SchoolYearCreated = 'school_year.created';
    case SchoolYearActivated = 'school_year.activated';
    case SchoolYearClosed = 'school_year.closed';
    case AssessmentTermsUpdated = 'school_year.assessment_terms_updated';
    case SectionCreated = 'section.created';
    case SectionUpdated = 'section.updated';
    case SectionDeleted = 'section.deleted';
    case CalendarDayCreated = 'calendar_day.created';
    case CalendarDayUpdated = 'calendar_day.updated';
    case CalendarDayDeleted = 'calendar_day.deleted';
    case CenterSettingsUpdated = 'center_settings.updated';
    case EnrollmentStatusChanged = 'enrollment.status_changed';
    case EnrollmentPlacementChanged = 'enrollment.placement_changed';
    case AttendanceDraftSaved = 'attendance.draft_saved';
    case AttendanceSubmitted = 'attendance.submitted';
    case AttendanceCorrectionRequested = 'attendance.correction_requested';
    case AttendanceCorrectionApproved = 'attendance.correction_approved';
    case AttendanceCorrectionRejected = 'attendance.correction_rejected';
    case AttendanceCorrected = 'attendance.corrected';
    case EccdFinalized = 'eccd.finalized';
    case EccdReopened = 'eccd.reopened';
    case ChildPhotoApproved = 'child_photo.approved';
    case ChildPhotoRejected = 'child_photo.rejected';
    case ExpertAccepted = 'expert.accepted';
    case ExpertDismissed = 'expert.dismissed';
    case ExpertRun = 'expert.run';
    case ExpertRuleActivationChanged = 'expert.rule_activation_changed';
    case ExpertFollowedUp = 'expert.followed_up';

    // Identifies the module from the stored action prefix.
    public function module(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    // Groups all known actions by their persisted module prefix.
    public static function modules(): array
    {
        $modules = [];
        foreach (self::cases() as $action) {
            $modules[$action->module()][] = $action->value;
        }

        return $modules;
    }
}
