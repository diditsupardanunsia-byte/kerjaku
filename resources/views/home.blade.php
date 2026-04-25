<x-app-layout>
    {{-- Brand Header (Indigo/Premium Background) --}}
    <div class="relative bg-gradient-to-br from-indigo-700 via-primary-600 to-indigo-900 dark:from-gray-900 dark:via-primary-950 dark:to-black pb-24 pt-8 sm:pt-12 rounded-b-[3rem] shadow-2xl overflow-hidden border-b border-white/10 transition-all duration-500">
        {{-- Background Pattern & Effects --}}
        <div class="absolute inset-0 opacity-[0.05] bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAiIGhlaWdodD0iMjAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PGNpcmNsZSBjeD0iMSIgY3k9IjEiIHI9IjEiIGZpbGw9IiNmZmYiLz48L3N2Zz0=')]"></div>
        <div class="absolute -top-24 -right-24 w-96 h-96 bg-white/10 rounded-full blur-[100px] animate-pulse"></div>
        <div class="absolute -bottom-12 -left-12 w-64 h-64 bg-primary-400/10 rounded-full blur-[80px]"></div>

        <div class="mx-auto max-w-7xl px-6 sm:px-8 lg:px-12 relative z-10">
             <div class="flex items-center justify-between text-white">
                {{-- Welcome Text (Left) --}}
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="h-1 w-4 bg-primary-400 rounded-full"></span>
                        <p class="text-primary-100/80 dark:text-gray-400 text-[10px] font-black uppercase tracking-[0.2em] leading-none">{{ __('Welcome back') }}</p>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black leading-tight text-white dark:text-gray-100 tracking-tight">
                        {{ explode(' ', Auth::user()->name)[0] }}<span class="text-primary-300">!</span>
                    </h1>
                </div>

                {{-- Profile Picture (Right) --}}
                <div class="group relative">
                    <div class="absolute -inset-1 bg-gradient-to-tr from-primary-400 to-white/20 rounded-full blur opacity-25 group-hover:opacity-50 transition duration-500"></div>
                    <div class="relative h-14 w-14 rounded-full border-2 border-white/30 dark:border-white/10 shadow-2xl overflow-hidden shrink-0 transition-transform duration-300 group-hover:scale-105">
                         <img class="h-full w-full object-cover" src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Overlapping Content Container --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 -mt-20 relative z-20 pb-12 space-y-6">
         
         {{-- Attendance Command Center (Floating) --}}
         <div>
             @livewire('home-attendance-status')
         </div>

          {{-- Quick Actions Grid --}}
          <div class="space-y-4">
             <h3 class="text-[11px] font-black text-gray-400 dark:text-gray-500 mb-2 px-1 uppercase tracking-[0.25em] flex items-center gap-3">
                 <span class="h-px w-6 bg-gray-200 dark:bg-gray-800"></span>
                 {{ __('My Menu') }}
             </h3>
             <div class="bg-white/50 dark:bg-gray-800/50 backdrop-blur-xl rounded-[2rem] p-4 border border-gray-100 dark:border-white/5 shadow-sm">
                 @livewire('quick-actions')
             </div>
          </div>
 
          {{-- Widgets --}}
          <div class="space-y-4">
             <div class="flex items-center justify-between mb-2 px-1">
                 <h3 class="text-[11px] font-black text-gray-400 dark:text-gray-500 uppercase tracking-[0.25em] flex items-center gap-3">
                     <span class="h-px w-6 bg-gray-200 dark:bg-gray-800"></span>
                     {{ __('Happening Now') }}
                 </h3>
                 <a href="{{ route('notifications') }}" class="text-[10px] font-extrabold text-primary-600 dark:text-primary-400 hover:text-primary-700 transition-all uppercase tracking-widest bg-primary-50 dark:bg-primary-950/30 px-3 py-1 rounded-full">{{ __('View All') }}</a>
             </div>
             @livewire('upcoming-events-widget')
          </div>
    </div>

    @push('scripts')
    {{-- Scripts handled by layout --}}
    <script>
        if (sessionStorage.getItem('force_reload_next')) {
            sessionStorage.removeItem('force_reload_next');
            window.location.reload();
        }
    </script>
    @endpush
</x-app-layout>
