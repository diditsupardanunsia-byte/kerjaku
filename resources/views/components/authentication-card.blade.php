<div class="flex min-h-screen flex-col items-center bg-gray-50 pt-10 dark:bg-gray-900 sm:justify-center sm:pt-0 relative overflow-hidden">
  {{-- Background Decorative Elements --}}
  <div class="absolute -top-24 -left-24 w-96 h-96 bg-primary-500/10 rounded-full blur-[100px]"></div>
  <div class="absolute -bottom-24 -right-24 w-96 h-96 bg-indigo-500/10 rounded-full blur-[100px]"></div>
  
  <div class="relative z-10 transition-transform duration-500 hover:scale-[1.02]">
    {{ $logo }}
  </div>

  <div class="relative z-10 mt-8 w-[90%] sm:w-full overflow-hidden bg-white/80 backdrop-blur-xl border border-white px-8 py-10 shadow-[0_20px_50px_rgba(0,0,0,0.1)] dark:bg-gray-800/80 dark:border-white/5 sm:max-w-md sm:rounded-[2.5rem]">
    {{ $slot }}
  </div>
</div>
