@php
    $body = str_replace('src="/api/uploads/campaigns/', 'src="/uploads/campaigns/', $campaign['body_html']);
    if ($embed) {
        $body = preg_replace_callback('#src="/uploads/campaigns/([\w-]+\.(?:png|jpe?g))"#i', function ($match) use ($embed, $message) {
            $file = $embed($match[1]);

            return is_file($file) ? 'src="'.$message->embed($file).'"' : $match[0];
        }, $body);
    }
    $body = str_replace('<img ', '<img style="display:block;max-width:100%;height:auto;margin:14px auto;border:0;border-radius:10px" ', $body);
    $logoSrc = $logo ?? $message->embed($logoFile);
    $button = 'display:inline-block;margin:4px;padding:13px 26px;border-radius:10px;background:#2563eb;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none';
@endphp
<x-mail.shell :logo="$logoSrc" :logo-height="$logoHeight">
    <x-slot:head><style>.capel-message h1,.capel-message h2,.capel-message h3{color:#0f172a;margin:18px 0 8px}.capel-message p{margin:0 0 12px}.capel-message a{color:#2563eb}.capel-message blockquote{margin:12px 0;padding:10px 16px;border-left:4px solid #2563eb;background:#eff6ff}</style></x-slot:head>
    @if ($campaign['heading'])
    <tr><td align="center" style="padding:34px 32px;background:#2563eb;background-image:linear-gradient(115deg,#1d4ed8,#4f46e5 55%,#7c3aed)">
      <div style="font-size:26px;font-weight:bold;color:#ffffff;line-height:1.3">{{ $campaign['heading'] }}</div>
    </td></tr>
    @endif
    <tr><td class="capel-message" style="padding:30px 32px 12px;font-size:15px;color:#334155;line-height:1.7">{!! $body !!}</td></tr>
    @if ($campaign['button_text'] && $campaign['button_url'])
    <tr><td align="center" style="padding:12px 32px 34px"><a href="{{ $campaign['button_url'] }}" style="{{ $button }}">{{ $campaign['button_text'] }}</a></td></tr>
    @else
    <tr><td style="padding-bottom:22px"></td></tr>
    @endif
    <tr><td align="center" style="padding:24px 32px;background:#0f172a">
      <div style="font-size:13px;color:#cbd5e1;line-height:1.8">
        <a href="mailto:{{ $supportEmail }}" style="color:#93c5fd;text-decoration:none">{{ $supportEmail }}</a> &nbsp;|&nbsp; {{ config('capel.contact.phone') }}
      </div>
      <div style="margin-top:8px;font-size:12px;color:#94a3b8;line-height:1.7">
        You are receiving this because you subscribed on our website. <a href="{{ $unsubscribeUrl }}" style="color:#93c5fd">Unsubscribe</a>
      </div>
      <div style="margin-top:14px;padding-top:14px;border-top:1px solid #1e293b;font-size:12px;color:#94a3b8">
        &copy; {{ $year }} <strong style="color:#ffffff">Capel</strong>. All Rights Reserved | Developed by <strong style="color:#ffffff">Capel Infosys</strong>
      </div>
    </td></tr>
</x-mail.shell>
