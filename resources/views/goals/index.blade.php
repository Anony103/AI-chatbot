{{-- resources/views/goals/index.blade.php (FIXED) --}}
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Financial Goals</h1>
        <a href="{{ route('goals.create') }}" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg font-medium">
            + Add Goal
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @forelse($goals as $goal)
            @php
                $progressPercentage = min($goal->getProgressPercentage(), 100);
            @endphp
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-start mb-4">
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900">{{ $goal->title }}</h3>
                        @if($goal->description)
                            <p class="text-sm text-gray-600 mt-1">{{ $goal->description }}</p>
                        @endif
                    </div>
                    <span class="px-2 py-1 text-xs rounded-full {{ $goal->status === 'completed' ? 'bg-green-100 text-green-800' : ($goal->status === 'active' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') }}">
                        {{ ucfirst($goal->status) }}
                    </span>
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Current Amount</span>
                        <span class="font-semibold text-blue-600">₦{{ number_format($goal->current_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Target Amount</span>
                        <span class="font-semibold">₦{{ number_format($goal->target_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Remaining</span>
                        <span class="font-semibold text-orange-600">₦{{ number_format($goal->getRemainingAmount(), 2) }}</span>
                    </div>
                </div>

                <div class="mt-4">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span>Progress</span>
                        <span>{{ round($goal->getProgressPercentage(), 1) }}%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-3">
                        <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full transition-all duration-300" 
                             style="width: {{ $progressPercentage }}%"></div>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-gray-200 flex justify-between items-center">
                    <div class="text-xs text-gray-500">
                        Target: {{ $goal->target_date->format('M d, Y') }} 
                        <span class="ml-2">({{ now()->diffInDays($goal->target_date) }} days left)</span>
                    </div>
                    <div class="flex space-x-2">
                        @if($goal->status === 'active')
                            <button onclick="openUpdateModal({{ $goal->id }}, {{ $goal->current_amount }})" class="text-blue-600 hover:text-blue-800 text-sm">
                                Update
                            </button>
                        @endif
                        <form action="{{ route('goals.destroy', $goal) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm" onclick="return confirm('Are you sure?')">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 text-center py-12 bg-white rounded-lg shadow">
                <div class="text-6xl mb-4">🎯</div>
                <p class="text-gray-500 mb-4">No financial goals set yet</p>
                <a href="{{ route('goals.create') }}" class="text-blue-600 hover:underline">Set your first goal</a>
            </div>
        @endforelse
    </div>
</div>

{{-- Update Goal Modal --}}
<div id="updateModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-semibold mb-4">Update Goal Progress</h3>
        <form id="updateForm" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Current Amount (₦)</label>
                <input type="number" id="currentAmount" name="current_amount" step="0.01" min="0" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" required>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeUpdateModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openUpdateModal(goalId, currentAmount) {
        document.getElementById('updateModal').classList.remove('hidden');
        document.getElementById('updateForm').action = '/goals/' + goalId;
        document.getElementById('currentAmount').value = currentAmount;
    }

    function closeUpdateModal() {
        document.getElementById('updateModal').classList.add('hidden');
    }
</script>
@endsection