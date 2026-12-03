<?php

// TODO translate: English placeholders until the team provides this language.
return [
    'list' => ':items and :last',
    'change' => [
        'up' => 'That is up :points points from the previous one.',
        'down' => 'That is down :points points from the previous one.',
        'same' => 'That is the same as the previous one.',
        'up_from' => 'That is up :points points from :previous.',
        'down_from' => 'That is down :points points from :previous.',
        'same_from' => 'That is the same as :previous.',
    ],
    'attendance' => [
        'latest' => 'Attendance in :month is :rate.',
        'empty' => 'No attendance has been recorded for this period yet.',
    ],
    'weekday' => [
        'most' => '{1} :days has the most absences (:count).|[2,*] :days tie for the most absences (:count each).',
        'empty' => 'No absences were recorded in this period.',
    ],
    'distribution' => [
        'most' => '{1} The largest group is :groups, with :count of :total children.|[2,*] :groups are the largest groups, with :count of :total children each.',
        'empty' => 'No children to show yet.',
    ],
    'games' => [
        'latest' => 'In the week of :week, children played :plays levels with :accuracy average accuracy.',
        'busiest' => '{1} The busiest week was :weeks, with :plays levels.|[2,*] The busiest weeks were :weeks, with :plays levels each.',
        'empty' => 'No games have been played in this period yet.',
    ],
    'eccd' => [
        'standard' => '{1} Most assessed children (:count of :total) have a standard score in the :bands band.|[2,*] The :bands bands share the most assessed children (:count each, of :total).',
        'scaled' => '{1} :domains has the most children in the :band scaled score band (:count).|[2,*] :domains tie for the most children in the :band scaled score band (:count each).',
        'scaled_none' => 'No child has a domain score in the :band scaled score band.',
        'empty' => 'No finalized ECCD evaluations to describe yet.',
        'child_standard' => ':child\'s latest standard score is in the :band band.',
        'child_scaled' => '{1} :child\'s score in :domains is in the :band scaled score band.|[2,*] :child\'s scores in :domains are in the :band scaled score band.',
        'child_scaled_none' => ':child has no domain score in the :band scaled score band.',
        'child_empty' => ':child has no finalized ECCD evaluation yet.',
    ],
    'top' => [
        'child' => '{1} The top performing student is :names with :pct average accuracy in :topic.|[2,*] :names share the top spot with :pct average accuracy in :topic.',
        'section' => 'The top performing child is in :section, with :pct average accuracy.',
        'unassigned' => 'The top performing child has no section yet and has :pct average accuracy.',
        'empty' => 'No scores to rank yet.',
    ],
    'score' => [
        'latest' => ':child\'s latest average score is :score.',
        'empty' => ':child has no game scores yet.',
    ],
    'areas' => [
        'spread' => ':child is strongest in :best (:high) and has the most room to grow in :weak (:low).',
        'even' => ':child scores the same in every area (:score).',
        'empty' => ':child has no area scores yet.',
    ],
    'game_scores' => [
        'best' => '{1} The best accuracy is in :games (:pct).|[2,*] :games share the best accuracy (:pct).',
        'most' => '{1} The most played game is :games (:plays sessions).|[2,*] :games are played the most (:plays sessions each).',
    ],
    'child_attendance' => [
        'latest' => 'In the week of :week, :child\'s attendance was: present :present, late :late, absent :absent.',
        'empty' => ':child has no attendance records in this period yet.',
    ],
    'growth' => [
        'latest' => 'New accounts in :month: children :students, parents :parents, CDWs :teachers.',
        'empty' => 'No new accounts in this period.',
    ],
];
