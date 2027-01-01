<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\PostCommentReaction;
use App\Models\PostCommentRevision;
use App\Rules\MeaningfulText;
use App\Rules\PersonName;
use App\Support\CommentModerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Commentaires publics : dépôt, réponse, réaction, modification ou suppression par l'auteur pendant 2 minutes. */
class PostCommentController extends Controller
{
    private function post(string $slug): Post
    {
        return Post::where('slug', $slug)->where('status', 'published')->firstOrFail();
    }

    private function back(string $slug, ?int $anchor = null): RedirectResponse
    {
        return redirect()->to(route('blog.show', $slug).'#'.($anchor ? 'c'.$anchor : 'commentaires'));
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $post = $this->post($slug);
        if (filled($request->input('website'))) {
            return $this->back($slug);
        }

        $data = $request->validateWithBag('comment', [
            'first_name' => ['required', 'string', 'min:2', 'max:80', new PersonName],
            'last_name' => ['required', 'string', 'min:2', 'max:80', new PersonName],
            'email' => ['required', 'email:rfc', 'max:190'],
            'body' => ['required', 'string', 'min:5', 'max:2000', new MeaningfulText(5)],
            'parent_id' => ['nullable', 'integer', Rule::exists('post_comments', 'id')->where('post_id', $post->id)->where('status', 'approved')],
        ], [], ['first_name' => 'prénom', 'last_name' => 'nom', 'body' => 'commentaire']);

        // On peut répondre à n'importe quel message du fil (y compris une réponse du Bureau de Pilotage) :
        // la réponse est rangée sous le commentaire principal et garde la trace du message exact visé.
        if (! empty($data['parent_id'])) {
            $target = PostComment::find($data['parent_id']);
            $data['reply_to_id'] = $target->id;
            $data['parent_id'] = $target->parent_id ?: $target->id;
        }
        $token = PostComment::browserToken($request) ?: \Illuminate\Support\Str::random(40);
        $reason = CommentModerator::check($data['body'].' '.$data['first_name'].' '.$data['last_name']);

        $comment = PostComment::create($data + [
            'post_id' => $post->id,
            'email' => mb_strtolower($data['email']),
            'status' => $reason ? 'pending' : 'approved',
            'flag_reason' => $reason,
            'ip_hash' => hash('sha256', (string) $request->ip().config('app.key')),
            'author_token' => PostComment::hashToken($token),
        ]);
        $request->session()->push('my_comments', $comment->id);
        $comment->notifyParentAuthor();
        // Cookie chiffré (1 an) : ce navigateur, et lui seul, peut modifier ses commentaires pendant le délai.
        \Illuminate\Support\Facades\Cookie::queue(PostComment::AUTHOR_COOKIE, $token, 60 * 24 * 365, null, null, null, true, false, 'Lax');

        return $this->back($slug, $reason ? null : $comment->id)->with('comment_status', $reason
            ? 'Merci ! Votre commentaire a bien été envoyé.'
            : 'Merci ! Votre commentaire est publié. Vous pouvez le modifier ou le supprimer pendant '.PostComment::EDIT_MINUTES.' minutes.');
    }

    public function update(Request $request, string $slug, PostComment $comment): RedirectResponse
    {
        $post = $this->post($slug);
        abort_unless($comment->post_id === $post->id && $comment->editableBy($request), 403, 'Le délai de modification est dépassé.');
        $data = $request->validateWithBag('comment', ['body' => ['required', 'string', 'min:5', 'max:2000', new MeaningfulText(5)]], [], ['body' => 'commentaire']);
        if ($data['body'] === $comment->body) {
            return $this->back($slug, $comment->id);
        }
        PostCommentRevision::create(['post_comment_id' => $comment->id, 'action' => 'modification', 'old_body' => $comment->body, 'new_body' => $data['body']]);
        $reason = CommentModerator::check($data['body']);
        $comment->update(['body' => $data['body'], 'edited_at' => now(), 'status' => $reason ? 'pending' : $comment->status, 'flag_reason' => $reason ?: $comment->flag_reason]);

        return $this->back($slug, $comment->id)->with('comment_status', 'Commentaire modifié.');
    }

    public function destroy(Request $request, string $slug, PostComment $comment): RedirectResponse
    {
        $post = $this->post($slug);
        abort_unless($comment->post_id === $post->id && $comment->editableBy($request), 403, 'Le délai de suppression est dépassé.');
        PostCommentRevision::create(['post_comment_id' => $comment->id, 'action' => 'suppression', 'old_body' => $comment->body]);
        $comment->update(['status' => 'deleted']);

        return $this->back($slug)->with('comment_status', 'Commentaire supprimé.');
    }

    /** Réaction (une par visiteur et par commentaire ; recliquer la même la retire). */
    public function react(Request $request, string $slug, PostComment $comment): JsonResponse|RedirectResponse
    {
        $post = $this->post($slug);
        abort_unless($comment->post_id === $post->id && $comment->status === 'approved', 404);
        $kind = (string) $request->input('kind');
        abort_unless(isset(PostComment::REACTIONS[$kind]), 422);
        $visitor = hash('sha256', (string) $request->ip().'|'.(string) $request->userAgent().'|'.config('app.key'));

        $existing = PostCommentReaction::where('post_comment_id', $comment->id)->where('visitor', $visitor)->first();
        if ($existing && $existing->kind === $kind) {
            $existing->delete();
        } elseif ($existing) {
            $existing->update(['kind' => $kind]);
        } else {
            PostCommentReaction::create(['post_comment_id' => $comment->id, 'kind' => $kind, 'visitor' => $visitor]);
        }
        $counts = PostCommentReaction::where('post_comment_id', $comment->id)->selectRaw('kind, count(*) n')->groupBy('kind')->pluck('n', 'kind');

        return $request->expectsJson() ? response()->json(['counts' => $counts]) : $this->back($slug, $comment->id);
    }
}
