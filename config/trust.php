<?php

return [
    'default_neutral_rating' => 4.0,

    'weights' => [
        'rating_max' => 40.0,
        'completed_trips_base' => 15.0,
        'completed_trips_bonus_per_trip' => 3.0,
        'completed_trips_bonus_cap' => 15.0,
        'cancellation_max' => 30.0,
        'complaint_penalty' => 12.0,
        'complaint_penalty_max' => 60.0,
    ],

    'thresholds' => [
        'verified_badge_min_score' => 80.0,
        'verified_badge_min_completed_trips' => 2,
        'verified_badge_max_complaints' => 0,
        'warning_below_score' => 60.0,
        'restriction_below_score' => 40.0,
    ],

    'loyalty' => [
        'min_completed_trips' => 3,
        'min_trust_score' => 75.0,
        'discount_rate' => 0.10,
        'cashback_rate' => 0.10,
    ],
];
