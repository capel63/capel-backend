<!doctype html>
<html
  lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  class="layout-menu-fixed layout-compact"
  data-assets-path="/assets/"
  data-template="vertical-menu-template-free">
  <head>
    @include('partials.head', ['title' => $title ?? 'Capel Business'])
    <link rel="stylesheet" href="{{ \App\Support\AssetUrl::versioned('/css/business/sweetalert2.min.css') }}" />
  </head>

  <body data-lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    {{ $slot }}

    <x-business.toasts />
    <livewire:network-status />

    @stack('scripts')
  </body>
</html>
