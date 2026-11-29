<?php

use App\Http\Controllers\ProposalController;
use Illuminate\Support\Facades\Route;

/*
 * Proposition de refonte : parcours autonome sous /proposition.
 * Tous les liens de la navbar pointent vers ces routes, avec la même charte.
 */
Route::get('/proposition', [ProposalController::class, 'home'])->name('proposal');

Route::get('/proposition/logos-partenaires/{file}', [ProposalController::class, 'partnerLogo'])
    ->where('file', '[A-Za-z0-9_-]+\.(png|jpe?g|webp)')
    ->name('proposal.partner-logo');

Route::prefix('proposition')->name('proposal.')->group(function () {
    $slugs = [
        'hub-about', 'about', 'team', 'editions', 'impact', 'presse', 'faq',
        'hub-actions', 'programs', 'agenda', 'speakers', 'resources', 'testimonials',
        'hub-join', 'committee', 'route', 'mentorship', 'cv', 'campus',
        'partners', 'news', 'account', 'register', 'legal', 'cookies',
    ];

    foreach ($slugs as $slug) {
        Route::get('/' . $slug, [ProposalController::class, 'page'])
            ->defaults('slug', $slug)
            ->name($slug);
    }
});
