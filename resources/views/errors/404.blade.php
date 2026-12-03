@include('errors.page', [
    'code' => 404,
    'tone' => 'primary',
    'title' => 'Page not found',
    'message' => 'The page you’re looking for doesn’t exist or might have been moved.',
    'primaryRoute' => 'dashboard',
    'primaryIcon' => 'fa-house',
    'primaryLabel' => 'Go to Dashboard',
    'secondaryRoute' => 'back',
    'secondaryIcon' => 'fa-arrow-left',
    'secondaryLabel' => 'Go Back',
])
