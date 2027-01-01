<?php



namespace App\Http\Controllers;



use App\Models\Post;

use Illuminate\View\View;



class BlogController extends Controller

{

    public function index(): View

    {

        return view('blog.index', ['posts' => Post::published()->paginate(12)]);

    }



    public function show(string $slug): View

    {

        $post = Post::where('slug', $slug)->where('status', 'published')->firstOrFail();

        return view('blog.show', [
            'post' => $post,
            'comments' => \App\Models\PostComment::with(['replies.reactions', 'replies.replyTo', 'reactions'])->where('post_id', $post->id)->whereNull('parent_id')->where('status', 'approved')->oldest()->get(),
            'related' => Post::published()->where('id', '!=', $post->id)->limit(3)->get(),
        ]);

    }

}

