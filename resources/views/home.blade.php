@extends('layouts.app')

@section('content')
<div x-data="wizard" x-cloak>

    <ol aria-label="Progress" class="mb-8 flex items-center gap-3 text-sm font-medium">
        <li :class="step >= 1 ? 'text-indigo-600' : 'text-[#64748b]'" :aria-current="step === 1 ? 'step' : null">1. Upload</li>
        <li aria-hidden="true" class="text-[#64748b]">&rarr;</li>
        <li :class="step >= 2 ? 'text-indigo-600' : 'text-[#64748b]'" :aria-current="step === 2 ? 'step' : null">2. Profile</li>
        <li aria-hidden="true" class="text-[#64748b]">&rarr;</li>
        <li :class="step >= 3 ? 'text-indigo-600' : 'text-[#64748b]'" :aria-current="step === 3 ? 'step' : null">3. Matches</li>
    </ol>

    <div x-show="notice" x-text="notice" class="mb-6 rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-700"></div>
    <div x-show="error" role="alert" class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
        <span x-text="error"></span>
        <button type="button" x-show="sessionExpired" @click="reload" class="rounded-lg bg-red-700 px-3 py-1.5 font-medium text-white hover:bg-red-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700">Reload</button>
    </div>

    {{-- STEP 1: upload --}}
    <div x-show="step === 1">
        <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-white p-10 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Upload your CV</h1>
            <p class="mx-auto mt-2 max-w-md text-[#64748b]">Drop a PDF and AI turns it into a structured profile, editable and ready to score against real job postings.</p>
            <div class="mt-6 flex flex-col justify-center gap-3 sm:flex-row">
                <label class="relative cursor-pointer rounded-lg bg-indigo-600 px-5 py-2.5 font-medium text-white hover:bg-indigo-500 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-indigo-600">
                    <span x-show="!loading">Choose a PDF</span>
                    <span x-show="loading">Uploading&hellip;</span>
                    {{-- sr-only, not hidden: a display:none input cannot be reached with the keyboard. --}}
                    <input type="file" accept="application/pdf" class="sr-only" @change="uploadFile" :disabled="loading">
                </label>
                <button @click="uploadSample" :disabled="loading" class="rounded-lg border border-slate-300 px-5 py-2.5 font-medium text-slate-700 hover:bg-slate-50">
                    Try with sample CV
                </button>
            </div>
            <p class="mt-4 text-sm text-[#64748b]">PDF only, up to 2MB. The file is parsed and discarded, never stored.</p>
        </div>
    </div>

    {{-- STEP 2: profile --}}
    <div x-show="step === 2" x-cloak>
        <template x-if="profile">
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="profile-name" class="text-sm font-medium text-slate-700">Name</label>
                            <input id="profile-name" x-model="profile.name" autocomplete="name" class="field mt-1">
                        </div>
                        <div>
                            <label for="profile-position" class="text-sm font-medium text-slate-700">Position</label>
                            <input id="profile-position" x-model="profile.position" class="field mt-1">
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="flex items-center justify-between">
                            <label for="profile-summary" class="text-sm font-medium text-slate-700">Summary</label>
                            <button @click="enhance('summary', () => profile.summary, v => profile.summary = v)" :disabled="isEnhancing('summary', profile.summary)" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 disabled:opacity-50">
                                <span x-show="!isEnhancing('summary', profile.summary)">&#10024; Enhance with AI</span>
                                <span x-show="isEnhancing('summary', profile.summary)">Enhancing&hellip;</span>
                            </button>
                        </div>
                        <textarea id="profile-summary" x-model="profile.summary" rows="3" class="field mt-1"></textarea>
                    </div>

                    <div class="mt-4">
                        <label for="profile-skills" class="text-sm font-medium text-slate-700">Skills</label>
                        <textarea id="profile-skills" x-model="profile.skills" rows="3" placeholder="PHP, Laravel, MySQL..." aria-describedby="profile-skills-help" class="field mt-1"></textarea>
                        <p id="profile-skills-help" class="mt-1 text-sm text-slate-500">Separate skills with commas.</p>
                    </div>

                    <div class="mt-4 sm:w-1/2 sm:pr-2">
                        <label for="profile-languages" class="text-sm font-medium text-slate-700">Languages</label>
                        <input id="profile-languages" x-model="profile.languages" class="field mt-1">
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold text-slate-900">Experience</h2>
                        <button @click="addExperience" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Add</button>
                    </div>
                    <template x-for="(exp, i) in profile.experience" :key="i">
                        <div class="mb-3 rounded-lg border border-slate-200 p-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">Position</span>
                                    <input x-model="exp.position" class="field mt-1 text-sm">
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">Company</span>
                                    <input x-model="exp.company" class="field mt-1 text-sm">
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">Start</span>
                                    <input x-model="exp.start_date" placeholder="e.g. 2021" class="field mt-1 text-sm">
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">End</span>
                                    <input x-model="exp.end_date" placeholder="e.g. Present" class="field mt-1 text-sm">
                                </label>
                            </div>
                            <div class="mt-3">
                                <div class="flex items-center justify-between">
                                    <label :for="'exp-' + i + '-description'" class="text-sm font-medium text-slate-700">Description</label>
                                    <button @click="enhance('experience', () => exp.description, v => exp.description = v)" :disabled="isEnhancing('experience', exp.description)" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 disabled:opacity-50">
                                        <span x-show="!isEnhancing('experience', exp.description)">&#10024; Enhance</span>
                                        <span x-show="isEnhancing('experience', exp.description)">Enhancing&hellip;</span>
                                    </button>
                                </div>
                                <textarea :id="'exp-' + i + '-description'" x-model="exp.description" rows="3" class="field mt-1 text-sm"></textarea>
                            </div>
                            <button @click="removeExperience(i)" class="mt-2 text-sm font-medium text-red-700 hover:text-red-800">Remove</button>
                        </div>
                    </template>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold text-slate-900">Projects</h2>
                        <button @click="addProject" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">+ Add</button>
                    </div>
                    <template x-if="profile.projects.length === 0">
                        <p class="text-sm text-[#64748b]">No projects listed &mdash; add one, or skip straight to matching jobs.</p>
                    </template>
                    <template x-for="(proj, i) in profile.projects" :key="i">
                        <div class="mb-3 rounded-lg border border-slate-200 p-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">Project name</span>
                                    <input x-model="proj.title" class="field mt-1 text-sm">
                                </label>
                                <label class="block">
                                    <span class="text-sm font-medium text-slate-700">Technologies</span>
                                    <input x-model="proj.technologies" placeholder="e.g. Laravel, Redis" class="field mt-1 text-sm">
                                </label>
                            </div>
                            <div class="mt-3">
                                <div class="flex items-center justify-between">
                                    <label :for="'proj-' + i + '-description'" class="text-sm font-medium text-slate-700">Description</label>
                                    <button @click="enhance('project', () => proj.description, v => proj.description = v)" :disabled="isEnhancing('project', proj.description)" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 disabled:opacity-50">
                                        <span x-show="!isEnhancing('project', proj.description)">&#10024; Enhance</span>
                                        <span x-show="isEnhancing('project', proj.description)">Enhancing&hellip;</span>
                                    </button>
                                </div>
                                <textarea :id="'proj-' + i + '-description'" x-model="proj.description" rows="3" class="field mt-1 text-sm"></textarea>
                            </div>
                            <button @click="removeProject(i)" class="mt-2 text-sm font-medium text-red-700 hover:text-red-800">Remove</button>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-between">
                    <button @click="reset" class="text-sm font-medium text-slate-500 hover:text-slate-700">&larr; Start over</button>
                    <button @click="findMatches" :disabled="loading" class="rounded-lg bg-indigo-600 px-5 py-2.5 font-medium text-white hover:bg-indigo-500 disabled:opacity-50">
                        <span x-show="!loading">Find matching jobs &rarr;</span>
                        <span x-show="loading">Searching&hellip;</span>
                    </button>
                </div>
            </div>
        </template>
    </div>

    {{-- STEP 3: matches --}}
    <div x-show="step === 3" x-cloak>
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-2xl font-bold text-slate-900">Your matches</h1>
            <span x-show="jobsMeta" class="text-sm text-slate-500">
                Average compatibility: <span class="font-semibold text-slate-700" x-text="jobsMeta ? jobsMeta.average_score + '%' : ''"></span>
            </span>
        </div>

        <template x-if="jobs.length === 0">
            <p class="text-sm text-[#64748b]">No jobs came back for this search.</p>
        </template>

        <div class="space-y-4">
            <template x-for="job in jobs" :key="job.job_id">
                <div class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-slate-900" x-text="job.job_title"></h3>
                        <p class="text-sm text-slate-500" x-text="[job.employer_name, job.job_location].filter(Boolean).join(' · ')"></p>
                        <template x-if="strengths(job).length">
                            <div class="mt-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-[#047857]">Why it fits</h4>
                                <ul class="mt-1 space-y-0.5 text-sm text-slate-700">
                                    <template x-for="reason in strengths(job)" :key="reason">
                                        <li class="flex gap-2"><span aria-hidden="true" class="font-semibold text-[#047857]">&#10003;</span><span x-text="reason"></span></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="gaps(job).length">
                            <div class="mt-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wide text-[#b45309]">Gaps</h4>
                                <ul class="mt-1 space-y-0.5 text-sm text-[#b45309]">
                                    <template x-for="gap in gaps(job)" :key="gap">
                                        <li class="flex gap-2"><span aria-hidden="true" class="font-semibold text-[#b45309]">&#10005;</span><span x-text="gap"></span></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                        <template x-if="applyLink(job)">
                            <a :href="applyLink(job)" target="_blank" rel="noopener" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:text-indigo-800">Apply &rarr;<span class="sr-only"> (opens in a new tab)</span></a>
                        </template>
                        <template x-if="jobsMeta?.sample">
                            <span class="mt-3 inline-block rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600" title="Made-up job for the demo, there is nothing to apply to">Sample listing</span>
                        </template>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-sm font-semibold ring-1 ring-inset" :class="scoreColor(job.compatibility)" x-text="job.compatibility + '%'"></span>
                </div>
            </template>
        </div>

        <button @click="reset" class="mt-8 text-sm font-medium text-slate-500 hover:text-slate-700">&larr; Start over</button>
    </div>
</div>
@endsection
