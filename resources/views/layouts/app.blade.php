<!doctype html>
<html
  lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class="layout-menu-fixed layout-compact"
  data-assets-path="/assets/"
  data-template="vertical-menu-template-free">
  <head>
    @include('partials.head', ['title' => $title ?? 'Capel'])
  </head>

  <body data-lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    {{ $slot }}

    @unless ($withoutNetworkStatus ?? false)
      <livewire:network-status />
    @endunless

    @stack('scripts')
  </body>
</html>
