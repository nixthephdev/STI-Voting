<?php

namespace Database\Seeders;

use App\Actions\CastBallot;
use App\Enums\ElectionStatus;
use App\Models\Election;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    private const POSITIONS = ['President', 'Vice President', 'Secretary', 'Treasurer', 'Auditor', 'PRO'];

    private const NAMES = [
        'Juan Miguel Santos', 'Maria Clara Reyes', 'Jose Rizal Cruz', 'Andrea Mae Bautista', 'Paolo Villanueva',
        'Kristine Joy Garcia', 'Mark Anthony Ramos', 'Angelica Mendoza', 'John Carlo Aquino', 'Patricia Dela Cruz',
        'Carlo Miguel Torres', 'Bea Alonzo Navarro', 'Rafael Domingo', 'Nicole Anne Castillo', 'Vincent Lim',
        'Samantha Flores', 'Gabriel Ocampo', 'Jasmine Soriano', 'Christian Valdez', 'Erika Mae Pascual',
    ];

    public function run(): void
    {
        User::factory()->admin()->create([
            'student_id' => 'ADMIN-0001',
            'name' => 'Election Administrator',
            'email' => 'admin@sti.edu',
        ]);

        // 300 students spread evenly over 5 courses x 4 year levels. First ID is 02000123456.
        $students = User::factory()->count(300)->sequence(fn ($s) => [
            'student_id' => sprintf('02000%06d', 123456 + $s->index),
            'course' => User::COURSES[$s->index % 5],
            'year_level' => intdiv($s->index, 5) % 4 + 1,
        ])->create();

        Storage::disk('public')->makeDirectory('candidates');

        // Past election: open it, cast votes through the real action, then close and publish.
        $past = $this->election('SSG Election 2025', 'Supreme Student Government general election, A.Y. 2025-2026.', now()->subMinute(), now()->addHour(), ElectionStatus::Open);
        $this->castRandomVotes($past, $students->random(214));
        $past->update([
            'starts_at' => now()->subYear()->setTime(8, 0),
            'ends_at' => now()->subYear()->addDays(2)->setTime(17, 0),
            'status' => ElectionStatus::Published,
            'results_published_at' => now()->subYear()->addDays(3),
        ]);
        DB::table('election_voters')->where('election_id', $past->id)->update(['voted_at' => $past->starts_at->copy()->addHours(5)]);
        DB::table('ballots')->where('election_id', $past->id)->update(['submitted_at' => $past->starts_at->copy()->addHours(5)]);

        // Current open election. The first 10 student IDs are kept unvoted for the demo.
        $open = $this->election('SSG Election 2026', 'Vote for your Supreme Student Government officers for A.Y. 2026-2027.', now()->subDay(), now()->addDays(6), ElectionStatus::Open);
        $this->castRandomVotes($open, $students->slice(10)->random(97));
    }

    private function election(string $title, string $description, $startsAt, $endsAt, ElectionStatus $status): Election
    {
        $election = Election::create([
            'title' => $title,
            'description' => $description,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'created_by' => User::where('email', 'admin@sti.edu')->value('id'),
        ]);

        $parties = collect([
            ['name' => 'Partido Bagong Pag-asa', 'color' => '#0055A5'],
            ['name' => 'Lingkod Estudyante', 'color' => '#E0A800'],
        ])->map(fn ($p) => $election->partylists()->create($p));

        $names = collect(self::NAMES)->shuffle()->values();
        $n = 0;

        foreach (self::POSITIONS as $i => $positionName) {
            $position = $election->positions()->create([
                'name' => $positionName,
                'max_selections' => 1,
                'sort_order' => $i,
                'allow_abstain' => true,
            ]);

            foreach (range(0, ($i % 2 === 0 ? 2 : 1)) as $j) {
                $name = $names[$n++ % $names->count()];
                $candidate = $position->candidates()->create([
                    'election_id' => $election->id,
                    'partylist_id' => $j < 2 ? $parties[$j]->id : null,
                    'name' => $name,
                    'course' => User::COURSES[array_rand(User::COURSES)],
                    'year_level' => rand(2, 4),
                    'platform' => "As {$positionName}, I will push for transparent use of student funds, more org activities across all programs, and a faster way for students to raise concerns to the administration.",
                    'sort_order' => $j,
                ]);
                $candidate->update(['photo_path' => $this->avatar($candidate->id, $candidate->initials(), $j < 2 ? $parties[$j]->color : '#6B7280')]);
            }
        }

        return $election;
    }

    private function castRandomVotes(Election $election, Collection $voters): void
    {
        $positions = $election->positions()->with('candidates')->get();
        $action = app(CastBallot::class);

        foreach ($voters as $voter) {
            $selections = [];
            foreach ($positions as $position) {
                // Weighted toward earlier candidates so results are not a flat tie.
                $pool = $position->candidates->flatMap(fn ($c, $k) => array_fill(0, 6 - $k * 2, $c->id))->all();
                $selections[$position->id] = rand(1, 100) <= 5 ? [] : [$pool[array_rand($pool)]];
            }
            $action->handle($voter, $election, $selections, '127.0.0.1', 'Seeder');
        }
    }

    /** Placeholder avatar: initials on a coloured circle. */
    private function avatar(int $id, string $initials, string $color): string
    {
        $path = "candidates/seed-{$id}.svg";
        Storage::disk('public')->put($path, <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
              <rect width="400" height="400" fill="{$color}"/>
              <circle cx="200" cy="160" r="70" fill="#ffffff" fill-opacity="0.25"/>
              <path d="M70 400c0-80 60-130 130-130s130 50 130 130z" fill="#ffffff" fill-opacity="0.25"/>
              <text x="200" y="185" font-family="Arial, sans-serif" font-size="72" font-weight="700" fill="#ffffff" text-anchor="middle">{$initials}</text>
            </svg>
            SVG);

        return $path;
    }
}
