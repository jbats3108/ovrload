<script setup lang="ts">
import BrandCopy from '@/components/BrandCopy.vue';
import BrandName from '@/components/BrandName.vue';
import PublicSiteHeader from '@/components/PublicSiteHeader.vue';
import { Head, Link } from '@inertiajs/vue3';
import { about, feedback, inviteRequest, privacy, tutorial } from '@/routes';
import { update as trainingEdit } from '@/routes/training';

const backlogItems = [
    {
        title: 'Shared exercise history',
        description:
            'When you pick an exercise, the editor hints the heaviest working set you logged in your most recent finished workout on any routine. If one lift goes by two names — Barbell Squat and Back Squat — add an Exercise link in Preferences to point one at the other. Hints only: nothing changes a routine weight, a past workout, or progression.',
        recentlyAdded: true,
    },
    {
        title: 'Exercise profiles',
        description:
            'Reusable Target, Floor, working Rest, and warm-up ladders — OVRLOAD presets plus your own custom profiles. Pick a default in Preferences, choose one when creating a routine, and assign per block or superset exercise in the editor. Preferences lists which of your routines still use each profile.',
        recentlyAdded: true,
    },
    {
        title: 'Add Historical Workouts',
        description:
            "Allow creating a workout that wasn't logged at the time, without needing to run through the entire Play routine. Select a date and time, and enter all the weights you lifted on one screen.",
        recentlyAdded: true,
    },
    {
        title: 'Custom user exercises',
        description:
            'Add your own personal lifts from the routine editor. They stay private to your account — they never show up in anyone else’s catalog.',
        recentlyAdded: true,
    },
    {
        title: 'Add exercise in Play',
        description:
            'Add an extra lift mid-workout from Add exercise to session in the player header — pick from the catalog (or a custom), log it for this session only without changing the routine.',
        recentlyAdded: true,
    },
    {
        title: 'Do groups later',
        description:
            'Park an untouched group with Later when a machine is busy, keep going through the rest of the workout, then choose at the end (or on Finish) whether to do those groups now. Skip group / Skip rest of group still discard remaining sets from History.',
        recentlyAdded: true,
    },
    {
        title: 'Routine Progression Style',
        description:
            'Set Straight Sets or Progressive Overload (and Ask/Auto mid-block) on each routine. Training Preferences only seed new routines; the style is snapshotted when a workout starts.',
        recentlyAdded: true,
    },
    {
        title: 'Choose an alternate exercise for Deload sessions',
        description:
            'Pick an optional Deload Alternate (different exercise + its own working weight) on each routine exercise. It only appears on Deload starts; dropsets become singles for that exercise when an alternate is set.',
        recentlyAdded: true,
    },
    {
        title: 'Gym dumbbell / rack inventory',
        description:
            "Save every dumbbell weight at your gym — from smallest to largest — by entering a few ranges (e.g. 5–50 in 2.5 kg steps, plus 1 kg steps up to 10), then removing any you don't actually have. Run-the-rack in the editor fills dropsets from that list, weights off the rack get a nearest-weight hint, and Play shows the closest dumbbell with a one-tap Use nearest.",
        recentlyAdded: true,
    },
    {
        title: 'Viewable Progression Data',
        description:
            'Being able to see, and export, your data on how your strength has progressed over time, with charts and tables and spreadsheets, oh my!',
    },
    {
        title: 'Circuit workouts',
        description:
            'Group one or more exercises into a circuit with customizable station rest (when 2+) and round rest. Supports rep targets or timed duration (also on standard single exercises) with interactive player countdowns, round skipping, and collapsed history summaries. Rep-based stations still carry forward and can earn a finish bump; timed ones do not.',
        recentlyAdded: true,
    },
    {
        title: 'Skip a block and come back later in Play',
        description:
            'When a machine is busy, park the current block, do a later one, then return to finish what you left — without deleting the remaining sets. Shipped as Do groups later.',
        recentlyAdded: true,
    },
    {
        title: 'Dropsets on supersets',
        description: 'Use multi-segment dropsets inside a superset round, not only on single-exercise blocks.',
    },
    {
        title: 'Summary view of Routine',
        description:
            'A read-only view of a routine: every exercise in order with its working weight and Target (or time), the warm-up ladder with loads worked out for you, dropsets, and any per-exercise deload recipe. Open it from a routine card on the Dashboard; Edit stays one tap away.',
        recentlyAdded: true,
    },
] as const;

function recentlyAdded(item: (typeof backlogItems)[number]): boolean {
    return 'recentlyAdded' in item && item.recentlyAdded === true;
}
</script>

<template>
    <Head title="Beta Tester FAQs">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <div class="faq relative min-h-dvh bg-background text-foreground">
        <div class="faq-atmosphere pointer-events-none absolute inset-0" aria-hidden="true" />

        <PublicSiteHeader current="beta-tester-faqs" />

        <main class="relative z-10 mx-auto w-full max-w-2xl px-6 pb-20 sm:px-10">
            <p class="text-sm font-medium tracking-widest text-primary uppercase">Beta Testers</p>
            <div class="mt-3 space-y-3 text-muted-foreground">
                <p>
                    Hi there! Thank you for considering being a Beta tester for
                    <BrandName />
                    — a workout planning and logging app for people who lift.
                </p>
                <p>
                    From this page you can read FAQs, see what’s on the backlog, submit feedback, and request an invite if you want to join up. For
                    the longer story of why it exists, see
                    <Link :href="about.url()" class="font-medium text-primary underline-offset-2 hover:underline">About</Link>
                    .
                </p>
            </div>

            <section class="mt-12 space-y-8" aria-labelledby="faq-heading">
                <h1 id="faq-heading" class="text-3xl font-bold tracking-tight sm:text-4xl">FAQs</h1>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">What exactly <em>is</em> <BrandName />?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            <BrandName />
                            is a workout planning and logging app. You build routines, log each set on the floor, and apply progressive overload as
                            you get stronger — as part of the workout, not a spreadsheet you update later at home.
                        </p>
                        <h3 class="text-base font-semibold text-foreground">Who is it for?</h3>
                        <p>People who want:</p>
                        <ul class="list-disc space-y-4 pl-5">
                            <li>
                                <span class="font-medium text-foreground">A clear plan on the floor</span>
                                <p class="mt-1">
                                    Routines with blocks, supersets, circuits, warm-ups, and dropsets — then walk through them set by set when you’re
                                    at the gym.
                                </p>
                            </li>
                            <li>
                                <span class="font-medium text-foreground">Overload built into the flow</span>
                                <p class="mt-1">
                                    Hit your targets, then bump working weights as you get stronger, without rebuilding the whole routine from
                                    scratch.
                                </p>
                            </li>
                            <li>
                                <span class="font-medium text-foreground">A gym companion, not a coach</span>
                                <p class="mt-1">
                                    Help sticking to
                                    <em>your</em>
                                    routine while you’re there — without designing the program for you, nagging you with streaks, or AI rewriting your
                                    training. There’s no AI tooling in
                                    <BrandName />
                                    , and I have no interest in using your data to train a model.
                                </p>
                            </li>
                        </ul>
                        <p>
                            I’m a software engineer who lifts, not a personal trainer — so the app stays in that lane. More on why I built it on
                            <Link :href="about.url()" class="font-medium text-primary underline-offset-2 hover:underline">About</Link>
                            .
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">What do you mean by 'Beta'?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            Beta means incomplete. It means that <BrandName /> is not really ready for mass consumption, and it may be missing
                            features you'd expect as standard in other apps.
                        </p>
                        <p>It also means that things might change often as I refine the experience and respond to suggestions and feedback.</p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">Do I have to pay to use this?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            No. And you never will. If I ever feel the need to charge a fee to users of this app, Beta testers will be exempt, for as
                            long as they have an account.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">What do you get out of me being a Beta Tester?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>As much as you're willing to give. You're welcome to simply use it and (hopefully) enjoy everything it has to offer.</p>
                        <p>
                            However, I'd really appreciate you providing feedback using the form linked at the bottom of this page, to let me know
                            what you think, what's good about <BrandName />, and what's missing.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">This is cool! How can I support <BrandName />?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>The best way you can support this app is to use it and provide feedback (more on that below).</p>
                        <p>
                            You can also tell your friends about it and recommend it, if you like it. More beta testers means a wider range of
                            feedback, which is always a good thing.
                        </p>
                        <p>
                            At the moment, it doesn't cost me much to run. It started as a personal project, and if it stays that way, I'm happy to
                            pay the small amount it costs me each month to maintain.
                        </p>
                        <p>
                            However, if you <em>do</em> want to support the app financially, I have a
                            <a
                                href="https://ko-fi.com/jamieb3108"
                                class="font-medium text-primary underline-offset-2 hover:underline"
                                rel="noopener noreferrer"
                                target="_blank"
                            >
                                Ko-Fi page
                            </a>
                            where you can donate to the upkeep of <BrandName />.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">How do I learn the app?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            Read the
                            <Link :href="tutorial.url()" class="font-medium text-primary underline-offset-2 hover:underline">tutorial</Link>
                            — Preferences, Account, routines, Play, and what happens after you finish. Launched 15 August 2026.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">How do I install the app on my phone?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            <BrandName /> is a progressive web app — open it in your phone browser, then add it to your home screen for a full-screen
                            icon (no App Store / Play Store).
                        </p>
                        <ul class="list-disc space-y-4 pl-5">
                            <li>
                                <span class="font-medium text-foreground">iPhone / iPad (Safari)</span>
                                <p class="mt-1">
                                    Tap Share, then <span class="font-medium text-foreground">Add to Home Screen</span>. If you dismissed the in-app
                                    tip, those steps still work anytime.
                                </p>
                            </li>
                            <li>
                                <span class="font-medium text-foreground">Android (Chrome)</span>
                                <p class="mt-1">
                                    Open the browser menu (⋮), then choose <span class="font-medium text-foreground">Install app</span> or
                                    <span class="font-medium text-foreground">Add to Home screen</span>.
                                </p>
                            </li>
                        </ul>
                        <p>
                            More detail is in the
                            <Link :href="`${tutorial.url()}#install`" class="font-medium text-primary underline-offset-2 hover:underline">
                                tutorial
                            </Link>
                            .
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">Can I send my workouts to Garmin or Strava?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            Yes. Open a finished session in
                            <span class="font-medium text-foreground">History</span>
                            and choose <span class="font-medium text-foreground">Export .FIT (Garmin / Strava)</span>. You get a
                            <code>.fit</code>
                            activity file with your exercises, sets, reps, weights and rest intervals that you can upload to Garmin Connect — so the
                            session lands in your history there instead of showing as an empty gap. If your Garmin account syncs to Strava, it then
                            appears in Strava too. <span class="font-medium text-foreground">Copy Workout Summary</span> puts a plain-text version of
                            the session on your clipboard for a Strava description.
                        </p>
                        <p>
                            Two things to know. <BrandName /> doesn’t record heart rate, so the exported file carries an estimate built from your sets
                            and rests rather than a measured trace. And the export is a manual file — there’s no direct Garmin or Strava connection
                            yet.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">How does it know my usual weight for an exercise?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            When you pick an exercise in the routine editor, it looks through your finished workouts on
                            <span class="font-medium text-foreground">every</span> routine and shows the heaviest working set from your most recent
                            one — for example <em>Last 140kg × 5 · 12 Jan 2026 · Barbell Strength</em>. It’s a hint, not a prescription: your working
                            weight still starts at its default, and nothing is filled in for you.
                        </p>
                        <p>
                            Deload sessions, warm-ups, dropsets, timed holds and skipped sets don’t count, and rep ranges aren’t translated — the hint
                            shows the set as you performed it. If you trained the same lift under a different name (Barbell Squat while the routine
                            says Back Squat), add an <span class="font-medium text-foreground">Exercise link</span> in
                            <Link :href="trainingEdit.url()" class="font-medium text-primary underline-offset-2 hover:underline">Preferences</Link>
                            to point one exercise’s history at the other —
                            <Link :href="tutorial.url()" class="font-medium text-primary underline-offset-2 hover:underline">the tutorial</Link>
                            walks through it.
                        </p>
                    </div>
                </article>

                <article class="border-t border-border pt-6">
                    <h2 class="text-lg font-semibold">Is my data safe?</h2>
                    <div class="mt-2 space-y-3 text-muted-foreground">
                        <p>
                            See the
                            <Link :href="privacy.url()" class="font-medium text-primary underline-offset-2 hover:underline">privacy policy</Link>.
                        </p>
                    </div>
                </article>
            </section>

            <section class="cta-panel mt-12 rounded-md border-2 border-primary bg-primary/15 px-5 py-7 sm:px-7" aria-labelledby="interest-heading">
                <h2 id="interest-heading" class="text-2xl font-bold tracking-tight text-primary">I want to try it!</h2>
                <p class="mt-2 text-sm text-foreground/90 sm:text-base">
                    If you're keen to give <BrandName /> a try, click the button below, fill in the form, and I'll send you an invitation to your
                    email address.
                </p>
                <p class="mt-5">
                    <Link
                        :href="inviteRequest.url()"
                        class="inline-flex rounded-md bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        Request an invite
                    </Link>
                </p>
            </section>

            <section class="mt-14 border-t border-border pt-10" aria-labelledby="backlog-heading">
                <h2 id="backlog-heading" class="text-2xl font-bold tracking-tight">Current backlog</h2>
                <p class="mt-3 text-muted-foreground">
                    This shows features currently on the backlog. The list isn't exhaustive, and some items — especially bigger ones near the bottom —
                    may take a while or never ship. Before you request or suggest a feature, please check below. If it's already here and it matters
                    to you, tell me — that makes it more likely I'll prioritise it.
                </p>

                <ol class="mt-6 list-decimal space-y-5 pl-5 text-muted-foreground">
                    <li v-for="item in backlogItems" :key="item.title" class="pl-1">
                        <p class="font-medium text-foreground">
                            <span :class="recentlyAdded(item) ? 'line-through decoration-muted-foreground/80' : undefined">{{ item.title }}</span>
                            <span
                                v-if="recentlyAdded(item)"
                                class="ml-2 inline-block align-middle font-mono text-xs font-medium tracking-wide text-primary uppercase no-underline"
                            >
                                Recently added
                            </span>
                        </p>
                        <p class="mt-1" :class="recentlyAdded(item) ? 'line-through decoration-muted-foreground/60' : undefined">
                            <BrandCopy :text="item.description" />
                        </p>
                    </li>
                </ol>
            </section>

            <section class="cta-panel mt-12 rounded-md border-2 border-primary bg-primary/15 px-5 py-7 sm:px-7" aria-labelledby="feedback-heading">
                <h2 id="feedback-heading" class="text-2xl font-bold tracking-tight text-primary">Feedback</h2>
                <p class="mt-2 text-sm text-foreground/90 sm:text-base">
                    Using <BrandName /> does not come with any obligation to provide feedback. If you want to share thoughts, what's working, or
                    what's missing, use the form below.
                </p>
                <p class="mt-5">
                    <Link
                        :href="feedback.url()"
                        class="inline-flex rounded-md bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        Submit feedback
                    </Link>
                </p>
            </section>
        </main>
    </div>
</template>

<style scoped>
.faq-atmosphere {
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
