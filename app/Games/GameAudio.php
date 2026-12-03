<?php

namespace App\Games;

use App\Models\Student;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Support\Asset;

final class GameAudio
{
    // Resolves section preferences for the current school year.
    public function __construct(private readonly ActiveSchoolYear $years) {}

    // Sends only the audio channels and assets allowed for this child.
    public function forStudent(Student $student, string $topic): array
    {
        $year = $this->years->get();
        $section = $year === null ? null : $student->enrollments()
            ->where('school_year_id', $year->id)
            ->with('section:id,game_music,game_sounds')
            ->first(['section_id'])?->section;
        $settings = config('kidlink.games.audio');
        $audio = ['startsOn' => $settings['starts_on'], 'topic' => $topic];

        if (($section?->game_music ?? true) && isset($settings['tracks'][$topic])) {
            $audio['music'] = [
                'src' => Asset::v('assets/audio/music/'.$settings['tracks'][$topic].'.mp3'),
                'volume' => $settings['music_volume'],
                'fadeMs' => $settings['fade_ms'],
            ];
        }

        if ($section?->game_sounds ?? true) {
            $effects = $settings['effects'];
            $audio['effects'] = [
                'tap' => Asset::v('assets/audio/games/'.$effects['tap']),
                'correct' => array_map(
                    // Resolves the versioned URL for each recorded cheer.
                    fn (string $file): string => Asset::v('assets/audio/games/'.$file),
                    $effects['correct'],
                ),
                'wrong' => Asset::v('assets/audio/games/'.$effects['wrong']),
                'levelComplete' => Asset::v('assets/audio/games/'.$effects['levelComplete']),
                'confetti' => Asset::v('assets/audio/games/'.$effects['confetti']),
                'volume' => $settings['effects_volume'],
                'levelCompleteVolume' => $settings['level_complete_volume'],
            ];
        }

        return $audio;
    }
}
