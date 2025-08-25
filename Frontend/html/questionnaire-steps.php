<?php
// Body locations array
$bodyLocations = [
    'throat', 'head', 'chest', 'eyes', 'arm(s)', 'skin', 'mouth', 'ear(s)',
    'hand(s)', 'finger(s)', 'abdomen', 'pelvis', 'back', 'buttocks', 'penis',
    'scrotum', 'vagina', 'leg(s)', 'foot', 'toe(s)', 'none_of_above', 'other'
];

// Modified Issues array with base priority levels and severity adjustments
$issueTypes = [
    // High priority conditions - severity can only increase priority
    ['name' => 'stroke', 'base_priority' => 1, 'severity_adjust' => 'up'],
    ['name' => 'inability_to_move_limb', 'base_priority' => 1, 'severity_adjust' => 'up'],
    ['name' => 'vision_changes', 'base_priority' => 1, 'severity_adjust' => 'up'],
    ['name' => 'change_in_speech', 'base_priority' => 1, 'severity_adjust' => 'up'],
    ['name' => 'head_injury', 'base_priority' => 1, 'severity_adjust' => 'up'],
    
    // Medium-high priority - can adjust up or down based on severity
    ['name' => 'shortness_of_breath', 'base_priority' => 2, 'severity_adjust' => 'both'],
    ['name' => 'break_bone_exposed', 'base_priority' => 2, 'severity_adjust' => 'both'],
    ['name' => 'trauma', 'base_priority' => 2, 'severity_adjust' => 'both'],
    
    // Medium priority - can adjust up or down based on severity
    ['name' => 'bleeding', 'base_priority' => 3, 'severity_adjust' => 'both'],
    ['name' => 'vaginal_bleeding', 'base_priority' => 3, 'severity_adjust' => 'both'],
    ['name' => 'mental_illness', 'base_priority' => 3, 'severity_adjust' => 'both'],
    ['name' => 'fever', 'base_priority' => 3, 'severity_adjust' => 'both'],
    ['name' => 'infection', 'base_priority' => 3, 'severity_adjust' => 'both'],
    
    // Medium-low priority - can adjust up or down based on severity
    ['name' => 'break_bone_concealed', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'chills', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'passed_out', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'nausea', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'vomiting', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'diarrhea', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'fall', 'base_priority' => 4, 'severity_adjust' => 'both'],
    ['name' => 'fall_pregnant', 'base_priority' => 4, 'severity_adjust' => 'both'],
    
    // Low priority - can only increase priority based on severity
    ['name' => 'swelling', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'pain', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'cut', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'sting', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'bug_bite', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'animal_bite', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'rash', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'urinary_tract_infection', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'std_testing', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'flu', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'cold', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'cough', 'base_priority' => 5, 'severity_adjust' => 'up'],
    ['name' => 'headache', 'base_priority' => 5, 'severity_adjust' => 'up']
];

// Duration options
$durationOptions = [
    'less_than_1_day' => [
        '1-3_hours',
        '4-6_hours',
        '7-9_hours',
        '10-12_hours',
        'more_than_12_hours'
    ],
    'more_than_1_day' => [
        '1_week_or_less',
        'more_than_1_week_less_than_1_month',
        '1_month',
        'more_than_1_month_less_than_1_year',
        '1_year',
        'more_than_1_year'
    ]
];

// Define severity questions for each issue type
$severityQuestions = [
    'pain' => [
        'rating' => 'Rate your pain from 0 (no pain) to 10 (worst pain possible)',
        'intensity' => 'Describe your pain intensity',
        'questions' => [
            [
                'text' => 'Is the pain constant or does it come and go?',
                'options' => ['Constant', 'Intermittent', 'Comes and goes']
            ],
            [
                'text' => 'Does the pain radiate to other areas?',
                'options' => ['Yes, radiates', 'No, stays in one place', 'Sometimes radiates']
            ],
            [
                'text' => 'What makes the pain better or worse?',
                'options' => ['Movement', 'Rest', 'Pressure', 'Temperature changes']
            ],
            [
                'text' => 'How does the pain affect your daily activities?',
                'options' => ['No effect', 'Mild limitation', 'Moderate limitation', 'Severe limitation']
            ]
        ]
    ],
    'bleeding' => [
        'rating' => 'Rate the amount of bleeding from 0 (no bleeding) to 10 (severe bleeding)',
        'intensity' => 'Describe the bleeding intensity',
        'questions' => [
            [
                'text' => 'Is the bleeding continuous or intermittent?',
                'options' => ['Continuous', 'Intermittent', 'Occasional']
            ],
            [
                'text' => 'What color is the blood?',
                'options' => ['Bright red', 'Dark red', 'Brown', 'Mixed with other fluids']
            ],
            [
                'text' => 'Are you experiencing any dizziness or lightheadedness?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Where specifically is the bleeding coming from?',
                'options' => ['Surface wound', 'Internal', 'Multiple locations', 'Not sure']
            ]
        ]
    ],
    'shortness_of_breath' => [
        'rating' => 'Rate your difficulty breathing from 0 (no difficulty) to 10 (severe difficulty)',
        'intensity' => 'Describe your breathing difficulty',
        'questions' => [
            [
                'text' => 'Does it occur at rest or with activity?',
                'options' => ['At rest', 'With activity', 'Both', 'Only at night']
            ],
            [
                'text' => 'Are you experiencing any chest pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Do you have a cough?',
                'options' => ['Yes, dry', 'Yes, productive', 'No', 'Occasional']
            ],
            [
                'text' => 'Are you able to speak in full sentences?',
                'options' => ['Yes, easily', 'Yes, with difficulty', 'No', 'Only short phrases']
            ]
        ]
    ],
    'fever' => [
        'rating' => 'Rate how much your fever has affected your ability to function from 0 (not at all) to 10 (completely unable to function)',
        'intensity' => 'Describe your fever intensity',
        'questions' => [
            [
                'text' => 'Did the fever come on suddenly or gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing chills or sweating?',
                'options' => ['Chills', 'Sweating', 'Both', 'Neither']
            ],
            [
                'text' => 'Do you have any other symptoms?',
                'options' => ['Headache', 'Body aches', 'Fatigue', 'None']
            ],
            [
                'text' => 'Have you taken any fever-reducing medication?',
                'options' => ['Yes, recently', 'Yes, but not helping', 'No', 'Not sure']
            ]
        ]
    ],
    'headache' => [
        'rating' => 'Rate your headache from 0 (no headache) to 10 (worst headache possible)',
        'intensity' => 'Describe your headache intensity',
        'questions' => [
            [
                'text' => 'Where is the pain located?',
                'options' => ['Front', 'Back', 'Sides', 'All over']
            ],
            [
                'text' => 'Is it throbbing or constant?',
                'options' => ['Throbbing', 'Constant', 'Pulsating', 'Pressure']
            ],
            [
                'text' => 'Are you sensitive to light or sound?',
                'options' => ['Light', 'Sound', 'Both', 'Neither']
            ],
            [
                'text' => 'Have you experienced any vision changes?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Blurred vision']
            ]
        ]
    ],
    'rash' => [
        'rating' => 'Rate your skin discomfort from 0 (no discomfort) to 10 (severe discomfort)',
        'intensity' => 'Describe your rash intensity',
        'questions' => [
            [
                'text' => 'Is the rash spreading?',
                'options' => ['Yes, rapidly', 'Yes, slowly', 'No', 'Not sure']
            ],
            [
                'text' => 'Is it itchy or painful?',
                'options' => ['Itchy', 'Painful', 'Both', 'Neither']
            ],
            [
                'text' => 'When did it first appear?',
                'options' => ['Today', 'Yesterday', 'This week', 'Longer']
            ],
            [
                'text' => 'Have you used any new products recently?',
                'options' => ['Yes, skincare', 'Yes, medication', 'Yes, food', 'No']
            ]
        ]
    ],
    'nausea' => [
        'rating' => 'Rate your nausea from 0 (no nausea) to 10 (severe nausea)',
        'intensity' => 'Describe your nausea intensity',
        'questions' => [
            [
                'text' => 'Are you able to keep food down?',
                'options' => ['Yes, easily', 'Yes, with difficulty', 'No', 'Not sure']
            ],
            [
                'text' => 'Did the nausea start suddenly or build up gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any vomiting?',
                'options' => ['Yes, frequent', 'Yes, occasional', 'No', 'Not yet']
            ],
            [
                'text' => 'Do you have any abdominal pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Cramping']
            ]
        ]
    ],
    'infection' => [
        'rating' => 'Rate the severity of your infection symptoms from 0 (no symptoms) to 10 (severe symptoms)',
        'intensity' => 'Describe your infection intensity',
        'questions' => [
            [
                'text' => 'Where is the infection located?',
                'options' => ['Skin', 'Internal', 'Multiple areas', 'Not sure']
            ],
            [
                'text' => 'Is there any swelling or redness?',
                'options' => ['Swelling', 'Redness', 'Both', 'Neither']
            ],
            [
                'text' => 'Do you have a fever?',
                'options' => ['Yes, high', 'Yes, low', 'No', 'Not sure']
            ],
            [
                'text' => 'Is there any discharge?',
                'options' => ['Yes, clear', 'Yes, colored', 'Yes, pus', 'No']
            ]
        ]
    ],
    'mental_illness' => [
        'rating' => 'Rate your distress level from 0 (no distress) to 10 (severe distress)',
        'intensity' => 'Describe the intensity of your mental state',
        'questions' => [
            [
                'text' => 'Are you having thoughts of self-harm?',
                'options' => ['Yes, active', 'Yes, passive', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you able to perform daily activities?',
                'options' => ['Yes, normally', 'Yes, with difficulty', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any hallucinations?',
                'options' => ['Yes, visual', 'Yes, auditory', 'Yes, both', 'No']
            ],
            [
                'text' => 'How is your sleep pattern?',
                'options' => ['Normal', 'Insomnia', 'Excessive sleep', 'Irregular']
            ]
        ]
    ],
    'vaginal_bleeding' => [
        'rating' => 'Rate the amount of bleeding from 0 (no bleeding) to 10 (severe bleeding)',
        'intensity' => 'Describe the bleeding intensity',
        'questions' => [
            [
                'text' => 'Is this related to your menstrual cycle?',
                'options' => ['Yes, normal period', 'Yes, irregular', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you pregnant or could you be pregnant?',
                'options' => ['Yes, confirmed', 'Yes, possible', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Cramping']
            ],
            [
                'text' => 'Did the bleeding start suddenly or gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ]
        ]
    ],
    'stroke' => [
        'rating' => 'Rate your stroke-related symptoms from 0 (no symptoms) to 10 (severe/life-threatening symptoms)',
        'intensity' => 'Describe the intensity of your stroke-related symptoms',
        'questions' => [
            [
                'text' => 'Are you experiencing any weakness on one side of your body?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you having trouble speaking or understanding speech?',
                'options' => ['Speaking', 'Understanding', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you experiencing any vision problems?',
                'options' => ['Blurred vision', 'Double vision', 'Loss of vision', 'None']
            ],
            [
                'text' => 'Are you feeling dizzy or having trouble with balance?',
                'options' => ['Dizzy', 'Balance issues', 'Both', 'Neither']
            ]
        ]
    ],
    'inability_to_move_limb' => [
        'rating' => 'Rate your mobility difficulty from 0 (no difficulty) to 10 (complete immobility)',
        'intensity' => 'Describe the intensity of your mobility issue',
        'questions' => [
            [
                'text' => 'Which limb(s) are affected?',
                'options' => ['Arm(s)', 'Leg(s)', 'Both', 'Multiple']
            ],
            [
                'text' => 'Did this happen suddenly or gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any pain in the affected limb?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Numbness']
            ],
            [
                'text' => 'Are you able to feel sensation in the affected limb?',
                'options' => ['Yes, normal', 'Yes, reduced', 'No', 'Tingling']
            ]
        ]
    ],
    'vision_changes' => [
        'rating' => 'Rate your vision changes from 0 (no changes) to 10 (severe changes)',
        'intensity' => 'Describe the intensity of your vision changes',
        'questions' => [
            [
                'text' => 'Are you experiencing double vision?',
                'options' => ['Yes, constant', 'Yes, intermittent', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you seeing flashes of light or floaters?',
                'options' => ['Flashes', 'Floaters', 'Both', 'Neither']
            ],
            [
                'text' => 'Is your vision blurry or distorted?',
                'options' => ['Blurry', 'Distorted', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you experiencing any eye pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Pressure']
            ]
        ]
    ],
    'change_in_speech' => [
        'rating' => 'Rate your speech difficulty from 0 (no difficulty) to 10 (severe difficulty)',
        'intensity' => 'Describe the intensity of your speech changes',
        'questions' => [
            [
                'text' => 'Are you having trouble forming words?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you having trouble understanding others?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Is your speech slurred?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Did this happen suddenly or gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ]
        ]
    ],
    'head_injury' => [
        'rating' => 'Rate your head pain from 0 (no pain) to 10 (worst pain imaginable)',
        'intensity' => 'Describe the severity of your pain',
        'questions' => [
            [
                'text' => 'Did you lose consciousness?',
                'options' => ['Yes, briefly', 'Yes, prolonged', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any nausea or vomiting?',
                'options' => ['Nausea', 'Vomiting', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you having trouble remembering things?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any neck pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Stiffness']
            ]
        ]
    ],
    'break_bone_exposed' => [
        'rating' => 'Rate your pain from 0 (no pain) to 10 (severe pain)',
        'intensity' => 'Describe the intensity of your injury',
        'questions' => [
            [
                'text' => 'Which bone is affected?',
                'options' => ['Arm', 'Leg', 'Rib', 'Other']
            ],
            [
                'text' => 'Is there any bleeding from the wound?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you able to move the affected area?',
                'options' => ['Yes, with pain', 'Yes, limited', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any numbness or tingling?',
                'options' => ['Numbness', 'Tingling', 'Both', 'Neither']
            ]
        ]
    ],
    'trauma' => [
        'rating' => 'Rate the severity of your trauma from 0 (none) to 10 (severe)',
        'intensity' => 'Describe the intensity of your trauma',
        'questions' => [
            [
                'text' => 'What type of trauma occurred?',
                'options' => ['Physical', 'Emotional', 'Both', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you able to move normally?',
                'options' => ['Yes, normally', 'Yes, with difficulty', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any bleeding?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ]
        ]
    ],
    'break_bone_concealed' => [
        'rating' => 'Rate your pain from 0 (no pain) to 10 (severe pain)',
        'intensity' => 'Describe the intensity of your injury',
        'questions' => [
            [
                'text' => 'Which bone is affected?',
                'options' => ['Arm', 'Leg', 'Rib', 'Other']
            ],
            [
                'text' => 'Are you able to move the affected area?',
                'options' => ['Yes, with pain', 'Yes, limited', 'No', 'Not sure']
            ],
            [
                'text' => 'Is there any swelling or bruising?',
                'options' => ['Swelling', 'Bruising', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you experiencing any numbness or tingling?',
                'options' => ['Numbness', 'Tingling', 'Both', 'Neither']
            ]
        ]
    ],
    'chills' => [
        'rating' => 'Rate your chills from 0 (no chills) to 10 (severe chills)',
        'intensity' => 'Describe the intensity of your chills',
        'questions' => [
            [
                'text' => 'Are you experiencing any fever?',
                'options' => ['Yes, high', 'Yes, low', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you sweating?',
                'options' => ['Yes, profusely', 'Yes, mildly', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any body aches?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you feeling weak or fatigued?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ]
        ]
    ],
    'passed_out' => [
        'rating' => 'Rate how much you passed out from 0 (not at all) to 10 (completely unconscious)',
        'intensity' => 'Describe the intensity of your experience',
        'questions' => [
            [
                'text' => 'How long were you unconscious?',
                'options' => ['Seconds', 'Minutes', 'Not sure', 'Did not lose consciousness']
            ],
            [
                'text' => 'Did you experience any warning signs before passing out?',
                'options' => ['Dizziness', 'Nausea', 'Vision changes', 'None']
            ],
            [
                'text' => 'Are you feeling dizzy or lightheaded now?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Did you hit your head when you fell?',
                'options' => ['Yes, hard', 'Yes, lightly', 'No', 'Not sure']
            ]
        ]
    ],
    'vomiting' => [
        'rating' => 'Rate your vomiting from 0 (no vomiting) to 10 (severe vomiting)',
        'intensity' => 'Describe the intensity of your vomiting',
        'questions' => [
            [
                'text' => 'What color is the vomit?',
                'options' => ['Clear', 'Yellow', 'Green', 'Red/Brown']
            ],
            [
                'text' => 'Are you able to keep any fluids down?',
                'options' => ['Yes, easily', 'Yes, with difficulty', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any abdominal pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Cramping']
            ],
            [
                'text' => 'Are you feeling dehydrated?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ]
        ]
    ],
    'diarrhea' => [
        'rating' => 'Rate your diarrhea from 0 (no diarrhea) to 10 (severe diarrhea)',
        'intensity' => 'Describe the intensity of your diarrhea',
        'questions' => [
            [
                'text' => 'What color is the stool?',
                'options' => ['Normal', 'Green', 'Yellow', 'Black/Red']
            ],
            [
                'text' => 'Are you experiencing any abdominal pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Cramping']
            ],
            [
                'text' => 'Are you feeling dehydrated?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Is there any blood in your stool?',
                'options' => ['Yes, visible', 'Yes, trace', 'No', 'Not sure']
            ]
        ]
    ],
    'fall' => [
        'rating' => 'Rate the severity of the pain from the fall from 0 (no pain) to 10 (extremely painful)',
        'intensity' => 'Describe the intensity of the pain',
        'questions' => [
            [
                'text' => 'How did you fall?',
                'options' => ['From height', 'On level ground', 'Down stairs', 'Not sure']
            ],
            [
                'text' => 'Did you hit your head?',
                'options' => ['Yes, hard', 'Yes, lightly', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you able to move normally?',
                'options' => ['Yes, normally', 'Yes, with difficulty', 'No', 'Not sure']
            ]
        ]
    ],
    'fall_pregnant' => [
        'rating' => 'Rate the severity of the pain from the fall from 0 (no pain) to 10 (extremely painful)',
        'intensity' => 'Describe the intensity of the pain',
        'questions' => [
            [
                'text' => 'How did you fall?',
                'options' => ['From height', 'On level ground', 'Down stairs', 'Not sure']
            ],
            [
                'text' => 'Did you hit your abdomen?',
                'options' => ['Yes, hard', 'Yes, lightly', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any vaginal bleeding?',
                'options' => ['Yes, heavy', 'Yes, light', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you feeling any contractions?',
                'options' => ['Yes, regular', 'Yes, irregular', 'No', 'Not sure']
            ]
        ]
    ],
    'swelling' => [
        'rating' => 'Rate your swelling from 0 (no swelling) to 10 (severe swelling)',
        'intensity' => 'Describe the intensity of your swelling',
        'questions' => [
            [
                'text' => 'Where is the swelling located?',
                'options' => ['Face', 'Extremities', 'Abdomen', 'Multiple areas']
            ],
            [
                'text' => 'Is the area red or warm to touch?',
                'options' => ['Red', 'Warm', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you experiencing any pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Is the swelling getting worse?',
                'options' => ['Yes, rapidly', 'Yes, slowly', 'No', 'Not sure']
            ]
        ]
    ],
    'cut' => [
        'rating' => 'Rate your injury from 0 (minor) to 10 (severe)',
        'intensity' => 'Describe the intensity of your cut',
        'questions' => [
            [
                'text' => 'Where is the cut located?',
                'options' => ['Face', 'Hands', 'Arms', 'Other']
            ],
            [
                'text' => 'Is the cut bleeding?',
                'options' => ['Yes, heavily', 'Yes, lightly', 'No', 'Not sure']
            ],
            [
                'text' => 'How deep does the cut appear?',
                'options' => ['Superficial', 'Deep', 'Very deep', 'Not sure']
            ],
            [
                'text' => 'Is the wound clean or dirty?',
                'options' => ['Clean', 'Dirty', 'Contaminated', 'Not sure']
            ]
        ]
    ],
    'sting' => [
        'rating' => 'Rate your reaction from 0 (mild) to 10 (severe)',
        'intensity' => 'Describe the intensity of your sting',
        'questions' => [
            [
                'text' => 'What stung you?',
                'options' => ['Bee/Wasp', 'Insect', 'Plant', 'Not sure']
            ],
            [
                'text' => 'Where were you stung?',
                'options' => ['Face', 'Hands', 'Arms', 'Other']
            ],
            [
                'text' => 'Are you experiencing any difficulty breathing?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you having any allergic reactions?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ]
        ]
    ],
    'bug_bite' => [
        'rating' => 'Rate your reaction from 0 (mild) to 10 (severe)',
        'intensity' => 'Describe the intensity of your bug bite',
        'questions' => [
            [
                'text' => 'What type of bug bit you?',
                'options' => ['Mosquito', 'Tick', 'Spider', 'Other']
            ],
            [
                'text' => 'Where is the bite located?',
                'options' => ['Face', 'Hands', 'Arms', 'Other']
            ],
            [
                'text' => 'Is the area red or swollen?',
                'options' => ['Red', 'Swollen', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you experiencing any allergic reactions?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Not sure']
            ]
        ]
    ],
    'animal_bite' => [
        'rating' => 'Rate your injury from 0 (minor) to 10 (severe)',
        'intensity' => 'Describe the intensity of your bite',
        'questions' => [
            [
                'text' => 'What type of animal bit you?',
                'options' => ['Dog', 'Cat', 'Wild animal', 'Other']
            ],
            [
                'text' => 'Where is the bite located?',
                'options' => ['Face', 'Hands', 'Arms', 'Other']
            ],
            [
                'text' => 'Is the wound bleeding?',
                'options' => ['Yes, heavily', 'Yes, lightly', 'No', 'Not sure']
            ],
            [
                'text' => 'Is the animal vaccinated?',
                'options' => ['Yes', 'No', 'Not sure', 'Wild animal']
            ]
        ]
    ],
    'urinary_tract_infection' => [
        'rating' => 'Rate the severity of your urinary tract infection symptoms from 0 (no symptoms) to 10 (extremely severe symptoms)',
        'intensity' => 'What is the intensity of your symptoms?',
        'questions' => [
            [
                'text' => 'Are you experiencing pain when urinating?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Is your urine cloudy or bloody?',
                'options' => ['Cloudy', 'Bloody', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you urinating more frequently?',
                'options' => ['Yes, much more', 'Yes, slightly more', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any lower abdominal pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ]
        ]
    ],
    'std_testing' => [
        'rating' => 'Rate your concern from 0 (no concern) to 10 (high concern)',
        'intensity' => 'What is the intensity of your concern?',
        'questions' => [
            [
                'text' => 'What symptoms are you experiencing?',
                'options' => ['None', 'Discharge', 'Pain', 'Rash']
            ],
            [
                'text' => 'When was your last sexual contact?',
                'options' => ['Within 24 hours', 'Within week', 'Within month', 'Longer']
            ],
            [
                'text' => 'Are you experiencing any pain or discomfort?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Have you had any previous STDs?',
                'options' => ['Yes, same', 'Yes, different', 'No', 'Not sure']
            ]
        ]
    ],
    'flu' => [
        'rating' => 'Rate how much your flu symptoms are affecting you from 0 (not at all) to 10 (very badly)',
        'intensity' => 'Describe the intensity of your flue symptoms',
        'questions' => [
            [
                'text' => 'Are you experiencing any fever?',
                'options' => ['Yes, high', 'Yes, low', 'No', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing body aches?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any respiratory symptoms?',
                'options' => ['Cough', 'Shortness of breath', 'Both', 'Neither']
            ],
            [
                'text' => 'Are you able to keep fluids down?',
                'options' => ['Yes, easily', 'Yes, with difficulty', 'No', 'Not sure']
            ]
        ]
    ],
    'cold' => [
        'rating' => 'Rate how much your cold is affecting your daily activities from 0 (not at all) to 10 (completely disrupting)',
        'intensity' => 'Describe the intensity of your cold symptoms',
        'questions' => [
            [
                'text' => 'Are you experiencing any congestion?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any sore throat?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any cough?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any fever?',
                'options' => ['Yes, high', 'Yes, low', 'No', 'Not sure']
            ]
        ]
    ],
    'cough' => [
        'rating' => 'Rate your cough from 0 (no cough) to 10 (severe cough)',
        'intensity' => 'Describe your cough',
        'questions' => [
            [
                'text' => 'Is your cough dry or productive?',
                'options' => ['Dry', 'Productive', 'Both', 'Not sure']
            ],
            [
                'text' => 'Are you experiencing any chest pain?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Are you experiencing any shortness of breath?',
                'options' => ['Yes, severe', 'Yes, mild', 'No', 'Sometimes']
            ],
            [
                'text' => 'Is your cough worse at any particular time?',
                'options' => ['Morning', 'Night', 'All day', 'Not sure']
            ]
        ]
    ],
    'default' => [
        'rating' => 'Rate your symptoms from 0 (no symptoms) to 10 (severe symptoms)',
        'intensity' => 'Describe your symptoms intensity',
        'questions' => [
            [
                'text' => 'Did the symptoms start suddenly or gradually?',
                'options' => ['Suddenly', 'Gradually', 'Not sure']
            ],
            [
                'text' => 'Are the symptoms getting worse?',
                'options' => ['Yes, rapidly', 'Yes, slowly', 'No', 'Not sure']
            ],
            [
                'text' => 'What makes the symptoms better or worse?',
                'options' => ['Rest', 'Movement', 'Medication', 'Nothing']
            ],
            [
                'text' => 'Are you experiencing any other symptoms?',
                'options' => ['Yes, related', 'Yes, unrelated', 'No', 'Not sure']
            ]
        ]
    ]
];
?>