@include('errors.page', [
    'code' => 401,
    'tone' => 'warning',
    'title' => 'Unauthorized',
    'message' => 'You need to be logged in to access this resource.',
    'primaryRoute' => 'login',
    'primaryIcon' => 'fa-right-to-bracket',
    'primaryLabel' => 'Login',
    'secondaryRoute' => 'dashboard',
    'secondaryIcon' => 'fa-house',
    'secondaryLabel' => 'Dashboard',
])
