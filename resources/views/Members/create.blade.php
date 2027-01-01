<x-layout.app>
    <x-slot:title>New Member — FestiFondo</x-slot:title>
    <x-slot:head>
    <style>
        .field-error { font-size: 0.8rem; color: var(--color-error); margin-top: 0.25rem; display: none; }
        .field-error.show { display: block; }
    </style>
    </x-slot:head>

        <x-ui.breadcrumb :items="[
            ['label'=>'Home',     'url'=>'/'],
            ['label'=>'Financial','url'=>'#'],
            ['label'=>'Members',  'url'=>route('members.index')],
            ['label'=>'New Member'],
        ]" />

        <div class="ff-page-head" style="margin-top:1.5rem;">
            <div class="ff-page-head-main">
                <h1 style="font-size:1.5rem;font-weight:700;">New Member</h1>
                <p style="color:var(--color-text-muted);font-size:.875rem;margin-top:.2rem;">
                    Fill in the information below to register a new member.
                </p>
            </div>
            <div class="ff-page-head-actions">
                <a href="{{ route('members.index') }}">
                    <x-ui.button variant="ghost">← Back to Members</x-ui.button>
                </a>
            </div>
        </div>

        <div id="page-error" style="display:none;margin-bottom:1rem;"></div>

        <x-ui.card>
            <form id="form-create" onsubmit="submitCreate(event)">

                <div class="ff-form-grid" style="gap:1.25rem;">

                    <div>
                        <x-form.input label="Identification (CI)" name="identification" placeholder="e.g. 1234567890" :required="true" />
                        <span class="field-error" id="err-identification"></span>
                    </div>
                    <div>
                        <x-form.input label="Join Date" name="joined_at" type="date" :required="true" />
                        <span class="field-error" id="err-joined_at"></span>
                    </div>

                    <div>
                        <x-form.input label="First Name" name="first_name" placeholder="e.g. Juan" :required="true" />
                        <span class="field-error" id="err-first_name"></span>
                    </div>
                    <div>
                        <x-form.input label="Last Name" name="last_name" placeholder="e.g. Pérez" :required="true" />
                        <span class="field-error" id="err-last_name"></span>
                    </div>

                    <div>
                        <x-form.input label="Email" name="email" type="email" placeholder="juan@example.com" />
                        <span class="field-error" id="err-email"></span>
                    </div>
                    <div>
                        <x-form.input label="Phone" name="phone" placeholder="+593 99 000 0000" />
                        <span class="field-error" id="err-phone"></span>
                    </div>

                    <div class="ff-form-full">
                        <x-form.textarea label="Address" name="address" placeholder="Full address (optional)…" rows="2" />
                        <span class="field-error" id="err-address"></span>
                    </div>
                    <div class="ff-form-full">
                        <x-form.textarea label="Notes" name="notes" placeholder="Internal notes (optional)…" rows="3" />
                        <span class="field-error" id="err-notes"></span>
                    </div>

                </div>

                <div id="page-error-msg" style="display:none;margin-top:1rem;
                    background:var(--color-error-bg);border:1px solid var(--color-error);
                    border-radius:var(--radius-md);padding:.75rem 1rem;
                    color:var(--color-error);font-size:.875rem;"></div>

                <div class="ff-btn-group" style="justify-content:flex-end;gap:.75rem;margin-top:1.5rem;
                    padding-top:1rem;border-top:1px solid var(--color-border);">
                    <a href="{{ route('members.index') }}">
                        <x-ui.button variant="ghost" type="button">Cancel</x-ui.button>
                    </a>
                    <x-ui.button variant="primary" type="submit" id="btn-submit">
                        Save Member
                    </x-ui.button>
                </div>

            </form>
        </x-ui.card>

    <x-slot:after>
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

async function submitCreate(e) {
    e.preventDefault();

    document.querySelectorAll('.field-error').forEach(el => { el.textContent = ''; el.classList.remove('show'); });
    document.getElementById('page-error-msg').style.display = 'none';

    const btn = document.getElementById('btn-submit');
    btn.disabled = true;
    btn.textContent = 'Saving…';

    const get = id => document.getElementById(id)?.value?.trim() || null;

    const payload = {
        identification: get('identification'),
        first_name:  get('first_name'),
        last_name:   get('last_name'),
        email:       get('email'),
        phone:       get('phone'),
        address:     get('address'),
        notes:       get('notes'),
        joined_at:   get('joined_at'),
    };

    try {
        const res  = await fetch('{{ route("members.store") }}', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
            body:    JSON.stringify(payload),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            window.location.href = '{{ route("members.index") }}';
        } else if (res.status === 422 && json.errors) {
            Object.entries(json.errors).forEach(([field, msgs]) => {
                const el = document.getElementById('err-' + field);
                if (el) { el.textContent = msgs[0]; el.classList.add('show'); }
            });
        } else {
            const errEl = document.getElementById('page-error-msg');
            errEl.textContent = json.message || 'Unexpected error. Please try again.';
            errEl.style.display = 'block';
        }
    } catch {
        const errEl = document.getElementById('page-error-msg');
        errEl.textContent = 'Connection error. Please try again.';
        errEl.style.display = 'block';
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Member';
    }
}
</script>
    </x-slot:after>
</x-layout.app>
