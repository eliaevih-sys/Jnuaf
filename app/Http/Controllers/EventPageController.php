<?php



namespace App\Http\Controllers;



use App\Enums\RegistrationStatus;

use App\Http\Requests\StoreEventRegistrationRequest;

use App\Models\Event;

use App\Models\Registration;

use App\Models\Territory;

use App\Services\EventRegistrationService;

use Illuminate\Http\RedirectResponse;

use Illuminate\Contracts\View\View;



class EventPageController extends Controller

{

    public function show(string $slug): View|RedirectResponse

    {

        // Un événement non publié reste visible en aperçu pour le Bureau de Pilotage (bouton « Voir » de l'admin).
        $preview = (bool) auth()->user()?->isAdmin();
        $event = Event::with('territory')->where('slug', $slug)->when(! $preview, fn ($q) => $q->where('is_published', true))->firstOrFail();



        if ($event->type === 'jnuaf') {

            return $event->territory
                ? redirect()->route('v2.register.city', strtolower((string) $event->territory->code))
                : redirect()->route('v2.register');

        }



        $end = $event->ends_at ?? $event->starts_at;

        $closed = ! $event->is_published || ! $event->registration_open || ($end && $end->isPast());

        $taken = Registration::where('event_id', $event->id)->where('status', RegistrationStatus::Confirmed)->count();

        $remaining = $event->capacity === null ? null : max(0, $event->capacity - $taken);

        $territories = $event->territory_id ? collect() : Territory::active()->get();



        return view('events.show', compact('event', 'closed', 'remaining', 'territories'));

    }



    public function store(StoreEventRegistrationRequest $request, EventRegistrationService $service): RedirectResponse

    {

        $event = $request->eventModel();

        [$registration] = $service->register($event, $request->validated());



        return redirect()->route('events.show', $event->slug)->with('registration', [

            'first_name' => $registration->first_name,

            'email' => $registration->email,

            'waitlisted' => $registration->status === RegistrationStatus::Waitlisted,

        ]);

    }

}

