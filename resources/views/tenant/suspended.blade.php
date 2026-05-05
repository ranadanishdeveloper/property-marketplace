<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status === 'suspended' ? 'Organization Suspended' : 'Subscription Expired' }} | WasilaConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3F72AF',
                        'primary-light': '#5a8dd1',
                        'primary-dark': '#2d5a8a',
                        secondary: '#112D4E',
                        danger: '#ef4444',
                        surface: '#DBE2EF',
                        background: '#F9F7F7',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-background min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">
        <div class="bg-white rounded-2xl shadow-xl p-8 text-center">
            <div class="w-20 h-20 bg-danger/10 rounded-full flex items-center justify-center mx-auto mb-6">
                @if($status === 'suspended')
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-danger" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                    </svg>
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-danger" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @endif
            </div>

            <h1 class="text-2xl font-bold text-secondary mb-2">
                @if($status === 'suspended')
                    Organization Suspended
                @else
                    Subscription Expired
                @endif
            </h1>

            <p class="text-gray-600 mb-8">
                @if($status === 'suspended')
                    Your organization <strong>{{ $tenant->name }}</strong> has been suspended. Please contact support or the organization administrator to restore access.
                @else
                    Your organization <strong>{{ $tenant->name }}</strong> subscription has expired. Please renew your subscription to continue using WasilaConnect.
                @endif
            </p>

            <div class="space-y-3">
                <a href="mailto:support@wesilaconnect.com" class="block w-full bg-primary text-white py-3 px-6 rounded-xl font-semibold hover:bg-primary-dark transition-colors">
                    Contact Support
                </a>
                
            </div>
        </div>
    </div>
</body>
</html>