<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { font-family: 'Inter', sans-serif; }

        /* Scrollbar sidebar */
        .chat-scroll::-webkit-scrollbar { width: 4px; }
        .chat-scroll::-webkit-scrollbar-track { background: transparent; }
        .chat-scroll::-webkit-scrollbar-thumb { background: #374151; border-radius: 4px; }

        /* Typing animation */
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:0} }
        .typing-dot { animation: blink 1.2s infinite; }
        .typing-dot:nth-child(2) { animation-delay: 0.2s; }
        .typing-dot:nth-child(3) { animation-delay: 0.4s; }

        /* Glow effect on input */
        .ai-input:focus { box-shadow: 0 0 0 2px rgba(99,102,241,0.5); }

        /* Message appear animation */
        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .msg-animate { animation: fadeSlideIn 0.25s ease-out forwards; }

        /* Prose for AI response */
        .ai-prose p { margin-bottom: 0.5rem; }
        .ai-prose ul { list-style: disc; padding-left: 1.2rem; }
        .ai-prose code { background: rgba(255,255,255,0.1); padding: 1px 4px; border-radius: 3px; font-size: 0.85em; }
    </style>
</head>
<body class="antialiased bg-gray-950 text-white overflow-hidden">

<div class="flex h-screen w-screen" x-data="chatApp()" x-init="init()">

    {{-- ═══════════════════════════════════════
         LEFT SIDEBAR — AI Chat
    ═══════════════════════════════════════ --}}
    <aside class="w-80 flex-shrink-0 flex flex-col bg-gray-900 border-r border-gray-800 h-full">

        {{-- Sidebar Header --}}
        <div class="flex items-center gap-3 px-4 py-4 border-b border-gray-800 bg-gray-900/80 backdrop-blur">
            <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-white truncate">AI Assistant</p>
                <p class="text-xs text-gray-400 truncate" x-text="modelName"></p>
            </div>
            {{-- Clear chat button --}}
            <button @click="clearChat()" title="Clear chat"
                class="text-gray-500 hover:text-gray-300 transition-colors p-1 rounded">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </div>

        {{-- Messages Area --}}
        <div id="chat-messages"
             class="chat-scroll flex-1 overflow-y-auto px-3 py-4 space-y-3"
             x-ref="messages">

            {{-- Welcome message --}}
            <template x-if="messages.length === 0">
                <div class="flex flex-col items-center justify-center h-full text-center px-4 py-8">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-3 3v-3z"/>
                        </svg>
                    </div>
                    <p class="text-gray-300 text-sm font-medium">Tanya apa saja</p>
                    <p class="text-gray-500 text-xs mt-1 leading-relaxed">Ketik pesan di bawah untuk memulai percakapan dengan AI.</p>
                </div>
            </template>

            {{-- Chat messages --}}
            <template x-for="(msg, index) in messages" :key="index">
                <div class="msg-animate">
                    {{-- User message --}}
                    <template x-if="msg.role === 'user'">
                        <div class="flex justify-end mb-1">
                            <div class="max-w-[85%] bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-3 py-2 text-sm leading-relaxed"
                                 x-text="msg.content">
                            </div>
                        </div>
                    </template>

                    {{-- AI message --}}
                    <template x-if="msg.role === 'assistant'">
                        <div class="flex gap-2 mb-1">
                            <div class="w-6 h-6 rounded-full bg-indigo-600/30 border border-indigo-500/40 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-3 h-3 text-indigo-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/>
                                </svg>
                            </div>
                            <div class="max-w-[85%] bg-gray-800 text-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm leading-relaxed ai-prose"
                                 x-html="msg.html || msg.content">
                            </div>
                        </div>
                    </template>

                    {{-- Error message --}}
                    <template x-if="msg.role === 'error'">
                        <div class="flex gap-2 mb-1">
                            <div class="max-w-[85%] bg-red-900/40 border border-red-700/40 text-red-300 rounded-2xl px-3 py-2 text-xs leading-relaxed"
                                 x-text="msg.content">
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- Typing indicator --}}
            <template x-if="isLoading">
                <div class="flex gap-2 msg-animate">
                    <div class="w-6 h-6 rounded-full bg-indigo-600/30 border border-indigo-500/40 flex items-center justify-center flex-shrink-0 mt-0.5">
                        <svg class="w-3 h-3 text-indigo-400" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 14.5v-9l6 4.5-6 4.5z"/>
                        </svg>
                    </div>
                    <div class="bg-gray-800 rounded-2xl rounded-tl-sm px-4 py-3 flex gap-1 items-center">
                        <span class="typing-dot w-1.5 h-1.5 bg-gray-400 rounded-full inline-block"></span>
                        <span class="typing-dot w-1.5 h-1.5 bg-gray-400 rounded-full inline-block"></span>
                        <span class="typing-dot w-1.5 h-1.5 bg-gray-400 rounded-full inline-block"></span>
                    </div>
                </div>
            </template>
        </div>

        {{-- Input Area --}}
        <div class="px-3 py-3 border-t border-gray-800 bg-gray-900">
            <div class="relative flex items-end gap-2 bg-gray-800 rounded-xl border border-gray-700 focus-within:border-indigo-500/60 transition-colors p-2">
                <textarea
                    x-model="inputText"
                    x-ref="input"
                    @keydown.enter.prevent="if(!$event.shiftKey && !isLoading) sendMessage()"
                    :disabled="isLoading"
                    rows="1"
                    placeholder="Tanya sesuatu... (Enter kirim)"
                    class="ai-input flex-1 bg-transparent text-sm text-white placeholder-gray-500 resize-none outline-none max-h-32 leading-relaxed py-0.5"
                    style="scrollbar-width: none;"
                    @input="autoResize($event.target)"
                ></textarea>
                <button
                    @click="sendMessage()"
                    :disabled="isLoading || !inputText.trim()"
                    :class="(isLoading || !inputText.trim()) ? 'opacity-40 cursor-not-allowed' : 'hover:bg-indigo-500 cursor-pointer'"
                    class="flex-shrink-0 w-7 h-7 bg-indigo-600 rounded-lg flex items-center justify-center transition-colors">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                    </svg>
                </button>
            </div>
            <p class="text-xs text-gray-600 mt-1.5 text-center">Shift+Enter untuk baris baru</p>
        </div>
    </aside>

    {{-- ═══════════════════════════════════════
         RIGHT — Main Dashboard Content
    ═══════════════════════════════════════ --}}
    <div class="flex-1 flex flex-col overflow-hidden">

        {{-- Top Nav --}}
        <header class="flex items-center justify-between px-6 py-3 bg-gray-900/60 border-b border-gray-800 backdrop-blur">
            <div class="flex items-center gap-3">
                <span class="text-lg font-bold text-white">Dashboard</span>
                <span class="text-xs text-gray-500 bg-gray-800 px-2 py-0.5 rounded-full">{{ config('app.name') }}</span>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-400">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="text-xs text-gray-500 hover:text-red-400 transition-colors border border-gray-700 hover:border-red-700/50 px-3 py-1 rounded-lg">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 overflow-y-auto p-6">
            <div class="grid grid-cols-3 gap-4 mb-6">
                {{-- Stats cards --}}
                @foreach([['Percakapan', '0', 'indigo'], ['Token Digunakan', '0', 'purple'], ['Hari Aktif', '1', 'blue']] as $stat)
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4 hover:border-gray-700 transition-colors">
                    <p class="text-xs text-gray-500 mb-1">{{ $stat[0] }}</p>
                    <p class="text-2xl font-bold text-white">{{ $stat[1] }}</p>
                    <div class="mt-2 h-0.5 w-8 bg-{{ $stat[2] }}-600 rounded"></div>
                </div>
                @endforeach
            </div>

            {{-- Welcome card --}}
            <div class="bg-gradient-to-br from-indigo-900/30 to-purple-900/20 border border-indigo-800/30 rounded-2xl p-6">
                <h2 class="text-xl font-semibold text-white mb-2">Selamat datang, {{ auth()->user()->name }}! 👋</h2>
                <p class="text-gray-400 text-sm leading-relaxed max-w-lg">
                    Gunakan panel AI di sebelah kiri untuk berinteraksi dengan asisten. Ketik pertanyaan atau permintaan, dan AI akan merespons secara langsung.
                </p>
                <div class="mt-4 flex gap-3">
                    <div class="text-xs text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 rounded-lg px-3 py-1.5">
                        💡 Coba tanya: "Jelaskan cara kerja Laravel"
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function chatApp() {
    return {
        messages: [],
        inputText: '',
        isLoading: false,
        modelName: 'Menghubungkan...',

        init() {
            // Load history dari localStorage
            const saved = localStorage.getItem('chat_history');
            if (saved) {
                try { this.messages = JSON.parse(saved); } catch(e) {}
            }
            this.fetchModelName();
            this.$nextTick(() => this.scrollToBottom());
        },

        async fetchModelName() {
            try {
                const res = await fetch('/chat/model');
                const data = await res.json();
                this.modelName = data.model || 'LLM Assistant';
            } catch(e) {
                this.modelName = 'LLM Assistant';
            }
        },

        async sendMessage() {
            const text = this.inputText.trim();
            if (!text || this.isLoading) return;

            // Add user message
            this.messages.push({ role: 'user', content: text });
            this.inputText = '';
            this.$nextTick(() => {
                this.autoResize(this.$refs.input);
                this.scrollToBottom();
            });

            this.isLoading = true;

            try {
                const res = await fetch('/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message: text,
                        history: this.messages.slice(-10) // kirim 10 pesan terakhir sbg context
                    }),
                });

                const data = await res.json();

                if (!res.ok) throw new Error(data.error || 'Server error');

                this.messages.push({
                    role: 'assistant',
                    content: data.message,
                    html: this.formatMarkdown(data.message)
                });

            } catch (err) {
                this.messages.push({
                    role: 'error',
                    content: '⚠️ Gagal: ' + err.message
                });
            } finally {
                this.isLoading = false;
                this.saveHistory();
                this.$nextTick(() => this.scrollToBottom());
            }
        },

        formatMarkdown(text) {
            // Simple markdown formatter
            return text
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.*?)\*/g, '<em>$1</em>')
                .replace(/`(.*?)`/g, '<code>$1</code>')
                .replace(/\n/g, '<br>');
        },

        clearChat() {
            this.messages = [];
            localStorage.removeItem('chat_history');
        },

        saveHistory() {
            try {
                localStorage.setItem('chat_history', JSON.stringify(this.messages.slice(-50)));
            } catch(e) {}
        },

        scrollToBottom() {
            const el = this.$refs.messages;
            if (el) el.scrollTop = el.scrollHeight;
        },

        autoResize(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 128) + 'px';
        },
    }
}
</script>
</body>
</html>
