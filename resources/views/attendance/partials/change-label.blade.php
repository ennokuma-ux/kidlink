{{ __('admin_revision.change_value', [
    'from' => $correction->from_status->label().($correction->from_arrival_time ? ' ('.substr($correction->from_arrival_time, 0, 5).')' : ''),
    'to' => $correction->to_status->label().($correction->to_arrival_time ? ' ('.substr($correction->to_arrival_time, 0, 5).')' : ''),
]) }}
