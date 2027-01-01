@extends('proposal.layout')

@section('title', 'Ma route JNUAF · JNUAF')

@section('content')
@php
  $u = fn ($r, $a = '') => \Illuminate\Support\Facades\Route::has($r) ? route($r).$a : route('home');
  $routes = [
    'lyceenne' => ['🎒', 'Lycéenne ou collégienne', [['Découvrir les métiers du numérique', 'Une journée pour voir ce que font vraiment les femmes de la tech.', $u('v2.programmes')], ['Trouver un événement près de chez moi', 'La Tournée du Numérique passe peut-être dans ton établissement.', $u('v2.agenda')], ['M’inscrire gratuitement', 'Badge envoyé par e-mail (accord d’un parent si tu as moins de 15 ans).', $u('v2.register')], ['Lire des parcours inspirants', 'Elles étaient à ta place il y a quelques années.', $u('v2.stories')]]],
    'etudiante' => ['🎓', 'Étudiante', [['Participer à la prochaine JNUAF', 'Conférences, ateliers, rencontres avec les entreprises.', $u('v2.register')], ['Déposer mon CV dans la Boîte à CV VIP', 'Les entreprises partenaires y cherchent stages et alternances.', $u('v2.cvbox')], ['Trouver une mentor', 'Une professionnelle pour vous guider.', $u('v2.mentors')], ['Ressources : bourses, stages, formations', 'Une sélection vérifiée par l’équipe.', $u('v2.resources')]]],
    'pro' => ['👩‍💻', 'Professionnelle du numérique', [['Devenir mentor ou intervenant(e)', 'Partager votre parcours, inspirer la relève.', $u('v2.register')], ['Rejoindre le comité', 'Organiser la JNUAF dans votre ville.', $u('v2.committee')], ['Découvrir les programmes', 'Tournée, mentorat, Boîte à CV VIP.', $u('v2.programmes')]]],
    'reconversion' => ['🔄', 'En reconversion', [['Découvrir les métiers', 'IA, cybersécurité, data, développement…', $u('v2.programmes')], ['Ressources de formation', 'Bootcamps, certifications, financements.', $u('v2.resources')], ['Trouver une mentor', 'Échanger avec quelqu’un qui est passé par là.', $u('v2.mentors')], ['Participer à la JNUAF', 'Rencontrer les entreprises qui recrutent.', $u('v2.register')]]],
    'benevole' => ['🤝', 'Je veux m’engager', [['Rejoindre le comité d’organisation', 'Communication, partenariats, tech, logistique…', $u('v2.committee')], ['Être bénévole le jour J', 'Accueil, orientation, animation.', $u('v2.register')], ['Rencontrer l’équipe', 'Les visages de la JNUAF.', $u('v2.team')]]],
    'entreprise' => ['🏢', 'Entreprise', [['Découvrir les offres de partenariat', 'Visionnaire, Formation, Employabilité, Innovation…', $u('v2.partners', '#partner-form')], ['Accéder aux talents', 'Boîte à CV VIP, espace de recrutement.', $u('v2.partners')], ['Intervenir ou mentorer', 'Vos collaboratrices comme role models.', $u('v2.register')]]],
    'ecole' => ['🏫', 'École ou institution', [['Accueillir la Tournée du Numérique', 'Demander une intervention dans votre établissement.', $u('v2.campus', '#demande')], ['Devenir partenaire institutionnel', 'Salles, mobilisation, mise en relation.', $u('v2.partners', '#partner-form')], ['Voir notre impact', 'Des chiffres vérifiés, avec leurs sources.', $u('v2.impact')]]],
  ];

  ob_start();
@endphp
<div class="rt-choices" role="tablist" aria-label="Choisissez votre profil">
  @foreach ($routes as $k => [$ico, $label])<button type="button" role="tab" data-r="{{ $k }}" aria-selected="false"><span aria-hidden="true">{{ $ico }}</span>{{ $label }}</button>@endforeach
</div>
@foreach ($routes as $k => [$ico, $label, $steps])
  <ol class="rt-steps" id="rt-{{ $k }}" hidden>
    @foreach ($steps as $i => [$t, $d, $href])<li style="--d:{{ $i * 90 }}ms"><span class="rt-n">{{ $i + 1 }}</span><div><b>{{ $t }}</b><p>{{ $d }}</p></div><a class="btn btn-ghost" href="{{ $href }}">J’y vais →</a></li>@endforeach
  </ol>
@endforeach
<script>
(function () {
  var btns = document.querySelectorAll('.rt-choices button');
  btns.forEach(function (b) { b.addEventListener('click', function () {
    btns.forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); x.classList.toggle('on', x === b); });
    document.querySelectorAll('.rt-steps').forEach(function (o) { o.hidden = o.id !== 'rt-' + b.dataset.r; });
    var o = document.getElementById('rt-' + b.dataset.r); if (o) o.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }); });
})();
</script>
@php
  $routesHtml = ob_get_clean();

  $page = [
    'eyebrow' => 'Ma route JNUAF',
    'title' => ['Vous êtes', 'qui ?'],
    'lead' => 'Choisissez votre profil : nous vous proposons le parcours le plus utile, étape par étape.',
    'meta' => ['7 profils', 'Un parcours personnalisé', 'Inscription gratuite'],
    'blocks' => [
      [
        'type' => 'steps',
        'eyebrow' => 'Comment ça marche',
        'title' => 'Trois étapes pour <em>bien commencer</em>',
        'items' => [
          ['Choisissez votre profil', 'Lycéenne, étudiante, professionnelle, entreprise, école… chaque parcours est différent.'],
          ['Suivez les étapes proposées', 'Inscription, événement, programme, mentorat ou partenariat : un chemin clair et gratuit.'],
          ['Avancez avec la communauté', 'Rencontres, ressources et accompagnement tout au long de l’année.'],
        ],
        'icons' => ['👤', '🧭', '🤝'],
      ],
      [
        'type' => 'html',
        'eyebrow' => 'Parcours',
        'title' => 'Votre route, <em>étape par étape</em>',
        'html' => $routesHtml,
      ],
    ],
    'cta' => [
      'title' => 'Prêt(e) à suivre votre route ?',
      'text' => 'L’inscription est gratuite et ouverte à toutes les participantes.',
      'label' => 'S’inscrire',
      'href' => route('v2.register'),
    ],
  ];
@endphp
@include('proposal.partials.page-content', ['page' => $page, 'slug' => 'route'])
@endsection
