<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body class="text-on-surface min-h-screen flex items-center justify-center p-md">
    <div class="w-full max-w-md">
        <div class="text-center mb-lg">
            <div class="text-3xl font-bold text-primary">RobotSaaS</div>
            <div class="text-body-sm text-on-surface-variant">SME CRM Solution</div>
        </div>
        @yield('content')
        {{ $slot ?? '' }}
    </div>
</body>
</html>
