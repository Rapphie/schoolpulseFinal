@include('errors.page', [
    'code' => 403,
    'tone' => 'danger',
    'title' => 'Access Denied',
    'message' => "You don't have permission to view this page.",
    'primaryRoute' => 'dashboard',
    'primaryIcon' => 'fa-house',
    'primaryLabel' => 'Go to Dashboard',
    'secondaryRoute' => 'back',
    'secondaryIcon' => 'fa-arrow-left',
    'secondaryLabel' => 'Go Back',
])
