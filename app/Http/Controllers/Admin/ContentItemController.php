<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Lot 39 : contenus (ressources, témoignages, presse, mentors, kit campus), un seul écran par type. */
class ContentItemController extends Controller
{
    private function type(string $type): array
    {
        $cfg = config('jnuaf_content.'.$type);
        abort_unless(is_array($cfg), 404);

        return $cfg;
    }

    public function index(Request $request, string $type): View
    {
        $cfg = $this->type($type);
        $items = ContentItem::where('type', $type)
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q')->trim().'%'))
            ->orderBy('position')->orderByDesc('id')->paginate(40)->withQueryString();
        $extra = $type === 'mentor' ? \App\Models\MentorRequest::with('mentor')->latest()->limit(30)->get() : collect();

        return view('admin.content.index', compact('type', 'cfg', 'items', 'extra'));
    }

    public function create(string $type): View
    {
        return view('admin.content.form', ['type' => $type, 'cfg' => $this->type($type), 'item' => new ContentItem(['type' => $type])]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $item = new ContentItem(['type' => $type]);
        $this->save($request, $type, $item);

        return redirect()->route('admin.content.index', $type)->with('status', ucfirst($this->type($type)['one']).' enregistré(e)'.($item->is_published ? ' et publié(e).' : ' (brouillon).'));
    }

    public function edit(string $type, ContentItem $item): View
    {
        abort_unless($item->type === $type, 404);

        return view('admin.content.form', ['type' => $type, 'cfg' => $this->type($type), 'item' => $item]);
    }

    public function update(Request $request, string $type, ContentItem $item): RedirectResponse
    {
        abort_unless($item->type === $type, 404);
        $this->save($request, $type, $item);

        return redirect()->route('admin.content.index', $type)->with('status', 'Modifications enregistrées.');
    }

    public function destroy(string $type, ContentItem $item): RedirectResponse
    {
        abort_unless($item->type === $type, 404);
        foreach ([$item->image_path => 'public', $item->file_path => 'local'] as $path => $disk) {
            if ($path) {
                Storage::disk($disk)->delete($path);
            }
        }
        $item->delete();

        return back()->with('status', 'Élément supprimé : il disparaît du site et des réponses de PHENIXIA.');
    }

    private function save(Request $request, string $type, ContentItem $item): void
    {
        $cfg = $this->type($type);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:20000'],
            'category' => ['nullable', Rule::in($cfg['categories'])],
            'country' => ['nullable', 'string', 'max:60'],
            'city' => ['nullable', 'string', 'max:80'],
            'url' => ['nullable', 'url', 'max:255', 'starts_with:https://,http://'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'file' => ['nullable', 'file', 'mimes:pdf,docx,pptx,zip', 'max:15360'],
            'meta' => ['nullable', 'array'],
            'meta.*' => ['nullable', 'string', 'max:2000'],
            'remove_image' => ['nullable', 'boolean'],
            'remove_file' => ['nullable', 'boolean'],
        ]);
        if ($type === 'mentor' && $request->boolean('is_published') && trim((string) ($data['meta']['consent'] ?? '')) === '') {
            abort(back()->withInput()->withErrors(['meta.consent' => 'Une mentor n’est publiée qu’avec son accord écrit : indiquez la date et le canal de cet accord.']));
        }
        if (! empty($data['meta']['linkedin']) && ! preg_match('#^https://([a-z]{2,3}\.)?linkedin\.com/#i', $data['meta']['linkedin'])) {
            abort(back()->withInput()->withErrors(['meta.linkedin' => 'Le lien LinkedIn doit commencer par https://www.linkedin.com/']));
        }
        $item->fill([
            'title' => $data['title'], 'summary' => $data['summary'] ?? null,
            'body' => isset($data['body']) ? \App\Support\HtmlCleaner::clean($data['body']) : null,
            'category' => $data['category'] ?? null, 'country' => $data['country'] ?? null, 'city' => $data['city'] ?? null,
            'url' => $data['url'] ?? null, 'position' => (int) ($data['position'] ?? 0),
            'meta' => array_intersect_key((array) ($data['meta'] ?? []), $cfg['fields']),
        ]);
        if (! $item->slug || $item->isDirty('title')) {
            $base = Str::slug($data['title']) ?: 'element';
            $slug = $base;
            $i = 2;
            while (ContentItem::where('type', $type)->where('slug', $slug)->where('id', '!=', $item->id ?? 0)->exists()) {
                $slug = $base.'-'.$i++;
            }
            $item->slug = $slug;
        }
        if ($request->boolean('remove_image') && $item->image_path) {
            Storage::disk('public')->delete($item->image_path);
            $item->image_path = null;
        }
        if ($request->hasFile('image')) {
            $item->image_path = $request->file('image')->store('posts/content', 'public');
        }
        if ($request->boolean('remove_file') && $item->file_path) {
            Storage::disk('local')->delete($item->file_path);
            $item->file_path = null;
        }
        if ($request->hasFile('file')) {
            $item->file_path = $request->file('file')->store('content-files', 'local');
        }
        $publish = $request->boolean('is_published');
        if ($publish && ! $item->is_published) {
            $item->published_at = now();
        }
        $item->is_published = $publish;
        $item->save();
    }
}
