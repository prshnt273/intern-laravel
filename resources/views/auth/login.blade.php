<x-frontend-layout>
    <div class="min-h-screen bg-gray-100 flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full bg-white rounded-lg shadow-md overflow-hidden">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-8">
                <h2 class="text-3xl font-bold text-white text-center">Welcome Back</h2>
                <p class="text-blue-100 text-center mt-2">Sign in to your account</p>
            </div>

            <div class="p-6">
                @if(session('success'))
                    <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 rounded">
                        <p class="text-sm text-green-700">{{ session('success') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded">
                        <ul class="text-sm text-red-700 list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-6">
                    @csrf



                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <input id="password" type="password" name="password" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent transition">
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input id="remember" type="checkbox" name="remember"
                                class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="remember" class="ml-2 block text-sm text-gray-700">Remember me</label>
                        </div>
                        <a href="{{route('password.request')}}" class="text-sm text-blue-600 hover:underline">Forgot password?</a>
                    </div>

                    <button type="submit"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition duration-150">
                        Sign In
                    </button>
                    @php
                        $googleId = (string) config('services.google.client_id');
                        $googleSecret = (string) config('services.google.client_secret');
                        $googleRedirect = (string) config('services.google.redirect');
                        $googlePlaceholders = ['your_google_client_id', 'your_google_client_secret', 'http://127.0.0.1:8000/auth/google/callback'];
                        $googleReady = filled($googleId)
                            && filled($googleSecret)
                            && filled($googleRedirect)
                            && ! in_array($googleId, $googlePlaceholders, true)
                            && ! in_array($googleSecret, $googlePlaceholders, true)
                            && ! in_array($googleRedirect, $googlePlaceholders, true);
                    @endphp
                    @if ($googleReady)
                        <div class="relative my-6">
    <div class="absolute inset-0 flex items-center">
        <div class="w-full border-t border-gray-300"></div>
    </div>

    <div class="relative flex justify-center text-sm">
        <span class="px-3 bg-white text-gray-500">
            OR
        </span>
    </div>
</div>

<a href="{{ route('google.login') }}"
    class="w-full flex items-center justify-center gap-3 py-3 px-4 border border-gray-300 rounded-lg shadow-sm bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition">

    <svg class="w-5 h-5" viewBox="0 0 24 24">
        <path fill="#4285F4"
            d="M21.35 12.27c0-.78-.07-1.53-.22-2.27H12v4.3h5.23a4.47 4.47 0 0 1-1.94 2.93v2.44h3.14c1.84-1.69 2.92-4.18 2.92-7.4z"/>
        <path fill="#34A853"
            d="M12 21.96c2.63 0 4.84-.87 6.45-2.35l-3.14-2.44c-.87.58-1.98.92-3.31.92-2.54 0-4.69-1.72-5.46-4.03H3.3v2.52A9.74 9.74 0 0 0 12 21.96z"/>
        <path fill="#FBBC05"
            d="M6.54 14.06a5.86 5.86 0 0 1 0-3.74V7.8H3.3a9.76 9.76 0 0 0 0 8.78l3.24-2.52z"/>
        <path fill="#EA4335"
            d="M12 6.29c1.43 0 2.72.49 3.73 1.45l2.8-2.8C16.84 3.32 14.63 2.44 12 2.44a9.74 9.74 0 0 0-8.7 5.36l3.24 2.52C7.31 8.01 9.46 6.29 12 6.29z"/>
    </svg>

    <span>Continue with Google</span>
</a>
                    @endif

                    <p class="text-center text-sm text-gray-600">
                        Don't have an account?
                        <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:text-blue-500 hover:underline">
                            Register as Student
                        </a>
                    </p>
                </form>
            </div>
        </div>
    </div>
</x-frontend-layout>
