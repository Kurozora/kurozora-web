<?php

namespace Tests\Traits;

use App\Models\Casting;
use App\Models\Character;
use App\Models\Manga;
use App\Models\MediaCast;
use App\Models\MediaRelation;
use App\Models\Person;
use App\Models\TvRating;

trait ProvidesTestManga
{
    /** @var TvRating $tvRating */
    public TvRating $tvRating;

    /** @var Manga $manga */
    public Manga $manga;

    /** @var Manga $relatedManga */
    public Manga $relatedManga;

    /** @var Person $person */
    public Person $person;

    /** @var Character $character */
    public Character $character;

    /** @var MediaCast $mangaCast */
    public MediaCast $mangaCast;

    /**
     * Creates the test Manga data to be used in tests.
     *
     * @return void
     */
    protected function setupProvidesTestManga(): void
    {
        // Create a tv rating
        $this->tvRating = TvRating::factory()
            ->create();

        // Create a manga
        $this->manga = Manga::factory()
            ->create();

        // Create a related manga
        $this->relatedManga = Manga::factory()
            ->create();

        // Create a person
        $this->person = Person::factory()
            ->create();

        // Create a character
        $this->character = Character::factory()
            ->create();

        // Create a cast form person and character
        $this->mangaCast = MediaCast::factory()
            ->for(Casting::factory()->state([
                'character_id' => $this->character->id,
                'person_id' => null,
                'language_id' => null,
            ]))
            ->create([
                'model_type' => $this->manga->getMorphClass(),
                'model_id' => $this->manga->id,
            ]);

        // Create a relationship between main and related manga
        MediaRelation::factory()
            ->create([
                'model_id' => $this->manga->id,
                'model_type' => Manga::class,
                'related_id' => $this->relatedManga->id,
                'related_type' => Manga::class,
            ]);
    }
}
