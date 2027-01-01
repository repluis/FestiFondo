<x-layout.app>
    <x-slot:title>New Campaign — FestiFondo</x-slot:title>
    <x-slot:head>
    <style>
        .field-error{font-size:.8rem;color:var(--color-error);margin-top:.25rem;display:none;}
        .field-error.show{display:block;}
    </style>
    </x-slot:head>

        <x-ui.breadcrumb :items="[
            ['label'=>'Home',        'url'=>'/'],
            ['label'=>'Financial',   'url'=>'#'],
            ['label'=>'Fund Raising','url'=>route('fund-raising.index')],
            ['label'=>'New Campaign'],
        ]" />

        <div class="ff-page-head" style="margin-top:1.5rem;">
            <div class="ff-page-head-main">
                <h1 style="font-size:1.5rem;font-weight:700;">New Campaign</h1>
                <p style="color:var(--color-text-muted);font-size:.875rem;margin-top:.2rem;">
                    Define a new fund raising campaign. It starts in <em>draft</em> status.
                </p>
            </div>
            <div class="ff-page-head-actions">
                <a href="{{ route('fund-raising.index') }}">
                    <x-ui.button variant="ghost">← Back</x-ui.button>
                </a>
            </div>
        </div>

        <x-ui.card>
            <form id="form-create" onsubmit="submitCreate(event)">

                <div class="ff-form-grid" style="gap:1.25rem;">

                    <div class="ff-form-full">
                        <x-form.input label="Campaign Name" name="name" placeholder="e.g. Annual Trip 2026" :required="true" />
                        <span class="field-error" id="err-name"></span>
                    </div>

                    <div class="ff-form-full">
                        <x-form.textarea label="Description" name="description" placeholder="What is this campaign for?" rows="3" />
                        <span class="field-error" id="err-description"></span>
                    </div>

                    <div>
                        <x-form.input label="Meta (USD) — opcional" name="target_amount" type="number"
                                      placeholder="Sin meta" />
                        <span class="field-error" id="err-target_amount"></span>
                    </div>

                    <div class="hidden md:block">
                        {{-- empty cell for alignment --}}
                    </div>

                    <div>
                        <x-form.input label="Start Date" name="start_date" type="date" :required="true" />
                        <span class="field-error" id="err-start_date"></span>
                    </div>
                    <div>
                        <x-form.input label="End Date" name="end_date" type="date" />
                        <span class="field-error" id="err-end_date"></span>
                    </div>

                </div>

                <div style="margin-top:1rem;padding:.75rem 1rem;border-radius:var(--radius-md);
                    background:var(--color-info-bg);border:1px solid var(--color-info);font-size:.85rem;
                    color:var(--color-text-secondary);">
                    The campaign will be created with <strong style="color:var(--color-info);">Draft</strong> status.
                    Activate it when ready to start collecting.
                </div>

                <div id="page-error-msg" style="display:none;margin-top:1rem;
                    background:var(--color-error-bg);border:1px solid var(--color-error);
                    border-radius:var(--radius-md);padding:.75rem 1rem;
                    color:var(--color-error);font-size:.875rem;"></div>

                <div class="ff-btn-group" style="justify-content:flex-end;gap:.75rem;margin-top:1.5rem;
                    padding-top:1rem;border-top:1px solid var(--color-border);">
                    <a href="{{ route('fund-raising.index') }}">
                        <x-ui.button variant="ghost" type="button">Cancel</x-ui.button>
                    </a>
                    <x-ui.button variant="primary" type="submit" id="btn-submit">
                        Create Campaign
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
    btn.disabled = true; btn.textContent = 'Creating…';

    const get = id => document.getElementById(id)?.value?.trim() || null;

    const payload = {
        name:          get('name'),
        description:   get('description'),
        target_amount: get('target_amount') ? parseFloat(get('target_amount')) : null,
        start_date:    get('start_date'),
        end_date:      get('end_date'),
    };

    try {
        const res  = await fetch('{{ route("fund-raising.store") }}', {
            method:  'POST',
            headers: {'Content-Type':'application/json','X-CSRF-TOKEN':CSRF,'Accept':'application/json'},
            body:    JSON.stringify(payload),
        });
        const json = await res.json();

        if (res.ok && json.status) {
            window.location.href = '{{ route("fund-raising.index") }}';
        } else if (res.status === 422 && json.errors) {
            Object.entries(json.errors).forEach(([f, msgs]) => {
                const el = document.getElementById('err-' + f);
                if (el) { el.textContent = msgs[0]; el.classList.add('show'); }
            });
        } else {
            const e = document.getElementById('page-error-msg');
            e.textContent = json.message || 'Unexpected error.';
            e.style.display = 'block';
        }
    } catch {
        const e = document.getElementById('page-error-msg');
        e.textContent = 'Connection error. Please try again.';
        e.style.display = 'block';
    } finally {
        btn.disabled = false; btn.textContent = 'Create Campaign';
    }
}
</script>
    </x-slot:after>
</x-layout.app>
