@props(['route', 'match', 'label'])
{{-- Link sidebar admin; ikon (SVG Lucide) lewat slot. --}}
<a href="{{ route($route) }}"
   class="group flex items-center py-2 mt-1 text-base font-medium rounded-md transition-all duration-200 {{ request()->routeIs($match) ? 'bg-blue-100 dark:bg-blue-900 text-blue-900 dark:text-blue-100' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 hover:text-gray-900 dark:hover:text-gray-100' }}"
   x-bind:class="{'px-2': !sidebarMinimized, 'px-2 justify-center': sidebarMinimized}"
   x-bind:title="sidebarMinimized ? @js($label) : ''">
    <svg class="flex-shrink-0 w-6 h-6" x-bind:class="{'mr-4': !sidebarMinimized, 'mr-0': sidebarMinimized}"
         xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{{ $slot }}</svg>
    <span class="transition-all duration-300" x-bind:class="{'opacity-0 w-0': sidebarMinimized, 'opacity-100': !sidebarMinimized}" x-show="!sidebarMinimized">{{ $label }}</span>
</a>
