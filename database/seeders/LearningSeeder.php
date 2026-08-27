<?php

namespace Database\Seeders;

use App\Models\Learning;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LearningSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     *
     * Dates are relative to today, so the tree always renders a current month
     * whenever this runs. Nothing is truncated first — the seeder only adds.
     */
    public function run(): void
    {
        /** @var array<string, int> $capturedPerDay */
        $capturedPerDay = [];

        foreach ($this->entries() as $entry) {
            $learnedOn = Carbon::today()->subDays($entry['days']);
            $dateKey = $learnedOn->toDateString();

            $slot = $capturedPerDay[$dateKey] ?? 0;
            $capturedPerDay[$dateKey] = $slot + 1;

            // Spread each day's entries across the working day so that ordering
            // within a day is stable rather than a tie broken by insertion order.
            $capturedAt = $learnedOn->clone()->setTime(8, 30)->addMinutes($slot * 90);

            Learning::create([
                'title' => $entry['title'],
                'note' => $entry['note'],
                'source' => $entry['source'],
                'learned_on' => $learnedOn,
            ])->forceFill([
                'created_at' => $capturedAt,
                'updated_at' => $capturedAt,
            ])->save();
        }
    }

    /**
     * A month of learnings, keyed by how many days ago each was learned.
     *
     * The spread is deliberate rather than uniform: busy days sit next to quiet
     * ones and empty stretches, so the trunk shows real gaps. Between them the
     * entries cover every state the tree renders — a note or none, a reference
     * that is a link, one that is plain text, none at all, a title long enough
     * to wrap, and notes long enough to clamp to two lines.
     *
     * @return list<array{days: int, title: string, note: string|null, source: string|null}>
     */
    private function entries(): array
    {
        return [
            [
                'days' => 0,
                'title' => 'Inertia v3 dropped axios entirely',
                'note' => 'The built-in XHR client covers interceptors, so the only reason to install axios now is if you need it outside Inertia. router.cancel() became router.cancelAll() in the same release.',
                'source' => 'https://inertiajs.com/upgrade-guide',
            ],
            [
                'days' => 0,
                'title' => 'Name the button and the toast the same thing',
                'note' => 'If the control says Publish, the confirmation should say Published. Renaming the action halfway through the flow makes people wonder whether it did something else.',
                'source' => null,
            ],
            [
                'days' => 1,
                'title' => 'clip-path beats an SVG for a straight taper',
                'note' => 'A polygon() on a plain div scales with its container and needs no viewBox maths. Only reach for SVG once the edge actually curves.',
                'source' => null,
            ],
            [
                'days' => 1,
                'title' => 'A stable key stops CSS animations replaying',
                'note' => 'Keying a v-for by model id means re-rendering the list after a form post reuses the DOM nodes, so entrance animations do not restart on every save.',
                'source' => null,
            ],
            [
                'days' => 1,
                'title' => 'Pest has a --compact reporter',
                'note' => null,
                'source' => 'php artisan test --help',
            ],
            [
                'days' => 2,
                'title' => 'line-clamp ships in core Tailwind now',
                'note' => 'No plugin any more. line-clamp-2 plus a whitespace-pre-line swap is a complete expand and collapse with no JavaScript measuring anything.',
                'source' => null,
            ],
            [
                'days' => 4,
                'title' => 'A date cast stops timezone drift',
                'note' => 'Casting learned_on to date:Y-m-d instead of datetime keeps 2026-08-20 from reaching the browser as the 19th at 5pm. There is a regression test for exactly this, because it bit me twice.',
                'source' => null,
            ],
            [
                'days' => 4,
                'title' => 'en-CA is the shortcut to an ISO date string',
                'note' => "new Date().toLocaleDateString('en-CA') gives a YYYY-MM-DD string with no date library. Slicing toISOString() looks equivalent and quietly shifts you to UTC.",
                'source' => 'https://developer.mozilla.org/en-US/docs/Web/JavaScript/Reference/Global_Objects/Date/toLocaleDateString',
            ],
            [
                'days' => 4,
                'title' => 'Eloquent has a Fillable attribute',
                'note' => '#[Fillable([...])] on the class replaces the $fillable property. Same behaviour, but it reads better sitting next to the property docblock.',
                'source' => 'Laravel release notes',
            ],
            [
                'days' => 5,
                'title' => 'Write the empty state before the full one',
                'note' => 'If the empty screen has nothing useful to say, the feature usually has nothing useful to do. It is the cheapest design review available.',
                'source' => null,
            ],
            [
                'days' => 6,
                'title' => 'Design tokens beat one-off hex values',
                'note' => 'Every colour here resolves to a step on the Tailwind scale. The moment a raw hex lands in a component it starts drifting from everything around it.',
                'source' => null,
            ],
            [
                'days' => 6,
                'title' => 'prefers-reduced-motion is one media query',
                'note' => 'Wrapping the keyframe rule costs three lines and covers the whole page. There is no good excuse for skipping it.',
                'source' => 'https://web.dev/articles/prefers-reduced-motion',
            ],
            [
                'days' => 7,
                'title' => 'Ship the migration and its test together',
                'note' => 'A schema change with no test is a guess about what the column is for. Six months on, the test is the only thing that still remembers.',
                'source' => null,
            ],
            [
                'days' => 9,
                'title' => 'Inertia::optional() replaced Inertia::lazy()',
                'note' => 'LazyProp is gone in v3. Same idea, clearer name — the prop only resolves when the client asks for it by name in a partial reload.',
                'source' => 'https://inertiajs.com/partial-reloads',
            ],
            [
                'days' => 9,
                'title' => 'Deferred props deserve a skeleton, not a spinner',
                'note' => 'A spinner says something is happening. A skeleton says what is about to appear, and stops the layout jumping when it does.',
                'source' => null,
            ],
            [
                'days' => 9,
                'title' => 'Wayfinder kills hardcoded URLs',
                'note' => 'Importing from @/actions gives each controller action a typed function. Renaming a route becomes a compile error instead of a 404 someone else finds.',
                'source' => null,
            ],
            [
                'days' => 9,
                'title' => 'grid-cols-2 and a gap is the whole centred-timeline trick',
                'note' => 'The gap is the gutter, the spine sits at left-1/2, and each row picks its column. The content itself never needs absolute positioning.',
                'source' => null,
            ],
            [
                'days' => 10,
                'title' => 'Run the build before blaming the cache',
                'note' => null,
                'source' => null,
            ],
            [
                'days' => 10,
                'title' => 'Read your own diff before opening the PR',
                'note' => 'Most of the review comments I get are things I would have caught by reading the change once, slowly, before anyone else had to.',
                'source' => null,
            ],
            [
                'days' => 12,
                'title' => 'SQLite is plenty for a single-user side project',
                'note' => 'No daemon to babysit, the whole database is one file I can copy before a risky migration, and it has never once been the slow part.',
                'source' => null,
            ],
            [
                'days' => 12,
                'title' => 'Give every focusable thing a visible ring',
                'note' => 'One focus-visible:ring-1 in the house cyan, applied consistently, makes the entire app keyboard-navigable for the price of a utility class.',
                'source' => null,
            ],
            [
                'days' => 13,
                'title' => 'A long compound word will not wrap without break-words',
                'note' => null,
                'source' => null,
            ],
            [
                'days' => 15,
                'title' => 'Atomic Habits — make the cue obvious',
                'note' => 'The cue does more work than the motivation. Putting the capture field at the top of the page is the only reason I log anything at all.',
                'source' => 'Atomic Habits, James Clear',
            ],
            [
                'days' => 15,
                'title' => 'Structure should encode something true',
                'note' => 'Numbered markers are honest when the content really is a sequence. Otherwise they are decoration wearing the costume of information.',
                'source' => null,
            ],
            [
                'days' => 15,
                'title' => 'config:show reads dotted keys',
                'note' => null,
                'source' => 'php artisan list',
            ],
            [
                'days' => 16,
                'title' => 'Form Requests keep controllers down to five lines',
                'note' => 'Validation, authorisation and the shape of the payload all end up in one class, and the test can hit that class directly.',
                'source' => null,
            ],
            [
                'days' => 18,
                'title' => 'backdrop-filter gets expensive on long pages',
                'note' => 'One sticky translucent header is fine. The same treatment on a dozen cards is a scroll-performance bug waiting to be reported.',
                'source' => null,
            ],
            [
                'days' => 18,
                'title' => 'Screenshot your own work before calling it done',
                'note' => 'Three problems in the learning tree only became obvious once I looked at a render instead of at the markup I had just written.',
                'source' => null,
            ],
            [
                'days' => 19,
                'title' => 'Carbon::today() over Carbon::now() for date columns',
                'note' => 'now() drags a time along that the cast then throws away, which is exactly how a test that asserts on it starts failing at midnight.',
                'source' => null,
            ],
            [
                'days' => 21,
                'title' => 'The best interface copy is boring',
                'note' => 'Save changes. Delete. Add learning. Nobody has ever been delighted by a clever button label, and plenty of people have been confused by one.',
                'source' => null,
            ],
            [
                'days' => 22,
                'title' => 'Arbitrary values are an escape hatch, not a habit',
                'note' => 'One h-[4.5rem] to line up with a medallion is fine. Ten of them means the spacing scale needed a second look instead.',
                'source' => null,
            ],
            [
                'days' => 22,
                'title' => 'Pest datasets turn six tests into one',
                'note' => 'Each row still gets its own name in the output, so a failure tells you which case broke without you opening the file.',
                'source' => 'https://pestphp.com/docs/datasets',
            ],
            [
                'days' => 22,
                'title' => 'eslint-config-prettier has to come last',
                'note' => null,
                'source' => null,
            ],
            [
                'days' => 22,
                'title' => 'Deleting code counts as shipping',
                'note' => 'The read-only modal went away the moment content rendered inline. Two states collapsed into one and nothing was lost.',
                'source' => null,
            ],
            [
                'days' => 24,
                'title' => 'Vue tracks Set mutations inside a ref',
                'note' => 'ref(new Set()) picks up add and delete on its own. No need to reassign a fresh Set just to trigger a re-render.',
                'source' => 'https://vuejs.org/guide/extras/reactivity-in-depth',
            ],
            [
                'days' => 25,
                'title' => 'A default is not a decision',
                'note' => 'Cream background, serif display, terracotta accent. It reads as considered right up until you notice it looks the same on every project.',
                'source' => null,
            ],
            [
                'days' => 25,
                'title' => 'Ask before building, not after',
                'note' => 'Four questions up front saved rebuilding the tree layout twice. The questions took a minute; the rebuild would not have.',
                'source' => null,
            ],
            [
                'days' => 27,
                'title' => 'Keep the favicon stable across deploys',
                'note' => 'People find the tab by its icon. Changing it mid-project reads as a different page rather than a new version of the same one.',
                'source' => null,
            ],
            [
                'days' => 28,
                'title' => 'make:class exists for plain PHP classes',
                'note' => 'For anything with no framework parent. Saves hand-writing the namespace and getting it subtly wrong.',
                'source' => null,
            ],
            [
                'days' => 28,
                'title' => 'Pint --dirty only formats what you touched',
                'note' => 'Keeps the diff honest instead of reformatting half the repository alongside a two-line change nobody can now find.',
                'source' => null,
            ],
            [
                'days' => 29,
                'title' => 'Start the journal on day one, not once it is worth reading',
                'note' => 'A month of scrappy one-line entries is worth more than an empty file waiting for a thought good enough to deserve it.',
                'source' => null,
            ],
        ];
    }
}
