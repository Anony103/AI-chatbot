@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-4 py-6">
    <div class="bg-white rounded-xl shadow-md flex flex-col h-[75vh] overflow-hidden" style="height: calc(100vh - 200px);">
        <div class="flex items-center gap-3 bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-4 text-white">
            <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                🤖
            </div>
            <div>
                <h2 class="text-lg font-semibold">FinanceBot AI Assistant</h2>
                <p class="text-xs opacity-90">Your personal financial advisor</p>
            </div>
        </div>


        <div id="chatMessages" class="flex-1 overflow-y-auto p-6 space-y-4" style="height: calc(100% - 180px);">
            <div class="flex items-start space-x-3">
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">🤖</div>
                <div class="bg-gray-100 rounded-lg rounded-tl-none p-4 max-w-md">
                    <p class="text-sm text-gray-800">Hello! I'm your AI financial assistant. I can help you with tracking spending, managing budgets, setting goals, and getting savings advice. What would you like to know?</p>
                </div>
            </div>

            @foreach($chatHistory as $chat)
                <div class="flex items-start space-x-3 justify-end">
                    <div class="bg-blue-500 text-white rounded-lg rounded-tr-none p-4 max-w-md">
                        <p class="text-sm">{{ $chat->message }}</p>
                        <p class="text-xs text-blue-100 mt-1">{{ $chat->created_at->format('h:i A') }}</p>
                    </div>
                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white flex-shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                </div>

                <div class="flex items-start space-x-3">
                    <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">🤖</div>
                    <div class="bg-gray-100 rounded-lg rounded-tl-none p-4 max-w-md">
                        <p class="text-sm text-gray-800 whitespace-pre-line">{{ $chat->response }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ $chat->created_at->format('h:i A') }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="px-6 py-2 bg-gray-50 border-t border-gray-200">
            <div class="flex space-x-2 overflow-x-auto">
                <button onclick="sendQuickMessage('How much did I spend this month?')" class="px-3 py-1 bg-white border border-gray-300 rounded-full text-xs text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                    💸 Monthly Spending
                </button>
                <button onclick="sendQuickMessage('Show my budget status')" class="px-3 py-1 bg-white border border-gray-300 rounded-full text-xs text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                    📊 Budget Status
                </button>
                <button onclick="sendQuickMessage('Give me savings advice')" class="px-3 py-1 bg-white border border-gray-300 rounded-full text-xs text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                    💰 Savings Tips
                </button>
                <button onclick="sendQuickMessage('Show my goals')" class="px-3 py-1 bg-white border border-gray-300 rounded-full text-xs text-gray-700 hover:bg-gray-50 whitespace-nowrap">
                    🎯 My Goals
                </button>
            </div>
        </div>

        <div class="p-4 bg-white border-t border-gray-200">
            <form id="chatForm" class="flex space-x-2">
                @csrf
                <input type="text" id="messageInput" name="message" placeholder="Type your message..." class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500" autocomplete="off">
                <button type="submit" id="sendButton" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">Send</button>
            </form>
        </div>
    </div>
</div>

<script>
    const chatMessages = document.getElementById('chatMessages');
    const chatForm = document.getElementById('chatForm');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');

    chatMessages.scrollTop = chatMessages.scrollHeight;

    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const message = messageInput.value.trim();
        if (!message) return;

        messageInput.disabled = true;
        sendButton.disabled = true;
        sendButton.textContent = 'Sending...';

        addUserMessage(message);
        messageInput.value = '';

        try {
            const response = await fetch('{{ route('chatbot.send') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ message })
            });

            const data = await response.json();
            addBotMessage(data.response, data.timestamp);
        } catch (error) {
            addBotMessage('Sorry, I encountered an error. Please try again.', new Date().toLocaleTimeString());
        } finally {
            messageInput.disabled = false;
            sendButton.disabled = false;
            sendButton.textContent = 'Send';
            messageInput.focus();
        }
    });

    function addUserMessage(message) {
        const time = new Date().toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        const userInitial = '{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}';
        
        const messageHtml = `
            <div class="flex items-start space-x-3 justify-end">
                <div class="bg-blue-500 text-white rounded-lg rounded-tr-none p-4 max-w-md">
                    <p class="text-sm">${escapeHtml(message)}</p>
                    <p class="text-xs text-blue-100 mt-1">${time}</p>
                </div>
                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white flex-shrink-0">${userInitial}</div>
            </div>
        `;
        
        chatMessages.insertAdjacentHTML('beforeend', messageHtml);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function addBotMessage(message, time) {
        const messageHtml = `
            <div class="flex items-start gap-3 max-w-[85%]">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600">🤖</div>
                <div class=""bg-gray-100 text-gray-800 px-4 py-3 rounded-xl rounded-tl-none text-sm leading-relaxed">
                    <p class="text-sm text-gray-800 whitespace-pre-line">${escapeHtml(message)}</p>
                    <p class="text-xs text-gray-500 mt-1">${time}</p>
                </div>
            </div>
        `;
        
        chatMessages.insertAdjacentHTML('beforeend', messageHtml);
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    function sendQuickMessage(message) {
        messageInput.value = message;
        chatForm.dispatchEvent(new Event('submit'));
    }

    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
</script>
@endsection