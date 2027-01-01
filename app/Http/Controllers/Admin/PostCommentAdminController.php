<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostComment;
use App\Models\PostCommentRevision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Modération des commentaires d'articles (Bureau de Pilotage), présentés par fil de discussion. */
class PostCommentAdminController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 404);
        $status = $request->query('status', 'pending');
        if ($status !== 'all' && ! isset(PostComment::STATUSES[$status])) {
            $status = 'pending';
        }

        // Fils contenant au moins un message du statut choisi ; le fil entier est affiché, réponses imbriquées.
        $rootIds = PostComment::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->selectRaw('COALESCE(parent_id, id) as root_id, MAX(created_at) as last_at')
            ->groupByRaw('COALESCE(parent_id, id)')
            ->orderByDesc('last_at')
            ->paginate(20)->withQueryString();

        $threads = PostComment::with(['post:id,title,slug', 'revisions', 'allReplies.revisions', 'allReplies.replyTo'])
            ->whereIn('id', $rootIds->pluck('root_id'))->get()->keyBy('id');

        return view('admin.comments.index', [
            'status' => $status,
            'counts' => PostComment::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'pages' => $rootIds,
            'threads' => $rootIds->getCollection()->map(fn ($r) => $threads->get($r->root_id))->filter()->values(),
        ]);
    }

    public function update(Request $request, PostComment $comment): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 404);
        $comment->update($request->validate(['status' => ['required', Rule::in(array_keys(PostComment::STATUSES))]]));
        $comment->notifyParentAuthor(); // réponse validée : la personne à qui elle répond est prévenue

        return back()->with('status', 'Commentaire : '.PostComment::STATUSES[$comment->status].'.');
    }

    /** Modifier le texte d'une réponse du Bureau de Pilotage (historique conservé). */
    public function updateBody(Request $request, PostComment $comment): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 404);
        abort_unless($comment->is_team, 403, 'Seules les réponses du Bureau de Pilotage peuvent être modifiées ici.');
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        if ($data['body'] !== $comment->body) {
            PostCommentRevision::create(['post_comment_id' => $comment->id, 'action' => 'modification', 'old_body' => $comment->body, 'new_body' => $data['body']]);
            $comment->update(['body' => $data['body'], 'edited_at' => now()]);
        }

        return redirect()->to(url()->previous().'#c'.$comment->id)->with('status', 'Réponse modifiée.');
    }

    public function destroy(Request $request, PostComment $comment): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 404);
        $comment->delete();

        return back()->with('status', 'Commentaire supprimé.');
    }

    /** Réponse du Bureau de Pilotage, publiée aussitôt dans le fil ; la personne à qui l'on répond est prévenue par e-mail. */
    public function reply(Request $request, PostComment $comment): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 404);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:2000']]);
        $reply = PostComment::create([
            'post_id' => $comment->post_id,
            'parent_id' => $comment->parent_id ?: $comment->id,
            'reply_to_id' => $comment->id,
            'first_name' => 'Bureau de', 'last_name' => 'Pilotage',
            'email' => (string) config('jnuaf.notify_email'),
            'body' => $data['body'], 'status' => 'approved', 'is_team' => true,
        ]);
        $reply->setRelation('replyTo', $comment);
        $reply->notifyParentAuthor();

        return redirect()->to(route('admin.comments.index', ['status' => 'all']).'#c'.$reply->id)
            ->with('status', 'Réponse publiée'.($reply->reply_notified_at ? ' et auteur prévenu par e-mail.' : '.'));
    }
}
