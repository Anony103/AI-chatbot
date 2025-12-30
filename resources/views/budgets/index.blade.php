@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Budgets</h1>
        <a href="{{ route('budgets.create') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium">
            + Create Budget
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($budgets as $budget)
            @php
                $percentageUsed = min($budget->getPercentageUsed(), 100);
                $bgColor = $budget->getPercentageUsed() > 90 ? 'bg-red-500' : ($budget->getPercentageUsed() > 70 ? 'bg-yellow-500' : 'bg-green-500');
            @endphp
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ ucfirst($budget->category) }}</h3>
                        <p class="text-sm text-gray-500">{{ ucfirst($budget->period) }}</p>
                    </div>
                    <form action="{{ route('budgets.destroy', $budget) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800" onclick="return confirm('Are you sure?')">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Spent</span>
                        <span class="font-semibold">₦{{ number_format($budget->getSpentAmount(), 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Budget</span>
                        <span class="font-semibold">₦{{ number_format($budget->amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Remaining</span>
                        <span class="font-semibold {{ $budget->getRemainingAmount() >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            ₦{{ number_format(abs($budget->getRemainingAmount()), 2) }}
                        </span>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span>Progress</span>
                        <span>{{ round($budget->getPercentageUsed(), 1) }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="h-2 rounded-full {{ $bgColor }}" style="width: {{ $percentageUsed }}%"></div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-gray-200 text-xs text-gray-500">
                    {{ $budget->start_date->format('M d') }} - {{ $budget->end_date->format('M d, Y') }}
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center py-12">
                <p class="text-gray-500 mb-4">No budgets created yet</p>
                <a href="{{ route('budgets.create') }}" class="text-blue-600 hover:underline">Create your first budget</a>
            </div>
        @endforelse
    </div>
</div>
@endsection