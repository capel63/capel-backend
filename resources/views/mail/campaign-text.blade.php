@php
    $text = preg_replace('#<br\s*/?>|</(p|div|li|h[1-3]|blockquote)>#i', "\n", $campaign['body_html']);
    $text = str_replace(['&nbsp;', '&amp;', '&lt;', '&gt;'], [' ', '&', '<', '>'], preg_replace('/<[^>]+>/', '', $text));
    $text = trim(preg_replace("/\n{3,}/", "\n\n", $text));
@endphp
@if ($campaign['heading']){!! $campaign['heading'] !!}

@endif
{!! $text !!}
@if ($campaign['button_text'] && $campaign['button_url'])

{!! $campaign['button_text'] !!}: {!! $campaign['button_url'] !!}
@endif

To unsubscribe: {!! $unsubscribeUrl !!}

(c) {!! $year !!} Capel. All Rights Reserved. Developed by Capel Infosys.
