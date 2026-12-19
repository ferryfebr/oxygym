@include('partials.pt-calendar', [
    'sessions' => $activitySessions,
    'month' => $activityMonth,
    'showTrainer' => false,
])
