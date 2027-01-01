<x-mail-layout>
  <p style="margin-top:0">Bonjour {{ $parent->first_name }},</p>
  <p><b>{{ $reply->publicName() }}</b> a répondu à votre commentaire sur l’article « {{ $parent->post->title }} » :</p>
  <p style="background:#E3F1E5;border-radius:10px;padding:12px 14px">{!! \App\Models\PostComment::linkify(\Illuminate\Support\Str::limit($reply->body, 600)) !!}</p>
  <p style="text-align:center;margin:24px 0">
    <a href="{{ $url }}" style="background:#F26B1D;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:999px;display:inline-block">Voir la réponse</a>
  </p>
  <p style="margin-bottom:0">Vous pouvez lui répondre directement sous son message.<br><br>À bientôt sur le blog,<br>PHENIXIA, pour l’équipe JNUAF</p>
</x-mail-layout>
