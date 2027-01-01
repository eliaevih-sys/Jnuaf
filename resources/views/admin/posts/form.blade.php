@extends('layouts.admin')



@section('title', $post->exists ? "Modifier l'article" : 'Nouvel article')



@section('content')



<div class="page-head"><h1>{{ $post->exists ? "✏️ Modifier l'article" : '📝 Nouvel article' }}</h1><a class="btn ghost" href="{{ route('admin.posts.index') }}">← Tous les articles</a></div>



@php($folders = collect(glob(public_path('images/galerie/*'), GLOB_ONLYDIR) ?: [])->map(fn ($d) => basename($d))->sort()->values())
@php($kept = (array) old('gallery_keep', (array) $post->gallery_images))
{{-- Lot 38 : éditeur en deux colonnes (contenu / réglages), aperçus, compteurs et photos du carrousel. --}}
<form id="post-form" class="pe" method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}">
  @csrf
  @if ($post->exists) @method('PUT') @endif
  @if ($errors->any())<div class="errors" style="grid-column:1/-1">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

  <div class="pe-main">
    <div class="card pe-card">
      <label class="pe-title">Titre <small class="pe-count" data-for="pe-t" data-max="70"></small>
        <input id="pe-t" type="text" name="title" value="{{ old('title', $post->title) }}" required maxlength="200" placeholder="Un titre clair et accrocheur">
      </label>
      <label>Adresse de l'article <small class="muted">(remplie automatiquement)</small>
        <span class="pe-slug"><span>/actualites/</span><input id="pe-s" type="text" name="slug" value="{{ old('slug', $post->slug) }}" maxlength="200"></span>
      </label>
      <label>Résumé (affiché sur la liste et dans Google) <small class="pe-count" data-for="pe-e" data-max="160"></small>
        <textarea id="pe-e" name="excerpt" rows="2" maxlength="500" placeholder="2 phrases qui donnent envie de lire">{{ old('excerpt', $post->excerpt) }}</textarea>
      </label>
      <div class="pe-label">Contenu</div>
      <textarea name="content" id="content-field" rows="20" style="width:100%">{{ old('content', $post->content) }}</textarea>
    </div>

    <div class="card pe-card">
      <h2 class="pe-h">📸 Photos du carrousel <small class="muted">(en bas de l'article)</small></h2>
      <p class="muted pe-help">Le carrousel s'affiche à partir de <b>2 photos</b>. Une seule photo s'affiche simplement ; aucune : rien n'apparaît.</p>
      <div class="pe-drop" id="pe-drop">
        <input type="file" name="gallery_files[]" id="pe-files" accept="image/jpeg,image/png,image/webp" multiple>
        <span>Glissez vos photos ici ou <u>cliquez pour choisir</u> (JPG, PNG, WebP · 6 Mo max · 20 par envoi)</span>
      </div>
      <ul class="pe-thumbs" id="pe-thumbs">
        @foreach ($kept as $p)
          <li draggable="true"><input type="hidden" name="gallery_keep[]" value="{{ $p }}"><img src="{{ url('medias/'.$p) }}" alt=""><button type="button" class="pe-del" aria-label="Retirer">✕</button></li>
        @endforeach
      </ul>
      <label>Ou utiliser un dossier de la Galerie (si aucune photo n'est ajoutée ci-dessus)
        <select name="gallery"><option value="">— Aucun —</option>@foreach ($folders as $f)<option value="{{ $f }}" @selected(old('gallery', $post->gallery) === $f)>{{ $f }}</option>@endforeach</select>
      </label>
    </div>
  </div>

  <aside class="pe-side">
    <div class="card pe-card pe-sticky">
      <h2 class="pe-h">Publication</h2>
      <p class="muted" style="margin:0 0 10px">Statut : <b>{{ $post->exists ? ($post->status === 'published' ? 'Publié' : 'Brouillon') : 'Nouveau brouillon' }}</b>@if ($post->published_at) · {{ $post->published_at->format('d/m/Y') }}@endif</p>
      <button class="btn btn-green" type="submit" style="width:100%;justify-content:center">💾 Enregistrer</button>
      @if ($post->exists && $post->status === 'published')<a class="btn ghost" style="width:100%;justify-content:center;margin-top:8px" href="{{ route('blog.show', $post->slug) }}" target="_blank" rel="noopener">👁️ Voir l'article</a>@endif
    </div>
    <div class="card pe-card">
      <h2 class="pe-h">Image de couverture</h2>
      <label class="pe-cover" id="pe-cover">
        <img id="pe-cover-img" src="{{ $post->coverUrl() }}" alt="" @if (! $post->coverUrl()) hidden @endif>
        <span id="pe-cover-txt" @if ($post->coverUrl()) hidden @endif>🖼️ Choisir une image<br><small>1200 × 630 conseillé</small></span>
        <input type="file" name="cover" id="pe-cover-in" accept="image/*">
      </label>
    </div>
    <div class="card pe-card">
      <h2 class="pe-h">Classement</h2>
      <label>Catégorie<input type="text" name="category" value="{{ old('category', $post->category) }}" list="pe-cats" placeholder="Ex. Retour d'édition"></label>
      <datalist id="pe-cats">@foreach (\App\Models\Post::query()->whereNotNull('category')->distinct()->pluck('category') as $c)<option value="{{ $c }}">@endforeach</datalist>
      <label>Mots-clés (séparés par des virgules)<input type="text" name="tags" value="{{ old('tags', $post->tags) }}" placeholder="IA, cybersécurité, Abidjan"></label>
    </div>
    <div class="card pe-card pe-google">
      <h2 class="pe-h">Aperçu Google</h2>
      <div class="pe-g-url">jnuaf.org › actualites › <span id="pe-g-slug">{{ $post->slug ?: 'adresse' }}</span></div>
      <div class="pe-g-title" id="pe-g-title">{{ $post->title ?: 'Titre de l’article' }}</div>
      <div class="pe-g-desc" id="pe-g-desc">{{ $post->excerpt ?: 'Le résumé apparaîtra ici.' }}</div>
    </div>
  </aside>
</form>
<style>
.pe{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:16px;align-items:start}
.pe-main,.pe-side{display:grid;gap:16px}
.pe-card{display:grid;gap:12px}
.pe-h{margin:0;font-size:1rem}
.pe-help{margin:-4px 0 0;font-size:.85rem}
.pe-label{font-weight:700;font-size:.82rem;color:var(--muted)}
.pe-title input{font-size:1.25rem!important;font-weight:700}
.pe-count{float:right;font-weight:700}.pe-count.over{color:var(--orange)}
.pe-slug{display:flex;align-items:center;border:1.5px solid var(--line);border-radius:12px;overflow:hidden;background:#fff}
.pe-slug span{padding:0 4px 0 10px;color:var(--muted);font-size:.85rem;white-space:nowrap}
.pe-slug input{border:0!important;box-shadow:none!important;border-radius:0!important}
.pe-drop{position:relative;border:2px dashed var(--line);border-radius:16px;padding:22px;text-align:center;color:var(--muted);transition:all .2s;background:#FBFDFB}
.pe-drop.on{border-color:var(--green);background:var(--green-soft)}
.pe-drop input{position:absolute;inset:0;opacity:0;cursor:pointer}
.pe-thumbs{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:10px}
.pe-thumbs li{position:relative;border-radius:12px;overflow:hidden;aspect-ratio:4/3;background:var(--green-soft);cursor:grab;box-shadow:var(--shadow)}
.pe-thumbs li.new{outline:2px solid var(--orange)}
.pe-thumbs img{width:100%;height:100%;object-fit:cover;display:block}
.pe-del{position:absolute;top:6px;right:6px;border:0;width:26px;height:26px;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;cursor:pointer}
.pe-sticky{position:sticky;top:12px}
.pe-cover{position:relative;display:grid;place-items:center;min-height:150px;border:2px dashed var(--line);border-radius:16px;overflow:hidden;text-align:center;color:var(--muted);cursor:pointer}
.pe-cover img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0}
.pe-cover input{position:absolute;inset:0;opacity:0;cursor:pointer}
.pe-google{font-family:Arial,sans-serif}
.pe-g-url{font-size:.78rem;color:#4d5156}.pe-g-title{color:#1a0dab;font-size:1.05rem;line-height:1.3}.pe-g-desc{color:#4d5156;font-size:.85rem;line-height:1.45}
@media (max-width:980px){.pe{grid-template-columns:1fr}.pe-sticky{position:static}}
</style>
<script>
(function () {
  var t = document.getElementById('pe-t'), sl = document.getElementById('pe-s'), ex = document.getElementById('pe-e'), slugTouched = !!sl.value;
  function slugify(v) { return v.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90); }
  function counts() {
    document.querySelectorAll('.pe-count').forEach(function (c) { var el = document.getElementById(c.dataset.for), n = el.value.length, m = +c.dataset.max; c.textContent = n + ' / ' + m; c.classList.toggle('over', n > m); });
    document.getElementById('pe-g-title').textContent = t.value || 'Titre de l’article';
    document.getElementById('pe-g-desc').textContent = ex.value || 'Le résumé apparaîtra ici.';
    document.getElementById('pe-g-slug').textContent = sl.value || 'adresse';
  }
  t.addEventListener('input', function () { if (!slugTouched) sl.value = slugify(t.value); counts(); });
  sl.addEventListener('input', function () { slugTouched = true; counts(); });
  ex.addEventListener('input', counts); counts();
  // Couverture : aperçu immédiat.
  var ci = document.getElementById('pe-cover-in');
  ci.addEventListener('change', function () { var f = ci.files[0]; if (!f) return; var img = document.getElementById('pe-cover-img'); img.src = URL.createObjectURL(f); img.hidden = false; document.getElementById('pe-cover-txt').hidden = true; });
  // Photos du carrousel : aperçu des nouvelles, retrait, réordonnancement par glisser-déposer.
  var drop = document.getElementById('pe-drop'), files = document.getElementById('pe-files'), list = document.getElementById('pe-thumbs');
  ['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.add('on'); }); });
  ['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('on'); }); });
  files.addEventListener('change', function () {
    list.querySelectorAll('li.new').forEach(function (li) { li.remove(); });
    Array.prototype.forEach.call(files.files, function (f) { var li = document.createElement('li'); li.className = 'new'; li.title = 'Nouvelle photo (ajoutée à l’enregistrement)'; var img = document.createElement('img'); img.src = URL.createObjectURL(f); li.appendChild(img); list.appendChild(li); });
  });
  list.addEventListener('click', function (e) { if (e.target.classList.contains('pe-del')) e.target.closest('li').remove(); });
  var dragged = null;
  list.addEventListener('dragstart', function (e) { dragged = e.target.closest('li'); });
  list.addEventListener('dragover', function (e) { e.preventDefault(); var over = e.target.closest('li'); if (over && dragged && over !== dragged && !over.classList.contains('new') && !dragged.classList.contains('new')) { var r = over.getBoundingClientRect(); list.insertBefore(dragged, (e.clientX - r.left) > r.width / 2 ? over.nextSibling : over); } });
})();
</script>



<script src="{{ asset('vendor/tinymce/tinymce.min.js') }}"></script>

<script>

(function () {

  var uploadUrl = "{{ route('admin.posts.upload-image') }}";

  var token = document.querySelector("meta[name=csrf-token]").content;

  function upload(file, name) {

    var fd = new FormData();

    fd.append("image", file, name || file.name);

    return fetch(uploadUrl, {method:"POST", headers:{"X-CSRF-TOKEN":token, "Accept":"application/json"}, body:fd})

      .then(function (r) { return r.json(); })

      .then(function (d) { if (d && d.url) { return d.url; } throw new Error("Echec du televersement"); });

  }

  tinymce.init({

    selector: "#content-field",

    license_key: "gpl",

    promotion: false,

    branding: false,

    height: 520,

@if (file_exists(public_path('vendor/tinymce/langs/fr_FR.js')))

    language: "fr_FR",

    language_url: "{{ asset('vendor/tinymce/langs/fr_FR.js') }}",

@endif

    plugins: "lists link image table code preview fullscreen autolink charmap wordcount searchreplace",

    menubar: "edit view insert format table tools",

    toolbar: "undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image table | blockquote hr charmap | removeformat | preview fullscreen code",

    object_resizing: "img",

    resize_img_proportional: true,

    image_dimensions: true,

    image_description: true,

    image_uploadtab: true,

    automatic_uploads: true,

    paste_data_images: true,

    relative_urls: false,

    remove_script_host: false,

    convert_urls: false,

    images_upload_handler: function (blobInfo) { return upload(blobInfo.blob(), blobInfo.filename()); },

    file_picker_types: "image",

    file_picker_callback: function (cb, value, meta) {

      if (meta.filetype !== "image") { return; }

      var input = document.createElement("input");

      input.type = "file"; input.accept = "image/*";

      input.onchange = function () {

        var f = input.files[0]; if (!f) { return; }

        upload(f).then(function (url) { cb(url, {alt: f.name.replace(/\.[^.]+$/, "")}); });

      };

      input.click();

    },

    content_style: "body{font-family:Arial,sans-serif;font-size:16px;line-height:1.6}img{max-width:100%;height:auto}"

  });

})();

</script><!-- jnuaf-s102 -->



@endsection

