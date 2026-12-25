<?php

namespace App\Support;

use App\Models\Manga;

class OrderOptions
{
    /**
     * The orders that need a user's library.
     *
     * @var string[]
     */
    const array LIBRARY_ORDERS = ['added_at', 'updated_at', 'last_read_at', 'rating_average', 'my_rating'];

    /**
     * The orders by when an entry was added.
     *
     * @return array[]
     */
    public static function dates(): array
    {
        return [
            'created_at' => [
                'title' => __('Date Added'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
        ];
    }

    /**
     * The order by a number of something.
     *
     * @param string $title
     *
     * @return array
     */
    public static function amount(string $title): array
    {
        return [
            'title' => $title,
            'options' => [
                'Default' => null,
                'Most' => 'desc',
                'Least' => 'asc',
            ],
            'selected' => null,
        ];
    }

    /**
     * The orders of a user's library.
     *
     * @param string $modelClass
     *
     * @return array[]
     */
    public static function library(string $modelClass): array
    {
        $catalogOrders = $modelClass::webSearchOrders();
        unset($catalogOrders['created_at']);

        $bestFirst = [
            'Default' => null,
            'Best' => 'desc',
            'Worst' => 'asc',
        ];
        $recentFirst = [
            'Default' => null,
            'Recent' => 'desc',
            'Oldest' => 'asc',
        ];

        $orders = [
            ...$catalogOrders,
            'added_at' => [
                'title' => __('Date Added'),
                'options' => [
                    'Default' => null,
                    'Newest' => 'desc',
                    'Oldest' => 'asc',
                ],
                'selected' => null,
            ],
            'updated_at' => [
                'title' => __('Last Updated'),
                'options' => $recentFirst,
                'selected' => null,
            ],
        ];

        if ($modelClass === Manga::class) {
            $orders['last_read_at'] = [
                'title' => __('Last Read'),
                'options' => $recentFirst,
                'selected' => null,
            ];
        }

        $orders['rating_average'] = [
            'title' => __('Rating'),
            'options' => $bestFirst,
            'selected' => null,
        ];

        if (auth()->check()) {
            $orders['my_rating'] = [
                'title' => __('My Rating'),
                'options' => $bestFirst,
                'selected' => null,
            ];
        }

        return $orders;
    }
}
