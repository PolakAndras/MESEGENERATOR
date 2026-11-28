<?php

namespace App\Providers;

use App\Contracts\StoryTextGenerator;
use App\Models\Story;
use App\Policies\StoryPolicy;
use App\Services\Generation\OpenAiCompatibleStoryGenerator;
use App\Services\Generation\TemplateStoryGenerator;
use App\Services\StoryDraftService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * Az alkalmazás egyetlen saját szolgáltatója (Laravel 11+ szerkezet, Tech Stack 1.5): a szolgáltatás-összerendelések,
 * a mesék jogosultsági szabálya és a belépési kéréskorlát. A korábbi Auth-, Event-, Broadcast- és RouteServiceProvider
 * tartalmából csak ennyi volt a projekt sajátja, ezért egy helyre került.
 *
 * The application's only own provider (Laravel 11+ structure, Tech Stack 1.5): service bindings, the stories' policy
 * and the login rate limit. That was all that was project-specific in the former Auth, Event, Broadcast and Route
 * service providers, so it moved to one place.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A STORY_GENERATOR választja ki a megvalósítást; a kód többi része csak az interfészt ismeri (Tech Stack 5.1).
        // Alapból és ismeretlen értéknél a mesegyűjtemény fut (PRD US-24); AI csak groq / mistral beállítással.
        // STORY_GENERATOR picks the implementation; the rest of the code only knows the interface (Tech Stack 5.1).
        // By default and for unknown values the story collection runs (PRD US-24); AI only with groq / mistral.
        $this->app->bind(StoryTextGenerator::class, function () {
            $provider = config('story.providers.'.config('story.generator'));

            return $provider ? new OpenAiCompatibleStoryGenerator($provider) : new TemplateStoryGenerator;
        });
        $this->app->singleton(StoryDraftService::class);
    }

    public function boot(): void
    {
        // Ki láthatja és törölheti a mentett mesét (Backend Schema 10.). Kiírva, hogy kereséssel is megtalálható legyen.
        // Who may view and delete a saved story (Backend Schema 10.). Written out so it is easy to find.
        Gate::policy(Story::class, StoryPolicy::class);

        // Belépési próbálkozások: kisbetűs e-mail + IP szerint (Backend Schema 10.6); túllépéskor 429 → E-429.
        // Login attempts keyed by lower-cased email + IP (Backend Schema 10.6); exceeding it gives 429 → E-429.
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(config('story.rate_limits.login_attempts_per_minute'))
                ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip());
        });
    }
}
