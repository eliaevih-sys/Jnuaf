<?php



use App\Http\Controllers\HomeController;

use App\Http\Controllers\V2Controller;

use App\Http\Controllers\V2PageController;

use Illuminate\Support\Facades\Route;



Route::name('v2.')->group(function () {

    Route::get('/chat', fn () => view('v2.chat'))->name('chat');

    Route::get('/editions', fn () => view('v2.editions'))->middleware('page:editions')->name('editions');
    Route::get('/programmes', fn () => view('v2.programs'))->middleware('page:programmes')->name('programmes');
    // Lot 39 : pages de la plateforme (masquées tant qu'elles ne sont pas publiées dans Admin → Pages).
    Route::get('/agenda', [\App\Http\Controllers\PlatformController::class, 'agenda'])->middleware('page:agenda')->name('agenda');
    Route::get('/ressources', fn () => app(\App\Http\Controllers\PlatformController::class)->listing('resource'))->middleware('page:resources')->name('resources');
    Route::get('/temoignages', fn () => app(\App\Http\Controllers\PlatformController::class)->listing('story'))->middleware('page:stories')->name('stories');
    Route::get('/presse', fn () => app(\App\Http\Controllers\PlatformController::class)->listing('press'))->middleware('page:press')->name('press');
    Route::get('/mentorat', fn () => app(\App\Http\Controllers\PlatformController::class)->listing('mentor'))->middleware('page:mentors')->name('mentors');
    Route::get('/organiser-sur-mon-campus', fn () => app(\App\Http\Controllers\PlatformController::class)->listing('campus'))->middleware('page:campus')->name('campus');
    Route::get('/ma-route', fn () => view('v2.route'))->middleware('page:route')->name('route');
    Route::get('/en', fn () => view('v2.en'))->middleware('page:en')->name('en');

    // Lot 38 : chiffres d'impact (page masquée par défaut, à publier depuis Admin → Pages).
    Route::get('/impact', fn () => view('v2.impact', ['figures' => \App\Models\ImpactFigure::published()]))->middleware('page:impact')->name('impact');

    Route::get('/boite-a-cv', [\App\Http\Controllers\CvBoxController::class, 'show'])->name('cvbox');
    Route::get('/inscription', [V2PageController::class, 'register'])->middleware('page:register')->name('register');
    // Lien à partager par ville : le formulaire est verrouillé sur cette ville (mêmes données que /inscription).
    Route::get('/inscription/{territoire}', [V2PageController::class, 'register'])->where('territoire', '[A-Za-z]{2,10}')->middleware('page:register')->name('register.city');

    Route::get('/intervenantes', [V2PageController::class, 'speakers'])->middleware('page:speakers')->name('speakers');

    Route::get('/comite', fn () => view('v2.committee'))->middleware('page:committee')->name('committee');

    Route::get('/partenaires', fn () => view('v2.partners'))->middleware('page:partners')->name('partners');

    Route::get('/a-propos', fn () => view('v2.about'))->middleware('page:about')->name('about');

    Route::get('/faq', fn () => view('v2.faq'))->middleware('page:faq')->name('faq');

    Route::get('/legal', fn () => view('v2.legal'))->middleware('page:legal')->name('legal');

    // Lot 31 : compteur de visites du pied de page (mis à jour sans recharger).
    Route::get('/visites.json', fn () => response()->json(['visits' => \App\Support\SiteStats::visits()]))->middleware('throttle:20,1')->name('visits');

    Route::get('/equipe', [\App\Http\Controllers\TeamPageController::class, 'index'])->middleware('page:team')->name('team');

    Route::get('/equipe/photo/{application}/{v}', [\App\Http\Controllers\TeamPageController::class, 'photo'])->whereNumber('application')->where('v', '[a-f0-9]{8}')->middleware('page:team')->name('team.photo');
    Route::get('/equipe/accord/{kind}/{id}', [\App\Http\Controllers\TeamConsentController::class, 'show'])->whereNumber('id')->middleware(['signed:relative', 'throttle:30,1'])->name('team.consent.page');
    Route::post('/equipe/accord/{kind}/{id}', [\App\Http\Controllers\TeamConsentController::class, 'store'])->whereNumber('id')->middleware(['signed:relative', 'throttle:10,1'])->name('team.consent.save');
    // Lot 30 : lien LinkedIn renseigné par la personne (lien personnel signé envoyé par e-mail).
    Route::get('/equipe/linkedin/{kind}/{id}', [\App\Http\Controllers\TeamLinkedinController::class, 'show'])->whereNumber('id')->middleware(['signed:relative', 'throttle:30,1'])->name('team.linkedin.page');
    Route::post('/equipe/linkedin/{kind}/{id}', [\App\Http\Controllers\TeamLinkedinController::class, 'store'])->whereNumber('id')->middleware(['signed:relative', 'throttle:10,1'])->name('team.linkedin.save');
    Route::get('/equipe/photo-compte/{user}/{v}', [\App\Http\Controllers\TeamPageController::class, 'accountPhoto'])->whereNumber('user')->where('v', '[a-f0-9]{8}')->middleware('page:team')->name('team.account-photo');




    Route::middleware(['auth', 'admin'])->group(function () {

        Route::get('/nouvel-accueil', [V2Controller::class, 'home'])->name('home');

        Route::get('/old_index', [HomeController::class, 'old'])->name('old_index');

        Route::get('/composants', [V2Controller::class, 'components'])->name('components');

    });

});




