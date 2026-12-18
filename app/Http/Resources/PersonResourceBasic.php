<?php

namespace App\Http\Resources;

use App\Enums\MediaCollection;
use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PersonResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Person $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = PersonResourceIdentity::make($this->resource)->toArray($request);
        $resource = array_merge($resource, [
            'attributes' => [
                'slug' => $this->resource->slug,
                'profile' => MediaResource::make($this->resource->getFirstMedia(MediaCollection::Profile)),
                'fullName' => $this->resource->full_name,
                'fullGivenName' => $this->resource->full_given_name,
                'alternativeNames' => $this->resource->alternative_names,
                'age' => $this->resource->age_string,
                'birthdate' => $this->resource->birthdate?->toDate()?->timestamp, // Deprecated in favor of `birthYear`, `birthMonth` and `birthDay`.
                'birthYear' => $this->resource->birthdate?->year,
                'birthMonth' => $this->resource->birthdate?->month,
                'birthDay' => $this->resource->birthdate?->day,
                'deceasedDate' => $this->resource->deceased_date?->toDate()?->timestamp, // Deprecated in favor of `deceasedYear`, `deceasedMonth` and `deceasedDay`.
                'deceasedYear' => $this->resource->deceased_date?->year,
                'deceasedMonth' => $this->resource->deceased_date?->month,
                'deceasedDay' => $this->resource->deceased_date?->day,
                'about' => $this->resource->about,
                'shortDescription' => $this->resource->short_description,
                'websiteURLs' => $this->resource->website_urls,
                'astrologicalSign' => $this->resource->astrological_sign?->description,
                'stats' => MediaStatsResource::make($this->resource->mediaStat),
            ]
        ]);

        if (auth()->check()) {
            $resource['attributes'] = array_merge($resource['attributes'], $this->getUserSpecificDetails());
        }

        return $resource;
    }

    /**
     * Returns the user-specific details for the resource.
     *
     * @return array
     */
    protected function getUserSpecificDetails(): array
    {
        $givenRating = $this->resource->mediaRatings->first();

        // Return the array
        return [
            'givenRating' => (float) $givenRating?->rating,
            'givenReview' => $givenRating?->description,
        ];
    }
}
