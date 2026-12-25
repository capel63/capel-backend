@php
    $features = [
        ['New features', 'Be the first to know what is new on Capel.'],
        ['Offers', 'Updates about offers from sellers on the platform.'],
        ['Business tips', 'Ideas to present your products better.'],
    ];
    $button = 'display:inline-block;margin:4px;padding:13px 26px;border-radius:10px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none';
@endphp
<x-mail.shell :logo="$message->embed($logoFile)" :logo-height="$logoHeight">
    <tr><td align="center" style="padding:36px 32px;background:#2563eb;background-image:linear-gradient(115deg,#1d4ed8,#4f46e5 55%,#7c3aed)">
      <div style="font-size:26px;font-weight:bold;color:#ffffff;line-height:1.3">Thank you for subscribing!</div>
      <div style="margin-top:8px;font-size:15px;color:#e0e7ff;line-height:1.6">You are now part of the Capel community.</div>
    </td></tr>
    <tr><td style="padding:30px 32px 8px">
      <p style="margin:0 0 14px;font-size:15px;color:#334155;line-height:1.7">Hello,</p>
      <p style="margin:0 0 18px;font-size:15px;color:#334155;line-height:1.7">
        <strong style="color:#1d4ed8">{{ $email }}</strong> has been added to our updates list. Here is what you can look forward to:
      </p>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        @foreach ($features as [$title, $text])
          <tr>
            <td width="34" valign="top" style="padding:8px 0"><div style="width:24px;height:24px;border-radius:12px;background:#dbeafe;color:#1d4ed8;text-align:center;line-height:24px;font-size:14px;font-weight:bold">&#10003;</div></td>
            <td style="padding:8px 0;font-size:14px;line-height:1.6;color:#475569"><strong style="color:#0f172a">{{ $title }}</strong><br>{{ $text }}</td>
          </tr>
        @endforeach
      </table>
    </td></tr>
    <tr><td align="center" style="padding:22px 32px 34px">
      <a href="{{ $websiteUrl }}" style="{{ $button }};background:#2563eb">Visit Capel</a>
      <a href="{{ $playStoreUrl }}" style="{{ $button }};background:#0f172a">Get on Play Store</a>
    </td></tr>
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
