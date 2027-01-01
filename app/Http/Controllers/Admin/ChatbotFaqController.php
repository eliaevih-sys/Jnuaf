<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PhenixiaFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Questions-réponses validées : la seule source des réponses de PHENIXIA et de la page FAQ (lot 32). */
class ChatbotFaqController extends Controller
{
    private function rules(): array
    {
        return [
            'category' => ['required', 'string', 'max:60'],
            'subcategory' => ['nullable', 'string', 'max:60'],
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function clean(array $d): array
    {
        return [
            'category' => trim($d['category']),
            'subcategory' => trim((string) ($d['subcategory'] ?? '')) ?: null,
            'question' => trim($d['question']),
            'answer' => trim($d['answer']),
            'keywords' => trim((string) ($d['keywords'] ?? '')) ?: null,
        ];
    }

    public function index(Request $request): View
    {
        $faqs = DB::table('chatbot_faqs')->orderByDesc('active')->orderBy('category')->orderBy('subcategory')->orderBy('id')->get();

        return view('admin.chatbot.faqs', [
            'faqs' => $faqs,
            'topics' => array_values(array_unique(array_merge(array_keys(PhenixiaFaq::TOPICS), $faqs->pluck('category')->filter()->all()))),
            'subs' => $faqs->pluck('subcategory')->filter()->unique()->values()->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->clean($request->validate($this->rules()));
        DB::table('chatbot_faqs')->insert($d + ['active' => 1, 'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', 'Question ajoutée : PHENIXIA et la page FAQ la proposent dès maintenant.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $d = $this->clean($request->validate($this->rules()));
        abort_unless(DB::table('chatbot_faqs')->where('id', $id)->update($d + ['updated_at' => now()]) !== false, 404);

        return back()->with('status', 'Question mise à jour.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $faq = DB::table('chatbot_faqs')->where('id', $id)->first();
        abort_unless($faq, 404);
        DB::table('chatbot_faqs')->where('id', $id)->update(['active' => $faq->active ? 0 : 1, 'updated_at' => now()]);

        return back()->with('status', $faq->active ? 'Question masquée (ni chatbot, ni FAQ).' : 'Question réactivée.');
    }
}
