<script setup lang="ts">
import BrandName from '@/components/BrandName.vue';
import PublicSiteHeader from '@/components/PublicSiteHeader.vue';
import TutorialShot from '@/components/TutorialShot.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { dashboard, inviteRequest, login } from '@/routes';
import { index as historyIndex } from '@/routes/history';
import { create as routinesCreate } from '@/routes/routines';
import { edit as trainingEdit } from '@/routes/training';

const page = usePage();
const isSignedIn = computed(() => Boolean(page.props.auth.user));

const toc = [
    { href: '#install', label: 'Install on your phone' },
    { href: '#oriented', label: 'Get oriented' },
    { href: '#training', label: 'Training preferences' },
    { href: '#links', label: 'Shared exercise history' },
    { href: '#profiles', label: 'Exercise profiles' },
    { href: '#editor', label: 'Create a routine' },
    { href: '#summary', label: 'Read a routine' },
    { href: '#notes', label: 'Notes' },
    { href: '#circuits', label: 'Circuit blocks' },
    { href: '#play', label: 'Play a workout' },
    { href: '#bump', label: 'Bumps' },
    { href: '#deload', label: 'Deloads' },
    { href: '#afterward', label: 'After you finish' },
    { href: '#export', label: 'Export to Garmin / Strava' },
    { href: '#features', label: 'Features' },
] as const;
</script>

<template>
    <Head title="Tutorial">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div class="tutorial relative min-h-dvh bg-background text-foreground">
        <div class="tutorial-atmosphere pointer-events-none absolute inset-0" aria-hidden="true" />

        <PublicSiteHeader />

        <main class="relative z-10 mx-auto w-full max-w-2xl px-6 pb-20 sm:px-10">
            <p class="text-sm font-medium tracking-widest text-primary uppercase">Guide</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">How to use <BrandName /></h1>
            <p class="mt-3 text-muted-foreground">
                You plan a routine, play it at the gym, and raise working weights when a session earns a bump. This page walks that loop.
            </p>

            <nav
                class="sticky top-0 z-20 -mx-6 mt-8 border-y border-border bg-background/90 px-6 py-3 backdrop-blur-sm sm:-mx-10 sm:px-10"
                aria-label="On this page"
            >
                <ul class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                    <li v-for="item in toc" :key="item.href">
                        <a :href="item.href" class="text-primary underline-offset-2 hover:underline">{{ item.label }}</a>
                    </li>
                </ul>
            </nav>

            <section id="install" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Install on your phone</h2>
                <p class="text-muted-foreground">
                    <BrandName /> installs from the browser — no App Store or Play Store. Add it to your home screen for a full-screen icon, quieter
                    browser chrome, and a better gym session.
                </p>
                <ul class="list-disc space-y-4 pl-5 text-muted-foreground">
                    <li>
                        <span class="font-medium text-foreground">iPhone / iPad (Safari)</span>
                        <p class="mt-1">
                            Open the site in Safari, tap Share, then <span class="font-medium text-foreground">Add to Home Screen</span>. On iOS
                            Safari you may also see an install tip near the bottom of the app until you dismiss it.
                        </p>
                    </li>
                    <li>
                        <span class="font-medium text-foreground">Android (Chrome)</span>
                        <p class="mt-1">
                            Open the site in Chrome, tap the menu (⋮), then <span class="font-medium text-foreground">Install app</span> or
                            <span class="font-medium text-foreground">Add to Home screen</span>.
                        </p>
                    </li>
                </ul>
                <p class="text-muted-foreground">
                    After install, open <BrandName /> from the home-screen icon rather than a browser tab when you train.
                </p>
            </section>

            <section id="oriented" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Get oriented</h2>
                <p class="text-muted-foreground">
                    After you log in, the app is a few tabs: <strong class="text-foreground">Dashboard</strong> (your routines),
                    <strong class="text-foreground">History</strong> (finished sessions),
                    <strong class="text-foreground">Preferences</strong> (training and appearance),
                    <strong class="text-foreground">Account</strong> (profile and password), and, for admins,
                    <strong class="text-foreground">Admin</strong>. On a phone those live in the bottom bar; on a wider screen they sit in the
                    sidebar.
                </p>
                <p class="text-muted-foreground">
                    Dashboard cards start a workout, open the editor, duplicate, or delete. If a session is already in progress, finish or abandon it
                    before you start another.
                </p>
                <TutorialShot
                    name="oriented"
                    alt="Dashboard with routines, Start and Deload, and navigation"
                    caption="Dashboard: routines, Start / Deload, and (on a phone) the bottom tabs."
                />
                <p v-if="isSignedIn">
                    <Link :href="dashboard.url()" class="font-medium text-primary underline-offset-2 hover:underline">Open your dashboard</Link>
                </p>
            </section>

            <section id="training" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Set your training preferences</h2>
                <p class="text-muted-foreground">
                    Open <strong class="text-foreground">Preferences</strong> before you build a lot of routines. The
                    <strong class="text-foreground">Exercise profiles</strong> section manages reusable Profile Details: Target, Floor, working Rest,
                    warm-up steps, and deload weight/reps factors. The separate warm-up placement setting controls whether a selected profile’s ladder
                    seeds every new exercise or only the first one. The page is grouped by preference, and the
                    <strong class="text-foreground">Jump to</strong> links at the top take you straight to a group.
                </p>
                <p class="text-muted-foreground">
                    <strong class="text-foreground">Progression style</strong> defaults here seed each
                    <strong class="text-foreground">new routine</strong> (edits do not rewrite existing ones):
                    <strong class="text-foreground">Straight Sets</strong> keeps the same weight for every working set and offers a finish bump if any
                    set hit Target; <strong class="text-foreground">Progressive Overload</strong> can raise the next set by 2.5 kg when Target is hit
                    (ask on rest or auto) and offers a finish bump only when the final working set was at your session top weight and hit Target.
                    Change a routine’s style in the editor. Deload Velocity (how often Dashboard soft-hints a Deload) and your bar/plate inventory
                    live here too; the plate guide in Play uses that inventory. Weight and reps deload factors live on each Exercise Profile, not in
                    Training defaults.
                </p>
                <p class="text-muted-foreground">
                    <strong class="text-foreground">Dumbbell rack</strong> is the same idea for dumbbells. Set one or more ranges — start, end, and
                    step, e.g. 5–50 in 2.5 — plus quick presets for the common 1 kg-then-2.5 kg layouts, then
                    <strong class="text-foreground">Fill list from ranges</strong>. The saved list is the flat set of weights shown as chips: remove
                    any dumbbell your gym is missing and add one-offs by hand. The rack feeds run-the-rack in the editor and the dumbbell guide in
                    Play; it never blocks a save.
                </p>
                <p v-if="isSignedIn">
                    <Link :href="trainingEdit.url()" class="font-medium text-primary underline-offset-2 hover:underline">Open Preferences</Link>
                </p>
            </section>

            <section id="links" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Share history between exercises</h2>
                <p class="text-muted-foreground">
                    When you pick an exercise in the editor, OVRLOAD looks up the heaviest working set you actually logged in your most recent
                    finished workout on <strong class="text-foreground">any</strong> routine and shows it under the exercise name — for example
                    <em>Last 140kg × 5 · 12 Jan 2026 · Barbell Strength</em>. It is a hint only: the working weight still starts at its usual default
                    and is never filled in from history for you.
                </p>
                <p class="text-muted-foreground">
                    Sometimes the same lift has two names — you trained Barbell Squat, and the routine you are building says Back Squat. Add an
                    <strong class="text-foreground">Exercise link</strong> in Preferences to point one exercise’s history at another. The hint then
                    reads <em>via Barbell Squat</em> so you can see where the number came from. Links are private to you, allow one target per
                    exercise, cannot be made circular, and never change a routine’s working weight, a finished workout, or progression. Remove a link
                    at any time — nothing else is deleted with it.
                </p>
                <p class="text-muted-foreground">
                    Deload sessions, warm-ups, dropsets, timed holds, skipped sets, and incomplete workouts do not count when deciding what you last
                    lifted. Rep ranges are not translated either: the hint shows the set as you performed it, so compare like with like.
                </p>
                <p v-if="isSignedIn">
                    <Link :href="trainingEdit.url()" class="font-medium text-primary underline-offset-2 hover:underline">Manage exercise links</Link>
                </p>
            </section>

            <section id="profiles" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Choose an exercise profile</h2>
                <p class="text-muted-foreground">
                    When you create a routine, choosing a profile is required in the first step. Your
                    <strong class="text-foreground">default profile</strong> is preselected. If you have not chosen one yet, pick an
                    <BrandName class="mr-1" />preset or create your own custom profile.
                </p>
                <p class="text-muted-foreground">
                    A profile gives each exercise an exact <strong class="text-foreground">Target</strong>. Its
                    <strong class="text-foreground">Floor</strong> starts two reps lower, creating an effective Floor-to-Target range; you can
                    explicitly override Floor when needed. Profiles also carry working Rest, a complete warm-up ladder, and deload weight/reps
                    factors. Warm-up steps can be a percent of working weight, your empty bar, or a fixed kg — useful when a 20&nbsp;kg bar does not
                    suit a lift like deadlift.
                </p>
                <ul class="list-disc space-y-2 pl-6 text-muted-foreground">
                    <li>
                        <BrandName class="mr-1" />Strength — Target 6, Floor 4, 3-minute working Rest; Deload 0.5× weight / 2× reps; Warm-up bar×10,
                        50%×5, 75%×3, 90%×1.
                    </li>
                    <li>
                        <BrandName class="mr-1" />Hypertrophy — Target 10, Floor 8, 90-second working Rest; Deload 0.5× weight / 1.5× reps; Warm-up
                        50%×10, 80%×5.
                    </li>
                    <li>
                        <BrandName class="mr-1" />Endurance — Target 17, Floor 15, 1-minute working Rest; Deload 0.5× weight / 1× reps; Warm-up
                        50%×10, 75%×5.
                    </li>
                </ul>
                <p class="text-muted-foreground">
                    In the routine editor, each exercise has a profile selector. Selecting a different profile copies its Profile Details into that
                    exercise. Target, Floor, Rest, and warm-up stay collapsed until you choose Custom settings (or Customise). Editing a profile-owned
                    value makes that block or exercise
                    <strong class="text-foreground">Custom</strong>; saving those Profile Details as a profile is explicit. Use
                    <strong class="text-foreground">Cancel</strong> to discard in-session Customise edits and restore the previous profile values
                    (nothing is written until you Save the routine). Deload weight/reps factors always follow the profile: changing them on the
                    profile auto-updates every assigned exercise (no “Update routines” step for those fields).
                </p>
                <p class="text-muted-foreground">
                    Supersets can use a different profile for A and B. Their Target/Floor values are separate, but warm-ups and working Rest are
                    shared by the pair. Changing a profile does not rewrite existing blocks. You can explicitly choose to update eligible existing
                    uses after editing a custom profile. Custom profiles in use cannot be deleted or archived until you choose a different profile in
                    those routines. Preferences lists a routine when that profile is the routine profile or selected on an exercise — leftover rest or
                    warm-up links after switching an exercise to Custom do not count.
                </p>
                <TutorialShot
                    name="training"
                    alt="Preferences showing Progression defaults for new routines"
                    caption="Preferences: choose a default, manage custom profiles, and review OVRLOAD preset Profile Details."
                />
                <p v-if="isSignedIn">
                    <Link :href="trainingEdit.url()" class="font-medium text-primary underline-offset-2 hover:underline">
                        Manage exercise profiles
                    </Link>
                </p>
            </section>

            <section id="editor" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Create and edit a routine</h2>
                <p class="text-muted-foreground">
                    Choose a profile before naming the routine. A routine is a list of exercises (internally, blocks). Each exercise has working sets
                    and a profile. Working sets, Target, Floor, and warm-up reps use
                    <strong class="text-foreground">steppers</strong> (+/−) — you can clear a field while editing; Save requires a valid whole number
                    in range. On mobile, the first tab is a <strong class="text-foreground">Routine</strong> sheet (name, routine profile,
                    Progression, Deload); exercise tabs come after. On desktop, the same routine-level controls live in a collapsed
                    <strong class="text-foreground">Routine settings</strong> strip under the title. Set
                    <strong class="text-foreground">Progression style</strong> (and Progressive Overload mid-block) per routine — it is snapshotted
                    when a workout starts. Target, Floor, Rest, and warm-ups stay hidden while a profile is selected — choose
                    <strong class="text-foreground">Custom settings</strong> (or Customise) to override them; Cancel restores the prior profile
                    snapshot for that Customise session. Optional dropsets are per exercise. Pick lifts from the catalog, or add a private custom that
                    only you see. Use the one-line <strong class="text-foreground">Exercise note</strong> beside working kg for a pin number, stack
                    label, or gym cue. Per-exercise <strong class="text-foreground">Deload Alternate</strong> stays available on every exercise
                    (separate from Customise) and is covered under Deloads below.
                </p>
                <p class="text-muted-foreground">
                    On a dumbbell lift with a saved rack, <strong class="text-foreground">Run the rack</strong> offers
                    <strong class="text-foreground">Fill from rack</strong>: it uses the dumbbells you actually have between Start and End, heaviest
                    first, instead of stepping by hand (Step remains the fallback, and a long range keeps the heaviest 20 segments). Type a weight the
                    rack does not have and a hint names the nearest one — <strong class="text-foreground">Use nearest</strong> is there if you want
                    it, but nothing is rewritten or blocked. The same hint appears on deload weights and on dropset segments, with
                    <strong class="text-foreground">Snap to rack</strong> when a slot has drifted.
                </p>
                <p class="text-muted-foreground">
                    The exercise picker also shows what you last lifted for that lift — for example
                    <em>Last 140kg × 5 · 12 Jan 2026 · Barbell Strength</em> — so the working weight you set has a reference point. It is a hint:
                    picking an exercise never fills the weight in for you. If the lift goes by a different name in your catalog, see
                    <a href="#links" class="font-medium text-primary underline-offset-2 hover:underline">Share history between exercises</a>.
                </p>
                <p class="text-muted-foreground">
                    <strong class="text-foreground">Setup</strong> is a pause so you can load the bar or walk to a machine. You can put setup before
                    the working sets, after warm-ups, or both. For a <strong class="text-foreground">superset</strong>, you pair two exercises in one
                    block — Play will flip between them each round. Use the superset controls in the editor to add or split that pair, or
                    <strong class="text-foreground">Swap A↔B</strong> to reverse the order. For larger groups,
                    <strong class="text-foreground">circuit blocks</strong>
                    link one or more stations with dual rest intervals. On a standard single exercise, switch
                    <strong class="text-foreground">Reps</strong> / <strong class="text-foreground">Time</strong> to prescribe holds and other timed
                    work (dropsets and Floor are unavailable while timed).
                </p>
                <TutorialShot
                    name="editor"
                    alt="Routine editor with Progression in Routine settings, and a superset with Swap A↔B"
                    caption="Editor: Routine settings holds Progression style and Deload; supersets show A/B with Swap A↔B; singles offer Reps/Time; Target and Floor appear when you choose Customise on rep-based work."
                />
                <p v-if="isSignedIn">
                    <Link :href="routinesCreate.url()" class="font-medium text-primary underline-offset-2 hover:underline">Create a routine</Link>
                </p>
            </section>

            <section id="summary" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Read a routine at a glance</h2>
                <p class="text-muted-foreground">
                    Tap a routine's name on the Dashboard — or the eye icon on its card — to open a read-only
                    <strong class="text-foreground">summary</strong>. It lists every exercise in order with its working weight and Target (or time),
                    the warm-up ladder with loads already worked out, dropsets, and any per-exercise deload recipe. The summary never changes the
                    routine: use <strong class="text-foreground">Edit</strong> in its header to make changes, and Start or Deload from the Dashboard
                    card to train.
                </p>
            </section>

            <section id="notes" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Add a note</h2>
                <p class="text-muted-foreground">
                    Use <strong class="text-foreground">Exercise note</strong> in the routine editor for a short gym-local label such as “Pin 8”,
                    “left cable”, or “seat 4”. The note is optional and limited to 64 characters. It is free text, so OVRLOAD does not convert pins to
                    kg or use notes for progression, bumps, carry-forward, or charts.
                </p>
                <p class="text-muted-foreground">
                    When you start a workout, the exercise note is copied into the snapshot. In Play, the note appears beside the target load. On
                    standard sets, open <strong class="text-foreground">Edit</strong> to reach the log sheet; on dropsets and timed sets, tap
                    <strong class="text-foreground">Done</strong>. The <strong class="text-foreground">Note</strong> field opens prefilled there. Edit
                    that field for the current working-set slot only; it does not change the routine. Notes are not collected for warm-up sets. A
                    dropset has one note for the slot, not one per segment.
                </p>
                <p class="text-muted-foreground">
                    A Deload Alternate has its own note in the alternate controls. Deload Play snapshots that note instead of the primary note.
                    Finished History rows and <strong class="text-foreground">Add historical</strong> also let you review or edit working-set notes.
                    The separate workout memo remains separate.
                </p>
            </section>

            <section id="circuits" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Circuit blocks</h2>
                <p class="text-muted-foreground">
                    A <strong class="text-foreground">circuit block</strong> groups one or more stations into a round-based rotation. Add a circuit
                    from the routine editor using <strong class="text-foreground">+ Circuit</strong> (new circuits seed three stations; you can remove
                    down to one).
                </p>
                <ul class="list-disc space-y-3 pl-5 text-muted-foreground">
                    <li>
                        <strong class="text-foreground">Dual rest periods:</strong> Circuits use two separate rest values —
                        <strong class="text-foreground">Station rest</strong> (seconds to transition between stations within a round, default 15s;
                        hidden when the circuit has only one station) and <strong class="text-foreground">Round rest</strong> (recovery between
                        complete rounds, default 60s), both configurable with quick presets.
                    </li>
                    <li>
                        <strong class="text-foreground">Reps or Timed duration:</strong> Each station can be prescribed by rep targets or by timed
                        duration in seconds (such as a 30s plank). The same Time option is available on standard single exercises. Timed work runs a
                        live countdown timer during Play with pause, resume, and restart controls.
                    </li>
                    <li>
                        <strong class="text-foreground">Live skipping:</strong> During Play, you can skip any individual exercise station or tap
                        <strong class="text-foreground">Skip rest of round</strong> to advance straight to the next round or the next block.
                    </li>
                    <li>
                        <strong class="text-foreground">Exclusions &amp; Progression:</strong> Warm-ups, dropsets, deload alternate lifts, and
                        per-station Target or Floor overrides are not available on circuits. Rep-based stations still carry forward and can earn a
                        finish bump like a single — Target is the station’s reps, and with no Floor set the 1-rep fallback applies. Timed stations
                        never do. Timed singles also skip Floor, dropsets, and progression bumps. Circuits participate in Deload sessions with scaled
                        loads and reps without progression prompts.
                    </li>
                </ul>
            </section>

            <section id="play" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Play a workout</h2>
                <p class="text-muted-foreground">
                    From a routine card, start a normal session or a Deload. Play walks you through setup, warm-ups, working sets, and rest. The
                    header shows which set you are on. On <strong class="text-foreground">Setup</strong>, you see each upcoming lift (A and B for a
                    superset) with the full plate guide so you can load before tapping Setup done. On a standard working set,
                    <strong class="text-foreground">Target hit</strong> logs the prescribed weight and Target reps in one tap;
                    <strong class="text-foreground">Floor hit</strong> logs that weight at your achievement Floor (hidden when the exercise has no
                    Floor). Warm-ups use <strong class="text-foreground">Done</strong> for the same one-tap target log (no Floor).
                    <strong class="text-foreground">Edit</strong> opens the log sheet for custom weight, reps, or a note. Dropsets and timed sets
                    still use <strong class="text-foreground">Done</strong> → log sheet. Log set writes the values; Cancel backs out without saving.
                    If the exercise has a note, it is shown beside the target and prefills in the sheet when you Edit.
                </p>
                <p class="text-muted-foreground">
                    Rest counts down with ticks near the end. Skip rest if you need to. You can add or remove incomplete working sets mid-session —
                    that edits this workout, not the routine. On a working set you can also
                    <strong class="text-foreground">Promote to dropset</strong> or <strong class="text-foreground">Demote to single</strong> before
                    you log it. Keep the tab open if you can; wake lock tries to stop the phone sleeping.
                </p>
                <p class="text-muted-foreground">
                    In <strong class="text-foreground">circuit blocks</strong>, Play steps through stations in rotation. For timed exercises, an
                    interactive countdown timer runs with audio cues and pause/resume controls. You can tap
                    <strong class="text-foreground">Skip station</strong> or <strong class="text-foreground">Skip rest of round</strong> to advance
                    smoothly.
                </p>
                <p class="text-muted-foreground">
                    Machine busy before you have logged anything on a group?
                    <strong class="text-foreground">Later</strong> parks that untouched group and moves you to the next one. At the end of the session
                    (or if you Finish while groups are still parked), you are asked whether to do those groups now. Mid-group,
                    <strong class="text-foreground">Skip rest of group</strong> still discards remaining sets so they will not appear in History;
                    before you start a group the same control is labeled <strong class="text-foreground">Skip group</strong>.
                </p>
                <p class="text-muted-foreground">
                    Need an extra lift? Tap <strong class="text-foreground">Add exercise to session</strong> in the header, under Finish / Abandon /
                    Leave. Choose a catalog or private custom exercise and it is appended as a single, three-set block on this workout only. It does
                    not change the routine or offer progression; its Target and working Rest come from your user default exercise profile. You can
                    remove the new block before logging a set.
                </p>
                <p class="text-muted-foreground">
                    On the log sheet you will see <strong class="text-foreground">Floor</strong> and
                    <strong class="text-foreground">Bump @</strong> (your Target reps). Hitting Target at working weight is what unlocks a bump — not
                    the Floor.
                </p>
                <p class="text-muted-foreground">
                    With a saved rack, dumbbell lifts use the <strong class="text-foreground">Dumbbells</strong> card instead of the plate guide. It
                    shows the weight for the set, the nearest weight on your rack, and — for a dropset — any segment your rack does not have.
                    <strong class="text-foreground">Use nearest</strong> swaps the number in for you; logging a weight that is not on the rack is
                    still allowed.
                </p>
                <TutorialShot
                    name="play"
                    alt="Play screen with Add exercise to session in the header under Finish, Abandon, and Leave"
                    caption="Play: Add exercise to session spans the header under Finish / Abandon / Leave; set actions (+/− Set, Promote/Demote dropset), Later, and Skip group / Skip rest of group stay on the stage; Target hit / Floor hit (working) or Done (warm-up) log a standard set; Edit (or Done on dropsets/timed) opens the log sheet."
                />
            </section>

            <section id="bump" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">What a bump is</h2>
                <p class="text-muted-foreground">
                    A <strong class="text-foreground">bump</strong> is a confirmed increase to that exercise’s
                    <strong class="text-foreground">working weight on the routine</strong> — the load the next standard session will prescribe. It is
                    progressive overload, one lift at a time. The app never silently adds plates; you tick the lifts you want on the finish screen.
                </p>
                <p class="text-muted-foreground">
                    You earn a <strong class="text-foreground">finish bump</strong> when you hit the exercise’s prescribed
                    <strong class="text-foreground">Target</strong> reps at (or above) the snapshotted working weight. Which set counts depends on
                    your <strong class="text-foreground">Progression style</strong> on the routine (snapshotted when the workout starts):
                </p>
                <ul class="list-disc space-y-2 pl-6 text-muted-foreground">
                    <li>
                        <strong class="text-foreground">Straight Sets</strong> (default) — same weight for every working set in the block. A finish
                        bump is offered if <em>any</em> working set at that weight hit Target.
                    </li>
                    <li>
                        <strong class="text-foreground">Progressive Overload</strong> — when a working set hits Target, the <em>next</em> set can go
                        up by 2.5 kg (Ask on rest, or Auto-bump next set). Logged weight always wins over the suggested bump. A finish bump is offered
                        only if your <em>final</em> working set in the block was at the session’s top weight and hit Target — backing off on later
                        sets (e.g. 85 → 82.5 → 82.5) does not earn a finish bump even if an earlier set was heavy.
                    </li>
                </ul>
                <p class="text-muted-foreground">
                    Mid-block bumps only change what Play prefills for the next set; they do not update the routine until you finish. Say yes to a
                    finish bump and next time that lift starts heavier. Say no, and the routine stays put (carry-forward can still raise it if you
                    already lifted more than the prescribed weight).
                </p>
                <p class="text-muted-foreground">
                    <strong class="text-foreground">Carry-forward</strong> is the quiet cousin: finishing a standard session sets the routine to the
                    highest achieved top weight from that workout, without asking, and only ever up. A finish bump is the extra +2.5 kg step on top
                    when you hit Target under your progression style. Deload sessions do neither.
                </p>
            </section>

            <section id="deload" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">What a deload is</h2>
                <p class="text-muted-foreground">
                    A <strong class="text-foreground">Deload</strong> is the same routine, started lighter — not a second programme. From the routine
                    card you start <strong class="text-foreground">standard</strong> or Deload. Deload applies each exercise’s
                    <strong class="text-foreground">profile deload factors</strong> (weight and reps multipliers from its Exercise Profile) to the
                    snapshot, so Strength and Hypertrophy on the same routine can deload differently. Warm-ups are omitted; the working weights are
                    already light.
                </p>
                <p class="text-muted-foreground">
                    Edit those factors on the profile in Preferences (new Custom profiles start at 0.5× weight / 0.5× reps). Saving a profile
                    auto-updates the factors on every assigned exercise. In the editor, above the exercise list, each routine can set
                    <strong class="text-foreground">Deload Velocity</strong> — how many finished standard sessions on that routine before Dashboard
                    softly hints at a Deload. Set velocity to 0 to never hint (handy for rare or one-off routines). Training keeps a velocity default
                    for new routines. The hint is not a calendar and it does not start the session for you.
                </p>
                <p class="text-muted-foreground">
                    Optional <strong class="text-foreground">Deload Alternate</strong> on an exercise swaps in a different lift for Deload only, with
                    its own working weight and optional note used as-is (the weight factor does not scale that alternate). Prescribed reps still come
                    from the primary via that exercise’s reps factor. If an alternate is set, that lift’s Deload snapshot is singles — no dropsets.
                    Finishing a Deload does not bump or carry-forward your usual working weights.
                </p>
            </section>

            <section id="afterward" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">After you finish</h2>
                <p class="text-muted-foreground">
                    Finished sessions land in History. Change working weight or reps, then use one
                    <strong class="text-foreground">Save</strong> for the whole workout. On the latest non-deload finish that can re-run progression —
                    it may offer bumps again, or let you undo a bump you already confirmed. Add a historical workout if you trained without the phone.
                    Working-set rows show their optional notes beside the logged load; saving a note does not alter progression. Dashboard shows a
                    short strip of recent finishes.
                </p>
                <p class="text-muted-foreground">
                    Each finished session also has
                    <strong class="text-foreground">Export .FIT (Garmin / Strava)</strong>
                    and
                    <strong class="text-foreground">Copy Workout Summary</strong>
                    — see
                    <a href="#export" class="font-medium text-primary underline-offset-2 hover:underline">Export to Garmin / Strava</a>.
                </p>
                <TutorialShot
                    name="afterward"
                    alt="History list of finished workouts"
                    caption="History: finished sessions. Add historical if you trained without the phone."
                />
                <p v-if="isSignedIn" class="flex flex-wrap gap-x-4 gap-y-2">
                    <Link :href="historyIndex.url()" class="font-medium text-primary underline-offset-2 hover:underline">Open History</Link>
                    <Link :href="dashboard.url()" class="font-medium text-primary underline-offset-2 hover:underline">Back to Dashboard</Link>
                </p>
            </section>

            <section id="export" class="mt-12 scroll-mt-20 space-y-3">
                <h2 class="text-2xl font-bold tracking-tight">Export to Garmin / Strava</h2>
                <p class="text-muted-foreground">
                    Open a finished session from <strong class="text-foreground">History</strong> and use
                    <strong class="text-foreground">Export .FIT (Garmin / Strava)</strong>. You get a
                    <span class="font-mono text-foreground">.fit</span>
                    activity file containing that session’s exercises, sets, reps, weights and rest intervals, built to import cleanly into Garmin
                    Connect — so the training window is recorded there instead of showing as an empty gap. If your Garmin account syncs to Strava, the
                    session then appears in Strava as an activity.
                </p>
                <p class="text-muted-foreground">
                    <strong class="text-foreground">Copy Workout Summary</strong> puts a plain-text version of the same session on your clipboard —
                    exercises, sets, reps and weights — ready to paste into a Strava activity description if you’d rather log it that way.
                </p>
                <p class="text-muted-foreground">
                    Two limits worth knowing. <BrandName /> does not record heart rate, so the exported file carries an estimated heart-rate curve
                    derived from your sets and rests, not a measured one. And the export is a manual file: nothing is sent to Garmin or Strava until
                    you upload it yourself.
                </p>
                <p v-if="isSignedIn">
                    <Link :href="historyIndex.url()" class="font-medium text-primary underline-offset-2 hover:underline">Open History</Link>
                </p>
            </section>

            <section id="features" class="mt-12 scroll-mt-20 space-y-4">
                <h2 class="text-2xl font-bold tracking-tight">Features in brief</h2>
                <ul class="space-y-4 text-muted-foreground">
                    <li>
                        <p class="font-medium text-foreground">Plate guide</p>
                        <p class="mt-1">
                            For barbell and EZ-bar lifts, Play shows the nearest loadable stack from your Preferences plate profile — on Setup and on
                            each set, so you can load before the clock starts.
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Dumbbell rack</p>
                        <p class="mt-1">
                            Save your gym's dumbbells once (built from ranges, trimmed weight by weight). Run-the-rack fills dropsets from that list,
                            off-rack weights get a nearest-weight hint, and Play shows the closest dumbbell with a one-tap Use nearest.
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Supersets</p>
                        <p class="mt-1">
                            Two exercises share a block. In the editor, use Swap A↔B to reverse order. Setup lists A and B as separate steps with
                            targets and plates; then you complete a round of A then B, with the rest you set on that block.
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Circuit blocks &amp; timed singles</p>
                        <p class="mt-1">
                            One or more stations linked into a circuit with dual rest periods (station rest when 2+, plus round rest). Rep or timed
                            duration on circuit stations and on standard single exercises, with live countdown timers and round skipping. Rep-based
                            stations still carry forward and can earn a finish bump; timed stations do not.
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Dropsets</p>
                        <p class="mt-1">A working slot can be several segments at dropping weights. Log each segment on the sheet.</p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Deload start</p>
                        <p class="mt-1">
                            Same routine, started lighter from the card. Each exercise’s profile factors scale weight and reps; optional alternate
                            lift; no bump or carry-forward. See
                            <a href="#deload" class="font-medium text-primary underline-offset-2 hover:underline">Deloads</a>.
                        </p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Custom exercises</p>
                        <p class="mt-1">Add a private lift from the routine picker. It stays on your account and never joins the shared catalog.</p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Data export</p>
                        <p class="mt-1">Account lets you download or delete your account data when you need a copy or a way out.</p>
                    </li>
                    <li>
                        <p class="font-medium text-foreground">Garmin / Strava export</p>
                        <p class="mt-1">
                            Export a finished workout as a .fit file for Garmin Connect (and any Garmin → Strava sync), or copy a plain-text summary
                            for a Strava description. See
                            <a href="#export" class="font-medium text-primary underline-offset-2 hover:underline">Export to Garmin / Strava</a>.
                        </p>
                    </li>
                </ul>
            </section>

            <section class="cta-panel mt-12 rounded-md border-2 border-primary bg-primary/15 px-5 py-7 sm:px-7" aria-labelledby="next-heading">
                <h2 id="next-heading" class="text-2xl font-bold tracking-tight text-primary">Next</h2>
                <template v-if="isSignedIn">
                    <p class="mt-2 text-sm text-foreground/90 sm:text-base">Jump into the app and try the loop once.</p>
                    <p class="mt-5 flex flex-wrap gap-3">
                        <Link
                            :href="dashboard.url()"
                            class="inline-flex rounded-md bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            Dashboard
                        </Link>
                        <Link
                            :href="trainingEdit.url()"
                            class="inline-flex rounded-md border border-primary px-6 py-3 text-sm font-semibold text-primary transition-opacity hover:opacity-90"
                        >
                            Preferences
                        </Link>
                        <Link
                            :href="routinesCreate.url()"
                            class="inline-flex rounded-md border border-primary px-6 py-3 text-sm font-semibold text-primary transition-opacity hover:opacity-90"
                        >
                            Create a routine
                        </Link>
                    </p>
                </template>
                <template v-else>
                    <p class="mt-2 text-sm text-foreground/90 sm:text-base">
                        <BrandName /> is invite-only. Request an invite, or log in if you already have an account.
                    </p>
                    <p class="mt-5 flex flex-wrap gap-3">
                        <Link
                            :href="inviteRequest.url()"
                            class="inline-flex rounded-md bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            Request an invite
                        </Link>
                        <Link
                            :href="login.url()"
                            class="inline-flex rounded-md border border-primary px-6 py-3 text-sm font-semibold text-primary transition-opacity hover:opacity-90"
                        >
                            Log in
                        </Link>
                    </p>
                </template>
            </section>
        </main>
    </div>
</template>

<style scoped>
.tutorial-atmosphere {
    background:
        radial-gradient(ellipse 70% 40% at 50% -5%, color-mix(in oklab, var(--primary) 18%, transparent), transparent 70%),
        radial-gradient(ellipse 40% 30% at 90% 60%, color-mix(in oklab, var(--accent) 10%, transparent), transparent 65%);
}

.cta-panel {
    box-shadow:
        0 0 0 1px color-mix(in oklab, var(--primary) 35%, transparent),
        0 12px 40px -16px color-mix(in oklab, var(--primary) 45%, transparent);
}
</style>
