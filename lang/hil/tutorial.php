<?php

return [
    'objects' => [
        'orange' => 'Orange', // TODO translate
        'lemon' => 'Lemon', // TODO translate
        'apple' => 'Apple', // TODO translate
        'fish' => 'Fish', // TODO translate
        'cat' => 'Cat', // TODO translate
        'basket' => ':color basket', // TODO translate
        'swatch' => ':color circle', // TODO translate
    ],
    'ui' => [
        'button' => 'How to play',
        'title' => 'Tutorial',
        'step_of' => 'Step :current of :total',
        'next' => 'Next',
        'back' => 'Back',
        'skip' => 'Skip',
        'close' => 'Close',
        'try_it' => 'Your turn! Give it a try.',
        'correct' => 'Yes! You got it!',
        'wrong' => 'Almost! Try another one.',
        'ready_title' => "You're ready!",
        'ready_text' => "That's all you need to know. Pick a stage and have fun!",
        'start' => "Let's play!",
        'replay' => 'Watch again',
    ],

    // goal: what the game is about. practice: one tap-the-answer try-out that
    // is never scored. tip: the last hint before play.
    'games' => [
        'shapes' => [
            'name' => 'Shapes',
            'goal' => 'Look closely at each shape. Find the one that matches what you are asked for!',
            'question' => 'Tap the circle!',
            'tip' => 'Circles are round, squares have four equal sides, triangles have three corners.',
        ],
        'colors' => [
            'name' => 'Colors',
            'goal' => 'Look at the colors and tap the one you are asked for!',
            'question' => 'Tap the red one!',
            'tip' => 'Take your time. You can look at every choice before you tap.',
        ],
        'color-vision' => [
            'name' => 'Kaluha nga Kolor',
            'goal' => 'Pangitaa ang kaluha nga kolor!',
            'question' => 'Pangitaa ang kaluha nga kolor!',
            'tip' => 'Pinduta ang bilog nga pareho sa yara sa ibabaw.',
        ],
        'colors-sort' => [
            'name' => 'Color Sort',
            'goal' => 'Put each thing in the basket with the same color!',
            'question' => 'Which basket matches this apple?', // TODO translate
            'tip' => 'Look at the color of the item first, then find its matching basket.',
        ],
        'letters' => [
            'name' => 'Letters',
            'goal' => 'Find the right letter! Look and listen carefully.',
            'question' => 'Tap the letter B!',
            'tip' => 'Say the letter out loud as you tap it. It helps you remember!',
        ],
        'animals' => [
            'name' => 'Animals',
            'goal' => 'Who is hiding? Tap the animal you are asked to find!',
            'question' => 'Tap the cat!',
            'tip' => 'Try making the animal sound. Meow! Woof!',
        ],
        'animals-match' => [
            'name' => 'Animal Match',
            'goal' => 'Find the animal that matches the one you see!',
            'question' => 'Which animal matches this one?', // TODO translate
            'tip' => 'Look at the ears, the tail and the shape. They help you tell animals apart.',
        ],
        'shapes-bingo' => [
            'name' => 'Shapes Bingo',
            'goal' => 'Find the shape on your bingo card. Fill the card to win!',
            'question' => 'Tap the square on the card!',
            'tip' => 'Scan the whole card before you tap. The shape is always there!',
        ],
        'numbers' => [
            'name' => 'Numbers',
            'goal' => 'Count carefully and tap the right number!',
            'question' => 'How many apples are there?', // TODO translate
            'tip' => 'Point at each thing with your finger and count one by one.',
        ],
        'whats-missing' => [
            'name' => "What's Missing?",
            'goal' => 'Look at the pictures, then find the one that disappeared!',
            'question' => 'Which number is missing?', // TODO translate
            'tip' => 'Remember the order of the pictures before they change.',
        ],
    ],
];
