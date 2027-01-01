<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Photo de profil obligatoire : tant qu'un compte n'en a pas, il ne peut utiliser que
 * « Mon profil » (pour la déposer), la sécurité de son accès et la déconnexion.
 */
class RequireProfilePhoto
{
    private const ALLOWED = [
        'logout',
        'admin.profile', 'admin.profile.*',
        'admin.password.change', 'admin.password.change.update',
        'two-factor.*', 'invitation.*', 'account.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->avatar_path && config('jnuaf_security.profile_photo_required', true) && $request->is('admin', 'admin/*') && ! $request->routeIs(...self::ALLOWED)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ajoutez d’abord votre photo de profil.'], 423);
            }

            return redirect()->route('admin.profile')
                ->with('status', 'Bienvenue ! Avant de continuer, ajoutez votre photo de profil (section « Identité »). Elle sert pour votre carte de membre, les discussions et, si vous l’acceptez, la page Équipe.');
        }

        return $next($request);
    }
}
