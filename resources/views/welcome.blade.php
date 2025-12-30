<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FinanceBot - AI-Powered Financial Planning</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gradient-to-br from-blue-50 via-white to-blue-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-2xl font-bold text-blue-600">💰 FinanceBot</h1>
                </div>
                <div class="flex items-center space-x-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="text-gray-700 hover:text-blue-600">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-gray-700 hover:text-blue-600">Login</a>
                        <a href="{{ route('register') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">Get Started</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h1 class="text-5xl md:text-6xl font-bold text-gray-900 mb-6">
                    Smart Financial Planning<br>
                    <span class="text-blue-600">Powered by AI</span>
                </h1>
                <p class="text-xl text-gray-600 mb-8 max-w-3xl mx-auto">
                    Take control of your finances with our intelligent chatbot assistant. 
                    Track expenses, manage budgets, and achieve your financial goals with personalized AI guidance.
                </p>
                <div class="flex justify-center space-x-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-8 py-3 rounded-lg font-medium text-lg">
                            Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-8 py-3 rounded-lg font-medium text-lg">
                            Start Free
                        </a>
                        <a href="{{ route('login') }}" class="bg-white border-2 border-blue-500 text-blue-600 hover:bg-blue-50 px-8 py-3 rounded-lg font-medium text-lg">
                            Sign In
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-900 mb-4">Powerful Features</h2>
                <p class="text-xl text-gray-600">Everything you need to manage your finances effectively</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="bg-blue-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">🤖</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">AI Chatbot Assistant</h3>
                    <p class="text-gray-600">Chat naturally with our AI to get instant financial advice and insights</p>
                </div>

                <!-- Feature 2 -->
                <div class="bg-green-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">💸</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Expense Tracking</h3>
                    <p class="text-gray-600">Automatically categorize and track all your income and expenses</p>
                </div>

                <!-- Feature 3 -->
                <div class="bg-purple-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">📊</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Budget Management</h3>
                    <p class="text-gray-600">Set budgets by category and monitor your spending in real-time</p>
                </div>

                <!-- Feature 4 -->
                <div class="bg-yellow-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">🎯</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Financial Goals</h3>
                    <p class="text-gray-600">Set savings goals and track your progress with visual indicators</p>
                </div>

                <!-- Feature 5 -->
                <div class="bg-red-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">📈</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Smart Analytics</h3>
                    <p class="text-gray-600">Get detailed insights into your spending patterns and trends</p>
                </div>

                <!-- Feature 6 -->
                <div class="bg-indigo-50 rounded-lg p-6 text-center">
                    <div class="text-5xl mb-4">💡</div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Personalized Tips</h3>
                    <p class="text-gray-600">Receive custom recommendations to improve your financial health</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-blue-500 to-blue-600">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h2 class="text-4xl font-bold text-white mb-6">Ready to Transform Your Finances?</h2>
            <p class="text-xl text-blue-100 mb-8">Join thousands of users managing their money smarter with AI</p>
            @guest
                <a href="{{ route('register') }}" class="bg-white text-blue-600 hover:bg-blue-50 px-8 py-3 rounded-lg font-medium text-lg inline-block">
                    Get Started for Free
                </a>
            @endguest
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="text-gray-400">© 2025 FinanceBot. Design and Implementation by Ajani Abdulfatai, Michael Matthew & Jonathan Ugokpa</p>
            <p class="text-gray-500 text-sm mt-2">Yaba College of Technology - Computer Technology Department</p>
        </div>
    </footer>
</body>
</html>