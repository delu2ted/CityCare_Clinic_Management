<?php

return [
    'currency'        => 'UGX',
    'open'            => '09:00',
    'close'           => '17:00',            // last bookable slot is 16:30
    'slot_minutes'    => 30,                 // must divide 60 evenly
    'default_fee'     => 50000,
    'payment_methods' => ['Cash', 'Mobile Money', 'Insurance'],
];