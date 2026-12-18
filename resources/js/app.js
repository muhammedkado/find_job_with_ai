import './bootstrap';
import Alpine from 'alpinejs';

window.axios.defaults.withCredentials = true;

function emptyExperience() {
    return { position: '', company: '', start_date: '', end_date: '', description: '' };
}

function emptyProject() {
    return { title: '', description: '', technologies: '', duration: '' };
}

// The server sends lists of strings; stay safe if a response ever has another shape.
function textList(value) {
    return Array.isArray(value) ? value.filter((item) => typeof item === 'string' && item !== '') : [];
}

function looksLikeGap(text) {
    return /^\s*(no|not|lacks?|lacking|missing|limited|without|gap:)\b/i.test(String(text));
}

Alpine.data('wizard', () => ({
    step: 1,
    loading: false,
    error: null,
    sessionExpired: false,
    notice: null,
    profile: null,
    jobs: [],
    jobsMeta: null,
    enhancing: {},

    async uploadSample() {
        this.loading = true;
        this.error = null;
        try {
            const { data } = await window.axios.post('/wizard/upload-cv', { sample: true });
            this.applyProfile(data);
        } catch (e) {
            this.showError(e, 'Something went wrong loading the sample CV.');
        }
        this.loading = false;
    },

    async uploadFile(event) {
        const file = event.target.files[0];
        if (!file) return;

        this.loading = true;
        this.error = null;
        const form = new FormData();
        form.append('cv', file);

        try {
            const { data } = await window.axios.post('/wizard/upload-cv', form);
            if (data.success) {
                this.applyProfile(data);
            } else {
                this.error = data.message;
            }
        } catch (e) {
            this.showError(e, 'Could not read that PDF. Try another file.');
        }
        this.loading = false;
        event.target.value = '';
    },

    showError(e, fallback) {
        // 419 = Laravel's CSRF/session check failed (session expired, or the
        // page was open too long). The raw "CSRF token mismatch." means nothing
        // to a visitor; a reload gets a fresh session and token.
        if (e.response?.status === 419) {
            this.sessionExpired = true;
            this.error = 'Your session expired. Reload the page and try again.';
            return;
        }
        this.sessionExpired = false;
        this.error = e.response?.data?.message || fallback;
    },

    reload() {
        window.location.reload();
    },

    applyProfile(data) {
        const profile = data.data;
        profile.experience = profile.experience?.length ? profile.experience : [emptyExperience()];
        profile.projects = profile.projects || [];
        this.profile = profile;
        this.notice = profile._demo_limited
            ? data.message
            : (profile._sample ? 'This is a sample CV — edit it however you like.' : null);
        this.step = 2;
    },

    addExperience() {
        this.profile.experience.push(emptyExperience());
    },

    removeExperience(index) {
        this.profile.experience.splice(index, 1);
    },

    addProject() {
        this.profile.projects.push(emptyProject());
    },

    removeProject(index) {
        this.profile.projects.splice(index, 1);
    },

    async enhance(section, getText, setText) {
        const key = section + ':' + getText();
        this.enhancing[key] = true;
        try {
            const { data } = await window.axios.post('/wizard/enhance', {
                text: getText(),
                section,
            });
            if (data.success) {
                setText(data.data);
            } else {
                this.error = data.message;
            }
        } catch (e) {
            this.showError(e, 'Enhance failed — try again in a bit.');
        }
        this.enhancing[key] = false;
    },

    isEnhancing(section, text) {
        return !!this.enhancing[section + ':' + text];
    },

    async findMatches() {
        this.loading = true;
        this.error = null;
        try {
            const { data } = await window.axios.post('/wizard/jobs', {
                skills: this.profile.skills,
                summary: this.profile.summary,
                position: this.profile.position,
                experience: this.profile.experience,
                projects: this.profile.projects,
            });
            // Best match first. Live results are sorted server-side already, but
            // the sample set is not, and the UI should not depend on either.
            this.jobs = [...(data.jobs || [])].sort(
                (a, b) => (Number(b.compatibility) || 0) - (Number(a.compatibility) || 0),
            );
            this.jobsMeta = data.meta || null;
            this.notice = data.meta?.demo_limited
                ? "Today's demo AI budget is used up — showing sample matches instead."
                : (data.meta?.sample ? 'Showing sample job matches (no live job search configured for this demo).' : null);
            this.step = 3;
        } catch (e) {
            this.showError(e, 'Something went wrong finding matches.');
        }
        this.loading = false;
    },

    reset() {
        this.step = 1;
        this.profile = null;
        this.jobs = [];
        this.jobsMeta = null;
        this.error = null;
        this.notice = null;
    },

    // Apply only for real postings with a real http(s) URL. Sample matches are
    // made up, so they get a "Sample listing" chip instead of a link.
    applyLink(job) {
        if (this.jobsMeta?.sample) return null;
        const url = job.job_apply_link;
        return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : null;
    },

    // Strengths and gaps are shown in two lists. Gemini and the sample data
    // return gaps in match_gaps; anything in match_reasons that reads like a
    // gap ("No Kubernetes experience listed") is moved over as a fallback.
    strengths(job) {
        return textList(job.match_reasons).filter((reason) => !looksLikeGap(reason));
    },

    gaps(job) {
        return [
            ...textList(job.match_gaps),
            ...textList(job.match_reasons).filter(looksLikeGap),
        ];
    },

    scoreColor(score) {
        if (score >= 75) return 'bg-emerald-100 text-emerald-800 ring-emerald-600/20';
        if (score >= 45) return 'bg-amber-100 text-amber-800 ring-amber-600/20';
        return 'bg-slate-100 text-slate-600 ring-slate-500/20';
    },
}));

window.Alpine = Alpine;
Alpine.start();
