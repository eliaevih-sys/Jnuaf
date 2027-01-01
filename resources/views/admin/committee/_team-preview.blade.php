{{-- Aperçu page Équipe : section, fonction, « pays · ville », et ce qui manque pour apparaître. --}}
@if (! $ok)
  <span class="muted">—</span>
@elseif (! $p)
  <span class="muted">Jamais affiché (compte technique)</span>
@else
  <span style="display:block;font-size:.85rem;line-height:1.35"><b>{{ $p['group'] }}</b><br>{{ $p['role'] }}@if ($p['scope'])<br><span class="muted">{{ $p['scope'] }}</span>@else<br><span class="muted" style="color:#B4531A">ville / pays à préciser</span>@endif</span>
  @if ($consent && $photo)
    <span class="badge" style="margin-top:4px">Affiché</span>
  @else
    <span class="muted" style="display:block;font-size:.8rem;margin-top:4px">Non affiché : {{ collect([$consent ? null : 'accord', $photo ? null : 'photo'])->filter()->implode(' et ') }} manquant(s)</span>
  @endif
@endif
