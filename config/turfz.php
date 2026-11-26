<?php

/*
|--------------------------------------------------------------------------
| Turfz Kenya settings
|--------------------------------------------------------------------------
| Business rules and AI parameters from Chapters 4 and 5 of the project
| documentation, kept in one place so they can be tuned without code changes.
*/

return [

    // FR-09: players may cancel up to this many hours before kick-off.
    'cancellation_cutoff_hours' => 2,

    // FR-03: maximum photos per facility (cover + gallery) and max size per file in KB.
    'max_photos' => 10,
    'max_photo_kb' => 5120,
    'photo_max_width' => 1600,

    // FR-04: defaults for bulk slot generation.
    'slot_minutes' => 60,
    'slot_generation_weeks' => 4,

    // FR-05: search radius used for the popularity fallback (km).
    'nearby_km' => 5,

    // FR-12: recommendation engine (Section 5.3.4).
    'recommender' => [
        'top_n' => 5,
        'neighbours' => 10,
        'cold_start_min_bookings' => 3,
    ],

    // FR-14: scheduling assistant (Section 5.3.4).
    'scheduler' => [
        'alpha' => 0.3,
        'high_demand' => 0.8,
        'low_demand' => 0.1,
        'low_demand_weeks' => 4,
        'history_weeks' => 26,
        'max_high_suggestions' => 5, // per turf, strongest first
        'max_low_suggestions' => 3,
    ],

    // FR-13 / IR-03: chatbot and intent classifier.
    'chatbot' => [
        'classifier_url' => env('CHATBOT_CLASSIFIER_URL', 'http://127.0.0.1:8001/classify'),
        'classifier_enabled' => env('CHATBOT_CLASSIFIER_ENABLED', true),
        'timeout_seconds' => 3,
        'confidence_threshold' => 0.60,
    ],

    /*
    | Nairobi areas with approximate centre coordinates. Players choose an
    | area (DR-01: location is stored at area level, never as a GPS trace),
    | and owners can use it to pre-fill their turf's coordinates.
    */
    'areas' => [
        'Westlands' => [-1.2676, 36.8108],
        'Parklands' => [-1.2617, 36.8150],
        'Kilimani' => [-1.2906, 36.7837],
        'Kileleshwa' => [-1.2810, 36.7830],
        'Lavington' => [-1.2799, 36.7672],
        'Hurlingham' => [-1.2963, 36.7967],
        'Upper Hill' => [-1.2989, 36.8133],
        'Nairobi CBD' => [-1.2864, 36.8172],
        'South B' => [-1.3101, 36.8361],
        'South C' => [-1.3195, 36.8256],
        'Langata' => [-1.3480, 36.7500],
        'Karen' => [-1.3197, 36.7073],
        'Madaraka' => [-1.3076, 36.8121],
        'Kasarani' => [-1.2219, 36.8963],
        'Roysambu' => [-1.2180, 36.8840],
        'Ruaka' => [-1.2075, 36.7780],
        'Runda' => [-1.2180, 36.8070],
        'Gigiri' => [-1.2330, 36.8030],
        'Ngong Road' => [-1.3000, 36.7700],
        'Embakasi' => [-1.3200, 36.9000],
        'Donholm' => [-1.2950, 36.8890],
        'Eastleigh' => [-1.2740, 36.8510],
        'Kahawa' => [-1.1800, 36.9200],
        'Rongai' => [-1.3960, 36.7600],
        'Kitengela' => [-1.4760, 36.9590],
        'Thika Road (TRM)' => [-1.2190, 36.8890],
        'Syokimau' => [-1.3600, 36.9300],
        'Kikuyu' => [-1.2460, 36.6630],
    ],
];
