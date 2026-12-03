<!DOCTYPE html>
<html lang="en">
<body style="font-family: Georgia, 'Times New Roman', serif; background:#F8F6F1; color:#1C1917; padding:32px;">
  <div style="max-width:600px; margin:0 auto; background:#FFFFFF; border:1px solid #E5DFD3; padding:32px;">
    <div style="font-family: sans-serif; font-size:11px; letter-spacing:2px; text-transform:uppercase; color:#9A7B4F;">
      {{ $propertyName }}
    </div>
    <h1 style="font-size:24px; font-weight:500; margin:12px 0 16px; color:#1B342B;">
      {{ $headline }}
    </h1>
    <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size:14px; line-height:1.7; color:#44403C;">
      {!! nl2br(e($bodyText)) !!}
    </p>
    @if($actionUrl && $actionLabel)
      <p style="margin-top:24px;">
        <a href="{{ $actionUrl }}" style="display:inline-block; background:#1B342B; color:#FFFFFF; font-family:sans-serif; font-size:13px; text-decoration:none; padding:10px 20px;">
          {{ $actionLabel }}
        </a>
      </p>
    @endif
    <hr style="border:none; border-top:1px solid #E5DFD3; margin:28px 0 16px;">
    <p style="font-family:sans-serif; font-size:11px; color:#78716C; margin:0;">
      Cashless Property · Cards, Verified Bank Transfer &amp; Digital Links
    </p>
  </div>
</body>
</html>
