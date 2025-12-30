@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Total Income</p>
                    <p class="text-2xl font-bold text-green-600">₦{{ number_format($currentMonthIncome, 2) }}</p>
                </div>
                <div class="bg-green-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Total Expenses</p>
                    <p class="text-2xl font-bold text-red-600">₦{{ number_format($currentMonthExpenses, 2) }}</p>
                </div>
                <div class="bg-red-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path>
                    </svg>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-600">Net Savings</p>
                    <p class="text-2xl font-bold {{ $netSavings >= 0 ? 'text-blue-600' : 'text-red-600' }}">
                        ₦{{ number_format(abs($netSavings), 2) }}
                    </p>
                </div>
                <div class="bg-blue-100 rounded-full p-3">
                    <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
        <!-- Recent Transactions -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-lg font-semibold text-gray-900">Recent Transactions</h2>
                    <a href="{{ route('transactions.create') }}" class="text-sm text-primary hover:underline">Add New</a>
                </div>
            </div>
            <div class="p-6">
                @forelse($recentTransactions as $transaction)
                    <div class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 rounded-full {{ $transaction->type === 'income' ? 'bg-green-100' : 'bg-red-100' }} flex items-center justify-center">
                                <span class="text-lg">{{ $transaction->type === 'income' ? '💰' : '💸' }}</span>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900">{{ ucfirst($transaction->category) }}</p>
                                <p class="text-xs text-gray-500">{{ $transaction->transaction_date->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <span class="text-sm font-semibold {{ $transaction->type === 'income' ? 'text-green-600' : 'text-red-600' }}">
                            {{ $transaction->type === 'income' ? '+' : '-' }}₦{{ number_format($transaction->amount, 2) }}
                        </span>
                    </div>
                @empty
                    <p class="text-center text-gray-500 py-4">No transactions yet</p>
                @endforelse
            </div>
        </div>

        <!-- Budget Overview -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b border-gray-200">
                <div class="flex justify-between items-center">
                    <h2 class="text-lg font-semibold text-gray-900">Budget Overview</h2>
                    <a href="{{ route('budgets.create') }}" class="text-sm text-primary hover:underline">Create Budget</a>
                </div>
            </div>
            <div class="p-6">
                @forelse($budgets as $budget)
                    <div class="mb-4 last:mb-0">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-sm font-medium text-gray-700">{{ ucfirst($budget->category) }}</span>
                            <span class="text-sm text-gray-600">
                                ₦{{ number_format($budget->getSpentAmount(), 0) }} / ₦{{ number_format($budget->amount, 0) }}
                            </span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="h-2 rounded-full {{ $budget->getPercentageUsed() > 90 ? 'bg-red-500' : ($budget->getPercentageUsed() > 70 ? 'bg-yellow-500' : 'bg-green-500') }}" 
                                 style="width: {{ min($budget->getPercentageUsed(), 100) }}%"></div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">{{ round($budget->getPercentageUsed(), 1) }}% used</p>
                    </div>
                @empty
                    <p class="text-center text-gray-500 py-4">No budgets created yet</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Financial Goals -->
    <div class="bg-white rounded-lg shadow mb-8">
        <div class="p-6 border-b border-gray-200">
            <div class="flex justify-between items-center">
                <h2 class="text-lg font-semibold text-gray-900">Financial Goals</h2>
                <a href="{{ route('goals.create') }}" class="text-sm text-primary hover:underline">Add Goal</a>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @forelse($goals as $goal)
                    <div class="border border-gray-200 rounded-lg p-4">
                        <h3 class="font-medium text-gray-900 mb-2">{{ $goal->title }}</h3>
                        <div class="mb-2">
                            <div class="flex justify-between text-sm text-gray-600 mb-1">
                                <span>Progress</span>
                                <span>{{ round($goal->getProgressPercentage(), 1) }}%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-500 h-2 rounded-full" style="width: {{ min($goal->getProgressPercentage(), 100) }}%"></div>
                            </div>
                        </div>
                        <p class="text-sm text-gray-600">₦{{ number_format($goal->current_amount, 2) }} / ₦{{ number_format($goal->target_amount, 2) }}</p>
                        <p class="text-xs text-gray-500 mt-1">Due: {{ $goal->target_date->format('M d, Y') }}</p>
                    </div>
                @empty
                    <div class="col-span-3 text-center text-gray-500 py-4">No goals set yet</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
