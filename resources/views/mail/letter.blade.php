<x-mail-layout :reply-address="$sign['email']">
  <p style="margin-top:0">{{ $letter->salutation() }},</p>
  @foreach (preg_split('/\n\s*\n/', trim($letter->mail_body)) as $para)
  <p>{!! nl2br(e($para)) !!}</p>
  @endforeach
  <p style="background:#E3F1E5;border-radius:10px;padding:12px 14px;margin:20px 0">
    <b>Pièce(s) jointe(s) :</b> notre courrier officiel (PDF) @foreach ((array) ($letter->files ?? []) as $name), {{ $name }} @endforeach.
  </p>
  <p style="margin-bottom:0">Bien cordialement,<br>
    <b>{{ $sign['author'] }}</b><br>
    {{ $sign['role'] }}<br>
    <span style="color:#55685B">{{ $sign['title'] }} : {{ $sign['name'] }} · {{ $sign['phone'] }}</span></p>
</x-mail-layout>
