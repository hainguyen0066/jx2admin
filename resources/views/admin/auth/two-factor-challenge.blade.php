<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xác thực 2FA - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-100">
    <div class="min-h-screen flex items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-gray-800">{{ config('app.name') }}</h1>
                <p class="text-sm text-gray-500 mt-1">Xác thực 2 lớp (2FA)</p>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6 sm:p-8">
                <h2 class="text-lg font-semibold text-gray-700 mb-2">Nhập mã xác thực</h2>
                <p class="text-xs text-gray-500 mb-6">
                    Nhập mã 6 số từ Google Authenticator / Authy hoặc một mã dự phòng (định dạng <code>XXXX-XXXX</code>).
                </p>

                <form method="POST" action="{{ route('admin.two-factor.verify') }}">
                    @csrf

                    <div class="mb-6">
                        <label for="code" class="block text-sm font-medium text-gray-700 mb-1">Mã 2FA / Mã dự phòng</label>
                        <input id="code" type="text" name="code" required autofocus
                               autocomplete="one-time-code"
                               placeholder="123456 hoặc XXXX-XXXX"
                               class="w-full px-3 py-2 border rounded-md text-sm font-mono tracking-wider focus:outline-none focus:ring-2 focus:ring-indigo-500
                                      {{ $errors->has('code') ? 'border-red-400' : 'border-gray-300' }}">
                        @error('code')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary btn-block w-full py-2.5 rounded-md font-medium text-sm" style="background-color: #4f46e5; color: #ffffff;">
                        Xác nhận đăng nhập
                    </button>
                </form>

                <div class="mt-4 text-center">
                    <a href="{{ route('admin.login') }}" class="text-xs text-gray-500 hover:text-gray-700 hover:underline">
                        ← Quay lại đăng nhập
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

