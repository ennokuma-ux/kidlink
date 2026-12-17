<?php

// TODO translate
return [
    'title' => 'Audit log',
    'filter' => 'Filter',
    'clear' => 'Clear filters',
    'all_actions' => 'All actions',
    'action' => 'Action',
    'actor' => 'User',
    'user_id' => 'User ID',
    'user_id_help' => 'Select a name in the log to filter by that user.',
    'created_at' => 'Recorded at',
    'subject_id' => 'Record ID',
    'details' => 'Kasaysayan sang Pagbag-o',
    'before' => 'Before',
    'after' => 'After',
    'no_snapshot' => 'None',
    'ip' => 'IP address',
    'user_agent' => 'User agent',
    'unknown_user' => 'Unavailable',
    'empty' => 'No audit entries match these filters.',
    'validation' => [
        'action.enum' => 'Select a valid audit action.',
        'user_id.integer' => 'Enter a whole number for the user ID.',
        'user_id.min' => 'Enter a positive user ID.',
    ],
    'actions' => [
        'child_photo' => [
            'approved' => 'Approved a guardian photo upload', // TODO translate
            'rejected' => 'Rejected a guardian photo upload', // TODO translate
        ],
        // TODO translate
        'expert' => [
            'accepted' => 'Accepted expert recommendation',
            'dismissed' => 'Dismissed expert recommendation',
            'run' => 'Ran expert rules manually',
            'rule_activation_changed' => 'Changed expert rule activation',
            'followed_up' => 'Recorded a recommendation follow-up', // TODO translate
        ],
        // TODO translate
        'eccd' => ['finalized' => 'Finalized ECCD evaluation', 'reopened' => 'Reopened ECCD evaluation'],
        'school_year' => [
            'assessment_terms_updated' => 'Updated ECCD assessment terms', // TODO translate
            'created' => 'Created school year',
            'activated' => 'Activated school year',
            'closed' => 'Closed school year',
        ],
        'section' => [
            'created' => 'Created section',
            'updated' => 'Updated section',
            'deleted' => 'Removed section',
        ],
        'calendar_day' => [
            'created' => 'Created calendar exception',
            'updated' => 'Updated calendar exception',
            'deleted' => 'Removed calendar exception',
        ],
        'center_settings' => ['updated' => 'Updated center settings'],
        'enrollment' => ['status_changed' => 'Changed enrollment status', 'placement_changed' => 'Placed unassigned enrollments'], // TODO translate
        'attendance' => [ // TODO translate
            'draft_saved' => 'Saved attendance draft',
            'submitted' => 'Submitted attendance sheet',
            'correction_requested' => 'Requested attendance correction',
            'correction_approved' => 'Approved attendance correction',
            'correction_rejected' => 'Rejected attendance correction',
            'corrected' => 'Corrected attendance record',
        ],
    ],
    'view_changes' => 'Lantawa',
    'record' => 'Rekord #:id',
    'field' => 'Field',
    'no_changes' => 'Wala sing narekord nga balor para sa sini nga pagbag-o.',
    'close' => 'Serado',
    'changed' => 'Ginbag-o',
];
