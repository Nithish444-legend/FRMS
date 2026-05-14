<?php
// Configuration file for attendance settings

// Define class schedule with attendance windows
$class_schedule = [
    // Format: 'day_of_week' => [['class_name', 'start_time', 'end_time', 'grace_period_minutes']]
    // 0 (Sunday) through 6 (Saturday)
    '1' => [ // Monday
        ['Mathematics', '09:00:00', '10:00:00', 10],
        ['Physics', '11:00:00', '12:00:00', 10],
        ['Computer Science', '14:00:00', '15:00:00', 10]
    ],
    '2' => [ // Tuesday
        ['Chemistry', '09:00:00', '10:00:00', 10],
        ['Biology', '11:00:00', '12:00:00', 10],
        ['English', '14:00:00', '15:00:00', 10]
    ],
    '3' => [ // Wednesday
        ['Mathematics', '09:00:00', '10:00:00', 10],
        ['Physics', '11:00:00', '12:00:00', 10],
        ['Computer Science', '14:00:00', '15:00:00', 10]
    ],
    '4' => [ // Thursday
        ['Chemistry', '09:00:00', '10:00:00', 10],
        ['Biology', '11:00:00', '12:00:00', 10],
        ['English', '14:00:00', '15:00:00', 10]
    ],
    '5' => [ // Friday
        ['Mathematics', '09:00:00', '10:00:00', 10],
        ['Physics', '11:00:00', '12:00:00', 10],
        ['Computer Science', '14:00:00', '15:00:00', 10]
    ]
];

// Default grace period in minutes (time after class starts when attendance can still be marked)
$default_grace_period = 10;

// Absence marking time (when to run the final absence check for each class)
// This is calculated as class_start_time + grace_period
?>
