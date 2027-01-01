<x-mail-layout :reply-address="config('jnuaf.contact_email', 'contact@jnuaf.org')">
  <h1 style="margin:0 0 16px;color:#14592A;font-size:22px;line-height:1.35">Bonjour{{ $first !== '' ? ' '.$first : '' }},</h1>
  @if ($team === 'Transcription')
  <p style="margin:0 0 12px">Voici la transcription de votre échange avec {{ config('jnuaf.assistant_name', 'PHENIXIA') }}, comme demandé. Pour toute question, répondez simplement à cet e-mail ou écrivez à contact@jnuaf.org.</p>
  @else
  <p style="margin:0 0 12px">Votre demande est bien transmise à <strong>{{ $team }}</strong>. Un membre de l’équipe vous répondra par e-mail. Pour compléter votre demande, répondez simplement à ce message.</p>
  @endif
  <p style="margin:0 0 8px;font-size:13px;color:#55685B">Référence : <strong>{{ $ref }}</strong></p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:14px 0;border-collapse:collapse">
    @foreach ($lines as $l)
      <tr><td style="padding:8px 12px;border-left:3px solid {{ $l['who'] === 'Vous' ? '#F26B1D' : '#1E7B35' }};background:#F7FAF6;font-size:14px;line-height:1.5">
        <strong style="color:{{ $l['who'] === 'Vous' ? '#B4531A' : '#14592A' }}">{{ $l['who'] }}</strong><br>{!! nl2br(e($l['text'])) !!}
      </td></tr>
      <tr><td style="height:6px"></td></tr>
    @endforeach
  </table>
  <p style="margin:12px 0 0">À très vite,<br>{{ config('jnuaf.assistant_name', 'PHENIXIA') }}, l’assistant de la JNUAF</p>
</x-mail-layout>
